<?php

namespace App\Services;

use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class VolunteerService
{
    public function tooManyFromIp(string $ip): bool
    {
        return VolunteerApplication::where('ip', $ip)->where('created_at', '>', now()->subHour())->count()
            >= (int) config('ecocity.volunteer_form_rate_limit');
    }

    public function submit(array $data, string $ip): VolunteerApplication
    {
        return DB::transaction(function () use ($data, $ip) {
            $app = new VolunteerApplication([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
                'format' => $data['format'], 'team_name' => $data['format'] === 'team' ? $data['team_name'] : null,
                'direction_id' => $data['direction_id'], 'time_slots' => array_values($data['time_slots']),
                'comment' => $data['comment'] ?? null, 'consent' => true, 'ip' => $ip,
            ]);
            $app->save();

            Notification::send(
                User::where('role', 'admin')->get(),
                new AppNotification("Новая заявка волонтёра №{$app->id}: {$app->name}.", url('applications/'.$app->id))
            );
            AuditLogger::log('volunteer_application_created', $app, null, ['email' => $app->email], null);

            return $app;
        });
    }
}
