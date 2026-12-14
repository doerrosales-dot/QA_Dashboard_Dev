<?php

namespace Tests\Feature;

use Tests\TestCase;

class BugTrendChartTest extends TestCase
{
    public function test_desk_shows_the_bug_trend_chart_and_period_filters(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Bugs reported by day')
            ->assertSee('Completion rate')
            ->assertSee('Completion')
            ->assertSee('open bugs')
            ->assertSee('aria-label="Trend period"', false)
            ->assertSee('>Day</a>', false)
            ->assertSee('>Week</a>', false)
            ->assertSee('>Quarter</a>', false)
            ->assertSee('role="img"', false);
    }

    public function test_week_period_switches_the_trend_heading(): void
    {
        $this->get('/?period=week')
            ->assertOk()
            ->assertSee('Bugs reported by week')
            ->assertSee('aria-current="page"', false);
    }

    public function test_quarter_period_switches_the_trend_heading(): void
    {
        $this->get('/?period=quarter')
            ->assertOk()
            ->assertSee('Bugs reported by quarter');
    }

    public function test_invalid_period_falls_back_to_day(): void
    {
        $this->get('/?period=hour')
            ->assertOk()
            ->assertSee('Bugs reported by day');
    }
}
