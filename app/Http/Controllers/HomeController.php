<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamSpots;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        if (! auth()->user()->isAdmin()) {
            return redirect()->route('team_available.create');
        }

        $team = Team::where('user_id', auth()->id())
            ->with(['members', 'user', 'teamAvailable.spots'])
            ->first();

        return Inertia::render('Index', [
            'team' => $team,
            'usersCount' => User::count(),
            'teamsCount' => Team::count(),
            'spotsCount' => TeamSpots::count(),
        ]);
    }
}
