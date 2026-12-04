<?php

namespace App\Services;

use App\Models\DrawBlock;
use App\Models\DrawSanction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de sanción de Sorteos (en pantalla, "amonestaciones": una sola no
 * bloquea): cuántas sanciones acumuladas suspenden la placa y cuántos días
 * de sorteo dura la suspensión. Las cambian el director, el gerente y los
 * administradores; sin cambiar, valen 2 y 3. Un cambio vale para las
 * próximas suspensiones: las ya generadas se quedan con sus días.
 *
 * También el semáforo de cada placa:
 *  - verde: sin sanciones acumuladas ni suspensión vigente
 *  - ámbar: tiene sanciones acumuladas y le faltan 2 o más para suspenderse
 *  - rojo: con una sanción más se suspende, o tiene una suspensión vigente
 */
class SanctionRules
{
    public const STRIKES_KEY = 'draws.sanctions_to_suspend';

    public const DAYS_KEY = 'draws.suspension_days';

    public const DEFAULT_STRIKES = 2;

    public const DEFAULT_DAYS = 3;

    /** Con 1 sola, cualquier placa sin sanciones ya estaría "a una de la suspensión". */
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

    /**
     * Las reglas vigentes (lo guardado o, si no hay, lo de siempre).
     *
     * @return array{strikes: int, days: int}
     */
    public static function current(): array
    {
        $saved = Setting::valuesOf([self::STRIKES_KEY, self::DAYS_KEY]);

        return [
            'strikes' => self::bounded($saved[self::STRIKES_KEY] ?? null, self::DEFAULT_STRIKES, self::MIN_STRIKES, self::MAX_STRIKES),
            'days' => self::bounded($saved[self::DAYS_KEY] ?? null, self::DEFAULT_DAYS, self::MIN_DAYS, self::MAX_DAYS),
        ];
    }

    /** Guarda las dos reglas juntas (cada cambio queda en la auditoría). */
    public static function save(int $strikes, int $days): void
    {
        DB::transaction(function () use ($strikes, $days) {
            Setting::put(self::STRIKES_KEY, (string) $strikes);
            Setting::put(self::DAYS_KEY, (string) $days);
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
        return [
            'strikes' => ['required', 'integer', 'min:'.self::MIN_STRIKES, 'max:'.self::MAX_STRIKES],
            'days' => ['required', 'integer', 'min:'.self::MIN_DAYS, 'max:'.self::MAX_DAYS],
        ];
    }

    /**
     * Color del semáforo de una placa con $pending sanciones acumuladas (sin
     * suspensión todavía), si con $strikes se suspende.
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
     * sanciones acumuladas y si tiene una suspensión vigente (o por venir).
     *
     * @return array<int, array{light: string, pending: int, suspended: bool}>
     */
    public static function lights(int $strikes): array
    {
        $pending = DrawSanction::pending()->selectRaw('vehicle_id, count(*) as total')->groupBy('vehicle_id')->pluck('total', 'vehicle_id');
        $suspended = DrawBlock::active()->where('kind', DrawBlock::KIND_SUSPENSION)->distinct()->pluck('vehicle_id')->flip();

        $lights = [];
        foreach ($pending->keys()->merge($suspended->keys())->unique() as $vehicleId) {
            $count = (int) ($pending[$vehicleId] ?? 0);
            $isSuspended = isset($suspended[$vehicleId]);
            $lights[(int) $vehicleId] = ['light' => self::light($count, $strikes, $isSuspended), 'pending' => $count, 'suspended' => $isSuspended];
        }

        return $lights;
    }

    /**
     * El semáforo de una placa dentro de lights(): verde si no está.
     *
     * @param  array<int, array{light: string, pending: int, suspended: bool}>  $lights
     * @return array{light: string, pending: int, suspended: bool}
     */
    public static function lightOf(array $lights, int $vehicleId): array
    {
        return $lights[$vehicleId] ?? ['light' => self::GREEN, 'pending' => 0, 'suspended' => false];
    }

    /**
     * Lo que dice el semáforo, para el título del punto.
     *
     * @param  array{light: string, pending: int, suspended: bool}  $light
     * @param  array{strikes: int, days: int}  $rules
     */
    public static function describe(array $light, array $rules): string
    {
        $missing = max($rules['strikes'] - $light['pending'], 1);
        $pending = $light['pending'] > 0
            ? $light['pending'].' de '.$rules['strikes'].' amonestaciones: con '.$missing.' más se suspende '.$rules['days'].' '.($rules['days'] === 1 ? 'día' : 'días').' de sorteo'
            : null;

        if ($light['suspended']) {
            return 'Suspendida por amonestaciones'.($pending ? ' · además '.$pending : '');
        }

        return $pending ?? 'Sin amonestaciones acumuladas';
    }

    /**
     * Texto corto junto al punto: "1/3", "susp." o nada (verde).
     *
     * @param  array{light: string, pending: int, suspended: bool}  $light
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
