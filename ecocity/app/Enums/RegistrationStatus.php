<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlist = 'waitlist';
    case CancelledByTeam = 'cancelled_by_team';
    case Excluded = 'excluded';
    case EventCancelled = 'event_cancelled';
    case WaitlistExpired = 'waitlist_expired';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Подтверждена',
            self::Waitlist => 'В листе ожидания',
            self::CancelledByTeam => 'Отменена командой',
            self::Excluded => 'Исключена администратором',
            self::EventCancelled => 'Отменена в связи с отменой мероприятия',
            self::WaitlistExpired => 'Не подтверждена (лист ожидания истёк)',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::Waitlist], true);
    }
}
