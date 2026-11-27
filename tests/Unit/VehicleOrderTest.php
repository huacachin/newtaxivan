<?php

namespace Tests\Unit;

use App\Services\VehicleOrder;
use Tests\TestCase;

/**
 * Orden de los vehículos activos: siempre del 1 al último, sin huecos ni
 * repetidos (sin tocar la base: solo la numeración que resulta).
 */
class VehicleOrderTest extends TestCase
{
    public function test_the_gap_left_by_a_retired_vehicle_is_closed(): void
    {
        // Eran 1..5 y se dio de baja el tercero: quedan cuatro activos
        $this->assertSame([10 => 1, 20 => 2, 40 => 3, 50 => 4], VehicleOrder::sequence([10, 20, 40, 50]));
    }

    public function test_a_new_vehicle_goes_to_the_end(): void
    {
        $this->assertSame([10 => 1, 20 => 2, 30 => 3, 99 => 4], VehicleOrder::sequence([10, 20, 30], 99));
    }

    public function test_a_vehicle_placed_in_the_middle_pushes_the_following_ones(): void
    {
        $this->assertSame([10 => 1, 99 => 2, 20 => 3, 30 => 4], VehicleOrder::sequence([10, 20, 30], 99, 2));
    }

    public function test_moving_a_vehicle_up_shifts_only_the_ones_in_between(): void
    {
        // El quinto pasa al segundo lugar: el primero no se mueve
        $this->assertSame(
            [10 => 1, 50 => 2, 20 => 3, 30 => 4, 40 => 5],
            VehicleOrder::sequence([10, 20, 30, 40, 50], 50, 2),
        );
    }

    public function test_moving_a_vehicle_down_shifts_only_the_ones_in_between(): void
    {
        // El segundo pasa al cuarto lugar: el quinto no se mueve
        $this->assertSame(
            [10 => 1, 30 => 2, 40 => 3, 20 => 4, 50 => 5],
            VehicleOrder::sequence([10, 20, 30, 40, 50], 20, 4),
        );
    }

    public function test_a_position_out_of_range_goes_to_the_first_or_last_place(): void
    {
        $this->assertSame([99 => 1, 10 => 2, 20 => 3], VehicleOrder::sequence([10, 20], 99, 0));
        $this->assertSame([99 => 1, 10 => 2, 20 => 3], VehicleOrder::sequence([10, 20], 99, -4));
        $this->assertSame([10 => 1, 20 => 2, 99 => 3], VehicleOrder::sequence([10, 20], 99, 3));
        $this->assertSame([10 => 1, 20 => 2, 99 => 3], VehicleOrder::sequence([10, 20], 99, 250));
    }

    public function test_a_vehicle_that_keeps_its_place_changes_nothing(): void
    {
        $this->assertSame([10 => 1, 20 => 2, 30 => 3], VehicleOrder::sequence([10, 20, 30], 20, 2));
    }

    public function test_the_message_tells_how_many_vehicles_were_shifted(): void
    {
        $this->assertSame('', VehicleOrder::movedMessage(0));
        $this->assertSame(' Se corrió el orden de 1 vehículo.', VehicleOrder::movedMessage(1));
        $this->assertSame(' Se corrió el orden de 18 vehículos.', VehicleOrder::movedMessage(18));
    }
}
