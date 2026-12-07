<?php

namespace App\Enums;

enum MembershipEndReason: string
{
    case Left = 'left';
    case KickedByCaptain = 'kicked_captain';
    case KickedByAdmin = 'kicked_admin';
    case Blocked = 'blocked';
    case Disbanded = 'disbanded';

    public function label(): string
    {
        return match ($this) {
            self::Left => 'Вышел сам',
            self::KickedByCaptain => 'Исключён капитаном',
            self::KickedByAdmin => 'Исключён администратором',
            self::Blocked => 'Заблокирован',
            self::Disbanded => 'Команда расформирована',
        };
    }
}
