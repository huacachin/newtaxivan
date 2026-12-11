<?php

namespace Tests\Unit;

use App\Models\DrawBlock;
use App\Models\DrawBlockException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Mockery;
use Tests\TestCase;

/**
 * Bloqueos de Sorteos: todo el mes, rango de fechas, días específicos o hasta
 * desbloquearlos, con días sueltos desbloqueados. Usa la app de Laravel por
 * los casts y las traducciones, sin tocar la base.
 */
class DrawBlockTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @param  array<int, string>  $unblockedDays
     */
    private function block(array $attributes, array $unblockedDays = []): DrawBlock
    {
        $block = new DrawBlock($attributes);
        $block->setRelation('exceptions', collect(array_map(fn (string $d) => new DrawBlockException(['date' => $d, 'reason' => 'x']), $unblockedDays)));

        return $block;
    }

    public function test_a_month_block_covers_the_whole_month_except_the_unblocked_days(): void
    {
        $month = $this->block(['kind' => DrawBlock::KIND_MONTH, 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30'], ['2026-11-07']);

        $this->assertTrue($month->appliesOn('2026-11-02'));
        $this->assertTrue($month->appliesOn('2026-11-30'));
        $this->assertFalse($month->appliesOn('2026-11-07'));   // sábado desbloqueado
        $this->assertTrue($month->coversDate('2026-11-07'));   // sigue en el periodo
        $this->assertFalse($month->appliesOn('2026-12-01'));
        $this->assertFalse($month->appliesOn('2026-10-31'));
        $this->assertSame('Todo noviembre 2026', $month->periodLabel());
    }

    public function test_a_range_block_covers_from_the_first_to_the_last_day(): void
    {
        $range = $this->block(['kind' => DrawBlock::KIND_RANGE, 'starts_on' => '2026-11-09', 'ends_on' => '2026-11-14']);

        $this->assertFalse($range->appliesOn('2026-11-07'));
        $this->assertTrue($range->appliesOn('2026-11-09'));
        $this->assertTrue($range->appliesOn('2026-11-14'));
        $this->assertFalse($range->appliesOn('2026-11-16'));
        $this->assertSame('Del 09/11 al 14/11/2026', $range->periodLabel());
    }

    public function test_a_suspension_also_blocks_the_sunday_in_between(): void
    {
        $suspension = $this->block(['kind' => DrawBlock::KIND_SUSPENSION, 'dates' => ['2026-11-07', '2026-11-09', '2026-11-10'],
            'starts_on' => '2026-11-07', 'ends_on' => '2026-11-10']);

        $this->assertTrue($suspension->appliesOn('2026-11-07'));
        $this->assertTrue($suspension->appliesOn('2026-11-08')); // domingo en medio: tampoco entra a ese sorteo
        $this->assertTrue($suspension->appliesOn('2026-11-10'));
        $this->assertSame('Sáb 07/11, Lun 09/11, Mar 10/11', $suspension->periodLabel());
        $this->assertSame('Suspensión', $suspension->kindName());
        $this->assertArrayNotHasKey(DrawBlock::KIND_SUSPENSION, DrawBlock::KIND_LABELS); // no se elige en el formulario
    }

    public function test_a_dates_block_only_covers_those_days(): void
    {
        $dates = $this->block(['kind' => DrawBlock::KIND_DATES, 'dates' => ['2026-11-04', '2026-11-07', '2026-11-12'],
            'starts_on' => '2026-11-04', 'ends_on' => '2026-11-12']);

        $this->assertTrue($dates->appliesOn('2026-11-04'));
        $this->assertTrue($dates->appliesOn('2026-11-07'));
        $this->assertFalse($dates->appliesOn('2026-11-05'));  // en medio, pero no marcado
        $this->assertFalse($dates->appliesOn('2026-11-11'));
        $this->assertSame('Mié 04/11, Sáb 07/11, Jue 12/11', $dates->periodLabel());
    }

    public function test_a_dates_block_leaves_the_sunday_free_unless_it_is_marked(): void
    {
        // CER399 "Trabaja de lunes a sábado": sábado y lunes bloqueados, el domingo del medio queda libre
        $weekdays = $this->block(['kind' => DrawBlock::KIND_DATES, 'starts_on' => '2026-12-02', 'ends_on' => '2026-12-14',
            'dates' => ['2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-07', '2026-12-10', '2026-12-11', '2026-12-12', '2026-12-14']]);

        $this->assertTrue($weekdays->appliesOn('2026-12-05'));  // sábado
        $this->assertFalse($weekdays->appliesOn('2026-12-06')); // domingo: no se marcó
        $this->assertTrue($weekdays->appliesOn('2026-12-07'));  // lunes
        $this->assertFalse($weekdays->appliesOn('2026-12-13'));
    }

    public function test_a_dates_block_covers_a_sunday_that_was_marked(): void
    {
        $withSunday = $this->block(['kind' => DrawBlock::KIND_DATES, 'dates' => ['2026-12-05', '2026-12-06', '2026-12-07'],
            'starts_on' => '2026-12-05', 'ends_on' => '2026-12-07']);
        $this->assertTrue($withSunday->appliesOn('2026-12-06'));
        $this->assertSame('Sáb 05/12, Dom 06/12, Lun 07/12', $withSunday->periodLabel());

        // Solo el domingo marcado: los demás días quedan libres
        $onlySunday = $this->block(['kind' => DrawBlock::KIND_DATES, 'dates' => ['2026-12-06'],
            'starts_on' => '2026-12-06', 'ends_on' => '2026-12-06']);
        $this->assertTrue($onlySunday->appliesOn('2026-12-06'));
        $this->assertFalse($onlySunday->appliesOn('2026-12-05'));

        // Marcado y luego desbloqueado ese día
        $unblocked = $this->block(['kind' => DrawBlock::KIND_DATES, 'dates' => ['2026-12-05', '2026-12-06', '2026-12-07'],
            'starts_on' => '2026-12-05', 'ends_on' => '2026-12-07'], ['2026-12-06']);
        $this->assertTrue($unblocked->coversDate('2026-12-06'));
        $this->assertFalse($unblocked->appliesOn('2026-12-06'));
    }

    public function test_a_suspension_does_not_cover_a_sunday_next_to_a_free_saturday_or_monday(): void
    {
        // Suspendida vie, sáb y mar (lunes feriado): el lunes no está, el domingo queda libre
        $suspension = $this->block(['kind' => DrawBlock::KIND_SUSPENSION, 'dates' => ['2026-12-04', '2026-12-05', '2026-12-08'],
            'starts_on' => '2026-12-04', 'ends_on' => '2026-12-08']);

        $this->assertFalse($suspension->appliesOn('2026-12-06'));
    }

    public function test_a_range_covers_every_sunday_of_its_period(): void
    {
        $range = $this->block(['kind' => DrawBlock::KIND_RANGE, 'starts_on' => '2026-11-09', 'ends_on' => '2026-11-28']);

        $this->assertTrue($range->appliesOn('2026-11-15'));
        $this->assertTrue($range->appliesOn('2026-11-22'));
        $this->assertFalse($range->appliesOn('2026-11-29'));
    }

    public function test_an_indefinite_block_applies_every_day_until_lifted(): void
    {
        Carbon::setTestNow('2027-03-01');
        $indefinite = $this->block(['kind' => DrawBlock::KIND_INDEFINITE, 'starts_on' => '2026-10-31', 'ends_on' => null], ['2026-11-07']);

        $this->assertTrue($indefinite->isIndefinite());
        $this->assertFalse($indefinite->appliesOn('2026-10-30'));
        $this->assertTrue($indefinite->appliesOn('2026-11-02'));
        $this->assertFalse($indefinite->appliesOn('2026-11-07'));
        $this->assertTrue($indefinite->appliesOn('2027-05-15'));
        $this->assertSame('Desde el 31/10/2026, hasta desbloquearla', $indefinite->periodLabel());
        $this->assertSame(DrawBlock::STATUS_ACTIVE, $indefinite->status());
    }

    public function test_the_grid_tooltip_shows_the_escaped_reason_without_the_period_days(): void
    {
        $dates = $this->block(['kind' => DrawBlock::KIND_DATES, 'dates' => ['2026-11-11', '2026-11-16'], 'starts_on' => '2026-11-11', 'ends_on' => '2026-11-16',
            'reason' => 'No pagó <script>alert(1)</script>']);

        $html = $dates->tooltipHtml();
        $this->assertStringContainsString('<b class="dr-tip-reason">No pagó &lt;script&gt;alert(1)&lt;/script&gt;</b>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('11/11', $html); // los días del periodo confunden en la celda de un día
        $this->assertStringContainsString('Bloqueado por —', $html); // sin usuario cargado
    }

    public function test_a_block_is_served_when_its_period_ends_or_lifted_when_unblocked(): void
    {
        $range = $this->block(['kind' => DrawBlock::KIND_RANGE, 'starts_on' => '2026-11-09', 'ends_on' => '2026-11-14']);

        Carbon::setTestNow('2026-11-14 20:00');
        $this->assertSame(DrawBlock::STATUS_ACTIVE, $range->status());

        Carbon::setTestNow('2026-11-15 07:00');
        $this->assertSame(DrawBlock::STATUS_EXPIRED, $range->status());

        $range->unblocked_at = '2026-11-10 09:00';
        $this->assertSame(DrawBlock::STATUS_LIFTED, $range->status());
    }

    /** Usuario con un solo rol, sin tocar la base (Spatie consultaría model_has_roles). */
    private function userWithRole(?string $role, int $id = 7): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $id;
        $user->shouldReceive('hasAnyRole')->andReturnUsing(fn (...$roles) => in_array($role, Arr::flatten($roles), true));
        $user->shouldReceive('hasRole')->andReturnUsing(fn ($roles) => in_array($role, Arr::wrap($roles), true));

        return $user;
    }

    private function blockPlacedAt(string $createdAt, ?int $blockedBy = 7): DrawBlock
    {
        $block = $this->block(['kind' => DrawBlock::KIND_INDEFINITE, 'starts_on' => '2026-11-10']);
        $block->blocked_by = $blockedBy;
        $block->created_at = Carbon::parse($createdAt);

        return $block;
    }

    public function test_the_director_the_manager_and_the_administrator_lift_any_block(): void
    {
        Carbon::setTestNow('2026-11-17 10:00');
        $old = $this->blockPlacedAt('2026-11-02 09:00');

        foreach (['director', 'gerente', 'administrador'] as $role) {
            $this->assertTrue($old->canBeLiftedBy($this->userWithRole($role)), $role);
        }
    }

    public function test_the_controller_only_lifts_his_own_blocks_placed_today(): void
    {
        Carbon::setTestNow('2026-11-17 18:30');
        $controller = $this->userWithRole('controlador');

        $this->assertTrue($this->blockPlacedAt('2026-11-17 00:05')->canBeLiftedBy($controller));
        $this->assertTrue($this->blockPlacedAt('2026-11-17 18:00')->canBeLiftedBy($controller));
        $this->assertFalse($this->blockPlacedAt('2026-11-16 23:59')->canBeLiftedBy($controller));
        $this->assertFalse($this->blockPlacedAt('2026-11-02 09:00')->canBeLiftedBy($controller));
    }

    public function test_the_controller_does_not_lift_a_block_placed_by_someone_else(): void
    {
        // Elmer veía el botón Desbloquear en los bloqueos que Luis puso ese mismo día
        Carbon::setTestNow('2026-11-20 18:00');
        $elmer = $this->userWithRole('controlador', 3);
        $luis = $this->userWithRole('controlador', 5);
        $placedByLuis = $this->blockPlacedAt('2026-11-20 09:59', 5);

        $this->assertFalse($placedByLuis->canBeLiftedBy($elmer));
        $this->assertTrue($placedByLuis->canBeLiftedBy($luis));
        $this->assertFalse($this->blockPlacedAt('2026-11-20 09:59', null)->canBeLiftedBy($elmer)); // sin autor registrado
        $this->assertTrue($placedByLuis->canBeLiftedBy($this->userWithRole('administrador', 9)));
    }

    public function test_nobody_else_lifts_a_block(): void
    {
        Carbon::setTestNow('2026-11-17 10:00');
        $today = $this->blockPlacedAt('2026-11-17 08:00');

        $this->assertFalse($today->canBeLiftedBy($this->userWithRole('cajero')));
        $this->assertFalse($today->canBeLiftedBy($this->userWithRole(null)));
        $this->assertFalse($today->canBeLiftedBy(null));
    }

    /**
     * El caso de AVS727: bloqueada del martes 8 al sábado 12 de diciembre (el
     * bloqueo se puso el 5), con el sábado 12 sorteado el viernes 11 a las 10:14.
     */
    private function decemberBlock(?string $liftedAt, array $unblockedDays = []): DrawBlock
    {
        $block = $this->block([
            'kind' => DrawBlock::KIND_DATES, 'starts_on' => '2026-12-08', 'ends_on' => '2026-12-15',
            'dates' => ['2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12', '2026-12-15'],
            'unblocked_at' => $liftedAt,
        ], $unblockedDays);
        $block->created_at = Carbon::parse('2026-12-05 10:23');

        return $block;
    }

    public function test_a_day_already_drawn_keeps_its_lock_when_the_block_is_lifted_afterwards(): void
    {
        $liftedInTheAfternoon = $this->decemberBlock('2026-12-11 15:46');
        $saturdayDrawnAt = Carbon::parse('2026-12-11 10:14');

        $this->assertTrue($liftedInTheAfternoon->locksDay('2026-12-12', $saturdayDrawnAt));
        $this->assertTrue($liftedInTheAfternoon->liftedAfterDrawOf('2026-12-12'));
    }

    public function test_a_day_not_drawn_yet_loses_its_lock_when_the_block_is_lifted(): void
    {
        $lifted = $this->decemberBlock('2026-12-11 15:46');

        $this->assertFalse($lifted->locksDay('2026-12-15'));
        $this->assertFalse($lifted->locksDay('2026-12-15', null));
    }

    public function test_a_block_lifted_before_the_draw_does_not_lock_that_day(): void
    {
        $liftedInTheMorning = $this->decemberBlock('2026-12-11 09:00');

        $this->assertFalse($liftedInTheMorning->locksDay('2026-12-12', Carbon::parse('2026-12-11 10:14')));
    }

    public function test_the_days_up_to_the_lift_keep_their_lock(): void
    {
        $lifted = $this->decemberBlock('2026-12-11 15:46');

        $this->assertTrue($lifted->locksDay('2026-12-08'));
        $this->assertTrue($lifted->locksDay('2026-12-11'));
        $this->assertFalse($lifted->liftedAfterDrawOf('2026-12-11'));
    }

    public function test_a_block_still_in_force_locks_every_day_it_covers(): void
    {
        $inForce = $this->decemberBlock(null);

        $this->assertTrue($inForce->locksDay('2026-12-12', Carbon::parse('2026-12-11 10:14')));
        $this->assertTrue($inForce->locksDay('2026-12-15'));
        $this->assertFalse($inForce->liftedAfterDrawOf('2026-12-15'));
        $this->assertFalse($inForce->locksDay('2026-12-14')); // lunes fuera de sus días
    }

    public function test_an_unblocked_day_has_no_lock_even_if_it_was_drawn(): void
    {
        $saturdayFreed = $this->decemberBlock('2026-12-11 15:46', ['2026-12-12']);

        $this->assertFalse($saturdayFreed->locksDay('2026-12-12', Carbon::parse('2026-12-11 10:14')));
    }

    public function test_the_lock_starts_the_day_the_block_was_registered(): void
    {
        $month = $this->block(['kind' => DrawBlock::KIND_MONTH, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);
        $month->created_at = Carbon::parse('2026-12-05 10:23');

        $this->assertFalse($month->locksDay('2026-12-04', Carbon::parse('2026-12-03 10:00')));
        $this->assertTrue($month->locksDay('2026-12-05'));
    }
}
