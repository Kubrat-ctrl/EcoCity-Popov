<?php

namespace App\Services;

use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** Показатели «EcoCity в цифрах». Сбрасывается при смене статуса мероприятия и сохранении присутствия. */
class StatsService
{
    private const KEY = 'ecocity.stats';

    public function get(): array
    {
        return Cache::remember(self::KEY, now()->addMinutes((int) config('ecocity.stats_cache_minutes')), fn () => [
            'users' => User::where('role', 'user')->where('is_blocked', false)->count(),
            'teams' => Team::active()->count(),
            'events' => Event::where('status', 'finished')->count(),
            'volunteers' => RegistrationMember::where('attended', true)
                ->whereHas('registration.event', fn ($q) => $q->where('status', 'finished'))->count(),
        ]);
    }

    public static function forget(): void
    {
        Cache::forget(self::KEY);
    }
}
