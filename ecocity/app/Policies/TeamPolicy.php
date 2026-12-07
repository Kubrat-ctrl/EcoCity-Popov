<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Расформированную команду для остальных «не существует» (404). */
    public function view(User $user, Team $team): Response|bool
    {
        return ! $team->isDisbanded() || $user->isAdmin() ? true : Response::denyAsNotFound();
    }

    /** Администратор не может состоять в командах. */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function join(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin();
    }

    public function update(User $user, Team $team): bool
    {
        return $this->isCaptain($user, $team);
    }

    /** Заявки, приглашения, исключение участников, передача капитанства. */
    public function manage(User $user, Team $team): bool
    {
        return $this->isCaptain($user, $team);
    }

    public function leave(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && TeamMember::where('team_id', $team->id)->where('user_id', $user->id)->whereNull('left_at')->exists();
    }

    private function isCaptain(User $user, Team $team): bool
    {
        return ! $team->isDisbanded()
            && TeamMember::where('team_id', $team->id)->where('user_id', $user->id)->where('is_captain', true)->whereNull('left_at')->exists();
    }
}
