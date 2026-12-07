<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Раздел 8.4 ТЗ: проверки и синхронизация регистраций команды при любом изменении её состава.
 * Методы вызываются ТОЛЬКО внутри транзакции сервиса членства (мероприятия блокируются FOR UPDATE).
 */
class RegistrationRosterGuard
{
    public function memberAdded(Team $team, User $user): void
    {
        foreach ($this->activeRegistrations($team) as $reg) {
            $event = $reg->event;

            if ($reg->status === RegistrationStatus::Confirmed) {
                if ($this->ignored($event)) {
                    continue;
                }
                $this->assertOpen($event);

                $free = $this->free($event);
                if ($free < 1) {
                    throw new BusinessRuleException(trans('ecocity.roster_limit', ['event' => $event->title, 'available' => $free, 'required' => 1]));
                }

                $reg->team_size++;
                $reg->save();
                RegistrationMember::firstOrCreate(['registration_id' => $reg->id, 'user_id' => $user->id]);
            } elseif ($this->isOpen($event)) {
                // лист ожидания: обновляется только учитываемый размер команды
                $reg->team_size++;
                $reg->save();
            }
        }
    }

    public function memberRemoved(Team $team, User $user): void
    {
        $min = (int) config('ecocity.min_team_size');
        $freed = [];

        foreach ($this->activeRegistrations($team) as $reg) {
            $event = $reg->event;

            if ($reg->status === RegistrationStatus::Confirmed) {
                if ($this->ignored($event)) {
                    continue;
                }
                $this->assertOpen($event);

                if ($reg->team_size - 1 < $min) {
                    throw new BusinessRuleException(trans('ecocity.too_small', ['min' => $min]));
                }

                $reg->team_size--;
                $reg->save();
                RegistrationMember::where('registration_id', $reg->id)->where('user_id', $user->id)->delete();
                $freed[$event->id] = $event;
            } elseif ($this->isOpen($event)) {
                $reg->team_size = max(0, $reg->team_size - 1);
                $reg->save();
            }
        }

        foreach ($freed as $event) {
            $this->processWaitlist($event);
        }
    }

    /** Расформирование: регистрации отменяются, если это допустимо; при закрытой регистрации — блокируется. */
    public function teamDisbanded(Team $team, ?User $actor): void
    {
        $freed = [];

        foreach ($this->activeRegistrations($team) as $reg) {
            $event = $reg->event;

            if ($reg->status === RegistrationStatus::Confirmed) {
                if ($this->ignored($event)) {
                    continue;
                }
                $this->assertOpen($event);
                $freed[$event->id] = $event;
            } elseif (! $this->isOpen($event)) {
                continue;
            }

            $reg->status = RegistrationStatus::CancelledByTeam;
            $reg->ended_at = now();
            $reg->end_reason = 'Команда расформирована';
            $reg->ended_by = $actor?->id;
            $reg->save();
        }

        foreach ($freed as $event) {
            $this->processWaitlist($event);
        }
    }

    /** @return Collection<int, EventRegistration> действующие регистрации; мероприятия заблокированы FOR UPDATE */
    private function activeRegistrations(Team $team): Collection
    {
        $active = [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlist->value];

        $ids = EventRegistration::where('team_id', $team->id)->whereIn('status', $active)
            ->pluck('event_id')->unique()->sort()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $events = Event::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        return EventRegistration::where('team_id', $team->id)->whereIn('status', $active)
            ->orderBy('event_id')->lockForUpdate()->get()
            ->filter(fn (EventRegistration $r) => $events->has($r->event_id))
            ->each(fn (EventRegistration $r) => $r->setRelation('event', $events[$r->event_id]));
    }

    /** Завершённые и отменённые мероприятия на изменение состава не влияют. */
    private function ignored(Event $event): bool
    {
        return in_array($event->status, [EventStatus::Draft, EventStatus::Finished, EventStatus::Cancelled], true);
    }

    /** Время проверяется при каждой операции — планировщик может быть не запущен. */
    private function isOpen(Event $event): bool
    {
        return $event->status === EventStatus::Open && $event->reg_ends_at->isFuture();
    }

    private function assertOpen(Event $event): void
    {
        if (! $this->isOpen($event)) {
            throw new BusinessRuleException(trans('ecocity.roster_closed', ['event' => $event->title]));
        }
    }

    private function free(Event $event): int
    {
        $taken = (int) EventRegistration::where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed->value)->sum('team_size');

        return max(0, $event->capacity - $taken);
    }

    /** Обработка листа ожидания реализуется в модуле E (ZIP 6): App\Services\WaitlistService::process(Event). */
    private function processWaitlist(Event $event): void
    {
        $class = WaitlistService::class;

        if (class_exists($class)) {
            app($class)->process($event);
        }
    }
}
