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

    public function test_the_plate_and_amount_columns_give_the_amount_of_each_plate(): void
    {
        $text = "D0B155\t45\r\nARD760\t330\r\nBJY422 (BAJA 27/11)\t75";

        $this->assertSame(['D0B155' => 45.0, 'ARD760' => 330.0, 'BJY422' => 75.0], PastedPlates::amounts($text));
        $this->assertSame(['D0B155', 'ARD760', 'BJY422'], PastedPlates::parse($text));
    }

    public function test_an_amount_can_come_with_soles_sign_spaces_or_decimal_comma(): void
    {
        $this->assertSame(['C7Y732' => 45.5, 'CBD535' => 30.0, 'C8T106' => 12.5],
            PastedPlates::amounts("C7Y732    S/ 45.50\nCBD535 S/.30\nc8t-106 12,5"));
    }

    public function test_a_line_without_one_clear_amount_has_none(): void
    {
        // Sin monto, monto 0 y una fila entera (varios números después de la placa)
        $this->assertSame([], PastedPlates::amounts("D0B155\nC7Y732\t0\n2\tCBD535\tGN\t2,3,4\t11\tS/ 165.00"));
    }

    public function test_a_repeated_plate_keeps_its_first_amount(): void
    {
        $this->assertSame(['D0B155' => 45.0], PastedPlates::amounts("D0B155\t45\nD0B155\t90"));
    }

    public function test_cleaning_keeps_each_plate_with_its_amount_and_drops_the_notes(): void
    {
        $this->assertSame("D0B155  45.00\nALN935\nBJY422  75.00",
            PastedPlates::clean("D0B155\t45\r\nALN935\r\nBJY422 (BAJA 27/11)\t75"));
    }

    public function test_the_header_days_and_amounts_are_not_plates(): void
    {
        // Encabezado y una fila entera copiada: solo la placa tiene letras y números
        $this->assertSame(['D0B155'], PastedPlates::parse("Placa\n2\tD0B155\tGN\t2,3,4\t11\tS/  165.00"));
        $this->assertSame([], PastedPlates::parse("\r\n  \r\n"));
    }
}
