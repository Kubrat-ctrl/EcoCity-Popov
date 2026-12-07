<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /** Профиль и пароль может менять только сам пользователь. */
    public function update(User $actor, User $target): bool
    {
        return $actor->is($target);
    }

    public function block(User $actor, User $target): bool
    {
        return $actor->isAdmin();
    }
}
