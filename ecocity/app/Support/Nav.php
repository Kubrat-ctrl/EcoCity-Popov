<?php

namespace App\Support;

use App\Models\User;

class Nav
{
    public static function items(?User $user, int $unread = 0, int $pending = 0, ?int $teamId = null): array
    {
        $r = request();
        $i = fn (string $label, string $path, bool $active, ?int $badge = null) => [
            'label' => $label, 'href' => url($path), 'active' => $active, 'badge' => $badge ?: null,
        ];

        $items = [
            $i('Главная', '/', $r->is('/')),
            $i('О компании', 'about', $r->is('about')),
            $i('Мероприятия', 'events', $r->is('events', 'events/*')),
        ];

        if (! $user) {
            $items[] = $i('Как стать волонтёром', 'volunteer', $r->is('volunteer', 'volunteer/*'));
            $items[] = $i('Вход', 'login', $r->is('login'));
            $items[] = $i('Регистрация', 'register', $r->is('register'));

            return $items;
        }

        $own = $teamId !== null && $r->is("teams/{$teamId}", "teams/{$teamId}/*");
        $items[] = $i('Команды', 'teams', $r->is('teams', 'teams/*', 'invite/*') && ! $own);

        if ($user->isAdmin()) {
            $items[] = $i('Пользователи', 'users', $r->is('users', 'users/*'));
            $items[] = $i('Заявки волонтёров', 'applications', $r->is('applications', 'applications/*'), $pending);
            $items[] = $i('Отчёты', 'reports', $r->is('reports', 'reports/*'));
            $items[] = $i('Журнал', 'audit', $r->is('audit'));
        } elseif ($teamId) {
            $items[] = $i('Моя команда', "teams/{$teamId}", $own);
        }

        $items[] = $i('Уведомления', 'notifications', $r->is('notifications'), $unread);
        $items[] = $i('Профиль', 'profile', $r->is('profile', 'profile/*'));

        return $items;
    }
}
