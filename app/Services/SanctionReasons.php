<?php

namespace App\Services;

use App\Models\Headquarter;
use App\Models\User;

/**
 * Motivos de sanción de Sorteos por sucursal. Al sancionar se ofrecen los de
 * las sucursales asignadas a quien sanciona; el director, el gerente y los
 * administradores ven los de todas. Siempre se puede escribir otro motivo.
 *
 * La lista la dio el cliente (Sanciones.docx, 27/11/2026). Las sucursales van
 * por su nombre en minúsculas, como las reglas de precio de Salidas.
 */
class SanctionReasons
{
    /** @var array<string, list<string>> */
    public const BY_STOP = [
        'huaycan' => [
            'No tomarse selfie y enviar al grupo de WhatsApp',
            'Ingreso con el vehículo sucio',
            'Cond. mal uniformado',
            'Preferencia impuntual',
            'Ingresar sin que le corresponda',
            'No salir con los pasajeros indicados H.',
            'Por no pagar retraso',
            'Por no pagar deuda',
            'Por no pagar salida G.',
        ],
        'h.gamarra' => [
            'No salir en 30 min. o 5 a 6 pax. G.',
            'G. 1, 2 y 3 en caso regresa',
            'Veh. no quiere salir cuando no hay veh.',
        ],
    ];

    /** Roles que ven los motivos de todas las sucursales. */
    public const SEE_ALL = ['director', 'gerente', 'administrador'];

    /**
     * Listas de motivos de esas sucursales, en el orden recibido. Las que no
     * tienen motivos definidos no salen, y ninguna sale dos veces.
     *
     * @param  list<string>  $stopNames  Nombres de sucursal tal como están guardados.
     * @return list<array{stop: string, reasons: list<string>}>
     */
    public static function groups(array $stopNames): array
    {
        $groups = [];
        foreach ($stopNames as $name) {
            $key = mb_strtolower(trim((string) $name));
            if (isset(self::BY_STOP[$key]) && ! isset($groups[$key])) {
                $groups[$key] = ['stop' => trim((string) $name), 'reasons' => self::BY_STOP[$key]];
            }
        }

        return array_values($groups);
    }

    /**
     * Listas que ve un usuario al sancionar: las de sus sucursales asignadas
     * (la principal primero); quien supervisa todo ve las de todas.
     *
     * @return list<array{stop: string, reasons: list<string>}>
     */
    public static function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $stops = Headquarter::query()->where('status', 'active');

        if (! $user->hasAnyRole(self::SEE_ALL)) {
            $assigned = $user->headquarters()->pluck('headquarters.id')->push($user->headquarter_id)->filter()->unique();
            $stops->whereIn('id', $assigned);
        }

        return self::groups(
            $stops->orderByRaw('id = ? DESC', [(int) $user->headquarter_id])->orderBy('id')->pluck('name')->all()
        );
    }
}
