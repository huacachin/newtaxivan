<?php

namespace Tests\Unit;

use App\Console\Commands\GenerateDebtsDays;
use App\Models\Vehicle;
use Tests\TestCase;

/**
 * Placas de baja en los reportes: la etiqueta "BAJA dd/mm" y hasta qué día del
 * mes generan deuda (sin tocar la base: solo etiquetas y fechas).
 */
class RetiredVehicleReportsTest extends TestCase
{
    public function test_an_active_plate_has_no_label_even_with_a_scheduled_retirement(): void
    {
        $this->assertNull(Vehicle::retiredLabel('active', null));
        $this->assertNull(Vehicle::retiredLabel('active', '2026-12-31'));
    }

    public function test_a_retired_plate_is_labelled_with_the_day_it_left(): void
    {
        $this->assertSame('BAJA 27/11', Vehicle::retiredLabel('inactive', '2026-11-27'));
        $this->assertSame('BAJA 05/01', Vehicle::retiredLabel('inactive', '2026-01-05 00:00:00'));
    }

    public function test_a_retired_plate_without_date_is_labelled_without_day(): void
    {
        $this->assertSame('BAJA', Vehicle::retiredLabel('inactive', null));
    }

    public function test_a_plate_that_is_not_retired_owes_until_the_last_day_of_the_month(): void
    {
        $this->assertSame(30, GenerateDebtsDays::lastDebtDay(null, 2026, 11, 30));
    }

    public function test_a_plate_retired_in_the_month_owes_until_the_day_before(): void
    {
        $this->assertSame(26, GenerateDebtsDays::lastDebtDay('2026-11-27', 2026, 11, 30));
    }

    public function test_a_plate_retired_on_the_first_day_owes_nothing_that_month(): void
    {
        $this->assertSame(0, GenerateDebtsDays::lastDebtDay('2026-11-01', 2026, 11, 30));
    }

    public function test_a_plate_retired_in_a_later_month_owes_the_whole_month(): void
    {
        $this->assertSame(30, GenerateDebtsDays::lastDebtDay('2026-12-31', 2026, 11, 30));
        $this->assertSame(30, GenerateDebtsDays::lastDebtDay('2027-11-15', 2026, 11, 30));
    }
}
