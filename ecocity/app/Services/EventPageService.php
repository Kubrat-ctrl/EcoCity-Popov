<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\TeamMember;
use App\Models\User;

/** Данные страницы мероприятия /events/{id}. Фиксированное число запросов независимо от количества команд. */
class EventPageService
{
    public function __construct(private RegistrationRules $rules)
    {
    }

    public function data(Event $event, ?User $viewer): array
    {
        $event = Event::with('direction')->withSeats()->findOrFail($event->id);
        $isAdmin = (bool) $viewer?->isAdmin();

        // фаза регистрации определяется по времени при каждом просмотре (планировщик может быть не запущен)
        $phase = match (true) {
            $event->status === EventStatus::Draft => 'draft',
            $event->status === EventStatus::Cancelled => 'cancelled',
            $event->status === EventStatus::Finished => 'finished',
            $event->status === EventStatus::Closed => 'closed',
            $event->reg_ends_at <= now() => 'period_over',
            $event->reg_starts_at > now() => 'not_started',
            default => 'open',
        };

        $data = compact('event', 'phase', 'isAdmin');
        $data['duration'] = $this->duration($event);

        $all = $isAdmin
            ? $event->registrations()->with(['team:id,name', 'members.user:id,name'])->orderBy('id')->get()
            : $event->registrations()->whereIn('status', ['confirmed', 'waitlist'])->with('team:id,name')->orderBy('id')->get();
        $data['confirmed'] = $all->where('status.value', 'confirmed')->sortBy('confirmed_at')->values();
        $waitlist = $all->where('status.value', 'waitlist')->sortBy(fn ($r) => [$r->waitlisted_at, $r->id])->values();
        $data['waitlistCount'] = $waitlist->count();
        $data['allRegistrations'] = $isAdmin ? $all : collect();

        $data += $this->viewerState($event, $viewer, $waitlist);

        if ($isAdmin) {
            $data['transitions'] = $event->status->allowedTransitions();
            $data['history'] = $event->statusHistories()->with('user:id,name')->get();
            if ($event->status === EventStatus::Finished) {
                $data['attendanceEditable'] = AttendanceService::editable($event);
                $data['attendanceDeadline'] = $event->ends_at->copy()->addDays(AttendanceService::EDIT_DAYS);
            }
        }

        return $data;
    }

    /** Что видит и может сделать пользователь: guest | admin | noteam | member | captain. */
    private function viewerState(Event $event, ?User $viewer, $waitlist): array
    {
        if (! $viewer) {
            return ['state' => 'guest'];
        }
        if ($viewer->isAdmin()) {
            return ['state' => 'admin'];
        }
        $membership = TeamMember::where('user_id', $viewer->id)->whereNull('left_at')->with('team:id,name')->first();
        if (! $membership) {
            return ['state' => 'noteam'];
        }
        $team = $membership->team;
        $reg = EventRegistration::where('event_id', $event->id)->where('team_id', $team->id)->orderBy('id')->get();
        $active = $reg->first(fn ($r) => $r->status->isActive());
        $out = [
            'state' => $membership->is_captain ? 'captain' : 'member',
            'team' => $team,
            'myReg' => $active,
            'lastReg' => $reg->last(),
            'inRoster' => $active && RegistrationMember::where('registration_id', $active->id)->where('user_id', $viewer->id)->exists(),
        ];
        if ($membership->is_captain) {
            $size = TeamMember::where('team_id', $team->id)->whereNull('left_at')->count();
            $out['teamSize'] = $size;
            $out['needWaitlist'] = ! $active && $size > $this->rules->free($event);
            $out['position'] = $active && $active->status->value === 'waitlist'
                ? $waitlist->pluck('id')->search($active->id) + 1 : null;
        }

        return $out;
    }

    private function duration(Event $event): string
    {
        $minutes = (int) $event->starts_at->diffInMinutes($event->ends_at, true);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h ? "{$h} ч " : '').($m ? "{$m} мин" : ''));
    }
}
