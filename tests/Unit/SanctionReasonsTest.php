<?php

namespace Tests\Unit;

use App\Services\SanctionReasons;
use Tests\TestCase;

/**
 * Motivos de sanción según las sucursales de quien sanciona (sin tocar la
 * base: solo qué listas salen para unos nombres de sucursal).
 */
class SanctionReasonsTest extends TestCase
{
    public function test_a_stop_shows_its_own_reasons(): void
    {
        $groups = SanctionReasons::groups(['Huaycan']);

        $this->assertCount(1, $groups);
        $this->assertSame('Huaycan', $groups[0]['stop']);
        $this->assertCount(8, $groups[0]['reasons']);
        $this->assertSame('Vehículo sucio', $groups[0]['reasons'][0]);
        $this->assertSame('Incumplimiento de recorrido 5:30-7:00', $groups[0]['reasons'][7]);
    }

    public function test_several_stops_show_their_lists_in_the_given_order(): void
    {
        $groups = SanctionReasons::groups(['La victoria', 'Huaycan']);

        $this->assertSame(['La victoria', 'Huaycan'], array_column($groups, 'stop'));
        $this->assertSame(['No salir en 30 min 1,2 y 3. 5-6 Psj.', 'No quiere salir cuando no hay veh.'], $groups[0]['reasons']);
    }

    public function test_a_stop_without_defined_reasons_shows_no_list(): void
    {
        // H.Gamarra se quedó sin lista: sus motivos pasaron a La victoria
        $this->assertSame([], SanctionReasons::groups(['H.Gamarra', 'Sta Anita']));
        $this->assertSame(['Huaycan'], array_column(SanctionReasons::groups(['H.Gamarra', 'Huaycan']), 'stop'));
    }

    public function test_the_stop_name_is_matched_ignoring_case_and_spaces(): void
    {
        $this->assertSame(['HUAYCAN'], array_column(SanctionReasons::groups([' HUAYCAN ']), 'stop'));
        $this->assertSame(['LA VICTORIA'], array_column(SanctionReasons::groups(['LA VICTORIA']), 'stop'));
    }

    public function test_a_stop_is_not_listed_twice(): void
    {
        $this->assertCount(1, SanctionReasons::groups(['Huaycan', 'huaycan']));
    }

    public function test_without_stops_there_are_no_lists(): void
    {
        $this->assertSame([], SanctionReasons::groups([]));
    }
}
