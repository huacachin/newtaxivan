<?php

namespace Tests\Unit;

use App\Services\PastedPlates;
use Tests\TestCase;

/**
 * Placas pegadas desde Excel en Deuda mensual (sin tocar la base): qué placas
 * salen del texto que se pega.
 */
class PastedPlatesTest extends TestCase
{
    public function test_a_column_copied_from_excel_gives_one_plate_per_line(): void
    {
        $this->assertSame(['D0B155', 'C7Y732', 'BJY422'], PastedPlates::parse("D0B155\r\nC7Y732\r\nBJY422"));
    }

    public function test_what_goes_in_parentheses_is_ignored(): void
    {
        $this->assertSame(['ALN935', 'BJY422'], PastedPlates::parse("ALN935\r\nBJY422 (BAJA 27/11)"));
        // Paréntesis sin cerrar al final de lo copiado
        $this->assertSame(['BJY422'], PastedPlates::parse('BJY422 (BAJA 27/1'));
    }

    public function test_plates_are_compared_in_capitals_without_hyphens_or_spaces(): void
    {
        $this->assertSame(['D0B155', 'C7Y732'], PastedPlates::parse("d0b-155\n  c7y732  "));
        $this->assertSame('D0B155', PastedPlates::key('d0b-155'));
    }

    public function test_a_repeated_plate_counts_once(): void
    {
        $this->assertSame(['D0B155', 'C7Y732'], PastedPlates::parse("D0B155\nC7Y732\nd0b155"));
    }

    public function test_commas_tabs_and_spaces_also_separate_plates(): void
    {
        $this->assertSame(['D0B155', 'C7Y732', 'CBD535', 'C8T106'], PastedPlates::parse("D0B155, C7Y732;CBD535\tC8T106"));
    }

    public function test_the_header_days_and_amounts_are_not_plates(): void
    {
        // Encabezado y una fila entera copiada: solo la placa tiene letras y números
        $this->assertSame(['D0B155'], PastedPlates::parse("Placa\n2\tD0B155\tGN\t2,3,4\t11\tS/  165.00"));
        $this->assertSame([], PastedPlates::parse("\r\n  \r\n"));
    }
}
