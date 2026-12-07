<?php

namespace App\Enums;

/** Статусы заявок на вступление в команду и заявок волонтёров (у последних используются Pending/Approved/Rejected). */
enum RequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'На рассмотрении',
            self::Approved => 'Одобрена',
            self::Rejected => 'Отклонена',
            self::Withdrawn => 'Отозвана',
            self::Voided => 'Аннулирована',
        };
    }
}
