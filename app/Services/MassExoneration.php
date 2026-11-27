<?php

namespace App\Services;

use App\Models\DebtDay;
use App\Models\DebtDayDetail;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Exoneración masiva de la deuda mensual: exonera varias placas en una sola
 * tanda en vez de abrirlas una por una.
 *
 * Cada placa queda con su exoneración individual (un detalle, igual que la
 * exoneración de una en una); los detalles de la tanda comparten batch_id y
 * así la tanda completa se puede deshacer. Se guarda todo o nada, y nunca más
 * que lo pendiente de cada placa, revisado contra la base en el momento de
 * guardar por si entró un pago mientras tanto.
 */
class MassExoneration
{
    /** Exonerar todo lo pendiente de cada placa. */
    public const MODE_PENDING = 'pending';

    /** Exonerar el mismo monto a cada placa. */
    public const MODE_FIXED = 'fixed';

    /** Exonerar N días a cada placa, al costo por día de su deuda. */
    public const MODE_DAYS = 'days';

    /** Roles que pueden exonerar en tanda y deshacerla. */
    public const ROLES = ['director', 'administrador'];

    /** Largo máximo del motivo (debt_days_detail.detail es de 255). */
    public const REASON_MAX = 150;

    /** Costo de un día de esa deuda: su total entre sus días (0 si no tiene días). */
    public static function unitCost(float $total, int $days): float
    {
        return $days > 0 ? round($total / $days, 2) : 0.0;
    }

    /**
     * Monto que se propone exonerar a una placa según el modo, nunca más que
     * su pendiente ni menos que cero.
     */
    public static function proposed(string $mode, float $pending, float $unit, ?float $amount, ?int $days): float
    {
        $value = match ($mode) {
            self::MODE_FIXED => (float) $amount,
            self::MODE_DAYS => (int) $days * $unit,
            default => $pending,
        };

        return round(max(0.0, min($pending, $value)), 2);
    }

    /**
     * Lo que impide guardar la tanda, placa por placa (vacío si todo está bien).
     *
     * @param  list<array{plate: string, pending: float, amount: float}>  $rows
     * @return list<string>
     */
    public static function problems(array $rows): array
    {
        $problems = [];
        foreach ($rows as $row) {
            if ($row['amount'] <= 0) {
                $problems[] = "{$row['plate']}: escribe un monto mayor a 0 o quítala de la lista.";
            } elseif (round($row['amount'], 2) > round($row['pending'], 2)) {
                $problems[] = "{$row['plate']}: no se puede exonerar más que su pendiente (S/ ".number_format($row['pending'], 2).').';
            }
        }

        return $problems;
    }

    /** El resumen de exoneraciones de la deuda con el motivo nuevo al final (cabe en 255). */
    public static function appendReason(?string $current, string $reason): string
    {
        $current = trim((string) $current);

        return mb_substr($current === '' ? $reason : $current.' - '.$reason, 0, 255);
    }

    /** El resumen sin ese motivo al final (al deshacer la tanda); si no termina en él, queda igual. */
    public static function removeReason(?string $current, string $reason): ?string
    {
        $current = (string) $current;

        if ($current === $reason) {
            return null;
        }

        $suffix = ' - '.$reason;

        return str_ends_with($current, $suffix) ? mb_substr($current, 0, -mb_strlen($suffix)) : ($current === '' ? null : $current);
    }

    /**
     * Exonera en una tanda: un detalle por deuda, todo o nada.
     *
     * @param  array<int, float>  $amounts  Monto a exonerar por id de debt_days.
     * @return array{batch: string, count: int, total: float}
     *
     * @throws DomainException Si una deuda ya no existe o su pendiente cambió y ya no alcanza.
     */
    public function apply(array $amounts, string $reason, int $userId): array
    {
        $reason = mb_substr(trim($reason), 0, self::REASON_MAX);

        return DB::transaction(function () use ($amounts, $reason, $userId): array {
            $debts = DebtDay::query()->whereIn('id', array_keys($amounts))->lockForUpdate()->get()->keyBy('id');
            $batch = (string) Str::uuid();
            $today = now(config('app.timezone', 'America/Lima'))->toDateString();
            $total = 0.0;

            foreach ($amounts as $id => $amount) {
                $debt = $debts->get($id);
                if (! $debt) {
                    throw new DomainException('Una de las deudas marcadas ya no existe. Actualiza la pantalla y vuelve a marcar.');
                }

                $amount = round((float) $amount, 2);
                $pending = self::pendingOf($debt);
                if ($amount <= 0 || $amount > $pending) {
                    throw new DomainException(self::plateOf($debt).': su pendiente ahora es S/ '.number_format($pending, 2).'. Actualiza la pantalla y vuelve a marcar.');
                }

                DebtDayDetail::create([
                    'debt_days_id' => $debt->id,
                    'exonerated' => $amount,
                    'amortized' => 0,
                    'detail' => $reason,
                    'user_id' => $userId,
                    'date' => $today,
                    'batch_id' => $batch,
                ]);

                $debt->update([
                    'exonerated' => round((float) $debt->exonerated + $amount, 2),
                    'detail_exonerated' => self::appendReason($debt->detail_exonerated, $reason),
                ]);

                $total += $amount;
            }

            return ['batch' => $batch, 'count' => count($amounts), 'total' => round($total, 2)];
        });
    }

    /**
     * Deshace una tanda: borra sus exoneraciones y devuelve lo exonerado al
     * pendiente de cada deuda.
     *
     * @return array{count: int, total: float}
     */
    public function undo(string $batchId): array
    {
        return DB::transaction(function () use ($batchId): array {
            $details = DebtDayDetail::query()->where('batch_id', $batchId)->lockForUpdate()->get();
            $debts = DebtDay::query()->whereIn('id', $details->pluck('debt_days_id'))->lockForUpdate()->get()->keyBy('id');
            $total = 0.0;

            foreach ($details as $detail) {
                if ($debt = $debts->get($detail->debt_days_id)) {
                    $debt->update([
                        'exonerated' => round(max(0.0, (float) $debt->exonerated - (float) $detail->exonerated), 2),
                        'detail_exonerated' => self::removeReason($debt->detail_exonerated, (string) $detail->detail),
                    ]);
                }

                $total += (float) $detail->exonerated;
                $detail->delete();
            }

            return ['count' => $details->count(), 'total' => round($total, 2)];
        });
    }

    /**
     * Tandas hechas sobre las deudas de un mes, la más reciente primero.
     *
     * @return Collection<int, object{batch_id: string, plates: int, total: string, created_at: string, reason: string|null, user_name: string|null}>
     */
    public static function batchesBetween(string $from, string $to): Collection
    {
        return DB::table('debt_days_detail as x')
            ->join('debt_days as d', 'd.id', '=', 'x.debt_days_id')
            ->leftJoin('users as u', 'u.id', '=', 'x.user_id')
            ->whereNotNull('x.batch_id')
            ->whereBetween('d.date', [$from, $to])
            ->groupBy('x.batch_id')
            ->selectRaw('x.batch_id, COUNT(*) as plates, SUM(x.exonerated) as total, MIN(x.created_at) as created_at, MIN(x.detail) as reason, MIN(u.name) as user_name')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Motivos de exoneración más usados en los últimos 180 días, para sugerirlos.
     *
     * @return list<string>
     */
    public static function frequentReasons(int $limit = 6): array
    {
        return DB::table('debt_days_detail')
            ->where('exonerated', '>', 0)
            ->where('date', '>=', now()->subDays(180)->toDateString())
            ->whereNotNull('detail')
            ->where('detail', 'not like', 'payment:%')
            ->selectRaw('TRIM(detail) as reason, COUNT(*) as uses')
            ->groupBy('reason')
            ->orderByDesc('uses')
            ->limit($limit)
            ->pluck('reason')
            ->all();
    }

    /** Lo que queda por pagar de una deuda: total menos exonerado y amortizado. */
    public static function pendingOf(DebtDay $debt): float
    {
        return round(max(0.0, (float) $debt->total - (float) $debt->exonerated - (float) $debt->amortized), 2);
    }

    private static function plateOf(DebtDay $debt): string
    {
        return (string) ($debt->legacy_plate ?: $debt->vehicle?->plate ?: 'Deuda #'.$debt->id);
    }
}
