<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\VolunteerController;
use App\Http\Middleware\VolunteerGuard;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');

Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer');
Route::post('/volunteer', [VolunteerController::class, 'store'])->middleware(['guest', VolunteerGuard::class])->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/robots.txt', [SeoController::class, 'robots']);
