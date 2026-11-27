<?php

namespace App\Services;

use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

/**
 * Número de orden (COD) de los vehículos activos: van siempre del 1 al último,
 * sin huecos ni repetidos, y el sistema lo mantiene solo para no renumerar a
 * mano uno por uno.
 *
 *  - Al dar de baja o eliminar uno, los que siguen bajan un número.
 *  - Uno nuevo o reactivado va al final, salvo que se le escriba otro orden.
 *  - Al cambiar un orden a mano, los demás se corren para hacerle sitio.
 *
 * El vehículo de baja conserva en su ficha el número que tenía, pero ya no
 * cuenta en la numeración.
 */
class VehicleOrder
{
    /** Orden que le toca a un vehículo nuevo: el siguiente al último activo. */
    public static function next(): int
    {
        return Vehicle::query()->active()->count() + 1;
    }

    /**
     * Vuelve a numerar los activos del 1 al último, en el orden que ya tienen.
     * Con $moving (activo) lo coloca en $position y corre a los demás; sin
     * posición va al final. Un $moving que no está activo se ignora: solo se
     * cierran los huecos.
     *
     * @return int Cuántos de los demás vehículos cambiaron de número.
     */
    public static function arrange(?Vehicle $moving = null, ?int $position = null): int
    {
        return DB::transaction(function () use ($moving, $position): int {
            $vehicles = Vehicle::query()->active()
                ->orderByRaw('sort_order IS NULL, sort_order')
                ->orderBy('plate')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $movingId = $moving && $vehicles->has($moving->id) ? $moving->id : null;
            $moved = 0;

            foreach (self::sequence($vehicles->keys()->all(), $movingId, $position) as $id => $order) {
                $vehicle = $vehicles[$id];
                if ($vehicle->sort_order !== null && (int) $vehicle->sort_order === $order) {
                    continue;
                }

                // Por el modelo, no en bloque: cada cambio de número queda en el historial de cambios
                $vehicle->update(['sort_order' => $order]);
                if ($id !== $movingId) {
                    $moved++;
                }
            }

            return $moved;
        });
    }

    /**
     * La numeración que resulta: 1, 2, 3… en el orden recibido. Con $movingId
     * lo quita de donde esté y lo pone en $position (fuera de rango, al inicio
     * o al final; sin posición, al final).
     *
     * @param  list<int>  $ids  Vehículos activos en su orden actual.
     * @return array<int, int> Orden por id de vehículo.
     */
    public static function sequence(array $ids, ?int $movingId = null, ?int $position = null): array
    {
        $ids = array_values(array_filter($ids, fn (int $id) => $id !== $movingId));

        if ($movingId !== null) {
            $index = $position === null ? count($ids) : max(0, min(count($ids), $position - 1));
            array_splice($ids, $index, 0, [$movingId]);
        }

        $orders = [];
        foreach ($ids as $index => $id) {
            $orders[$id] = $index + 1;
        }

        return $orders;
    }

    /** Aviso de cuántos vehículos se corrieron (con el espacio inicial), o vacío si ninguno. */
    public static function movedMessage(int $moved): string
    {
        return match (true) {
            $moved <= 0 => '',
            $moved === 1 => ' Se corrió el orden de 1 vehículo.',
            default => " Se corrió el orden de {$moved} vehículos.",
        };
    }
}
