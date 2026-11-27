<?php

namespace Tests\Unit;

use App\Services\DepartureRepeat;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Agregar salida: la misma placa no sale del mismo paradero dos veces en menos
 * de una hora, aunque la ventana del usuario lleve rato sin actualizar (sin
 * tocar la base: solo la cuenta de la hora).
 */
class DepartureRepeatTest extends TestCase
{
    private function now(string $time): Carbon
    {
        return Carbon::parse($time, 'America/Lima');
    }

    public function test_a_departure_blocks_the_same_plate_and_stop_for_an_hour(): void
    {
        $until = DepartureRepeat::blockedUntil('2026-11-24', '17:01:56', '2026-11-24 17:02:29', $this->now('2026-11-24 17:58:36'));

        $this->assertSame('2026-11-24 18:02:29', $until?->toDateTimeString());
    }

    public function test_it_stops_blocking_once_the_hour_has_passed(): void
    {
        $now = $this->now('2026-11-24 18:02:29');

        $this->assertNull(DepartureRepeat::blockedUntil('2026-11-24', '17:01:56', '2026-11-24 17:02:29', $now));
        $this->assertNotNull(DepartureRepeat::blockedUntil('2026-11-24', '17:01:56', '2026-11-24 17:02:29', $now->copy()->subSecond()));
    }

    public function test_a_window_left_open_does_not_hide_a_recent_departure(): void
    {
        // El formulario se abrió a las 08:00 y se guardó a las 10:50: la hora quedó de las 08:00,
        // pero la salida se registró hace 10 minutos.
        $until = DepartureRepeat::blockedUntil('2026-11-24', '08:00:10', '2026-11-24 10:50:00', $this->now('2026-11-24 11:00:00'));

        $this->assertSame('2026-11-24 11:50:00', $until?->toDateTimeString());
    }

    public function test_a_departure_moved_to_a_later_hour_blocks_from_that_hour(): void
    {
        $until = DepartureRepeat::blockedUntil('2026-11-24', '10:40:00', '2026-11-24 10:05:00', $this->now('2026-11-24 11:00:00'));

        $this->assertSame('2026-11-24 11:40:00', $until?->toDateTimeString());
    }

    public function test_the_hour_is_counted_across_midnight(): void
    {
        $until = DepartureRepeat::blockedUntil('2026-11-24', '23:40:00', '2026-11-24 23:40:20', $this->now('2026-11-25 00:10:00'));

        $this->assertSame('2026-11-25 00:40:20', $until?->toDateTimeString());
    }

    public function test_departures_of_other_days_or_hours_do_not_block(): void
    {
        $now = $this->now('2026-11-24 11:00:00');

        $this->assertNull(DepartureRepeat::blockedUntil('2026-11-23', '10:30:00', '2026-11-23 10:30:15', $now)); // ayer a la misma hora
        $this->assertNull(DepartureRepeat::blockedUntil('2026-11-24', '09:30:00', '2026-11-24 09:30:15', $now)); // hace hora y media
        $this->assertNull(DepartureRepeat::blockedUntil('2026-11-24', '15:00:00', '2026-11-24 08:00:00', $now)); // corregida a la tarde
    }

    public function test_a_departure_without_save_time_counts_by_its_hour(): void
    {
        $now = $this->now('2026-11-24 11:00:00');

        $this->assertSame('2026-11-24 11:30:00', DepartureRepeat::blockedUntil('2026-11-24', '10:30:00', null, $now)?->toDateTimeString());
        $this->assertNull(DepartureRepeat::blockedUntil('2026-11-24', '09:30:00', null, $now));
    }

    public function test_the_message_names_the_departure_and_when_it_can_be_added_again(): void
    {
        $message = DepartureRepeat::message('DCK353', 'La victoria', '17:01', $this->now('2026-11-24 18:02:29'));

        $this->assertSame(
            'La placa DCK353 ya tiene una salida en La victoria a las 17:01. '
            .'No se puede repetir la misma placa en el mismo paradero antes de una hora: podrás agregarla desde las 18:03.',
            $message,
        );
    }

    public function test_the_message_does_not_round_an_exact_minute(): void
    {
        $this->assertStringEndsWith('desde las 18:02.', DepartureRepeat::message('DCK353', 'Huaycan', '17:02', $this->now('2026-11-24 18:02:00')));
    }
}
