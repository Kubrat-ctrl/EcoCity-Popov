<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamRequest;
use App\Models\Team;
use App\Services\TeamListService;
use App\Services\TeamMembershipService;
use App\Services\TeamPageService;
use App\Services\TeamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    public function index(Request $request, TeamListService $list)
    {
        Gate::authorize('viewAny', Team::class);

        $filters = $request->only(['q', 'free', 'sort', 'disbanded']);
        $teams = $list->query($filters, $request->user())->paginate(12)->withQueryString();

        return view('teams.index', compact('teams', 'filters'));
    }

    public function show(Request $request, Team $team, TeamPageService $page)
    {
        Gate::authorize('view', $team);

        return view('teams.show', $page->data($team, $request->user()));
    }

    public function create(Request $request, TeamMembershipService $membership)
    {
        Gate::authorize('create', Team::class);

        if ($current = $membership->activeMembership($request->user())) {
            return redirect()->route('teams.show', $current->team_id)
                ->with('error', trans('ecocity.already_in_team', ['team' => $current->team->name]));
        }

        return view('teams.form', ['team' => null]);
    }

    public function store(TeamRequest $request, TeamService $service)
    {
        Gate::authorize('create', Team::class);

        $team = $service->create($request->user(), $request->validated());

        return redirect()->route('teams.show', $team)->with('success', "Команда «{$team->name}» создана. Вы — её капитан.");
    }

    public function edit(Team $team)
    {
        Gate::authorize('update', $team);

        return view('teams.form', compact('team'));
    }

    public function update(TeamRequest $request, Team $team, TeamService $service)
    {
        Gate::authorize('update', $team);

        $service->update($team, $request->validated());

        return redirect()->route('teams.show', $team)->with('success', 'Данные команды сохранены.');
    }
}
