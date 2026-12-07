<?php

namespace App\Services;

use App\Models\Event;
use App\Models\TeamMember;
use App\Models\User;

class HomeService
{
    /** Три ближайших мероприятия: сначала с открытой регистрацией, затем с закрытой. */
    public function upcoming(int $limit = 3)
    {
        $open = Event::with('direction')->withSeats()
            ->where('status', 'open')->where('starts_at', '>', now())
            ->orderBy('starts_at')->limit($limit)->get();

        if ($open->count() >= $limit) {
            return $open;
        }

        $closed = Event::with('direction')->withSeats()
            ->where('status', 'closed')->where('starts_at', '>', now())
            ->orderBy('starts_at')->limit($limit - $open->count())->get();

        return $open->concat($closed)->values();
    }

    /** @return array{0: string, 1: string} [текст, ссылка] */
    public function cta(?User $user): array
    {
        if (! $user) {
            return ['Стать волонтёром', url('volunteer')];
        }
        if ($user->isAdmin()) {
            return ['Все мероприятия', url('events')];
        }

        $teamId = TeamMember::where('user_id', $user->id)->whereNull('left_at')->value('team_id');
        if (! $teamId) {
            return ['Найти команду', url('teams')];
        }

        $event = Event::whereIn('status', ['open', 'closed'])->where('starts_at', '>', now())
            ->whereHas('registrations', fn ($q) => $q->where('team_id', $teamId)->whereIn('status', ['confirmed', 'waitlist']))
            ->orderBy('starts_at')->first();

        return $event ? ['Ближайшее мероприятие команды', url('events/'.$event->id)] : ['Выбрать мероприятие', url('events')];
    }
}
