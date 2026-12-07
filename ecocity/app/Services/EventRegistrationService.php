<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Регистрация команд на мероприятия (модуль E).
 * Порядок блокировок везде один: команда → мероприятие (как в сервисе членства), чтобы не было взаимных блокировок.
 */
class EventRegistrationService
{
    public function __construct(
        private RegistrationRules $rules,
        private WaitlistService $waitlist,
        private EventNotifier $notifier,
    ) {
    }

    /** Команда, капитаном которой является пользователь. */
    public function captainTeam(User $user): ?Team
    {
        if ($user->isAdmin()) {
            return null;
        }
        $teamId = TeamMember::where('user_id', $user->id)->where('is_captain', true)->whereNull('left_at')->value('team_id');

        return $teamId ? Team::active()->find($teamId) : null;
    }

    /** Регистрация: подтверждается автоматически, если хватает мест для всего состава. */
    public function register(Event $event, User $captain): EventRegistration
    {
        return $this->create($event, $captain, false);
    }

    /** Постановка в лист ожидания — отдельное действие капитана. */
    public function joinWaitlist(Event $event, User $captain): EventRegistration
    {
        return $this->create($event, $captain, true);
    }

    private function create(Event $event, User $captain, bool $waitlist): EventRegistration
    {
        $team = $this->captainTeam($captain) ?? throw new BusinessRuleException(trans('events.not_captain'));

        try {
            return DB::transaction(function () use ($event, $team, $waitlist) {
                $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
                $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                $this->assertOpenForRegistration($event);
                if (EventRegistration::where('event_id', $event->id)->where('team_id', $team->id)->whereIn('status', ['confirmed', 'waitlist'])->exists()) {
                    throw new BusinessRuleException(trans('ecocity.already_registered', ['team' => $team->name]));
                }
                $userIds = TeamMember::where('team_id', $team->id)->whereNull('left_at')->pluck('user_id');
                $size = $userIds->count();
                $min = (int) config('ecocity.min_team_size');
                if ($size < $min) {
                    throw new BusinessRuleException(trans('ecocity.too_small', ['min' => $min]));
                }
                if ($other = $this->rules->overlapping($event, $team->id)) {
                    throw new BusinessRuleException(trans('ecocity.overlap', ['team' => $team->name, 'event' => $other->title]));
                }

                $free = $this->rules->free($event);
                if ($free < $size && ! $waitlist) {
                    throw new BusinessRuleException(trans('ecocity.no_seats', ['required' => $size, 'available' => $free]));
                }
                // при достаточном количестве мест в лист ожидания не встают — регистрация подтверждается сразу
                $confirm = $free >= $size;

                $reg = new EventRegistration(['event_id' => $event->id, 'team_id' => $team->id, 'team_size' => $size]);
                if ($confirm) {
                    $reg->status = RegistrationStatus::Confirmed;
                    $reg->confirmed_at = now();
                } else {
                    $reg->status = RegistrationStatus::Waitlist;
                    $reg->waitlisted_at = now();
                }
                $reg->save();

                if ($confirm) {
                    RegistrationMember::insert($userIds->map(fn ($id) => ['registration_id' => $reg->id, 'user_id' => $id])->all());
                    $this->notifier->confirmed($reg, $event, false);
                }
                AuditLogger::log('registration_created', $reg, null, ['event_id' => $event->id, 'team_id' => $team->id, 'status' => $reg->status->value, 'team_size' => $size]);

                return $reg;
            });
        } catch (QueryException $e) {
            // страховка: уникальный индекс БД сработал раньше проверки
            if ($e->getCode() === '23000') {
                throw new BusinessRuleException(trans('ecocity.already_registered', ['team' => $team->name]));
            }
            throw $e;
        }
    }

    /** Отмена капитаном (или выход из листа ожидания) — только пока регистрация открыта. */
    public function cancel(EventRegistration $registration, User $captain): void
    {
        DB::transaction(function () use ($registration, $captain) {
            Team::whereKey($registration->team_id)->lockForUpdate()->firstOrFail();
            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $reg = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            if (! $reg->status->isActive()) {
                throw new BusinessRuleException(trans('events.reg_not_active'));
            }
            $this->assertOpenForRegistration($event, false);

            $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
            $this->end($reg, RegistrationStatus::CancelledByTeam, $captain, 'Отменена капитаном');
            AuditLogger::log('registration_cancelled', $reg, ['status' => $wasConfirmed ? 'confirmed' : 'waitlist'], ['status' => 'cancelled_by_team', 'event_id' => $event->id]);
            if ($wasConfirmed) {
                $this->waitlist->process($event);
            }
        });
    }

    /** Исключение команды администратором (при открытой и закрытой регистрации). */
    public function exclude(EventRegistration $registration, User $admin, string $reason): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages(['reason' => trans('events.reason_required')]);
        }
        DB::transaction(function () use ($registration, $admin, $reason) {
            Team::whereKey($registration->team_id)->lockForUpdate()->firstOrFail();
            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $reg = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            if (! $reg->status->isActive()) {
                throw new BusinessRuleException(trans('events.reg_not_active'));
            }
            if (! in_array($event->status, [EventStatus::Open, EventStatus::Closed], true)) {
                throw new BusinessRuleException(trans('events.finished_locked'));
            }
            $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
            $this->end($reg, RegistrationStatus::Excluded, $admin, $reason);
            AuditLogger::log('registration_excluded', $reg, ['status' => $wasConfirmed ? 'confirmed' : 'waitlist'], ['status' => 'excluded', 'event_id' => $event->id, 'reason' => $reason], $admin->id);
            $this->notifier->excluded($reg, $event, $reason);
            if ($wasConfirmed) {
                $this->waitlist->process($event);
            }
        });
    }

    private function end(EventRegistration $reg, RegistrationStatus $status, User $by, string $reason): void
    {
        $reg->status = $status;
        $reg->ended_at = now();
        $reg->ended_by = $by->id;
        $reg->end_reason = $reason;
        $reg->save();
    }

    /** Время проверяется при каждой операции — планировщик может быть не запущен. */
    private function assertOpenForRegistration(Event $event, bool $checkStart = true): void
    {
        if ($event->status !== EventStatus::Open || $event->reg_ends_at <= now()) {
            throw new BusinessRuleException(trans('ecocity.reg_closed', ['event' => $event->title]));
        }
        if ($checkStart && $event->reg_starts_at > now()) {
            throw new BusinessRuleException(trans('ecocity.reg_not_started', ['event' => $event->title, 'datetime' => \App\Support\Tz::dt($event->reg_starts_at)]));
        }
    }
}
