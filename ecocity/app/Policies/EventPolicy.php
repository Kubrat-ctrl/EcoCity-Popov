<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Services\EventRegistrationService;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** Черновик для остальных «не существует» (404). */
    public function view(?User $user, Event $event): Response|bool
    {
        return $event->status->value !== 'draft' || $user?->isAdmin() ? true : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function changeStatus(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function markAttendance(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /** Регистрировать команду (и вставать в лист ожидания) может только её капитан. */
    public function registerTeam(User $user, Event $event): bool
    {
        return app(EventRegistrationService::class)->captainTeam($user) !== null;
    }
}
