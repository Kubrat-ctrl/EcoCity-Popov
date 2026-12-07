<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

/** Жизненный цикл мероприятия (раздел 7.5): допустимые переходы, условия, история, журнал, побочные эффекты. */
class EventStatusService
{
    public function __construct(private EventNotifier $notifier)
    {
    }

    /** $actor === null — автоматический переход («Система»). */
    public function change(Event $event, EventStatus $to, ?string $comment = null, ?User $actor = null): Event
    {
        return DB::transaction(function () use ($event, $to, $comment, $actor) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $from = $event->status;
            $comment = $comment === null ? null : trim($comment);
            if ($comment === '') {
                $comment = null;
            }

            if (! $from->canTransitionTo($to)) {
                throw new BusinessRuleException(trans('ecocity.bad_transition', ['from' => $from->label(), 'to' => $to->label()]));
            }
            $this->checkConditions($event, $from, $to, $comment, $actor);

            if ($to === EventStatus::Closed) {
                $this->expireWaitlist($event);
            } elseif ($to === EventStatus::Cancelled) {
                $this->cancelRegistrations($event, $comment);
                $event->cancel_reason = $comment;
            }

            $event->status = $to;
            $event->version++;
            $event->save();

            $history = new EventStatusHistory(['event_id' => $event->id, 'user_id' => $actor?->id, 'comment' => $comment]);
            $history->from_status = $from;
            $history->to_status = $to;
            $history->created_at = now();
            $history->save();

            AuditLogger::log('event_status_changed', $event, ['status' => $from->value], ['status' => $to->value, 'comment' => $comment], $actor?->id);
            StatsService::forget();

            return $event;
        });
    }

    /** Команда events:close-registrations. Идемпотентна: повторный запуск ничего не меняет. */
    public function closeExpired(): int
    {
        $closed = 0;
        $ids = Event::where('status', EventStatus::Open->value)->where('reg_ends_at', '<=', now())->orderBy('id')->pluck('id');
        foreach ($ids as $id) {
            try {
                $this->change(Event::findOrFail($id), EventStatus::Closed, null, null);
                $closed++;
            } catch (BusinessRuleException) {
                // за время обработки мероприятие изменили (например, продлили регистрацию) — пропускаем
            }
        }

        return $closed;
    }

    private function checkConditions(Event $event, EventStatus $from, EventStatus $to, ?string $comment, ?User $actor): void
    {
        $now = now();
        switch (true) {
            case $from === EventStatus::Draft && $to === EventStatus::Open:
                if ($event->reg_ends_at <= $now) {
                    throw new BusinessRuleException(trans('events.reg_end_past'));
                }
                break;
            case $from === EventStatus::Open && $to === EventStatus::Draft:
                if ($event->registrations()->exists()) {
                    throw new BusinessRuleException(trans('events.has_registrations'));
                }
                break;
            case $from === EventStatus::Open && $to === EventStatus::Closed:
                if ($actor === null && $event->reg_ends_at > $now) {
                    throw new BusinessRuleException(trans('events.auto_close_early'));
                }
                break;
            case $from === EventStatus::Closed && $to === EventStatus::Open:
                if ($event->starts_at <= $now || $event->reg_ends_at <= $now) {
                    throw new BusinessRuleException(trans('events.reopen_conditions'));
                }
                break;
            case $from === EventStatus::Closed && $to === EventStatus::Finished:
                if ($event->ends_at > $now) {
                    throw new BusinessRuleException(trans('events.not_ended'));
                }
                break;
            case $to === EventStatus::Cancelled:
                if (mb_strlen((string) $comment) < 10) {
                    throw ValidationException::withMessages(['comment' => trans('events.cancel_reason_required')]);
                }
                break;
        }
    }

    /** При закрытии регистрации лист ожидания истекает (раздел 8.3). */
    private function expireWaitlist(Event $event): void
    {
        $waiting = EventRegistration::where('event_id', $event->id)->where('status', RegistrationStatus::Waitlist->value)->lockForUpdate()->get();
        if ($waiting->isEmpty()) {
            return;
        }
        EventRegistration::whereIn('id', $waiting->pluck('id'))->update([
            'status' => RegistrationStatus::WaitlistExpired->value, 'ended_at' => now(), 'end_reason' => 'Лист ожидания истёк', 'updated_at' => now(),
        ]);
        $this->notifier->waitlistExpired($waiting, $event);
    }

    private function cancelRegistrations(Event $event, ?string $reason): void
    {
        $active = EventRegistration::where('event_id', $event->id)->whereIn('status', ['confirmed', 'waitlist'])->lockForUpdate()->get();
        if ($active->isEmpty()) {
            return;
        }
        // получатели определяются до смены статусов
        $this->notifier->cancelled($event, $active, (string) $reason);
        EventRegistration::whereIn('id', $active->pluck('id'))->update([
            'status' => RegistrationStatus::EventCancelled->value, 'ended_at' => now(), 'updated_at' => now(),
        ]);
    }
}
