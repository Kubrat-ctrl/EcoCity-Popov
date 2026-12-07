<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Пока временный пароль не сменён — доступны только смена пароля и выход. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password
            && ! $request->routeIs('profile.password', 'profile.password.update', 'logout')) {
            return redirect()->route('profile.password');
        }

        return $next($request);
    }
}
