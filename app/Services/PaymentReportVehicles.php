<?php

namespace App\Services;

use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Vehículos que salen en los reportes diario y mensual de Pagos: los activos
 * en su orden y, después, los dados de baja que todavía tienen pagos propios
 * en el mes. Lo anterior al cese se sigue viendo; lo que la placa pague
 * después del cese se registra como apoyo y sale aparte, por placa.
 *
 * Un vehículo de baja debe solo los días anteriores a su baja, y uno que
 * ingresó después del día 1 debe solo desde su ingreso (como debt-days:generate,
 * que arma la Deuda mensual).
 */
class PaymentReportVehicles
{
    /**
     * Los activos y, después, los de baja con pagos ligados en el periodo.
     *
     * @param  string  $dateColumn  Fecha que usa el reporte: date_payment o date_register.
     * @param  list<string>  $types  Tipos de pago que muestra el reporte, en mayúsculas.
     * @param  string|null  $condition  Filtro de condición (GN, DT, EX…), o null para todas.
     * @return Collection<int, object{id: int, plate: string, sort_order: int|null, condition: string|null, status: string, termination_date: string|null, entry_date: string|null}>
     */
    public static function forPeriod(string $dateColumn, array $types, string $from, string $to, ?string $condition = null): Collection
    {
        $paidInPeriod = DB::table('payments')
            ->select('vehicle_id')
            ->whereNotNull('vehicle_id')
            ->whereIn(DB::raw('UPPER(type)'), $types)
            ->whereNotNull($dateColumn)
            ->whereBetween($dateColumn, [$from, $to]);

        return DB::table('vehicles')
            ->where(fn (Builder $query) => $query->where('status', 'active')->orWhereIn('id', $paidInPeriod))
            ->when($condition, fn (Builder $query) => $query->where(
                fn (Builder $where) => $where->where('condition', $condition)->orWhere('condition', 'like', $condition.'%')
            ))
            ->orderByRaw("status = 'active' DESC")
            ->orderBy('sort_order')
            ->orderBy('plate')
            ->get(['id', 'plate', 'sort_order', 'condition', 'status', 'termination_date', 'entry_date']);
    }

    /**
     * Etiqueta de una placa de baja: "BAJA 27/11", o "BAJA" si no tiene fecha.
     * Null si sigue activa.
     *
     * @param  object{status: string, termination_date: string|null}  $vehicle
     */
    public static function retiredLabel(object $vehicle): ?string
    {
        return Vehicle::retiredLabel($vehicle->status, $vehicle->termination_date);
    }

    /**
     * Fecha desde la que el vehículo de baja ya no debe (su fecha de baja,
     * Y-m-d). Null si sigue activo o no tiene fecha: debe todo el mes.
     *
     * @param  object{status: string, termination_date: string|null}  $vehicle
     */
    public static function owesUntil(object $vehicle): ?string
    {
        if ($vehicle->status === 'active' || ! $vehicle->termination_date) {
            return null;
        }

        return CarbonImmutable::parse($vehicle->termination_date)->toDateString();
    }

    /**
     * Fecha desde la que debe en el mes de $monthStart el vehículo que ingresó
     * después del día 1 (su fecha de ingreso, Y-m-d; si es de un mes posterior,
     * no debe nada de ese mes). Null si ya estaba desde antes o no tiene fecha:
     * debe desde el día 1.
     *
     * @param  object{entry_date?: string|null}  $vehicle
     */
    public static function owesFrom(object $vehicle, CarbonImmutable $monthStart): ?string
    {
        if (empty($vehicle->entry_date)) {
            return null;
        }

        $entry = CarbonImmutable::parse($vehicle->entry_date)->startOfDay();

        return $entry->greaterThan($monthStart->startOfMonth()) ? $entry->toDateString() : null;
    }

    /**
     * Días laborables (lunes a sábado) del mes de $monthStart; con $until
     * (Y-m-d), solo los anteriores a esa fecha, y con $from, solo desde esa fecha.
     */
    public static function laborableDays(CarbonImmutable $monthStart, ?string $until = null, ?string $from = null): int
    {
        $start = $monthStart->startOfMonth();
        $end = $start->endOfMonth()->startOfDay();
        if ($from !== null) {
            $start = $start->max(CarbonImmutable::parse($from)->startOfDay());
        }
        if ($until !== null) {
            $end = $end->min(CarbonImmutable::parse($until)->subDay()->startOfDay());
        }

        $count = 0;
        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            if (! $day->isSunday()) {
                $count++;
            }
        }

        return $count;
    }
}
