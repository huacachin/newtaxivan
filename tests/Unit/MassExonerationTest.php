<?php

namespace Tests\Unit;

use App\Services\MassExoneration;
use Tests\TestCase;

/**
 * Exoneración masiva de la deuda mensual: qué monto se propone a cada placa y
 * qué impide guardar la tanda (sin tocar la base: solo las cuentas).
 */
class MassExonerationTest extends TestCase
{
    public function test_the_cost_of_a_day_is_the_debt_divided_by_its_days(): void
    {
        $this->assertSame(15.0, MassExoneration::unitCost(180.0, 12));
        $this->assertSame(0.0, MassExoneration::unitCost(180.0, 0));
    }

    public function test_exonerating_the_balance_proposes_the_whole_pending_amount(): void
    {
        $this->assertSame(195.0, MassExoneration::proposed(MassExoneration::MODE_PENDING, 195.0, 15.0, null, null));
    }

    public function test_a_fixed_amount_is_the_same_for_every_plate_but_never_more_than_its_pending(): void
    {
        $this->assertSame(15.0, MassExoneration::proposed(MassExoneration::MODE_FIXED, 195.0, 15.0, 15.0, null));
        $this->assertSame(10.0, MassExoneration::proposed(MassExoneration::MODE_FIXED, 10.0, 15.0, 15.0, null));
    }

    public function test_exonerating_days_uses_the_daily_cost_of_each_plate(): void
    {
        $this->assertSame(45.0, MassExoneration::proposed(MassExoneration::MODE_DAYS, 195.0, 15.0, null, 3));
        $this->assertSame(60.0, MassExoneration::proposed(MassExoneration::MODE_DAYS, 195.0, 20.0, null, 3));
        // No alcanza el pendiente para tantos días: se queda en el pendiente
        $this->assertSame(30.0, MassExoneration::proposed(MassExoneration::MODE_DAYS, 30.0, 15.0, null, 5));
    }

    public function test_a_proposal_is_never_negative(): void
    {
        $this->assertSame(0.0, MassExoneration::proposed(MassExoneration::MODE_FIXED, 195.0, 15.0, -20.0, null));
        $this->assertSame(0.0, MassExoneration::proposed(MassExoneration::MODE_DAYS, 195.0, 15.0, null, -2));
        $this->assertSame(0.0, MassExoneration::proposed(MassExoneration::MODE_FIXED, 195.0, 15.0, null, null));
    }

    public function test_amounts_within_the_pending_have_no_problems(): void
    {
        $this->assertSame([], MassExoneration::problems([
            ['plate' => 'BJY422', 'pending' => 75.0, 'amount' => 75.0],
            ['plate' => 'DCK353', 'pending' => 30.0, 'amount' => 15.0],
        ]));
    }

    public function test_an_empty_or_excessive_amount_stops_the_batch_naming_the_plate(): void
    {
        $problems = MassExoneration::problems([
            ['plate' => 'BJY422', 'pending' => 75.0, 'amount' => 0.0],
            ['plate' => 'DCK353', 'pending' => 30.0, 'amount' => 30.01],
            ['plate' => 'AUV667', 'pending' => 45.0, 'amount' => 45.0],
        ]);

        $this->assertSame([
            'BJY422: escribe un monto mayor a 0 o quítala de la lista.',
            'DCK353: no se puede exonerar más que su pendiente (S/ 30.00).',
        ], $problems);
    }

    public function test_the_reason_is_added_to_the_summary_of_the_debt(): void
    {
        $this->assertSame('Feriado', MassExoneration::appendReason(null, 'Feriado'));
        $this->assertSame('Feriado', MassExoneration::appendReason('  ', 'Feriado'));
        $this->assertSame('No trabajó - Feriado', MassExoneration::appendReason('No trabajó', 'Feriado'));
        $this->assertSame(255, mb_strlen(MassExoneration::appendReason(str_repeat('a', 250), 'Feriado')));
    }

    public function test_undoing_removes_only_the_reason_the_batch_added(): void
    {
        $this->assertNull(MassExoneration::removeReason('Feriado', 'Feriado'));
        $this->assertSame('No trabajó', MassExoneration::removeReason('No trabajó - Feriado', 'Feriado'));
        // Después se exoneró otra cosa: el resumen ya no termina en ese motivo y no se toca
        $this->assertSame('Feriado - Otro', MassExoneration::removeReason('Feriado - Otro', 'Feriado'));
        $this->assertNull(MassExoneration::removeReason(null, 'Feriado'));
    }
}
