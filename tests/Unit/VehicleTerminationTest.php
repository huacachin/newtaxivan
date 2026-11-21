<?php

namespace Tests\Unit;

use App\Models\DrawEntry;
use App\Models\Vehicle;
use App\Services\DrawService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Desde su fecha de baja (ese día incluido) el vehículo ya no está activo:
 * poner la baja hoy lo da de baja en el acto (sin tocar la base).
 */
class VehicleTerminationTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_termination_date_of_today_deactivates_right_away(): void
    {
        $this->assertSame('active', Vehicle::statusForTermination(null, '2026-11-13'));
        $this->assertSame('inactive', Vehicle::statusForTermination('2026-11-13', '2026-11-13')); // baja hoy: en el acto
        $this->assertSame('inactive', Vehicle::statusForTermination('2026-11-12', '2026-11-13'));
        $this->assertSame('active', Vehicle::statusForTermination('2026-11-20', '2026-11-13')); // baja programada: activo hasta el 19
        $this->assertSame('inactive', Vehicle::statusForTermination('2026-11-20', '2026-11-20'));
    }

    public function test_a_vehicle_is_retired_when_inactive_or_from_its_termination_date(): void
    {
        Carbon::setTestNow('2026-11-13 10:00');

        $this->assertFalse((new Vehicle(['status' => 'active']))->isRetired());
        $this->assertFalse((new Vehicle(['status' => 'active', 'termination_date' => '2026-11-20']))->isRetired());
        $this->assertTrue((new Vehicle(['status' => 'active', 'termination_date' => '2026-11-13']))->isRetired()); // aunque falte guardar el estado
        $this->assertTrue((new Vehicle(['status' => 'active', 'termination_date' => '2026-11-12']))->isRetired());
        $this->assertTrue((new Vehicle(['status' => 'inactive']))->isRetired());
    }

    public function test_the_warning_lists_the_draws_already_made_after_the_last_day(): void
    {
        $this->assertNull(DrawService::retiredInDrawsWarning([]));

        $this->assertSame(
            'Ya está en el sorteo del Sáb 14/11 (nº 12). Si no va a trabajar, el director tiene que anularlo y volver a sortear.',
            DrawService::retiredInDrawsWarning([['date' => '2026-11-14', 'number' => 12]]),
        );
        $this->assertSame(
            'Ya está en los sorteos del Sáb 14/11 (nº 12) y del Lun 16/11 (nº 3). Si no va a trabajar, el director tiene que anularlos (empezando por el último) y volver a sortear.',
            DrawService::retiredInDrawsWarning([['date' => '2026-11-14', 'number' => 12], ['date' => '2026-11-16', 'number' => 3]]),
        );
    }

    public function test_a_retired_vehicle_counts_as_retired_from_its_termination_date_on(): void
    {
        Carbon::setTestNow('2026-11-21 10:00');
        $retired = new Vehicle(['status' => 'inactive', 'termination_date' => '2026-11-21']);

        $this->assertFalse($retired->wasRetiredBy('2026-11-20')); // ese día todavía trabajaba
        $this->assertTrue($retired->wasRetiredBy('2026-11-21'));  // tenía número de un sorteo hecho antes de la baja
        $this->assertTrue($retired->wasRetiredBy('2026-11-23'));
    }

    public function test_a_vehicle_that_still_works_does_not_count_as_retired(): void
    {
        Carbon::setTestNow('2026-11-21 10:00');

        $this->assertFalse((new Vehicle(['status' => 'active']))->wasRetiredBy('2026-11-21'));
        $this->assertFalse((new Vehicle(['status' => 'active', 'termination_date' => '2026-12-31']))->wasRetiredBy('2026-12-31')); // baja programada: sigue activa
        $this->assertFalse((new Vehicle(['status' => 'inactive']))->wasRetiredBy('2026-11-21')); // sin fecha de baja no se sabe desde cuándo
    }

    public function test_the_exit_order_marks_the_plates_retired_for_that_day(): void
    {
        // NTB044 tenía el 11 del sábado 21/11 (sorteado el viernes) y la dieron de baja ese sábado
        Carbon::setTestNow('2026-11-21 10:00');
        $entry = fn (int $number, string $plate, Vehicle $vehicle) => (new DrawEntry(['number' => $number, 'plate' => $plate, 'driver_name' => 'Perez Lopez Juan']))
            ->setRelation('vehicle', $vehicle);
        $entries = [
            $entry(11, 'NTB044', new Vehicle(['status' => 'inactive', 'termination_date' => '2026-11-21'])),
            $entry(10, 'ABC123', new Vehicle(['status' => 'active'])),
        ];

        $items = DrawService::orderItems($entries, '2026-11-21');

        $this->assertSame([[10, 'ABC123', false], [11, 'NTB044', true]], array_map(fn (array $i) => [$i['number'], $i['plate'], $i['retired']], $items));
    }

    public function test_the_exit_order_marks_nothing_without_the_draw_date(): void
    {
        Carbon::setTestNow('2026-11-21 10:00');
        $retired = (new DrawEntry(['number' => 11, 'plate' => 'NTB044', 'driver_name' => null]))
            ->setRelation('vehicle', new Vehicle(['status' => 'inactive', 'termination_date' => '2026-11-21']));

        // La simulación y las filas sueltas no llevan fecha ni vehículo
        $this->assertFalse(DrawService::orderItems([$retired])[0]['retired']);
        $this->assertFalse(DrawService::orderItems([['number' => 1, 'plate' => 'ABC123', 'driver_name' => 'Perez Lopez Juan']], '2026-11-21')[0]['retired']);
    }
}
