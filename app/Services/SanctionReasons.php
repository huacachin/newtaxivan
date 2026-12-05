<?php

namespace App\Services;

use App\Models\Headquarter;
use App\Models\User;

/**
 * Motivos de amonestación de Sorteos por sucursal. Al amonestar se ofrecen
 * los de las sucursales asignadas a quien lo hace; el director, el gerente y
 * los administradores ven los de todas. Siempre se puede escribir otro motivo
 * (la sanción directa se escribe siempre a mano).
 *
 * La lista la dio el cliente (Sanciones.docx, 27/11/2026; renovada el
 * 04/12/2026, y ese mismo día Huaycán pasó a 8 motivos). Las sucursales van
 * por su nombre en minúsculas, como las reglas de precio de Salidas.
 */
class SanctionReasons
{
    /** @var array<string, list<string>> */
    public const BY_STOP = [
        'huaycan' => [
            'Vehículo sucio',
            'Cond. Mal uniformado',
            'Preferencia fuera de hora',
            'Ingresar sin que lo corresponda',
            'No salir con los pasajeros indicados',
            'Vehículo que no ingresan C.N.A.V.',
            'Por no tener billetera digital',
            'Incumplimiento de recorrido 5:30-7:00',
        ],
        // Hasta el 05/12/2026 estaban en H.Gamarra; el usuario los pasó a La victoria
        'la victoria' => [
            'No salir en 30 min 1,2 y 3. 5-6 Psj.',
            'No quiere salir cuando no hay veh.',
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
