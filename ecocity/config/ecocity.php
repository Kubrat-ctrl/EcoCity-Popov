<?php

return [
    'min_team_size' => 2,
    'max_team_size' => 10,
    'invite_ttl_hours' => 72,
    'invite_max_uses' => 5,
    'reapply_cooldown_hours' => 24,
    'volunteer_form_rate_limit' => 3,
    'login_max_attempts' => 5,
    'stats_cache_minutes' => 10,

    // Часовой пояс отображения и ввода дат (в БД всё хранится в UTC)
    'timezone' => 'Asia/Almaty',
];
