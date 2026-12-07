<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Mail\ApplicationRejectedMail;
use App\Mail\TemporaryPasswordMail;
use App\Models\JoinRequest;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ApplicationReviewService
{
    /** @return array{user: User, team_found: ?bool} */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        $password = Str::password(12, symbols: false);

        $result = DB::transaction(function () use ($application, $admin, $password) {
            $app = $this->lockPending($application);

            if (User::where('email', $app->email)->exists() || User::where('phone', $app->phone)->exists()) {
                throw new BusinessRuleException(trans('ecocity.email_taken').' Заявка остаётся на рассмотрении.');
            }

            $user = new User(['name' => $app->name, 'phone' => $app->phone, 'email' => $app->email, 'password' => $password]);
            $user->must_change_password = true;
            $user->save();

            $app->status = 'approved';
            $app->reviewed_by = $admin->id;
            $app->reviewed_at = now();
            $app->user_id = $user->id;
            $app->save();

            $teamFound = null;
            if ($app->format->value === 'team') {
                $team = Team::active()->where('name_key', Team::makeKey((string) $app->team_name))->first();
                $teamFound = $team !== null;

                if ($team) {
                    $request = new JoinRequest(['team_id' => $team->id, 'user_id' => $user->id]);
                    $request->status = 'pending';
                    $request->save();

                    $captain = $team->captainMembership()->with('user')->first()?->user;
                    $captain?->notify(new AppNotification("Новая заявка на вступление в команду «{$team->name}» от {$user->name}.", url('teams/'.$team->id)));
                }
            }

            AuditLogger::log('application_approved', $app, ['status' => 'pending'], ['status' => 'approved', 'user_id' => $user->id]);

            return ['user' => $user, 'team_found' => $teamFound];
        });

        // письмо — после успешной фиксации транзакции; пароль нигде не хранится
        Mail::to($result['user']->email)->send(new TemporaryPasswordMail($result['user'], $password));

        return $result;
    }

    public function reject(VolunteerApplication $application, User $admin, string $reason): void
    {
        $app = DB::transaction(function () use ($application, $admin, $reason) {
            $app = $this->lockPending($application);
            $app->status = 'rejected';
            $app->reject_reason = $reason;
            $app->reviewed_by = $admin->id;
            $app->reviewed_at = now();
            $app->save();

            AuditLogger::log('application_rejected', $app, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason]);

            return $app;
        });

        Mail::to($app->email)->send(new ApplicationRejectedMail($app, $reason));
    }

    /** Защита от двойной обработки (в том числе при одновременных действиях двух администраторов). */
    private function lockPending(VolunteerApplication $application): VolunteerApplication
    {
        $app = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

        if ($app->status->value !== 'pending') {
            throw new BusinessRuleException(trans('ecocity.application_done', ['id' => $app->id]));
        }

        return $app;
    }
}
