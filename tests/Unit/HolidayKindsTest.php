<?php

namespace Tests\Unit;

use App\Models\Holiday;
use App\Services\DrawService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Feriados laborables y no laborables de Sorteos: el no laborable se salta y
 * el laborable se sortea como cualquier día (y la grilla lo pinta). Usa la app
 * de Laravel por los casts, sin tocar la base.
 */
class HolidayKindsTest extends TestCase
{
    /**
     * Diciembre de 2026: martes 8 laborable, miércoles 9 sin tipo (como los
     * feriados que ya existían) y viernes 25 no laborable.
     *
     * @return array<int, Holiday>
     */
    private function decemberHolidays(): array
    {
        return [
            new Holiday(['date' => '2026-12-08', 'description' => 'Inmaculada Concepción', 'working' => true]),
            new Holiday(['date' => '2026-12-09', 'description' => 'Batalla de Ayacucho']),
            new Holiday(['date' => '2026-12-25', 'description' => 'Navidad', 'working' => false]),
        ];
    }

    public function test_only_non_working_holidays_are_the_days_draws_skip(): void
    {
        $this->assertSame(['2026-12-09', '2026-12-25'], Holiday::nonWorkingDates($this->decemberHolidays()));
    }

    public function test_working_holidays_are_listed_by_date_with_their_description(): void
    {
        $this->assertSame(['2026-12-08' => 'Inmaculada Concepción'], Holiday::workingByDate($this->decemberHolidays()));
    }

    public function test_a_working_holiday_is_drawn_like_any_other_day(): void
    {
        $skipped = Holiday::nonWorkingDates($this->decemberHolidays());

        $this->assertTrue(DrawService::isWorkingDay(Carbon::parse('2026-12-08'), $skipped));
        $this->assertSame('2026-12-08', DrawService::nextWorkingDay(Carbon::parse('2026-12-07'), $skipped)->toDateString());
    }

    public function test_a_non_working_holiday_is_skipped_to_the_next_working_day(): void
    {
        $skipped = Holiday::nonWorkingDates($this->decemberHolidays());

        $this->assertFalse(DrawService::isWorkingDay(Carbon::parse('2026-12-09'), $skipped));
        $this->assertSame('2026-12-10', DrawService::nextWorkingDay(Carbon::parse('2026-12-08'), $skipped)->toDateString());
        $this->assertSame('2026-12-26', DrawService::nextWorkingDay(Carbon::parse('2026-12-24'), $skipped)->toDateString());
    }

    public function test_without_holidays_nothing_is_skipped_or_painted(): void
    {
        $this->assertSame([], Holiday::nonWorkingDates([]));
        $this->assertSame([], Holiday::workingByDate([]));
    }
}
