<?php

namespace App\Support;

use Carbon\Carbon;

class Tz
{
    /** UTC (из БД) → строка ДД.ММ.ГГГГ ЧЧ:ММ в Asia/Almaty */
    public static function dt($value): string
    {
        return $value ? Carbon::parse($value)->setTimezone(config('ecocity.timezone'))->format('d.m.Y H:i') : '';
    }

    /** Значение поля datetime-local (Asia/Almaty) → Carbon в UTC */
    public static function fromInput(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, config('ecocity.timezone'))->utc() : null;
    }

    /** UTC → значение для datetime-local в Asia/Almaty */
    public static function toInput($value): string
    {
        return $value ? Carbon::parse($value)->setTimezone(config('ecocity.timezone'))->format('Y-m-d\TH:i') : '';
    }
}
