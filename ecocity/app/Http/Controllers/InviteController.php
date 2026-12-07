<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Services\InviteService;
use App\Services\TeamMembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Публичная страница приглашения и вступление по ссылке. */
class InviteController extends Controller
{
    public function show(Request $request, string $token, InviteService $service, TeamMembershipService $membership)
    {
        $invite = $service->resolve($token);
        $user = $request->user();
        $current = null;

        if (! $user) {
            // после входа или регистрации пользователь вернётся на эту страницу
            $request->session()->put('url.intended', url('invite/'.$token));
        } elseif (! $user->isAdmin()) {
            $current = $membership->activeMembership($user);
        }

        return view('invite.show', ['invite' => $invite, 'team' => $invite->team, 'token' => $token, 'current' => $current]);
    }

    public function join(Request $request, string $token, InviteService $service)
    {
        Gate::authorize('join', Team::class);

        $member = $service->join($token, $request->user());

        return redirect()->route('teams.show', $member->team_id)->with('success', 'Вы вступили в команду.');
    }
}
