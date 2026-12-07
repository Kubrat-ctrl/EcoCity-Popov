<?php

namespace Database\Seeders;

use App\Models\Direction;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Нагрузочные данные (не вызывается по умолчанию):
 * php artisan db:seed --class=LoadTestSeeder
 * 2000 пользователей, 300 команд, 200 мероприятий с регистрациями.
 */
class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $hash = Hash::make('userpass1');

        $rows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $rows[] = [
                'name' => "Нагрузочный Пользователь $i", 'phone' => '+7702'.sprintf('%07d', $i),
                'email' => "load$i@ecocity.wsk", 'password' => $hash, 'role' => 'user',
                'is_blocked' => 0, 'must_change_password' => 0,
                'created_at' => $now->copy()->subMinutes(2000 - $i), 'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }
        $userIds = DB::table('users')->where('email', 'like', 'load%@ecocity.wsk')->orderBy('id')->pluck('id')->all();

        // 300 команд: размер 2..10, всего <= 2000 участников
        $teamRows = [];
        for ($t = 1; $t <= 300; $t++) {
            $name = "Нагрузка команда $t";
            $teamRows[] = ['name' => $name, 'name_key' => mb_strtolower($name), 'description' => 'Команда для проверки производительности.',
                'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('teams')->insert($teamRows);
        $teamIds = DB::table('teams')->where('name', 'like', 'Нагрузка команда %')->orderBy('id')->pluck('id')->all();

        $memberRows = [];
        $teamUsers = [];
        $pos = 0;
        foreach ($teamIds as $idx => $teamId) {
            $size = 2 + ($idx % 9);
            for ($k = 0; $k < $size; $k++) {
                $uid = $userIds[$pos++];
                $teamUsers[$teamId][] = $uid;
                $memberRows[] = ['team_id' => $teamId, 'user_id' => $uid, 'is_captain' => $k === 0 ? 1 : 0,
                    'joined_at' => $now, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        foreach (array_chunk($memberRows, 500) as $chunk) {
            DB::table('team_members')->insert($chunk);
        }

        // 200 мероприятий (каждое в свой день: пересечений нет)
        $dirIds = Direction::pluck('id')->all();
        $eventRows = [];
        for ($i = 0; $i < 200; $i++) {
            $day = $i - 100;
            $start = Carbon::now(config('ecocity.timezone'))->startOfDay()->addDays($day)->setTime(10, 0)->utc();
            $eventRows[] = [
                'title' => 'Нагрузочное мероприятие '.($i + 1), 'direction_id' => $dirIds[$i % count($dirIds)],
                'description' => 'Мероприятие для проверки производительности списков и отчётов.',
                'starts_at' => $start, 'ends_at' => $start->copy()->addHours(4), 'address' => 'Астана, тестовый адрес '.($i + 1),
                'capacity' => 40 + ($i % 7) * 10, 'reg_starts_at' => $start->copy()->subDays(14), 'reg_ends_at' => $start->copy()->subDay(),
                'status' => $day < 0 ? 'finished' : 'open', 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('events')->insert($eventRows);
        $events = DB::table('events')->where('title', 'like', 'Нагрузочное мероприятие %')->orderBy('id')->get();

        // регистрации: по 8 команд на мероприятие
        $regRows = [];
        $meta = [];
        foreach ($events as $i => $event) {
            $used = 0;
            for ($k = 0; $k < 8; $k++) {
                $teamId = $teamIds[($i * 7 + $k * 13) % 300];
                $size = count($teamUsers[$teamId]);
                $fits = $used + $size <= $event->capacity;
                $finished = $event->status === 'finished';
                $status = $fits ? 'confirmed' : ($finished ? 'waitlist_expired' : 'waitlist');
                if ($fits) {
                    $used += $size;
                }
                $regRows[] = ['event_id' => $event->id, 'team_id' => $teamId, 'status' => $status, 'team_size' => $size,
                    'waitlisted_at' => $status === 'confirmed' ? null : $now, 'confirmed_at' => $status === 'confirmed' ? $now : null,
                    'created_at' => $now, 'updated_at' => $now];
                $meta[$event->id.'-'.$teamId] = $finished;
            }
        }
        foreach (array_chunk($regRows, 500) as $chunk) {
            DB::table('event_registrations')->insert($chunk);
        }

        $memberRows = [];
        $regs = DB::table('event_registrations')->where('status', 'confirmed')
            ->whereIn('event_id', $events->pluck('id'))->get(['id', 'event_id', 'team_id']);
        foreach ($regs as $reg) {
            $finished = $meta[$reg->event_id.'-'.$reg->team_id];
            foreach ($teamUsers[$reg->team_id] as $uid) {
                $memberRows[] = ['registration_id' => $reg->id, 'user_id' => $uid,
                    'attended' => $finished ? (mt_rand(1, 10) > 2 ? 1 : 0) : null,
                    'attendance_marked_at' => $finished ? $now : null];
            }
        }
        foreach (array_chunk($memberRows, 1000) as $chunk) {
            DB::table('registration_members')->insert($chunk);
        }
    }
}
