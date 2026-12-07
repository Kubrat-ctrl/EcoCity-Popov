<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidInviteException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Приглашения (раздел 6.6): в БД хранится только SHA-256 хеш токена. */
class InviteService
{
    public function __construct(private TeamMembershipService $membership)
    {
    }

    /** @return array{0: TeamInvite, 1: string} приглашение и открытый токен (показывается один раз) */
    public function create(Team $team, User $captain): array
    {
        return DB::transaction(function () use ($team, $captain) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->isDisbanded()) {
                throw new BusinessRuleException(trans('teams.disbanded'));
            }

            $token = Str::random(48);
            $invite = new TeamInvite([
                'team_id' => $team->id,
                'created_by' => $captain->id,
                'token_hash' => TeamInvite::hashToken($token),
                'expires_at' => now()->addHours((int) config('ecocity.invite_ttl_hours')),
                'max_uses' => (int) config('ecocity.invite_max_uses'),
            ]);
            $invite->save();

            AuditLogger::log('invite_created', $team, null, ['invite_id' => $invite->id, 'expires_at' => $invite->expires_at->toDateTimeString(), 'max_uses' => $invite->max_uses]);

            return [$invite, $token];
        });
    }

    public function revoke(TeamInvite $invite): void
    {
        DB::transaction(function () use ($invite) {
            $locked = TeamInvite::whereKey($invite->id)->lockForUpdate()->firstOrFail();

            if ($locked->revoked_at === null) {
                $locked->revoked_at = now();
                $locked->save();
                AuditLogger::log('invite_revoked', $locked->team, null, ['invite_id' => $locked->id]);
            }
        });
    }

    /** Для страницы приглашения. Любая причина недействительности — одно и то же исключение (404). */
    public function resolve(string $token): TeamInvite
    {
        $invite = TeamInvite::where('token_hash', TeamInvite::hashToken($token))
            ->with(['team' => fn ($q) => $q->withCount('activeMembers'), 'team.captainMembership.user:id,name'])
            ->first();

        if (! $invite || ! $invite->isUsable() || $invite->team->isDisbanded()) {
            throw new InvalidInviteException;
        }

        return $invite;
    }

    public function join(string $token, User $user): TeamMember
    {
        return DB::transaction(function () use ($token, $user) {
            // блокировка строки приглашения: счётчик использований увеличивается атомарно
            $invite = TeamInvite::where('token_hash', TeamInvite::hashToken($token))->lockForUpdate()->with('team')->first();

            if (! $invite || ! $invite->isUsable() || $invite->team->isDisbanded()) {
                throw new InvalidInviteException;
            }

            $member = $this->membership->add($invite->team, $user);

            $invite->uses = $invite->uses + 1;
            $invite->save();

            AuditLogger::log('invite_used', $invite->team, null, ['invite_id' => $invite->id, 'user_id' => $user->id]);

            return $member;
        });
    }
}
