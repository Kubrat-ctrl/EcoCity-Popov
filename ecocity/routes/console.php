<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Автоматическое закрытие регистрации (раздел 7.5); даже без планировщика время проверяется при каждой операции
Schedule::command('events:close-registrations')->everyMinute();
