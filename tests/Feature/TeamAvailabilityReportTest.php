<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamAvailable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamAvailabilityReportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_report_defaults_both_dates_and_results_to_tomorrow(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $leader = User::factory()->create();
        $team = Team::create([
            'name' => 'Team One',
            'kendra' => 'Central',
            'user_id' => $leader->id,
        ]);

        TeamAvailable::create(['team_id' => $team->id, 'date' => '2026-08-24']);
        TeamAvailable::create(['team_id' => $team->id, 'date' => '2026-08-25']);

        $this->actingAs($admin)->get(route('teamReport'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Report/TeamReport')
                ->where('date.from_date', '2026-08-24')
                ->where('date.to_date', '2026-08-24')
                ->has('teamAvailables', 1)
                ->where('teamAvailables.0.date', '2026-08-24'));
    }

    public function test_explicit_report_dates_override_the_tomorrow_default(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('teamReport', [
            'from_date' => '2026-08-28',
            'to_date' => '2026-08-30',
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('date.from_date', '2026-08-28')
            ->where('date.to_date', '2026-08-30'));
    }
}
