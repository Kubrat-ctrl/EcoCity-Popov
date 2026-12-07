<?php

namespace App\Policies;

use App\Models\TeamInvite;
use App\Models\TeamMember;
use App\Models\User;

class TeamInvitePolicy
{
    public function revoke(User $user, TeamInvite $invite): bool
    {
        return TeamMember::where('team_id', $invite->team_id)->where('user_id', $user->id)
            ->where('is_captain', true)->whereNull('left_at')->exists();
    }
}
