<?php

namespace App\Services;

use App\Models\RegistrationMember;
use App\Models\User;
use App\Models\VolunteerApplication;

class ProfileService
{
    /** Данные страницы профиля; запросы с eager loading, без N+1. */
    public function overview(User $user): array
    {
        $membership = $user->activeMembership()->with('team')->first();

        $rows = RegistrationMember::where('user_id', $user->id)
            ->whereHas('registration', fn ($q) => $q->where('status', 'confirmed'))
            ->with('registration.event')
            ->get();

        $upcoming = $rows->filter(fn ($m) => in_array($m->registration->event->status->value, ['open', 'closed'], true)
            && $m->registration->event->starts_at->isFuture())
            ->sortBy(fn ($m) => $m->registration->event->starts_at)->values();

        $history = $rows->filter(fn ($m) => $m->registration->event->status->value === 'finished')
            ->sortByDesc(fn ($m) => $m->registration->event->starts_at)->values();

        $application = VolunteerApplication::where('user_id', $user->id)->with('direction')->latest('id')->first();

        return compact('membership', 'upcoming', 'history', 'application');
    }
}
