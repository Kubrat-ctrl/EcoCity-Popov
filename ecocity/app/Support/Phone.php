<?php

namespace App\Support;

class Phone
{
    /** Приводит телефон к виду +77011234567; null — если формат не распознан. */
    public static function normalize(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        if (strlen($digits) === 11 && in_array($digits[0], ['7', '8'], true)) {
            return '+7'.substr($digits, 1);
        }

        return null;
    }

    /** +77011234567 → +7 (701) 123-45-67 */
    public static function format(?string $value): string
    {
        if ($value && preg_match('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', $value, $m)) {
            return "+7 ({$m[1]}) {$m[2]}-{$m[3]}-{$m[4]}";
        }

        return (string) $value;
    }
}
