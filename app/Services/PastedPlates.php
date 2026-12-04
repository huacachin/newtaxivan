<?php

namespace App\Services;

/**
 * Lista de placas pegada desde Excel (p. ej. la columna "Placa" de una hoja):
 * una por línea o separadas por comas, tabulaciones o espacios. Lo que va
 * entre paréntesis se ignora ("BJY422 (BAJA 27/11)" → BJY422), igual que lo
 * que no parece placa (el encabezado "Placa", días, montos): una placa tiene
 * letras y números. Si cada línea trae además un monto (columnas Placa y
 * Monto), amounts() lo da por placa para llenar la exoneración masiva.
 */
class PastedPlates
{
    /** Tope del texto pegado (unas 2000 placas). */
    public const TEXT_MAX = 20000;

    /**
     * Las placas del texto, sin repetir y en el orden en que vienen.
     *
     * @return list<string>
     */
    public static function parse(string $text): array
    {
        $plates = [];
        foreach (preg_split('/[\s,;]+/u', self::withoutNotes($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $plate = self::key($token);
            if (self::looksLikePlate($plate)) {
                $plates[$plate] = true;
            }
        }

        return array_keys($plates);
    }

    /**
     * El monto de cada placa cuando la línea trae la placa y un monto (las
     * columnas Placa y Monto de Excel): "D0B155	45", "BJY422 (BAJA 27/11)	75",
     * "C7Y732 S/ 45.50" o "C7Y732 45,50". Si después de la placa hay más de
     * un número (una fila entera copiada) no se adivina: queda sin monto. Si
     * la placa se repite, vale el primer monto.
     *
     * @return array<string, float> placa => monto
     */
    public static function amounts(string $text): array
    {
        $amounts = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $plate = null;
            $numbers = [];
            foreach (preg_split('/[\s;]+/u', self::withoutNotes($line), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
                if ($plate === null) {
                    $plate = self::looksLikePlate(self::key($token)) ? self::key($token) : null;

                    continue;
                }
                $number = preg_replace('/^S\/\.?/i', '', $token) ?? '';
                if (preg_match('/^\d+([.,]\d{1,2})?$/', $number)) {
                    $numbers[] = (float) str_replace(',', '.', $number);
                }
            }

            if ($plate !== null && count($numbers) === 1 && $numbers[0] > 0 && ! isset($amounts[$plate])) {
                $amounts[$plate] = round($numbers[0], 2);
            }
        }

        return $amounts;
    }

    /**
     * El texto ordenado: cada placa en su línea, con su monto si lo trae, sin
     * lo que va entre paréntesis.
     */
    public static function clean(string $text): string
    {
        $amounts = self::amounts($text);

        return implode("\n", array_map(
            fn (string $plate) => isset($amounts[$plate]) ? $plate.'  '.number_format($amounts[$plate], 2, '.', '') : $plate,
            self::parse($text),
        ));
    }

    /** La placa como se compara: mayúsculas, sin guiones ni espacios ("d0b-155" = "D0B155"). */
    public static function key(string $plate): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($plate)) ?? '';
    }

    /** Una placa tiene letras y números (el encabezado "Placa", los días o los montos no). */
    private static function looksLikePlate(string $key): bool
    {
        return preg_match('/[A-Z]/', $key) === 1 && preg_match('/\d/', $key) === 1;
    }

    /** Sin lo que va entre paréntesis ("(BAJA 27/11)"), aunque no se cierre. */
    private static function withoutNotes(string $text): string
    {
        return preg_replace('/\([^)]*\)?/u', ' ', $text) ?? '';
    }
}
