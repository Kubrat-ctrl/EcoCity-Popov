<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectJoinRequest;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Services\JoinRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class JoinRequestController extends Controller
{
    public function store(Request $request, Team $team, JoinRequestService $service)
    {
        Gate::authorize('apply', $team);

        $service->apply($team, $request->user());

        return back()->with('success', "Заявка в команду «{$team->name}» подана. Капитан рассмотрит её.");
    }

    public function withdraw(JoinRequest $joinRequest, JoinRequestService $service)
    {
        Gate::authorize('withdraw', $joinRequest);

        $service->withdraw($joinRequest);

        return back()->with('success', 'Заявка отозвана.');
    }

    public function approve(Request $request, JoinRequest $joinRequest, JoinRequestService $service)
    {
        Gate::authorize('decide', $joinRequest);

        $service->approve($joinRequest, $request->user());

        return back()->with('success', 'Заявка одобрена: участник добавлен в команду.');
    }

    public function reject(RejectJoinRequest $request, JoinRequest $joinRequest, JoinRequestService $service)
    {
        Gate::authorize('decide', $joinRequest);

        $service->reject($joinRequest, $request->user(), $request->validated('comment') ?: null);

        return back()->with('success', 'Заявка отклонена.');
    }
}
