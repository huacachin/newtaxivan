<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Regla de Salidas: la misma placa no puede salir del mismo paradero dos veces
 * en menos de una hora.
 *
 * Se revisa al guardar, contra la base y con la hora real del servidor, porque
 * la ventana del usuario puede no estar actualizada: su listado no muestra lo
 * que otro registró hace un momento, y el formulario guarda la hora en que se
 * abrió, que puede ser de un buen rato antes.
 */
class DepartureRepeat
{
    /** Minutos que deben pasar para repetir placa y paradero. */
    public const MINUTES = 60;

    /**
     * Salida de esa placa en ese paradero que todavía impide registrar otra.
     *
     * @param  string  $plate  Placa en mayúsculas y sin espacios.
     * @return array{hour: string, until: Carbon}|null Hora de esa salida ("17:01") y desde cuándo se puede repetir.
     */
    public static function find(?int $vehicleId, string $plate, int $headquarterId, ?CarbonInterface $now = null): ?array
    {
        $now ??= now();

        return DB::table('departures')
            ->where('headquarter_id', $headquarterId)
            // El índice es por fecha: el día de margen cubre la medianoche y una ventana abierta desde ayer
            ->whereBetween('date', [
                $now->copy()->subMinutes(self::MINUTES)->subDay()->toDateString(),
                $now->copy()->addMinutes(self::MINUTES)->toDateString(),
            ])
            ->where(function (Builder $query) use ($vehicleId, $plate) {
                $query->whereRaw('UPPER(REPLACE(legacy_plate, " ", "")) = ?', [$plate]);
                if ($vehicleId) {
                    $query->orWhere('vehicle_id', $vehicleId);
                }
            })
            ->get(['date', 'hour', 'created_at'])
            ->map(fn (object $departure) => [
                'hour' => substr((string) $departure->hour, 0, 5),
                'until' => self::blockedUntil((string) $departure->date, (string) $departure->hour, $departure->created_at, $now),
            ])
            ->filter(fn (array $departure) => $departure['until'] !== null)
            ->sortByDesc('until')
            ->first();
    }

    /**
     * Hasta cuándo una salida impide repetir su placa y paradero, o null si a
     * las $now ya no lo impide.
     *
     * Cuenta su fecha y hora, y también el momento en que se guardó: una ventana
     * que llevaba rato abierta guarda una hora atrasada y, solo por la hora, esa
     * salida parecería más antigua de lo que es.
     */
    public static function blockedUntil(string $date, string $hour, ?string $createdAt, CarbonInterface $now): ?Carbon
    {
        $moments = [Carbon::parse($date.' '.$hour, $now->getTimezone())];
        if ($createdAt) {
            $moments[] = Carbon::parse($createdAt, $now->getTimezone());
        }

        $recent = array_filter($moments, fn (Carbon $moment) => abs($moment->diffInSeconds($now)) < self::MINUTES * 60);

        return $recent === [] ? null : max($recent)->addMinutes(self::MINUTES);
    }

    /** Aviso para el usuario: qué salida lo impide y desde qué hora ya puede registrar otra. */
    public static function message(string $plate, string $stop, string $hour, CarbonInterface $until): string
    {
        return "La placa {$plate} ya tiene una salida en {$stop} a las {$hour}. "
            .'No se puede repetir la misma placa en el mismo paradero antes de una hora: '
            .'podrás agregarla desde las '.$until->copy()->ceilMinute()->format('H:i').'.';
    }
}
