<?php

namespace App\Services;

use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Внутренние уведомления и письма по мероприятиям и регистрациям.
 * Вызывается внутри транзакции: при откате уведомления не появляются, письма уходят в очередь только после commit.
 */
class EventNotifier
{
    public function confirmed(EventRegistration $reg, Event $event, bool $fromWaitlist): void
    {
        $text = $fromWaitlist
            ? "Ваша команда переведена из листа ожидания и зарегистрирована на мероприятие «{$event->title}»."
            : "Ваша команда зарегистрирована на мероприятие «{$event->title}».";
        $this->send($this->snapshotUserIds([$reg->id]), $text, url('events/'.$event->id));
    }

    public function excluded(EventRegistration $reg, Event $event, string $reason): void
    {
        $ids = $this->teamUserIds([$reg->team_id])->merge($this->snapshotUserIds([$reg->id]))->unique();
        $this->send($ids, "Ваша команда исключена из мероприятия «{$event->title}». Причина: {$reason}", url('events/'.$event->id));
    }

    public function waitlistExpired(Collection $registrations, Event $event): void
    {
        $captains = TeamMember::whereIn('team_id', $registrations->pluck('team_id'))->where('is_captain', true)->whereNull('left_at')->pluck('user_id');
        $this->send($captains, trans('events.waitlist_expired', ['event' => $event->title]), url('events/'.$event->id));
    }

    /** @param Collection<int, EventRegistration> $registrations действующие регистрации (до смены статуса) */
    public function cancelled(Event $event, Collection $registrations, string $reason): void
    {
        $confirmed = $registrations->where('status.value', 'confirmed')->pluck('id')->all();
        $waiting = $registrations->where('status.value', 'waitlist')->pluck('team_id')->all();
        $ids = $this->snapshotUserIds($confirmed)->merge($this->teamUserIds($waiting))->unique()->values();
        $url = url('events/'.$event->id);

        $this->send($ids, "Мероприятие «{$event->title}» отменено. Причина: {$reason}", $url);

        // письма — в очередь (ShouldQueue, драйвер database), один запрос за пользователями
        if ($ids->isNotEmpty()) {
            foreach (User::whereIn('id', $ids)->get(['id', 'name', 'email']) as $user) {
                Mail::to($user->email)->queue(new EventCancelledMail($user->name, $event->title, $reason, $url));
            }
        }
    }

    /** Изменены дата, время или адрес: уведомляются участники подтверждённых регистраций. */
    public function changed(Event $event): void
    {
        $confirmed = EventRegistration::where('event_id', $event->id)->where('status', 'confirmed')->pluck('id')->all();
        $this->send($this->snapshotUserIds($confirmed), "Изменены дата, время или адрес мероприятия «{$event->title}». Проверьте актуальные данные.", url('events/'.$event->id));
    }

    private function snapshotUserIds(array $registrationIds): Collection
    {
        return $registrationIds === [] ? collect() : RegistrationMember::whereIn('registration_id', $registrationIds)->pluck('user_id')->unique();
    }

    private function teamUserIds(array $teamIds): Collection
    {
        return $teamIds === [] ? collect() : TeamMember::whereIn('team_id', $teamIds)->whereNull('left_at')->pluck('user_id')->unique();
    }

    private function send(Collection $userIds, string $message, string $url): void
    {
        if ($userIds->isEmpty()) {
            return;
        }
        Notification::send(User::whereIn('id', $userIds->unique()->values())->get(), new AppNotification($message, $url));
    }
}
