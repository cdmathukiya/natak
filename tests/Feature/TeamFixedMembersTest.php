<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Team;
use App\Models\TeamAvailableMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamFixedMembersTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_team_creates_the_ten_fixed_roles_in_the_background(): void
    {
        $leader = User::factory()->create();

        $response = $this->actingAs($leader)->post(route('team.save'), [
            'name' => 'Team One',
            'kendra' => 'Central',
            'user_id' => $leader->id,
            'members' => [
                ['name' => 'Injected member', 'role' => 'INJECTED ROLE'],
            ],
        ]);

        $response->assertRedirect(route('teams'));

        $team = Team::where('name', 'Team One')->firstOrFail();

        $this->assertSame(Member::DEFAULT_ROLES, $team->members()->pluck('role')->all());
        $this->assertCount(10, $team->members);
        $this->assertDatabaseMissing('members', ['role' => 'INJECTED ROLE']);
    }

    public function test_updating_team_details_does_not_replace_its_fixed_role_slots(): void
    {
        $leader = User::factory()->create();

        $this->actingAs($leader)->post(route('team.save'), [
            'name' => 'Team One',
            'kendra' => 'Central',
            'user_id' => $leader->id,
        ]);

        $team = Team::where('name', 'Team One')->firstOrFail();
        $memberIds = $team->members()->pluck('id')->all();

        $this->actingAs($leader)->put(route('team.update', $team), [
            'name' => 'Renamed Team',
            'kendra' => 'North',
            'user_id' => $leader->id,
        ])->assertRedirect(route('teams'));

        $this->assertSame($memberIds, $team->members()->pluck('id')->all());
    }

    public function test_daily_availability_uses_the_stored_roles_and_only_accepts_availability(): void
    {
        $leader = User::factory()->create();

        $this->actingAs($leader)->post(route('team.save'), [
            'name' => 'Team One',
            'kendra' => 'Central',
            'user_id' => $leader->id,
        ]);

        $team = Team::with('members')->where('name', 'Team One')->firstOrFail();
        $submittedMembers = $team->members->map(fn (Member $member, int $index) => [
            'member_id' => $member->id,
            'name' => 'Injected member',
            'role' => 'INJECTED ROLE',
            'is_available' => $index === 0,
        ])->all();

        $this->actingAs($leader)->post(route('team_available.save'), [
            'team_id' => $team->id,
            'date' => now()->addDay()->toDateString(),
            'members' => $submittedMembers,
        ])->assertRedirect();

        $availability = TeamAvailableMember::orderBy('id')->get();

        $this->assertCount(10, $availability);
        $this->assertSame(Member::DEFAULT_ROLES, $availability->pluck('role')->all());
        $this->assertTrue($availability->first()->is_available);
        $this->assertSame(1, $availability->where('is_available', true)->count());
        $this->assertDatabaseMissing('team_available_members', ['role' => 'INJECTED ROLE']);
    }
}
