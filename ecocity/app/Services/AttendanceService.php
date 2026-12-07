<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Отметка присутствия (раздел 8.6): одним POST, в течение 7 дней после окончания мероприятия. */
class AttendanceService
{
    public const EDIT_DAYS = 7;

    public static function editable(Event $event): bool
    {
        return $event->status === EventStatus::Finished && $event->ends_at->copy()->addDays(self::EDIT_DAYS)->isFuture();
    }

    /** @param list<int> $presentIds id записей registration_members, отмеченных флажками */
    public function mark(Event $event, array $presentIds, User $admin): void
    {
        DB::transaction(function () use ($event, $presentIds, $admin) {
            $e = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($e->status !== EventStatus::Finished) {
                throw new BusinessRuleException(trans('events.attendance_status'));
            }
            if (! self::editable($e)) {
                throw new BusinessRuleException(trans('events.attendance_closed'));
            }
            // только участники снимка подтверждённых регистраций этого мероприятия
            $all = RegistrationMember::whereHas('registration', fn ($q) => $q->where('event_id', $e->id)->where('status', 'confirmed'))->pluck('id');
            $present = $all->intersect($presentIds)->values();
            $absent = $all->diff($present)->values();

            $now = now();
            RegistrationMember::whereIn('id', $present)->update(['attended' => true, 'attendance_marked_at' => $now]);
            RegistrationMember::whereIn('id', $absent)->update(['attended' => false, 'attendance_marked_at' => $now]);

            AuditLogger::log('attendance_marked', $e, null, ['present' => $present->count(), 'absent' => $absent->count()], $admin->id);
            StatsService::forget();
        });
    }
}
