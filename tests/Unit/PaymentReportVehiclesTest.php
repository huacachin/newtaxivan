<?php

namespace Tests\Unit;

use App\Services\PaymentReportVehicles;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Reportes de Pagos: la placa de baja sale con su etiqueta y debe solo los
 * días anteriores a su baja (sin tocar la base: solo etiquetas y fechas).
 */
class PaymentReportVehiclesTest extends TestCase
{
    private function vehicle(string $status, ?string $terminationDate): object
    {
        return (object) ['status' => $status, 'termination_date' => $terminationDate];
    }

    public function test_an_active_vehicle_has_no_label_and_owes_the_whole_month(): void
    {
        $this->assertNull(PaymentReportVehicles::retiredLabel($this->vehicle('active', null)));
        $this->assertNull(PaymentReportVehicles::owesUntil($this->vehicle('active', null)));
    }

    public function test_an_active_vehicle_with_a_scheduled_retirement_is_not_labelled_yet(): void
    {
        $scheduled = $this->vehicle('active', '2026-12-31');

        $this->assertNull(PaymentReportVehicles::retiredLabel($scheduled));
        $this->assertNull(PaymentReportVehicles::owesUntil($scheduled));
    }

    public function test_a_retired_vehicle_is_labelled_with_its_retirement_day(): void
    {
        $retired = $this->vehicle('inactive', '2026-11-27 00:00:00');

        $this->assertSame('BAJA 27/11', PaymentReportVehicles::retiredLabel($retired));
        $this->assertSame('2026-11-27', PaymentReportVehicles::owesUntil($retired));
    }

    public function test_a_retired_vehicle_without_date_is_labelled_without_day(): void
    {
        $retired = $this->vehicle('inactive', null);

        $this->assertSame('BAJA', PaymentReportVehicles::retiredLabel($retired));
        $this->assertNull(PaymentReportVehicles::owesUntil($retired));
    }

    public function test_the_laborable_days_of_a_month_skip_sundays(): void
    {
        // Noviembre de 2026: 30 días, 5 domingos
        $this->assertSame(25, PaymentReportVehicles::laborableDays(CarbonImmutable::create(2026, 11, 1)));
    }

    public function test_a_retired_vehicle_counts_only_the_days_before_its_retirement(): void
    {
        $november = CarbonImmutable::create(2026, 11, 1);

        // Baja el viernes 27: cuentan del 2 al 26, sin los domingos 1, 8, 15 y 22
        $this->assertSame(22, PaymentReportVehicles::laborableDays($november, '2026-11-27'));
        // Baja el día 1: no trabajó ningún día del mes
        $this->assertSame(0, PaymentReportVehicles::laborableDays($november, '2026-11-01'));
        // Baja en un mes anterior
        $this->assertSame(0, PaymentReportVehicles::laborableDays($november, '2026-10-15'));
        // Baja después del mes: cuenta el mes completo
        $this->assertSame(25, PaymentReportVehicles::laborableDays($november, '2026-12-31'));
    }

    public function test_a_vehicle_that_entered_during_the_month_owes_from_its_entry(): void
    {
        $november = CarbonImmutable::create(2026, 11, 1);

        // Como DCK353: ingresó el martes 24/11
        $this->assertSame('2026-11-24', PaymentReportVehicles::owesFrom((object) ['entry_date' => '2026-11-24 00:00:00'], $november));
        // Ya estaba desde antes, desde el día 1 o sin fecha: debe todo el mes
        $this->assertNull(PaymentReportVehicles::owesFrom((object) ['entry_date' => '2025-03-10'], $november));
        $this->assertNull(PaymentReportVehicles::owesFrom((object) ['entry_date' => '2026-11-01'], $november));
        $this->assertNull(PaymentReportVehicles::owesFrom((object) ['entry_date' => null], $november));
    }

    public function test_a_vehicle_that_entered_during_the_month_counts_only_the_days_since_its_entry(): void
    {
        $november = CarbonImmutable::create(2026, 11, 1);

        // Ingreso el 24: del 24 al 30 sin el domingo 29
        $this->assertSame(6, PaymentReportVehicles::laborableDays($november, null, '2026-11-24'));
        // Ingreso el 24 y baja el 28: 24, 25, 26 y 27
        $this->assertSame(4, PaymentReportVehicles::laborableDays($november, '2026-11-28', '2026-11-24'));
        // Ingresó en un mes posterior: ningún día de este mes
        $this->assertSame(0, PaymentReportVehicles::laborableDays(CarbonImmutable::create(2026, 10, 1), null, '2026-11-24'));
    }
}
