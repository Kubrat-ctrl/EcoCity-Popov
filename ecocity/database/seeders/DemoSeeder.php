<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\JoinRequest;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\AppNotification;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Демонстрационные данные по Приложению А. D — момент запуска сидера. */
class DemoSeeder extends Seeder
{
    /** @var array<int, User> */
    private array $u = [];

    /** @var array<string, Team> */
    private array $t = [];

    private User $admin;

    /** D+$days в $time (Asia/Almaty) → UTC */
    private function at(int $days, string $time = '00:00'): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return Carbon::now(config('ecocity.timezone'))->startOfDay()->addDays($days)->setTime($h, $m)->utc();
    }

    public function run(): void
    {
        $this->users();
        $this->teams();
        $this->requestsAndInvites();
        $this->events();
        $this->applications();
        $this->notifications();
    }

    private function users(): void
    {
        $names = [
            'Айдос Бекенов', 'Мадина Сериккызы', 'Ерлан Жумабаев', 'Алия Касымова', 'Данияр Оспанов',
            'Динара Ахметова', 'Тимур Нургалиев', 'Асель Кенжебаева', 'Нурлан Садыков', 'Камила Утегенова',
            'Руслан Абдрахманов', 'Салтанат Муратова', 'Бауыржан Тлеубаев', 'Гульнара Исаева', 'Арман Кайратов',
            'Жанна Алимова', 'Санжар Дюсенов', 'Айгерим Байжанова', 'Мирас Танатаров', 'Томирис Есимова',
            'Азамат Рахимов', 'Венера Серикбаева', 'Олжас Нуртазин', 'Лейла Хасенова', 'Кайрат Мусин',
            'Сабина Жаксылыкова', 'Ильяс Тулегенов', 'Зарина Омарова', 'Эльмира Байтурова', 'Радик Шакиров',
        ];

        $adminHash = Hash::make('adminpass');
        $admin2Hash = Hash::make('adminpass2');
        $userHash = Hash::make('userpass1');

        $this->admin = User::forceCreate([
            'name' => 'Администратор EcoCity', 'email' => 'admin@ecocity.wsk', 'phone' => '+77019000001',
            'password' => $adminHash, 'role' => UserRole::Admin,
        ]);
        User::forceCreate([
            'name' => 'Второй администратор', 'email' => 'admin2@ecocity.wsk', 'phone' => '+77019000002',
            'password' => $admin2Hash, 'role' => UserRole::Admin,
        ]);

        foreach ($names as $i => $name) {
            $n = $i + 1;
            $this->u[$n] = User::forceCreate([
                'name' => $name,
                'email' => sprintf('user%02d@ecocity.wsk', $n),
                'phone' => '+7701'.sprintf('%07d', 1000000 + $n * 137),
                'password' => $userHash,
                'role' => UserRole::User,
                'is_blocked' => $n === 30,
                'block_reason' => $n === 30 ? 'Нарушение правил сообщества' : null,
                'created_at' => $this->at(-60 - $n),
            ]);
        }
    }

    private function makeTeam(string $name, string $description, array $memberNums, int $captainNum, int $createdDaysAgo, array $joinedDaysAgo = []): void
    {
        $team = new Team(['name' => $name, 'description' => $description]);
        $team->created_at = $this->at(-$createdDaysAgo);
        $team->save();
        $this->t[$name] = $team;

        foreach ($memberNums as $n) {
            $m = new TeamMember(['team_id' => $team->id, 'user_id' => $this->u[$n]->id, 'joined_at' => $this->at(-($joinedDaysAgo[$n] ?? $createdDaysAgo))]);
            $m->is_captain = $n === $captainNum;
            $m->save();
        }
    }

    private function teams(): void
    {
        $this->makeTeam('Зелёный патруль', 'Убираем парки и скверы каждые выходные.', [1, 2, 3, 4, 5], 1, 40, [5 => 10]);
        $this->makeTeam('Чистый берег', 'Очищаем берега рек и озёр нашего города.', range(6, 12), 6, 35);
        $this->makeTeam('Эко-десант', 'Большая команда для масштабных акций.', range(13, 20), 13, 35);
        $this->makeTeam('Листопад', 'Небольшая дружная команда любителей природы.', [21, 22, 23], 21, 30);
        $this->makeTeam('Городские садовники', 'Озеленяем дворы и скверы.', [24, 25], 24, 30);
        $this->makeTeam('Одиночка', 'Пока в команде один человек.', [26], 26, 20);

        // Расформированная команда: в ней ранее состоял user27
        $old = new Team(['name' => 'Старая гвардия', 'description' => 'Команда расформирована.']);
        $old->created_at = $this->at(-60);
        $old->disbanded_at = $this->at(-30, '12:00');
        $old->save();
        $this->t['Старая гвардия'] = $old;
        $m = new TeamMember(['team_id' => $old->id, 'user_id' => $this->u[27]->id, 'joined_at' => $this->at(-60)]);
        $m->is_captain = true;
        $m->left_at = $this->at(-30, '12:00');
        $m->end_reason = 'disbanded';
        $m->save();
    }

    private function requestsAndInvites(): void
    {
        foreach ([[27, 'Листопад'], [28, 'Зелёный патруль'], [28, 'Эко-десант']] as [$n, $team]) {
            $r = new JoinRequest(['team_id' => $this->t[$team]->id, 'user_id' => $this->u[$n]->id]);
            $r->status = 'pending';
            $r->save();
        }

        $r = new JoinRequest(['team_id' => $this->t['Чистый берег']->id, 'user_id' => $this->u[29]->id]);
        $r->status = 'rejected';
        $r->decided_at = now()->subHours(2);
        $r->decided_by = $this->u[6]->id;
        $r->save();

        foreach ([
            ['TESTINVITE0000000000000000000000000000001', now()->addHours(72)],
            ['TESTINVITE0000000000000000000000000000002', now()->subHours(1)],
        ] as [$token, $expires]) {
            TeamInvite::forceCreate([
                'team_id' => $this->t['Чистый берег']->id,
                'created_by' => $this->u[6]->id,
                'token_hash' => TeamInvite::hashToken($token),
                'expires_at' => $expires,
                'max_uses' => 5,
                'uses' => 0,
            ]);
        }
    }

    private function history(Event $e, ?string $from, string $to, Carbon $when, ?string $comment = null): void
    {
        $h = new EventStatusHistory(['event_id' => $e->id, 'user_id' => $this->admin->id, 'comment' => $comment]);
        $h->from_status = $from;
        $h->to_status = $to;
        $h->created_at = $when;
        $h->save();
    }

    /** @param list<int> $memberNums участники снимка; $attendance: [номер => присутствовал] */
    private function register(Event $e, string $team, string $status, int $size, array $memberNums = [], array $attendance = []): void
    {
        $reg = new EventRegistration(['event_id' => $e->id, 'team_id' => $this->t[$team]->id, 'team_size' => $size]);
        $reg->status = $status;
        $reg->created_at = $reg->updated_at = now()->subDays(3);
        if ($status === 'confirmed') {
            $reg->confirmed_at = now()->subDays(3);
        }
        if ($status === 'waitlist') {
            $reg->waitlisted_at = now()->subDays(2);
        }
        if ($status === 'event_cancelled') {
            $reg->ended_at = now()->subDay();
            $reg->end_reason = 'Мероприятие отменено';
        }
        $reg->save();

        foreach ($memberNums as $n) {
            $m = new RegistrationMember(['registration_id' => $reg->id, 'user_id' => $this->u[$n]->id]);
            if ($attendance) {
                $m->attended = $attendance[$n];
                $m->attendance_marked_at = $this->at(-19, '12:00');
            }
            $m->save();
        }
    }

    private function events(): void
    {
        $dir = Direction::pluck('id', 'slug');
        $lorem = 'Приглашаем всех желающих принять участие в экологической акции. Мы предоставим перчатки, мешки и инвентарь, '
            .'а также организуем чаепитие для всех участников. Сбор участников — за 15 минут до начала мероприятия.';

        $defs = [
            1 => ['Субботник в Центральном парке', 'parks', 'open', [7, '10:00', 7, '14:00'], [-5, 5], 20, 'Астана, Центральный парк'],
            2 => ['Очистка берега реки Есиль', 'water', 'open', [7, '13:00', 7, '17:00'], [-5, 6], 15, 'Астана, набережная реки Есиль'],
            3 => ['Чистые улицы Старого города', 'streets', 'open', [12, '09:00', 12, '12:00'], [-3, 10], 10, 'Астана, ул. Бейбитшилик'],
            4 => ['Высадка деревьев в сквере Победы', 'greening', 'closed', [2, '10:00', 2, '15:00'], [-10, -1], 30, 'Астана, сквер Победы'],
            5 => ['Весенняя уборка набережной', 'water', 'finished', [-20, '10:00', -20, '13:00'], [-35, -22], 25, 'Астана, городская набережная'],
            6 => ['Эко-марафон', 'streets', 'cancelled', [15, '08:00', 15, '12:00'], [-10, 10], 50, 'Астана, проспект Республики'],
            7 => ['Озеленение школьного двора', 'greening', 'draft', [30, '10:00', 30, '13:00'], [5, 25], 20, 'Астана, школа №15'],
            8 => ['Уборка лесопарка', 'parks', 'open', [25, '10:00', 25, '14:00'], [2, 20], 40, 'Астана, Ботанический сад'],
        ];

        $ev = [];
        foreach ($defs as $no => [$title, $d, $status, [$sd, $st, $ed, $et], [$rs, $re], $cap, $addr]) {
            $e = new Event([
                'title' => $title,
                'direction_id' => $dir[$d],
                'description' => $lorem,
                'starts_at' => $this->at($sd, $st),
                'ends_at' => $this->at($ed, $et),
                'address' => $addr,
                'capacity' => $cap,
                'reg_starts_at' => $this->at($rs, '09:00'),
                'reg_ends_at' => $this->at($re, '18:00'),
            ]);
            $e->status = $status;
            if ($status === 'cancelled') {
                $e->cancel_reason = 'Неблагоприятный прогноз погоды: штормовое предупреждение';
            }
            $e->save();
            $ev[$no] = $e;
        }

        // История статусов
        foreach ([1 => -6, 2 => -6, 3 => -4, 8 => -3] as $no => $days) {
            $this->history($ev[$no], 'draft', 'open', $this->at($days, '11:00'));
        }
        $this->history($ev[4], 'draft', 'open', $this->at(-11, '11:00'));
        $this->history($ev[4], 'open', 'closed', $this->at(-1, '18:00'));
        $this->history($ev[5], 'draft', 'open', $this->at(-36, '11:00'));
        $this->history($ev[5], 'open', 'closed', $this->at(-22, '18:00'));
        $this->history($ev[5], 'closed', 'finished', $this->at(-20, '13:30'));
        $this->history($ev[6], 'draft', 'open', $this->at(-11, '11:00'));
        $this->history($ev[6], 'open', 'cancelled', $this->at(-1, '10:00'), 'Неблагоприятный прогноз погоды: штормовое предупреждение');

        // Регистрации
        $this->register($ev[1], 'Зелёный патруль', 'confirmed', 5, [1, 2, 3, 4, 5]);
        $this->register($ev[1], 'Чистый берег', 'confirmed', 7, range(6, 12));
        $this->register($ev[2], 'Эко-десант', 'confirmed', 8, range(13, 20));
        $this->register($ev[3], 'Эко-десант', 'confirmed', 8, range(13, 20));
        $this->register($ev[3], 'Зелёный патруль', 'waitlist', 5);
        $this->register($ev[4], 'Листопад', 'confirmed', 3, [21, 22, 23]);
        $this->register($ev[4], 'Городские садовники', 'confirmed', 2, [24, 25]);
        $this->register($ev[5], 'Зелёный патруль', 'confirmed', 4, [1, 2, 3, 4], [1 => true, 2 => true, 3 => true, 4 => true]);
        $this->register($ev[5], 'Эко-десант', 'confirmed', 8, range(13, 20), array_combine(range(13, 20), array_map(fn ($n) => ! in_array($n, [19, 20]), range(13, 20))));
        $this->register($ev[6], 'Чистый берег', 'event_cancelled', 7);
    }

    private function applications(): void
    {
        $dir = Direction::pluck('id', 'slug');
        $rows = [
            ['Айдар Нурланов', 'aidar.n@example.kz', '+77025550101', 'individual', null, 'parks', ['weekend'], 'pending', null],
            ['Мария Ковалёва', 'maria.k@example.kz', '+77025550102', 'team', 'Листопад', 'greening', ['weekday_evening', 'weekend'], 'pending', null],
            ['Дамир Сеитов', 'damir.s@example.kz', '+77025550103', 'team', 'Новые лица', 'water', ['weekday_morning'], 'pending', null],
            [$this->u[29]->name, $this->u[29]->email, $this->u[29]->phone, 'individual', null, 'streets', ['weekend'], 'approved', null],
            ['Олег Петров', 'oleg.p@example.kz', '+77025550104', 'individual', null, 'parks', ['weekday_morning'], 'rejected', 'Не удалось подтвердить контактные данные заявителя.'],
        ];

        foreach ($rows as [$name, $email, $phone, $format, $team, $d, $slots, $status, $reason]) {
            $a = new VolunteerApplication([
                'name' => $name, 'email' => $email, 'phone' => $phone, 'format' => $format, 'team_name' => $team,
                'direction_id' => $dir[$d], 'time_slots' => $slots, 'consent' => true, 'ip' => '127.0.0.1',
                'comment' => null,
            ]);
            $a->status = $status;
            $a->created_at = $a->updated_at = now()->subDays(5);
            if ($status !== 'pending') {
                $a->reviewed_by = $this->admin->id;
                $a->reviewed_at = now()->subDays(4);
                $a->reject_reason = $reason;
            }
            if ($status === 'approved') {
                $a->user_id = $this->u[29]->id;
            }
            $a->save();
        }
    }

    private function notifications(): void
    {
        $items = [
            ['Новая заявка на вступление в вашу команду от «'.$this->u[28]->name.'».', false],
            ['Ваша команда зарегистрирована на мероприятие «Субботник в Центральном парке».', false],
            ['Добро пожаловать в EcoCity!', true],
        ];

        foreach ($items as $i => [$text, $read]) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => AppNotification::class,
                'notifiable_type' => User::class,
                'notifiable_id' => $this->u[1]->id,
                'data' => json_encode(['message' => $text, 'url' => null], JSON_UNESCAPED_UNICODE),
                'read_at' => $read ? now() : null,
                'created_at' => now()->subHours(10 - $i),
                'updated_at' => now()->subHours(10 - $i),
            ]);
        }
    }
}
