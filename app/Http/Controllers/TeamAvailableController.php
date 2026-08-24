<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateSpotsItemRequest;
use App\Http\Requests\TeamAvailableRequest;
use App\Models\Team;
use App\Models\TeamAvailable;
use App\Models\TeamAvailableMember;
use App\Models\TeamSpots;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class TeamAvailableController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        $query = TeamAvailable::query()->with('team');

        if (! $user->isAdmin()) {
            $query->whereRelation('team.user', 'id', '=', $user->id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->whereRelation('team', 'name', 'LIKE', "%$search%");
                if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $search)) {
                    $date = Carbon::createFromFormat('d/m/Y', $search)->format('Y-m-d');
                    $searchQuery->orWhereDate('date', $date);
                } elseif (preg_match('/^\d{1,2}\/\d{1,2}$/', $search)) {
                    $date = Carbon::createFromFormat('d/m', $search);
                    $searchQuery->orWhere(function ($dateQuery) use ($date) {
                        $dateQuery->whereMonth('date', $date->format('m'))
                            ->whereDay('date', $date->format('d'));
                    });
                } elseif (preg_match('/^\d{1,2}$/', $search)) {
                    $date = Carbon::createFromFormat('d', $search);
                    $searchQuery->orWhereDay('date', $date);
                }
            });
        }

        $teamAvailables = $query->latest()->paginate(25)->withQueryString();
        $teamAvailables->getCollection()->each(function (TeamAvailable $availability) use ($user) {
            $availability->setAttribute(
                'is_editable',
                $user->isAdmin() || Carbon::parse($availability->date)->isAfter(today())
            );
        });

        return Inertia::render('TeamAvailable/Index', [
            'teamAvailables' => $teamAvailables,
            'filters' => $request->only(['search']),
        ]);
    }

    public function create(): Response
    {
        $user = Auth::user();

        if (! $user->isAdmin()) {
            $team = Team::query()
                ->with(['members:id as member_id,team_id,role', 'user'])
                ->where('user_id', $user->id)
                ->first();

            if (! $team) {
                return Inertia::render('TeamAvailable/NoTeam');
            }

            return Inertia::render('TeamAvailable/Create', [
                'assignedTeam' => $team,
                'defaultDate' => $this->nextAvailableDate($team),
                'minimumDate' => today()->addDay()->toDateString(),
                'isRegularUser' => true,
            ]);
        }

        return Inertia::render('TeamAvailable/Create', [
            'teams' => Team::query()->pluck('name', 'id'),
            'minimumDate' => today()->toDateString(),
            'isRegularUser' => false,
        ]);
    }

    public function getTeamDetails(Request $request): JsonResponse
    {
        $teamId = $request->get('team_id');
        $teamQuery = Team::query()
            ->with(['members:id as member_id,team_id,role', 'user'])
            ->whereKey($teamId);

        if (! Auth::user()->isAdmin()) {
            $teamQuery->where('user_id', Auth::id());
        }

        $team = $teamQuery->firstOrFail();

        return response()->json($team);
    }

    public function save(TeamAvailableRequest $request): RedirectResponse
    {
        $inputs = $request->validated();
        $submittedMembers = $inputs['members'];
        unset($inputs['members']);

        $teamAvailable = DB::transaction(function () use ($inputs, $submittedMembers) {
            $teamAvailable = TeamAvailable::create($inputs);
            $team = Team::with('members:id,team_id,role')->findOrFail($inputs['team_id']);

            TeamAvailableMember::insert(
                $this->availabilityRows($team, $teamAvailable->id, $submittedMembers)
            );

            return $teamAvailable;
        });

        if (! Auth::user()->isAdmin()) {
            return redirect()->route('team_availables')->with('success', 'Availability saved successfully.');
        }

        return redirect()->route('team_available.show', $teamAvailable->id)->with('success', 'Data saved successfully');
    }

    public function show(TeamAvailable $teamAvailable): Response
    {
        $this->ensureCanView($teamAvailable);
        $teamAvailable->load(['team.user', 'members', 'spots']);

        return Inertia::render('TeamAvailable/Show', [
            'teamAvailable' => $teamAvailable,
            'canEdit' => Auth::user()->isAdmin()
                || Carbon::parse($teamAvailable->date)->isAfter(today()),
        ]);
    }

    public function edit(TeamAvailable $teamAvailable): Response
    {
        $this->ensureCanEdit($teamAvailable);
        $teamAvailable->load(['team.user', 'members', 'spots']);

        return Inertia::render('TeamAvailable/Create', [
            'is_edit' => true,
            'teamAvailable' => $teamAvailable,
            'assignedTeam' => Auth::user()->isAdmin() ? null : $teamAvailable->team,
            'minimumDate' => Auth::user()->isAdmin()
                ? today()->toDateString()
                : today()->addDay()->toDateString(),
            'isRegularUser' => ! Auth::user()->isAdmin(),
        ]);
    }

    public function update(TeamAvailable $teamAvailable, TeamAvailableRequest $request): RedirectResponse
    {
        $this->ensureCanEdit($teamAvailable);
        $inputs = $request->validated();
        $submittedMembers = $inputs['members'];
        unset($inputs['members']);

        DB::transaction(function () use ($teamAvailable, $inputs, $submittedMembers) {
            $teamAvailable->update($inputs);
            $team = Team::with('members:id,team_id,role')->findOrFail($inputs['team_id']);

            TeamAvailableMember::where('team_available_id', $teamAvailable->id)->delete();
            TeamAvailableMember::insert(
                $this->availabilityRows($team, $teamAvailable->id, $submittedMembers)
            );
        });

        return redirect()->route('team_availables')->with('success', 'Date update successfully.');
    }

    private function availabilityRows(Team $team, int $teamAvailableId, array $submittedMembers): array
    {
        $availabilityByMember = collect($submittedMembers)->keyBy('member_id');
        $now = now();

        return $team->members->map(function ($member) use ($availabilityByMember, $teamAvailableId, $now) {
            $submitted = $availabilityByMember->get($member->id, []);

            return [
                'team_available_id' => $teamAvailableId,
                'member_id' => $member->id,
                // Kept internally for compatibility with the existing database schema.
                'name' => $member->role,
                'role' => $member->role,
                'is_available' => (bool) ($submitted['is_available'] ?? false),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        })->all();
    }

    public function delete(TeamAvailable $teamAvailable): RedirectResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            $teamAvailable->delete();

            return redirect()->route('team_availables')->with('success', 'Date deleted successfully.');
        } catch (\Exception $e) {
            $message = 'Something went wrong';
            if ($e->getCode() == 23000) {
                $message = 'Data associated with other records cannot be deleted';
            } else {
                Log::error('Team Available Error: '.$e->getMessage());
            }

            return redirect()->back()->with('error', $message);
        }
    }

    public function spotsItemSave(CreateSpotsItemRequest $request)
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $inputs = $request->validated();
        $spots = $inputs['spots'];
        $now = now();

        // 1. Get all existing spot IDs for this team
        $existingSpotIds = TeamSpots::where('team_available_id', $inputs['team_available_id'])->pluck('id')->toArray();

        // 2. Get IDs from request
        $requestSpotIds = array_filter(array_column($spots, 'id'));

        // 3. Find deleted spots
        $deletedIds = array_diff($existingSpotIds, $requestSpotIds);
        if (! empty($deletedIds)) {
            TeamSpots::whereIn('id', $deletedIds)->delete();
        }

        $newSpots = [];
        foreach ($spots as $spot) {
            // Common data for both new and update
            $commonData = [
                'team_available_id' => $inputs['team_available_id'],
                'date' => $inputs['date'],
                'spots_name' => $spot['spots_name'],
                'children' => $spot['children'],
                'women' => $spot['women'],
                'men' => $spot['men'],
                'updated_at' => $now,
            ];

            if (! empty($spot['id'])) {
                // Update existing
                TeamSpots::where('id', $spot['id'])->update($commonData);
            } else {
                // Insert new
                $commonData['created_at'] = $now;
                $newSpots[] = $commonData;
            }
        }

        if (! empty($newSpots)) {
            TeamSpots::insert($newSpots);
        }

        return redirect()->route('team_availables')->with('success', 'Data saved successfully');
    }

    private function nextAvailableDate(Team $team): string
    {
        $candidate = today()->addDay();
        $bookedDates = TeamAvailable::query()
            ->where('team_id', $team->id)
            ->whereDate('date', '>=', $candidate)
            ->pluck('date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->flip();

        while ($bookedDates->has($candidate->toDateString())) {
            $candidate->addDay();
        }

        return $candidate->toDateString();
    }

    private function ensureCanView(TeamAvailable $teamAvailable): void
    {
        if (Auth::user()->isAdmin()) {
            return;
        }

        abort_unless(
            $teamAvailable->team()->where('user_id', Auth::id())->exists(),
            403
        );
    }

    private function ensureCanEdit(TeamAvailable $teamAvailable): void
    {
        if (Auth::user()->isAdmin()) {
            return;
        }

        $this->ensureCanView($teamAvailable);
        abort_unless(Carbon::parse($teamAvailable->date)->isAfter(today()), 403);
    }
}
