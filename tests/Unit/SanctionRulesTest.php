<?php

namespace Tests\Unit;

use App\Services\SanctionRules;
use Tests\TestCase;

/**
 * Reglas de las amonestaciones de Sorteos (sin tocar la base): días de la
 * suspensión según si se repite el motivo, y el semáforo (verde sin
 * amonestaciones, ámbar lejos de la suspensión, rojo a una o suspendida).
 */
class SanctionRulesTest extends TestCase
{
    private const RULES = ['strikes' => 2, 'days_distinct' => 1, 'days_repeated' => 2];

    /**
     * @param  list<string>  $reasons
     * @return array{light: string, pending: int, suspended: bool, reasons: list<string>}
     */
    private function lightWith(array $reasons, bool $suspended = false, int $strikes = 2): array
    {
        return [
            'light' => SanctionRules::light(count($reasons), $strikes, $suspended),
            'pending' => count($reasons),
            'suspended' => $suspended,
            'reasons' => $reasons,
        ];
    }

    public function test_two_warnings_for_different_reasons_suspend_one_day(): void
    {
        $this->assertSame(1, SanctionRules::suspensionDaysFor(['Cond. mal uniformado', 'Preferencia impuntual'], self::RULES));
    }

    public function test_two_warnings_for_the_same_reason_suspend_two_days(): void
    {
        $this->assertSame(2, SanctionRules::suspensionDaysFor(['Cond. mal uniformado', 'Cond. mal uniformado'], self::RULES));
    }

    public function test_the_same_reason_ignores_case_and_extra_spaces(): void
    {
        $this->assertSame(2, SanctionRules::suspensionDaysFor(['Cond. mal uniformado', '  cond.  MAL uniformado '], self::RULES));
        // Escrito con otras palabras ya es otro motivo
        $this->assertSame(1, SanctionRules::suspensionDaysFor(['Llegó tarde', 'Llegó muy tarde'], self::RULES));
    }

    public function test_with_three_warnings_one_repeated_reason_is_enough(): void
    {
        $rules = ['strikes' => 3, 'days_distinct' => 1, 'days_repeated' => 4];

        $this->assertSame(4, SanctionRules::suspensionDaysFor(['A', 'B', 'A'], $rules));
        $this->assertSame(1, SanctionRules::suspensionDaysFor(['A', 'B', 'C'], $rules));
    }

    public function test_the_rule_sentence_names_both_cases_or_one_when_they_match(): void
    {
        $this->assertSame('con 2 amonestaciones la placa se suspende 1 día de sorteo si los motivos son distintos, o 2 días si se repite un motivo',
            SanctionRules::ruleSentence(self::RULES));
        $this->assertSame('con 3 amonestaciones la placa se suspende 2 días de sorteo',
            SanctionRules::ruleSentence(['strikes' => 3, 'days_distinct' => 2, 'days_repeated' => 2]));
    }

    public function test_one_warning_away_it_says_what_the_next_reason_would_cost(): void
    {
        $this->assertSame('1 de 2 amonestaciones: con 1 más se suspende 2 días de sorteo si es otra vez por «Cond. mal uniformado», 1 día si es por otro motivo',
            SanctionRules::describe($this->lightWith(['Cond. mal uniformado']), self::RULES));
    }

    public function test_far_from_the_suspension_it_gives_both_outcomes(): void
    {
        $rules = ['strikes' => 4, 'days_distinct' => 1, 'days_repeated' => 2];

        $this->assertSame('1 de 4 amonestaciones: con 3 más se suspende 1 día de sorteo, o 2 días si se repite un motivo',
            SanctionRules::describe($this->lightWith(['A'], strikes: 4), $rules));
        // Ya repite un motivo: será la suspensión larga
        $this->assertSame('2 de 4 amonestaciones: con 2 más se suspende 2 días de sorteo (ya se repite un motivo)',
            SanctionRules::describe($this->lightWith(['A', 'a'], strikes: 4), $rules));
    }

    public function test_a_plate_without_warnings_is_green(): void
    {
        $this->assertSame(SanctionRules::GREEN, SanctionRules::light(0, 2, false));
        $this->assertSame(SanctionRules::GREEN, SanctionRules::light(0, 5, false));
        $this->assertSame('Sin amonestaciones acumuladas', SanctionRules::describe($this->lightWith([]), self::RULES));
    }

    public function test_with_the_default_rule_one_warning_is_already_red(): void
    {
        // 2 suspenden: con 1 acumulada, la próxima la suspende
        $this->assertSame(SanctionRules::RED, SanctionRules::light(1, 2, false));
    }

    public function test_a_plate_far_from_the_suspension_is_amber_and_turns_red_one_before(): void
    {
        $this->assertSame(SanctionRules::AMBER, SanctionRules::light(1, 4, false));
        $this->assertSame(SanctionRules::AMBER, SanctionRules::light(2, 4, false));
        $this->assertSame(SanctionRules::RED, SanctionRules::light(3, 4, false));
    }

    public function test_a_suspended_plate_is_red_even_with_its_count_back_to_zero(): void
    {
        $this->assertSame(SanctionRules::RED, SanctionRules::light(0, 3, true));
        $this->assertSame('Suspendida: está cumpliendo una suspensión', SanctionRules::describe($this->lightWith([], suspended: true), self::RULES));
    }

    public function test_more_pending_than_the_rule_after_lowering_it_is_still_red(): void
    {
        // Tenía 3 de 5 y bajaron la regla a 2: la próxima la suspende
        $this->assertSame(SanctionRules::RED, SanctionRules::light(3, 2, false));
    }

    public function test_a_plate_not_in_the_lights_is_green(): void
    {
        $lights = [7 => $this->lightWith(['A'])];

        $this->assertSame($lights[7], SanctionRules::lightOf($lights, 7));
        $this->assertSame(['light' => SanctionRules::GREEN, 'pending' => 0, 'suspended' => false, 'reasons' => []], SanctionRules::lightOf($lights, 8));
    }

    public function test_the_label_counts_the_warnings_or_says_it_is_suspended(): void
    {
        $this->assertSame('2/3', SanctionRules::shortLabel($this->lightWith(['A', 'B'], strikes: 3), 3));
        $this->assertSame('susp.', SanctionRules::shortLabel($this->lightWith([], suspended: true), 3));
        $this->assertSame('', SanctionRules::shortLabel($this->lightWith([]), 3));
    }
}
