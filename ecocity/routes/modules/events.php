<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\EventStatusController;
use Illuminate\Support\Facades\Route;

// Список и страница мероприятия открыты всем (черновик скрывает политика)
Route::get('/events', [EventController::class, 'index'])->name('events.index');

Route::middleware('auth')->group(function () {
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->whereNumber('event')->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');
    Route::post('/events/{event}/status', [EventStatusController::class, 'store'])->whereNumber('event')->name('events.status');
});

Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');
