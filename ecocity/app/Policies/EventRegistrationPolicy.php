<?php

namespace App\Policies;

use App\Models\EventRegistration;
use App\Models\TeamMember;
use App\Models\User;

class EventRegistrationPolicy
{
    /** Отменить регистрацию может только капитан этой команды (защита от IDOR). */
    public function cancel(User $user, EventRegistration $registration): bool
    {
        return ! $user->isAdmin()
            && TeamMember::where('team_id', $registration->team_id)->where('user_id', $user->id)
                ->where('is_captain', true)->whereNull('left_at')->exists();
    }

    public function exclude(User $user, EventRegistration $registration): bool
    {
        return $user->isAdmin();
    }
}
