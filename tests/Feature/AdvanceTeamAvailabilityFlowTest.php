<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Team;
use App\Models\TeamAvailable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdvanceTeamAvailabilityFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_regular_user_login_redirects_to_create_availability_while_admin_uses_dashboard(): void
    {
        $regularUser = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', [
            'email' => $regularUser->email,
            'password' => 'password',
        ])->assertRedirect(route('team_available.create'));

        $this->post(route('logout'));

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_regular_user_form_uses_assigned_team_and_tomorrow_by_default(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $user = User::factory()->create();
        $team = $this->createTeamFor($user);

        $this->actingAs($user)->get(route('team_available.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TeamAvailable/Create')
                ->where('isRegularUser', true)
                ->where('assignedTeam.id', $team->id)
                ->where('defaultDate', '2026-08-24')
                ->where('minimumDate', '2026-08-24')
                ->has('assignedTeam.members', 10));
    }

    public function test_regular_user_dashboard_redirects_to_create_availability(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('team_available.create'));
    }

    public function test_form_selects_the_earliest_unbooked_future_date(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $user = User::factory()->create();
        $team = $this->createTeamFor($user);

        TeamAvailable::create(['team_id' => $team->id, 'date' => '2026-08-24']);
        TeamAvailable::create(['team_id' => $team->id, 'date' => '2026-08-26']);

        $this->actingAs($user)->get(route('team_available.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('defaultDate', '2026-08-25'));
    }

    public function test_regular_user_cannot_submit_today_or_a_duplicate_future_date(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $user = User::factory()->create();
        $team = $this->createTeamFor($user);
        $members = $this->availabilityPayload($team);

        $this->actingAs($user)->post(route('team_available.save'), [
            'team_id' => $team->id,
            'date' => '2026-08-23',
            'members' => $members,
        ])->assertSessionHasErrors('date');

        TeamAvailable::create(['team_id' => $team->id, 'date' => '2026-08-24']);

        $this->actingAs($user)->post(route('team_available.save'), [
            'team_id' => $team->id,
            'date' => '2026-08-24',
            'members' => $members,
        ])->assertSessionHasErrors('date');
    }

    public function test_regular_user_request_cannot_change_team_or_role_values(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $team = $this->createTeamFor($user);
        $otherTeam = $this->createTeamFor($otherUser);
        $members = $this->availabilityPayload($team, 'INJECTED ROLE');

        $this->actingAs($user)->post(route('team_available.save'), [
            'team_id' => $otherTeam->id,
            'date' => '2026-08-24',
            'members' => $members,
        ])->assertRedirect(route('team_availables'));

        $availability = TeamAvailable::with('members')->sole();

        $this->assertSame($team->id, $availability->team_id);
        $this->assertSame(Member::DEFAULT_ROLES, $availability->members->pluck('role')->all());
        $this->assertDatabaseMissing('team_available_members', ['role' => 'INJECTED ROLE']);
    }

    public function test_regular_user_without_a_team_gets_the_setup_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('team_available.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('TeamAvailable/NoTeam'));
    }

    public function test_regular_user_cannot_access_or_modify_another_teams_availability(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createTeamFor($user);
        $otherTeam = $this->createTeamFor($otherUser);
        $availability = TeamAvailable::create([
            'team_id' => $otherTeam->id,
            'date' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($user)->get(route('team_available.show', $availability))->assertForbidden();
        $this->actingAs($user)->get(route('team_available.edit', $availability))->assertForbidden();
        $this->actingAs($user)->delete(route('team_available.delete', $availability))->assertForbidden();
        $this->actingAs($user)->get(route('get_team_details', ['team_id' => $otherTeam->id]))->assertNotFound();
    }

    public function test_regular_user_can_edit_own_future_availability(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $user = User::factory()->create();
        $team = $this->createTeamFor($user);

        $this->actingAs($user)->post(route('team_available.save'), [
            'team_id' => $team->id,
            'date' => '2026-08-24',
            'members' => $this->availabilityPayload($team),
        ]);

        $availability = TeamAvailable::with('members')->sole();

        $this->actingAs($user)->get(route('team_available.edit', $availability))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TeamAvailable/Create')
                ->where('isRegularUser', true)
                ->where('is_edit', true));

        $members = $availability->members->map(fn ($member, int $index) => [
            'member_id' => $member->member_id,
            'is_available' => $index === 0,
        ])->all();

        $this->actingAs($user)->put(route('team_available.update', $availability), [
            'team_id' => $team->id,
            'date' => '2026-08-24',
            'members' => $members,
        ])->assertRedirect(route('team_availables'));

        $this->assertTrue($availability->fresh('members')->members->first()->is_available);
    }

    public function test_regular_user_cannot_edit_today_or_past_availability(): void
    {
        Carbon::setTestNow('2026-08-23 10:00:00');
        $user = User::factory()->create();
        $team = $this->createTeamFor($user);
        $todayAvailability = TeamAvailable::create([
            'team_id' => $team->id,
            'date' => '2026-08-23',
        ]);
        $pastAvailability = TeamAvailable::create([
            'team_id' => $team->id,
            'date' => '2026-08-22',
        ]);

        $this->actingAs($user)->get(route('team_available.edit', $todayAvailability))->assertForbidden();
        $this->actingAs($user)->get(route('team_available.edit', $pastAvailability))->assertForbidden();
        $this->actingAs($user)->put(route('team_available.update', $todayAvailability), [])->assertForbidden();
        $this->actingAs($user)->put(route('team_available.update', $pastAvailability), [])->assertForbidden();
    }

    public function test_same_day_editing_uses_the_india_timezone(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-23 20:00:00', 'UTC'));
        $user = User::factory()->create();
        $team = $this->createTeamFor($user);
        $todayAvailability = TeamAvailable::create([
            'team_id' => $team->id,
            'date' => '2026-08-24',
        ]);
        $futureAvailability = TeamAvailable::create([
            'team_id' => $team->id,
            'date' => '2026-08-25',
        ]);

        $this->assertSame('Asia/Kolkata', config('app.timezone'));
        $this->assertSame('2026-08-24', today()->toDateString());
        $this->actingAs($user)->get(route('team_available.edit', $todayAvailability))->assertForbidden();
        $this->actingAs($user)->get(route('team_available.edit', $futureAvailability))->assertOk();
    }

    public function test_admin_create_flow_still_lists_all_teams(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $team = $this->createTeamFor($user);

        $this->actingAs($admin)->get(route('team_available.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TeamAvailable/Create')
                ->where('isRegularUser', false)
                ->where("teams.{$team->id}", $team->name));
    }

    private function createTeamFor(User $user): Team
    {
        $team = Team::create([
            'name' => 'Team '.$user->id,
            'kendra' => 'Central',
            'user_id' => $user->id,
        ]);
        $now = now();

        Member::insert(collect(Member::DEFAULT_ROLES)->map(fn (string $role) => [
            'team_id' => $team->id,
            'name' => $role,
            'role' => $role,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());

        return $team->load('members');
    }

    private function availabilityPayload(Team $team, ?string $role = null): array
    {
        return $team->members->map(fn (Member $member) => [
            'member_id' => $member->id,
            'role' => $role ?? $member->role,
            'is_available' => false,
        ])->all();
    }
}
