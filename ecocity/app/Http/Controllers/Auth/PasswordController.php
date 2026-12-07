<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordUpdateRequest;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PasswordController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.password', ['forced' => $request->user()->must_change_password]);
    }

    public function update(PasswordUpdateRequest $request, AuthService $auth)
    {
        $user = $request->user();
        Gate::authorize('update', $user);

        $auth->changePassword($user, $request->validated('password'), $request->session()->getId());

        return redirect()->route('profile')->with('success', 'Пароль изменён. Другие сеансы завершены.');
    }
}
