<?php

namespace App\Http\Controllers;

use App\Enums\MembershipEndReason;
use App\Http\Requests\TransferCaptainRequest;
use App\Models\Team;
use App\Models\TeamMember;
use App\Services\TeamMembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamMemberController extends Controller
{
    public function leave(Request $request, Team $team, TeamMembershipService $service)
    {
        Gate::authorize('leave', $team);

        $disbanded = $service->remove($team, $request->user(), MembershipEndReason::Left, $request->user());

        return redirect('teams')->with('success', $disbanded
            ? "Вы покинули команду «{$team->name}». Команда расформирована."
            : "Вы покинули команду «{$team->name}».");
    }

    public function kick(Request $request, Team $team, TeamMember $member, TeamMembershipService $service)
    {
        Gate::authorize('manage', $team);
        abort_unless($member->team_id === $team->id && $member->left_at === null, 404);

        $name = $member->user->name;
        $service->kick($team, $member, $request->user());

        return back()->with('success', "Участник {$name} исключён из команды.");
    }

    public function transfer(TransferCaptainRequest $request, Team $team, TeamMembershipService $service)
    {
        Gate::authorize('manage', $team);

        $new = TeamMember::where('team_id', $team->id)->whereNull('left_at')->whereKey($request->integer('member'))->with('user:id,name')->firstOrFail();
        $service->transferCaptain($team, $request->user(), $new);

        return back()->with('success', "Права капитана переданы: {$new->user->name}.");
    }
}
