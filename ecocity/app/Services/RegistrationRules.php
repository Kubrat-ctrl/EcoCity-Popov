<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;

/** Общие запросы правил регистрации: свободные места и пересечения по времени. */
class RegistrationRules
{
    /** Занятые места = люди в подтверждённых регистрациях (раздел 8.2). */
    public function taken(Event $event): int
    {
        return (int) EventRegistration::where('event_id', $event->id)->where('status', 'confirmed')->sum('team_size');
    }

    public function free(Event $event): int
    {
        return max(0, $event->capacity - $this->taken($event));
    }

    /** Мероприятие, на которое у команды уже есть действующая регистрация с пересекающимся временем. */
    public function overlapping(Event $event, int $teamId, ?int $exceptRegistrationId = null): ?Event
    {
        return Event::where('id', '!=', $event->id)
            ->where('starts_at', '<', $event->ends_at)->where('ends_at', '>', $event->starts_at)
            ->whereHas('registrations', fn ($q) => $q->where('team_id', $teamId)->whereIn('status', ['confirmed', 'waitlist'])
                ->when($exceptRegistrationId, fn ($q) => $q->where('id', '!=', $exceptRegistrationId)))
            ->first();
    }
}
