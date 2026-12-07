<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        AuditLogger::log('register', $user, null, ['email' => $user->email], $user->id);

        return $user;
    }

    /** Вход по email и паролю с ограничением попыток для пары «email + IP». */
    public function login(string $email, string $password, bool $remember, string $ip): User
    {
        $email = mb_strtolower(trim($email));
        $key = 'login:'.$email.'|'.$ip;
        $max = (int) config('ecocity.login_max_attempts');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages([
                'email' => trans('ecocity.too_many_attempts', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, 60);
            AuditLogger::log('login_failed', null, null, ['email' => $email]);

            throw ValidationException::withMessages(['email' => trans('ecocity.bad_credentials')]);
        }

        if ($user->is_blocked) {
            AuditLogger::log('login_failed', $user, null, ['reason' => 'blocked'], $user->id);

            throw ValidationException::withMessages(['email' => trans('ecocity.blocked')]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $remember);
        AuditLogger::log('login', $user, null, null, $user->id);

        return $user;
    }

    public function changePassword(User $user, string $newPassword, string $currentSessionId): void
    {
        $user->password = $newPassword;
        $user->must_change_password = false;
        $user->setRememberToken(Str::random(60));
        $user->save();

        // все остальные сессии пользователя завершаются
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $currentSessionId)->delete();

        AuditLogger::log('password_changed', $user, null, null, $user->id);
    }
}
