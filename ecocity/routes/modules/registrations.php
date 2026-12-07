<?php

use App\Http\Controllers\EventRegistrationController;
use Illuminate\Support\Facades\Route;

// Регистрация команд на мероприятия (модуль E)
Route::middleware('auth')->group(function () {
    Route::post('/events/{event}/register', [EventRegistrationController::class, 'register'])->whereNumber('event')->name('events.register');
    Route::post('/events/{event}/waitlist', [EventRegistrationController::class, 'waitlist'])->whereNumber('event')->name('events.waitlist');
    Route::post('/events/{event}/attendance', [EventRegistrationController::class, 'attendance'])->whereNumber('event')->name('events.attendance');
    Route::post('/registrations/{registration}/cancel', [EventRegistrationController::class, 'cancel'])->whereNumber('registration')->name('registrations.cancel');
    Route::post('/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])->whereNumber('registration')->name('registrations.exclude');
});
