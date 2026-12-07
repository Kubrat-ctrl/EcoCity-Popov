<?php

namespace App\Providers;

use App\Models\TeamMember;
use App\Models\VolunteerApplication;
use App\Support\Nav;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('admin', fn ($user) => $user->isAdmin());

        Paginator::defaultView('vendor.pagination.ecocity');

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $unread = 0;
            $pending = 0;
            $teamId = null;

            try {
                if ($user) {
                    $unread = $user->unreadNotifications()->count();
                    if ($user->isAdmin()) {
                        $pending = VolunteerApplication::where('status', 'pending')->count();
                    } else {
                        $teamId = TeamMember::where('user_id', $user->id)->whereNull('left_at')->value('team_id');
                    }
                }
            } catch (\Throwable) {
                // страница ошибки не должна падать из-за БД
            }

            $view->with('nav', Nav::items($user, $unread, $pending, $teamId));
        });
    }
}
