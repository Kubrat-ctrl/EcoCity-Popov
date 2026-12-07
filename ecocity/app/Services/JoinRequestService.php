<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Support\Tz;
use Illuminate\Support\Facades\DB;

/** Заявки на вступление в команду (раздел 6.4). */
class JoinRequestService
{
    public function __construct(private TeamMembershipService $membership)
    {
    }

    public function apply(Team $team, User $user): JoinRequest
    {
        return DB::transaction(function () use ($team, $user) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($team->isDisbanded()) {
                throw new BusinessRuleException(trans('teams.disbanded'));
            }
            if ($user->isAdmin()) {
                throw new BusinessRuleException(trans('teams.admin_no_team'));
            }
            if ($current = $this->membership->activeMembership($user)) {
                throw new BusinessRuleException(trans('ecocity.already_in_team', ['team' => $current->team->name]));
            }

            $mine = JoinRequest::where('team_id', $team->id)->where('user_id', $user->id);

            if ((clone $mine)->where('status', RequestStatus::Pending->value)->exists()) {
                throw new BusinessRuleException(trans('teams.already_pending'));
            }

            $rejected = (clone $mine)->where('status', RequestStatus::Rejected->value)->orderByDesc('decided_at')->first();
            if ($rejected?->decided_at) {
                $again = $rejected->decided_at->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));
                if ($again->isFuture()) {
                    throw new BusinessRuleException(trans('ecocity.reapply', ['team' => $team->name, 'datetime' => Tz::dt($again)]));
                }
            }

            $max = (int) config('ecocity.max_team_size');
            if ($team->activeMembers()->count() >= $max) {
                throw new BusinessRuleException(trans('ecocity.team_full', ['team' => $team->name, 'max' => $max]));
            }

            $request = new JoinRequest(['team_id' => $team->id, 'user_id' => $user->id]);
            $request->status = RequestStatus::Pending;
            $request->save();

            $team->captainMembership()->with('user')->first()?->user
                ?->notify(new AppNotification("Новая заявка на вступление в команду «{$team->name}» от {$user->name}.", url('teams/'.$team->id)));

            AuditLogger::log('join_request_created', $request, null, ['team_id' => $team->id]);

            return $request;
        });
    }

    public function withdraw(JoinRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $request = $this->lockPending($request);
            $request->status = RequestStatus::Withdrawn;
            $request->decided_at = now();
            $request->save();

            AuditLogger::log('join_request_withdrawn', $request, ['status' => 'pending'], ['status' => 'withdrawn']);
        });
    }

    public function approve(JoinRequest $request, User $captain): void
    {
        DB::transaction(function () use ($request, $captain) {
            $request = $this->lockPending($request);
            $team = $request->team;

            // все правила членства и проверки раздела 8.4; при отказе транзакция откатывается целиком
            $this->membership->add($team, $request->user, $request->id);

            $request->status = RequestStatus::Approved;
            $request->decided_at = now();
            $request->decided_by = $captain->id;
            $request->save();

            $request->user->notify(new AppNotification("Ваша заявка в команду «{$team->name}» одобрена.", url('teams/'.$team->id)));
            AuditLogger::log('join_request_approved', $request, ['status' => 'pending'], ['status' => 'approved']);
        });
    }

    public function reject(JoinRequest $request, User $captain, ?string $comment): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $request = $this->lockPending($request);
            $request->status = RequestStatus::Rejected;
            $request->decided_at = now();
            $request->decided_by = $captain->id;
            $request->comment = $comment;
            $request->save();

            $text = "Ваша заявка в команду «{$request->team->name}» отклонена.".($comment ? " Комментарий капитана: {$comment}" : '');
            $request->user->notify(new AppNotification($text, url('teams/'.$request->team_id)));
            AuditLogger::log('join_request_rejected', $request, ['status' => 'pending'], ['status' => 'rejected', 'comment' => $comment]);
        });
    }

    /** Защита от двойной обработки: строка блокируется, статус перепроверяется. */
    private function lockPending(JoinRequest $request): JoinRequest
    {
        $locked = JoinRequest::whereKey($request->id)->lockForUpdate()->with(['team', 'user'])->firstOrFail();

        if ($locked->status !== RequestStatus::Pending) {
            throw new BusinessRuleException(trans('teams.request_done'));
        }

        return $locked;
    }
}
