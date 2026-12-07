<?php

namespace App\Policies;

use App\Models\JoinRequest;
use App\Models\TeamMember;
use App\Models\User;

class JoinRequestPolicy
{
    /** Отозвать заявку может только её автор. */
    public function withdraw(User $user, JoinRequest $request): bool
    {
        return $request->user_id === $user->id;
    }

    /** Одобрить или отклонить заявку может только капитан этой команды. */
    public function decide(User $user, JoinRequest $request): bool
    {
        return TeamMember::where('team_id', $request->team_id)->where('user_id', $user->id)
            ->where('is_captain', true)->whereNull('left_at')->exists();
    }
}
