<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\InviteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Управление приглашениями (капитан). */
class TeamInviteController extends Controller
{
    public function store(Request $request, Team $team, InviteService $service)
    {
        Gate::authorize('manage', $team);

        [, $token] = $service->create($team, $request->user());

        // полная ссылка показывается один раз (flash), в БД хранится только хеш
        return redirect()->route('teams.show', $team)
            ->with('success', 'Приглашение создано.')
            ->with('new_invite_link', url('invite/'.$token));
    }

    public function revoke(TeamInvite $invite, InviteService $service)
    {
        Gate::authorize('revoke', $invite);

        $service->revoke($invite);

        return back()->with('success', 'Приглашение отозвано.');
    }
}
