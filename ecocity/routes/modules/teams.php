<?php

use App\Http\Controllers\InviteController;
use App\Http\Controllers\JoinRequestController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\TeamMemberController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->whereNumber('team')->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->whereNumber('team')->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->whereNumber('team')->name('teams.update');

    Route::post('/teams/{team}/leave', [TeamMemberController::class, 'leave'])->whereNumber('team')->name('teams.leave');
    Route::post('/teams/{team}/members/{member}/kick', [TeamMemberController::class, 'kick'])->whereNumber(['team', 'member'])->name('teams.kick');
    Route::post('/teams/{team}/transfer', [TeamMemberController::class, 'transfer'])->whereNumber('team')->name('teams.transfer');

    Route::post('/teams/{team}/requests', [JoinRequestController::class, 'store'])->whereNumber('team')->name('requests.store');
    Route::post('/requests/{joinRequest}/withdraw', [JoinRequestController::class, 'withdraw'])->whereNumber('joinRequest')->name('requests.withdraw');
    Route::post('/requests/{joinRequest}/approve', [JoinRequestController::class, 'approve'])->whereNumber('joinRequest')->name('requests.approve');
    Route::post('/requests/{joinRequest}/reject', [JoinRequestController::class, 'reject'])->whereNumber('joinRequest')->name('requests.reject');

    Route::post('/teams/{team}/invites', [TeamInviteController::class, 'store'])->whereNumber('team')->name('invites.store');
    Route::post('/invites/{invite}/revoke', [TeamInviteController::class, 'revoke'])->whereNumber('invite')->name('invites.revoke');

    Route::post('/invite/{token}', [InviteController::class, 'join'])->name('invite.join');
});

// страница приглашения открыта гостям; ограничение частоты защищает от перебора токенов
Route::get('/invite/{token}', [InviteController::class, 'show'])->middleware('throttle:60,1')->name('invite.show');
