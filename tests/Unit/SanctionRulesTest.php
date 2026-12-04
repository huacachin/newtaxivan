<?php

namespace Tests\Unit;

use App\Services\SanctionRules;
use Tests\TestCase;

/**
 * Semáforo de sanciones de Sorteos: verde sin sanciones, ámbar con sanciones
 * pero lejos de la suspensión, rojo a una de la suspensión o suspendida (sin
 * tocar la base).
 */
class SanctionRulesTest extends TestCase
{
    public function test_a_plate_without_sanctions_is_green(): void
    {
        $this->assertSame(SanctionRules::GREEN, SanctionRules::light(0, 2, false));
        $this->assertSame(SanctionRules::GREEN, SanctionRules::light(0, 5, false));
    }

    public function test_with_the_default_rule_one_sanction_is_already_red(): void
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
    }

    public function test_more_pending_than_the_rule_after_lowering_it_is_still_red(): void
    {
        // Tenía 3 de 5 y bajaron la regla a 2: la próxima la suspende
        $this->assertSame(SanctionRules::RED, SanctionRules::light(3, 2, false));
    }

    public function test_a_plate_not_in_the_lights_is_green(): void
    {
        $lights = [7 => ['light' => SanctionRules::RED, 'pending' => 1, 'suspended' => false]];

        $this->assertSame($lights[7], SanctionRules::lightOf($lights, 7));
        $this->assertSame(['light' => SanctionRules::GREEN, 'pending' => 0, 'suspended' => false], SanctionRules::lightOf($lights, 8));
    }

    public function test_the_label_counts_the_sanctions_or_says_it_is_suspended(): void
    {
        $this->assertSame('2/3', SanctionRules::shortLabel(['light' => SanctionRules::RED, 'pending' => 2, 'suspended' => false], 3));
        $this->assertSame('susp.', SanctionRules::shortLabel(['light' => SanctionRules::RED, 'pending' => 0, 'suspended' => true], 3));
        $this->assertSame('', SanctionRules::shortLabel(['light' => SanctionRules::GREEN, 'pending' => 0, 'suspended' => false], 3));
    }

    public function test_the_description_says_how_many_are_missing(): void
    {
        $rules = ['strikes' => 3, 'days' => 1];

        $this->assertSame('1 de 3 amonestaciones: con 2 más se suspende 1 día de sorteo',
            SanctionRules::describe(['light' => SanctionRules::AMBER, 'pending' => 1, 'suspended' => false], $rules));
        $this->assertSame('Suspendida por amonestaciones',
            SanctionRules::describe(['light' => SanctionRules::RED, 'pending' => 0, 'suspended' => true], $rules));
        $this->assertSame('Sin amonestaciones acumuladas',
            SanctionRules::describe(['light' => SanctionRules::GREEN, 'pending' => 0, 'suspended' => false], $rules));
    }
}
