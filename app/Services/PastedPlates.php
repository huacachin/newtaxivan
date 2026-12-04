<?php

namespace App\Services;

/**
 * Lista de placas pegada desde Excel (p. ej. la columna "Placa" de una hoja):
 * una por línea o separadas por comas, tabulaciones o espacios. Lo que va
 * entre paréntesis se ignora ("BJY422 (BAJA 27/11)" → BJY422), igual que lo
 * que no parece placa (el encabezado "Placa", días, montos): una placa tiene
 * letras y números.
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
        $withoutNotes = preg_replace('/\([^)]*\)?/u', ' ', $text) ?? '';
        $plates = [];
        foreach (preg_split('/[\s,;]+/u', $withoutNotes, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $plate = self::key($token);
            if (preg_match('/[A-Z]/', $plate) && preg_match('/\d/', $plate)) {
                $plates[$plate] = true;
            }
        }

        return array_keys($plates);
    }

    /** La placa como se compara: mayúsculas, sin guiones ni espacios ("d0b-155" = "D0B155"). */
    public static function key(string $plate): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($plate)) ?? '';
    }
}
