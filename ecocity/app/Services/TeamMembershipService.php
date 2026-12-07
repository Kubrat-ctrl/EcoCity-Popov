<?php

namespace App\Services;

use App\Enums\MembershipEndReason;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;

/**
 * Правила членства (раздел 6.5): одна команда на пользователя, история, капитан, проверки раздела 8.4.
 * Все изменения состава — в одной транзакции вместе с уведомлениями и записью в журнал.
 */
class TeamMembershipService
{
    public function __construct(private RegistrationRosterGuard $guard)
    {
    }

    public function activeMembership(User $user): ?TeamMember
    {
        return TeamMember::where('user_id', $user->id)->whereNull('left_at')->with('team:id,name')->first();
    }

    /** Добавляет участника (одобрение заявки, приглашение). Любое нарушение правил — исключение, ничего не меняется. */
    public function add(Team $team, User $user, ?int $exceptRequestId = null): TeamMember
    {
        return DB::transaction(function () use ($team, $user, $exceptRequestId) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($team->isDisbanded()) {
                throw new BusinessRuleException(trans('teams.disbanded'));
            }
            if ($user->isAdmin()) {
                throw new BusinessRuleException(trans('teams.admin_no_team'));
            }
            if ($user->is_blocked) {
                throw new BusinessRuleException(trans('ecocity.blocked'));
            }
            if ($current = $this->activeMembership($user)) {
                throw new BusinessRuleException(trans('ecocity.already_in_team', ['team' => $current->team->name]));
            }

            $max = (int) config('ecocity.max_team_size');
            if ($team->activeMembers()->count() >= $max) {
                throw new BusinessRuleException(trans('ecocity.team_full', ['team' => $team->name, 'max' => $max]));
            }

            $this->guard->memberAdded($team, $user);

            $member = new TeamMember(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
            $member->is_captain = false;
            $member->save();

            $this->voidUserRequests($user, $exceptRequestId);
            AuditLogger::log('team_member_added', $team, null, ['user_id' => $user->id, 'name' => $user->name]);

            return $member;
        });
    }

    /**
     * Выход / исключение / блокировка участника.
     *
     * @return bool true — команда расформирована (ушёл единственный участник)
     */
    public function remove(Team $team, User $user, MembershipEndReason $reason, ?User $actor): bool
    {
        return DB::transaction(function () use ($team, $user, $reason, $actor) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $member = TeamMember::where('team_id', $team->id)->where('user_id', $user->id)->whereNull('left_at')->lockForUpdate()->first();

            if (! $member) {
                throw new BusinessRuleException(trans('teams.not_member'));
            }

            if ($member->is_captain) {
                $others = TeamMember::where('team_id', $team->id)->whereNull('left_at')->where('id', '!=', $member->id)->count();
                if ($others > 0) {
                    throw new BusinessRuleException(trans($reason === MembershipEndReason::Blocked ? 'teams.block_captain' : 'ecocity.captain_leave'));
                }

                // единственный участник: команда расформировывается
                $this->disband($team, $actor, $reason === MembershipEndReason::Left ? MembershipEndReason::Disbanded : $reason);

                return true;
            }

            $this->guard->memberRemoved($team, $user);
            $this->close($member, $reason, $actor);
            AuditLogger::log('team_member_removed', $team, ['user_id' => $user->id, 'name' => $user->name], ['reason' => $reason->value]);

            if (in_array($reason, [MembershipEndReason::KickedByCaptain, MembershipEndReason::KickedByAdmin], true)) {
                $user->notify(new AppNotification("Вы исключены из команды «{$team->name}».", url('teams')));
            }

            return false;
        });
    }

    public function kick(Team $team, TeamMember $member, User $captain): void
    {
        if ($member->user_id === $captain->id) {
            throw new BusinessRuleException(trans('teams.kick_self'));
        }

        $this->remove($team, $member->user, MembershipEndReason::KickedByCaptain, $captain);
    }

    /** Блокировка пользователя: исключение из команды «по тем же правилам, что и обычный выход/исключение». */
    public function removeForBlock(User $target, User $admin): void
    {
        $membership = $this->activeMembership($target);

        if ($membership) {
            $this->remove($membership->team, $target, MembershipEndReason::Blocked, $admin);
        }
    }

    public function transferCaptain(Team $team, User $current, TeamMember $new): void
    {
        DB::transaction(function () use ($team, $current, $new) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $old = TeamMember::where('team_id', $team->id)->where('user_id', $current->id)->whereNull('left_at')->where('is_captain', true)->lockForUpdate()->first();
            $new = TeamMember::where('team_id', $team->id)->whereKey($new->id)->whereNull('left_at')->lockForUpdate()->first();

            if (! $old || ! $new || $new->id === $old->id) {
                throw new BusinessRuleException(trans('teams.not_member'));
            }

            // сначала снимаем флаг со старого капитана: в команде не более одного активного капитана
            $old->is_captain = false;
            $old->save();
            $new->is_captain = true;
            $new->save();

            $newUser = $new->user;
            AuditLogger::log('captain_transferred', $team, ['captain_id' => $current->id], ['captain_id' => $newUser->id]);

            $newUser->notify(new AppNotification("Вам переданы права капитана команды «{$team->name}».", url('teams/'.$team->id)));
            TeamMember::where('team_id', $team->id)->whereNull('left_at')->where('id', '!=', $new->id)->with('user')->get()
                ->each(fn (TeamMember $m) => $m->user->notify(new AppNotification(
                    "В команде «{$team->name}» новый капитан: {$newUser->name}.", url('teams/'.$team->id)
                )));
        });
    }

    /** Расформирование (вызывается внутри транзакции сервиса). */
    public function disband(Team $team, ?User $actor, MembershipEndReason $reason): void
    {
        $this->guard->teamDisbanded($team, $actor);

        TeamMember::where('team_id', $team->id)->whereNull('left_at')->get()
            ->each(fn (TeamMember $m) => $this->close($m, $reason, $actor));

        $team->disbanded_at = now();
        $team->save();

        JoinRequest::where('team_id', $team->id)->where('status', RequestStatus::Pending->value)->with('user')->get()
            ->each(function (JoinRequest $r) use ($team) {
                $this->void($r, "Заявка в команду «{$team->name}» аннулирована: команда расформирована.");
            });

        TeamInvite::where('team_id', $team->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        AuditLogger::log('team_disbanded', $team, null, ['reason' => $reason->value]);
    }

    /** При вступлении в любую команду все остальные заявки пользователя «на рассмотрении» аннулируются. */
    public function voidUserRequests(User $user, ?int $exceptRequestId = null): void
    {
        JoinRequest::where('user_id', $user->id)->where('status', RequestStatus::Pending->value)
            ->when($exceptRequestId, fn ($q) => $q->where('id', '!=', $exceptRequestId))
            ->with('team:id,name')->lockForUpdate()->get()
            ->each(fn (JoinRequest $r) => $this->void($r, "Заявка в команду «{$r->team->name}» аннулирована."));
    }

    private function void(JoinRequest $request, string $message): void
    {
        $request->status = RequestStatus::Voided;
        $request->decided_at = now();
        $request->save();
        $request->user->notify(new AppNotification($message, url('teams/'.$request->team_id)));
    }

    private function close(TeamMember $member, MembershipEndReason $reason, ?User $actor): void
    {
        $member->left_at = now();
        $member->end_reason = $reason;
        $member->ended_by = $actor?->id;
        $member->save();
    }
}
