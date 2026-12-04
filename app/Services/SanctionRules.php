<?php

namespace App\Services;

use App\Models\DrawBlock;
use App\Models\DrawSanction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reglas de sanción de Sorteos (en pantalla, "amonestaciones": una sola no
 * bloquea). Al juntar `strikes` amonestaciones la placa se suspende sola:
 * `days_distinct` días de sorteo si todos los motivos son distintos y
 * `days_repeated` si alguno se repite (sin cambiar: 2, 1 y 2). Las
 * amonestaciones que generaron una suspensión ya no cuentan: la siguiente
 * vuelta empieza de cero, aunque repita un motivo de la anterior.
 *
 * Las cambian el director, el gerente y los administradores en la
 * Configuración de Sorteos. Un cambio vale para las próximas suspensiones:
 * las ya generadas se quedan con sus días.
 *
 * También el semáforo de cada placa:
 *  - verde: sin amonestaciones acumuladas ni suspensión vigente
 *  - ámbar: tiene amonestaciones acumuladas y le faltan 2 o más para suspenderse
 *  - rojo: con una más se suspende, o tiene una suspensión vigente
 */
class SanctionRules
{
    public const STRIKES_KEY = 'draws.sanctions_to_suspend';

    public const DAYS_DISTINCT_KEY = 'draws.suspension_days_distinct';

    public const DAYS_REPEATED_KEY = 'draws.suspension_days_repeated';

    public const DEFAULT_STRIKES = 2;

    public const DEFAULT_DAYS_DISTINCT = 1;

    public const DEFAULT_DAYS_REPEATED = 2;

    /** Con 1 sola, cualquier placa sin amonestaciones ya estaría "a una de la suspensión". */
    public const MIN_STRIKES = 2;

    public const MAX_STRIKES = 10;

    public const MIN_DAYS = 1;

    public const MAX_DAYS = 15;

    /** Quiénes cambian las reglas: los mismos que quitan cualquier bloqueo. */
    public const EDIT_ROLES = DrawBlock::LIFT_ANY_ROLES;

    public const GREEN = 'green';

    public const AMBER = 'amber';

    public const RED = 'red';

    public const COLORS = [self::GREEN => '#16a34a', self::AMBER => '#f59e0b', self::RED => '#dc2626'];

    /** Motivos que se nombran en el aviso de "si la próxima es por el mismo motivo". */
    private const REASONS_TO_NAME = 3;

    /**
     * Las reglas vigentes (lo guardado o, si no hay, lo de siempre).
     *
     * @return array{strikes: int, days_distinct: int, days_repeated: int}
     */
    public static function current(): array
    {
        $saved = Setting::valuesOf([self::STRIKES_KEY, self::DAYS_DISTINCT_KEY, self::DAYS_REPEATED_KEY]);

        return [
            'strikes' => self::bounded($saved[self::STRIKES_KEY] ?? null, self::DEFAULT_STRIKES, self::MIN_STRIKES, self::MAX_STRIKES),
            'days_distinct' => self::bounded($saved[self::DAYS_DISTINCT_KEY] ?? null, self::DEFAULT_DAYS_DISTINCT, self::MIN_DAYS, self::MAX_DAYS),
            'days_repeated' => self::bounded($saved[self::DAYS_REPEATED_KEY] ?? null, self::DEFAULT_DAYS_REPEATED, self::MIN_DAYS, self::MAX_DAYS),
        ];
    }

    /** Guarda las tres reglas juntas (cada cambio queda en la auditoría). */
    public static function save(int $strikes, int $daysDistinct, int $daysRepeated): void
    {
        DB::transaction(function () use ($strikes, $daysDistinct, $daysRepeated) {
            Setting::put(self::STRIKES_KEY, (string) $strikes);
            Setting::put(self::DAYS_DISTINCT_KEY, (string) $daysDistinct);
            Setting::put(self::DAYS_REPEATED_KEY, (string) $daysRepeated);
        });
    }

    public static function canEdit(?User $user): bool
    {
        return (bool) $user?->hasAnyRole(self::EDIT_ROLES);
    }

    /**
     * Validación del formulario de reglas.
     *
     * @return array<string, list<string>>
     */
    public static function validationRules(): array
    {
        $days = ['required', 'integer', 'min:'.self::MIN_DAYS, 'max:'.self::MAX_DAYS];

        return [
            'strikes' => ['required', 'integer', 'min:'.self::MIN_STRIKES, 'max:'.self::MAX_STRIKES],
            'days_distinct' => $days,
            'days_repeated' => $days,
        ];
    }

    /**
     * El motivo como se compara: sin mayúsculas ni espacios de más
     * ("Cond.  mal uniformado" = "cond. mal uniformado").
     */
    public static function reasonKey(string $reason): string
    {
        return Str::lower(Str::squish($reason));
    }

    /**
     * ¿Algún motivo se repite entre estas amonestaciones?
     *
     * @param  list<string>  $reasons
     */
    public static function hasRepeatedReason(array $reasons): bool
    {
        $keys = array_map(self::reasonKey(...), $reasons);

        return count(array_unique($keys)) < count($keys);
    }

    /**
     * Días de sorteo de la suspensión que generan estas amonestaciones.
     *
     * @param  list<string>  $reasons
     * @param  array{strikes: int, days_distinct: int, days_repeated: int}  $rules
     */
    public static function suspensionDaysFor(array $reasons, array $rules): int
    {
        return self::hasRepeatedReason($reasons) ? $rules['days_repeated'] : $rules['days_distinct'];
    }

    /** "1 día" o "3 días". */
    public static function daysLabel(int $days): string
    {
        return $days.' '.($days === 1 ? 'día' : 'días');
    }

    /**
     * La regla en una frase: "con 2 amonestaciones la placa se suspende 1 día
     * de sorteo si los motivos son distintos, o 2 días si se repite un motivo".
     *
     * @param  array{strikes: int, days_distinct: int, days_repeated: int}  $rules
     */
    public static function ruleSentence(array $rules): string
    {
        $start = 'con '.$rules['strikes'].' amonestaciones la placa se suspende ';
        if ($rules['days_distinct'] === $rules['days_repeated']) {
            return $start.self::daysLabel($rules['days_distinct']).' de sorteo';
        }

        return $start.self::daysLabel($rules['days_distinct']).' de sorteo si los motivos son distintos, o '
            .self::daysLabel($rules['days_repeated']).' si se repite un motivo';
    }

    /**
     * Qué pasa con las amonestaciones que le faltan, según los motivos que ya
     * acumula: "2 días (ya se repite un motivo)", "2 días si es otra vez por
     * «X», 1 día si es por otro motivo" o "1 día, o 2 días si se repite un motivo".
     *
     * @param  list<string>  $reasons  motivos acumulados
     * @param  array{strikes: int, days_distinct: int, days_repeated: int}  $rules
     */
    public static function outcomeLabel(array $reasons, array $rules): string
    {
        $distinct = self::daysLabel($rules['days_distinct']);
        $repeated = self::daysLabel($rules['days_repeated']);
        if ($rules['days_distinct'] === $rules['days_repeated']) {
            return $distinct.' de sorteo';
        }
        if (self::hasRepeatedReason($reasons)) {
            return $repeated.' de sorteo (ya se repite un motivo)';
        }

        $missing = max($rules['strikes'] - count($reasons), 1);
        if ($missing === 1 && $reasons) {
            $named = collect($reasons)->unique(fn (string $reason) => self::reasonKey($reason))->values();
            $which = $named->count() <= self::REASONS_TO_NAME
                ? 'otra vez por «'.$named->implode('» o «').'»'
                : 'por uno de sus motivos anteriores';

            return $repeated.' de sorteo si es '.$which.', '.$distinct.' si es por otro motivo';
        }

        return $distinct.' de sorteo, o '.$repeated.' si se repite un motivo';
    }

    /**
     * Color del semáforo de una placa con $pending amonestaciones acumuladas
     * (sin suspensión todavía), si con $strikes se suspende.
     */
    public static function light(int $pending, int $strikes, bool $suspended): string
    {
        if ($suspended || ($pending > 0 && $pending >= $strikes - 1)) {
            return self::RED;
        }

        return $pending > 0 ? self::AMBER : self::GREEN;
    }

    /**
     * Semáforo de las placas que no están en verde, por vehicle_id: sus
     * amonestaciones acumuladas (cuántas y sus motivos) y si tiene una
     * suspensión vigente (o por venir).
     *
     * @return array<int, array{light: string, pending: int, suspended: bool, reasons: list<string>}>
     */
    public static function lights(int $strikes): array
    {
        $reasons = DrawSanction::pending()->orderBy('id')->get(['vehicle_id', 'reason'])
            ->groupBy('vehicle_id')->map(fn ($group) => $group->pluck('reason')->all());
        $suspended = DrawBlock::active()->where('kind', DrawBlock::KIND_SUSPENSION)->distinct()->pluck('vehicle_id')->flip();

        $lights = [];
        foreach ($reasons->keys()->merge($suspended->keys())->unique() as $vehicleId) {
            $vehicleReasons = $reasons[$vehicleId] ?? [];
            $isSuspended = isset($suspended[$vehicleId]);
            $lights[(int) $vehicleId] = [
                'light' => self::light(count($vehicleReasons), $strikes, $isSuspended),
                'pending' => count($vehicleReasons),
                'suspended' => $isSuspended,
                'reasons' => $vehicleReasons,
            ];
        }

        return $lights;
    }

    /**
     * El semáforo de una placa dentro de lights(): verde si no está.
     *
     * @param  array<int, array{light: string, pending: int, suspended: bool, reasons: list<string>}>  $lights
     * @return array{light: string, pending: int, suspended: bool, reasons: list<string>}
     */
    public static function lightOf(array $lights, int $vehicleId): array
    {
        return $lights[$vehicleId] ?? ['light' => self::GREEN, 'pending' => 0, 'suspended' => false, 'reasons' => []];
    }

    /**
     * Lo que dice el semáforo, para el título del punto.
     *
     * @param  array{light: string, pending: int, suspended: bool, reasons: list<string>}  $light
     * @param  array{strikes: int, days_distinct: int, days_repeated: int}  $rules
     */
    public static function describe(array $light, array $rules): string
    {
        $pending = $light['pending'] > 0
            ? $light['pending'].' de '.$rules['strikes'].' amonestaciones: con '.max($rules['strikes'] - $light['pending'], 1)
                .' más se suspende '.self::outcomeLabel($light['reasons'], $rules)
            : null;

        if ($light['suspended']) {
            return 'Suspendida: está cumpliendo una suspensión'.($pending ? ' · además '.$pending : '');
        }

        return $pending ?? 'Sin amonestaciones acumuladas';
    }

    /**
     * Texto corto junto al punto: "1/3", "susp." o nada (verde).
     *
     * @param  array{light: string, pending: int, suspended: bool, reasons: list<string>}  $light
     */
    public static function shortLabel(array $light, int $strikes): string
    {
        if ($light['pending'] > 0) {
            return $light['pending'].'/'.$strikes;
        }

        return $light['suspended'] ? 'susp.' : '';
    }

    /** Un valor guardado como entero dentro de sus límites, o el de siempre si no sirve. */
    private static function bounded(?string $value, int $default, int $min, int $max): int
    {
        if ($value === null || ! ctype_digit($value)) {
            return $default;
        }

        return min(max((int) $value, $min), $max);
    }
}
