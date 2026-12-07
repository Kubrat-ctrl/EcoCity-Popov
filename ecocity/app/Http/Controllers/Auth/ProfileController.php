<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AuditLogger;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProfileController extends Controller
{
    public function show(Request $request, ProfileService $profile)
    {
        return view('profile.show', ['user' => $request->user()] + $profile->overview($request->user()));
    }

    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request)
    {
        $user = $request->user();
        Gate::authorize('update', $user);

        $old = $user->only(['name', 'phone', 'email']);
        $user->update($request->validated());
        AuditLogger::log('profile_updated', $user, $old, $user->only(['name', 'phone', 'email']));

        return redirect()->route('profile')->with('success', 'Профиль обновлён.');
    }
}
