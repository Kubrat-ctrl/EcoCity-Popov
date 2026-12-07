<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\TeamMember;

/**
 * Лист ожидания (раздел 8.3): FIFO, команда, которая не помещается, сохраняет позицию.
 * Вызывается ТОЛЬКО внутри транзакции, когда запись мероприятия уже заблокирована (FOR UPDATE).
 */
class WaitlistService
{
    public function __construct(private EventNotifier $notifier, private RegistrationRules $rules)
    {
    }

    public function process(Event $event): void
    {
        if ($event->status !== EventStatus::Open || ! $event->reg_ends_at->isFuture()) {
            return;
        }
        $free = $this->rules->free($event);
        if ($free <= 0) {
            return;
        }
        $min = (int) config('ecocity.min_team_size');
        $queue = EventRegistration::where('event_id', $event->id)->where('status', RegistrationStatus::Waitlist->value)
            ->orderBy('waitlisted_at')->orderBy('id')->lockForUpdate()->get();

        foreach ($queue as $reg) {
            if ($free <= 0) {
                break;
            }
            $userIds = TeamMember::where('team_id', $reg->team_id)->whereNull('left_at')->pluck('user_id');
            $size = $userIds->count();
            if ($size < $min || $size > $free || $this->rules->overlapping($event, $reg->team_id, $reg->id)) {
                continue; // позиция сохраняется, смотрим следующую команду
            }
            $reg->team_size = $size;
            $reg->status = RegistrationStatus::Confirmed;
            $reg->confirmed_at = now();
            $reg->save();
            RegistrationMember::insert($userIds->map(fn ($id) => ['registration_id' => $reg->id, 'user_id' => $id])->all());
            $free -= $size;
            AuditLogger::log('registration_confirmed_from_waitlist', $reg, ['status' => 'waitlist'], ['status' => 'confirmed', 'event_id' => $event->id, 'team_id' => $reg->team_id]);
            $this->notifier->confirmed($reg, $event, true);
        }
    }
}
