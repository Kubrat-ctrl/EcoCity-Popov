<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;

/** Данные страницы команды: фиксированное число запросов, без N+1. */
class TeamPageService
{
    public function data(Team $team, User $viewer): array
    {
        $isAdmin = $viewer->isAdmin();

        $members = $team->activeMembers()->with('user:id,name')->orderByDesc('is_captain')->orderBy('joined_at')->orderBy('id')->get();
        $captain = $members->firstWhere('is_captain', true)?->user;

        $registrations = $team->registrations()->with('event:id,title,starts_at,status')
            ->when(! $isAdmin, fn ($q) => $q->whereIn('status', ['confirmed', 'waitlist']))
            ->orderByDesc('id')->get();

        $viewerMember = $isAdmin ? null : $members->firstWhere('user_id', $viewer->id);
        $isCaptain = (bool) $viewerMember?->is_captain;

        $state = 'free';
        $pending = null;
        $reapplyAt = null;
        $busyTeam = null;

        if ($isAdmin) {
            $state = 'admin';
        } elseif ($team->isDisbanded()) {
            $state = 'disbanded';
        } elseif ($viewerMember) {
            $state = $isCaptain ? 'captain' : 'member';
        } elseif ($busy = TeamMember::where('user_id', $viewer->id)->whereNull('left_at')->with('team:id,name')->first()) {
            $state = 'busy';
            $busyTeam = $busy->team;
        } else {
            $mine = JoinRequest::where('team_id', $team->id)->where('user_id', $viewer->id)
                ->whereIn('status', [RequestStatus::Pending->value, RequestStatus::Rejected->value])
                ->orderByDesc('id')->get();

            $pending = $mine->firstWhere('status', RequestStatus::Pending);
            if ($pending) {
                $state = 'pending';
            } elseif ($rej = $mine->where('status', RequestStatus::Rejected)->sortByDesc('decided_at')->first()) {
                $again = $rej->decided_at?->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));
                $reapplyAt = $again && $again->isFuture() ? $again : null;
            }
        }

        $data = compact('team', 'members', 'captain', 'registrations', 'state', 'pending', 'reapplyAt', 'busyTeam', 'isCaptain');

        // блок капитана
        $data['requests'] = $isCaptain
            ? $team->joinRequests()->where('status', RequestStatus::Pending->value)->with('user:id,name')->orderBy('created_at')->get()
            : collect();
        $data['invites'] = $isCaptain ? $team->invites()->orderByDesc('id')->limit(20)->get() : collect();

        // блок администратора: история членства
        $data['history'] = $isAdmin
            ? $team->members()->with(['user:id,name', 'endedBy:id,name'])->orderBy('joined_at')->orderBy('id')->get()
            : collect();

        return $data;
    }
}
