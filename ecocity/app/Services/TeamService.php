<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamService
{
    public function __construct(private TeamMembershipService $membership)
    {
    }

    public function create(User $user, array $data): Team
    {
        try {
            return DB::transaction(function () use ($user, $data) {
                $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($user->isAdmin()) {
                    throw new BusinessRuleException(trans('teams.admin_no_team'));
                }
                if ($current = $this->membership->activeMembership($user)) {
                    throw new BusinessRuleException(trans('ecocity.already_in_team', ['team' => $current->team->name]));
                }

                $team = new Team(['name' => $data['name'], 'description' => $data['description'] ?? null]);
                $team->save();

                $member = new TeamMember(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
                $member->is_captain = true;
                $member->save();

                $this->membership->voidUserRequests($user);
                AuditLogger::log('team_created', $team, null, ['name' => $team->name]);

                return $team;
            });
        } catch (UniqueConstraintViolationException) {
            // последняя линия защиты: уникальность названия обеспечивается на уровне БД
            throw ValidationException::withMessages(['name' => trans('teams.name_taken')]);
        }
    }

    public function update(Team $team, array $data): Team
    {
        try {
            return DB::transaction(function () use ($team, $data) {
                $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
                $old = ['name' => $team->name, 'description' => $team->description];

                $team->fill(['name' => $data['name'], 'description' => $data['description'] ?? null]);
                $team->save();

                AuditLogger::log('team_updated', $team, $old, ['name' => $team->name, 'description' => $team->description]);

                return $team;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => trans('teams.name_taken')]);
        }
    }
}
