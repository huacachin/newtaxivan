<?php

namespace Tests\Unit;

use App\Livewire\Draws\Index;
use App\Services\DrawService;
use Tests\TestCase;

/**
 * Casillas de participación cerradas (DRAWS_LOCK_CHECKS): de lunes a sábado
 * entran todas las habilitadas y lo desmarcado no cuenta; el domingo se sigue
 * eligiendo. Caso: AVS727 quedó sin número el 17/12 por una casilla desmarcada.
 */
class DrawChecksLockTest extends TestCase
{
    private const THURSDAY = '2026-12-17';

    private const SATURDAY = '2026-12-19';

    private const SUNDAY = '2026-12-20';

    /** Habilitadas ese día; la del medio es la que llega desmarcada. */
    private const ELIGIBLE = [10, 189, 211];

    public function test_checks_stay_open_unless_the_setting_locks_them(): void
    {
        foreach ([false, null, '', 'false', 'off', '0', 'cualquier cosa'] as $value) {
            config(['draws.lock_checks' => $value]);
            $this->assertFalse(DrawService::checksLocked(self::THURSDAY), 'Abiertas con '.var_export($value, true));
        }

        foreach ([true, 'true', 'on', '1'] as $value) {
            config(['draws.lock_checks' => $value]);
            $this->assertTrue(DrawService::checksLocked(self::THURSDAY), 'Cerradas con '.var_export($value, true));
        }
    }

    public function test_the_lock_covers_monday_to_saturday_but_never_the_sunday(): void
    {
        config(['draws.lock_checks' => true]);

        $this->assertTrue(DrawService::checksLocked(self::SATURDAY));
        $this->assertFalse(DrawService::checksLocked(self::SUNDAY));
    }

    public function test_with_open_checks_only_the_marked_eligible_plates_participate(): void
    {
        config(['draws.lock_checks' => false]);

        // 999 está marcada pero no entra ese día (bloqueada o de baja)
        $this->assertSame([10, 211], DrawService::participantIds(self::THURSDAY, self::ELIGIBLE, ['10', '211', '999']));
    }

    public function test_with_locked_checks_every_eligible_plate_participates_even_if_unmarked(): void
    {
        config(['draws.lock_checks' => true]);

        $this->assertSame(self::ELIGIBLE, DrawService::participantIds(self::THURSDAY, self::ELIGIBLE, ['10', '211']));
        $this->assertSame(self::ELIGIBLE, DrawService::participantIds(self::THURSDAY, self::ELIGIBLE, []));
        // Las que no entran ese día siguen fuera aunque lleguen marcadas
        $this->assertSame(self::ELIGIBLE, DrawService::participantIds(self::THURSDAY, self::ELIGIBLE, ['999']));
    }

    public function test_locked_checks_leave_the_sunday_to_the_chosen_plates(): void
    {
        config(['draws.lock_checks' => true]);

        $this->assertSame([189], DrawService::participantIds(self::SUNDAY, self::ELIGIBLE, ['189']));
    }

    public function test_the_screen_marks_everyone_again_while_the_checks_are_locked(): void
    {
        config(['draws.lock_checks' => true]);
        $screen = $this->screenWith([self::THURSDAY => ['10', '211'], self::SUNDAY => ['189']]);

        $screen->sync([self::THURSDAY, self::SUNDAY], [self::THURSDAY => self::ELIGIBLE, self::SUNDAY => self::ELIGIBLE]);

        $this->assertSame(['10', '189', '211'], $screen->included[self::THURSDAY]);
        $this->assertSame(['189'], $screen->included[self::SUNDAY], 'El domingo conserva solo las elegidas.');
    }

    public function test_the_screen_respects_what_was_unmarked_while_the_checks_are_open(): void
    {
        config(['draws.lock_checks' => false]);
        $screen = $this->screenWith([self::THURSDAY => ['10', '211']]);

        $screen->sync([self::THURSDAY, self::SATURDAY], [self::THURSDAY => self::ELIGIBLE, self::SATURDAY => self::ELIGIBLE]);

        $this->assertSame(['10', '211'], $screen->included[self::THURSDAY]);
        $this->assertSame(['10', '189', '211'], $screen->included[self::SATURDAY], 'Un día nuevo empieza con todas marcadas.');
    }

    /**
     * La pantalla de Sorteos con lo que llegó marcado del navegador; sync() es su syncIncluded.
     *
     * @param  array<string, array<int, string>>  $included  fecha => vehicle_ids marcados
     */
    private function screenWith(array $included): Index
    {
        $screen = new class extends Index
        {
            /**
             * @param  array<int, string>  $drawable
             * @param  array<string, array<int, int>>  $eligible
             */
            public function sync(array $drawable, array $eligible): void
            {
                $this->syncIncluded($drawable, $eligible);
            }
        };
        $screen->included = $included;

        return $screen;
    }
}
