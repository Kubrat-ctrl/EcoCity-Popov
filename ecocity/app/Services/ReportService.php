<?php

namespace App\Services;

use App\Models\Event;
use App\Support\Tz;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Отчёты строятся агрегирующими SQL-запросами (GROUP BY), без перебора записей в PHP. */
class ReportService
{
    /** @return array{0: string, 1: string, 2: Carbon, 3: Carbon} from, to (даты Asia/Almaty), границы в UTC [from, to) */
    public function period(array $f): array
    {
        $tz = config('ecocity.timezone');
        $from = $f['from'] ?? now($tz)->subDays(60)->format('Y-m-d');
        $to = $f['to'] ?? now($tz)->addDays(60)->format('Y-m-d');

        return [$from, $to, Tz::fromInput($from.' 00:00'), Tz::fromInput($to.' 00:00')->addDay()];
    }

    public function summary(Carbon $a, Carbon $b): array
    {
        $base = fn () => DB::table('events as e')->where('e.status', '!=', 'draft')->where('e.starts_at', '>=', $a)->where('e.starts_at', '<', $b);

        $rows = $base()->join('directions as d', 'd.id', '=', 'e.direction_id')
            ->groupBy('d.id', 'd.name')->orderBy('d.name')
            ->selectRaw("d.id, d.name, COUNT(*) AS total, SUM(e.status='open') AS s_open, SUM(e.status='closed') AS s_closed, SUM(e.status='finished') AS s_finished, SUM(e.status='cancelled') AS s_cancelled")
            ->get()->keyBy('id');

        $seats = DB::table('event_registrations')->where('status', 'confirmed')->groupBy('event_id')->selectRaw('event_id, SUM(team_size) AS occ');
        $fill = $base()->leftJoinSub($seats, 'o', 'o.event_id', '=', 'e.id')
            ->whereIn('e.status', ['open', 'closed', 'finished'])
            ->groupBy('e.direction_id')
            ->selectRaw('e.direction_id, AVG(COALESCE(o.occ, 0) / e.capacity * 100) AS fill')
            ->pluck('fill', 'direction_id');

        $people = $base()->join('event_registrations as r', 'r.event_id', '=', 'e.id')->leftJoin('registration_members as m', 'm.registration_id', '=', 'r.id')
            ->where('r.status', 'confirmed')->groupBy('e.direction_id')
            ->selectRaw('e.direction_id, COUNT(DISTINCT r.team_id) AS teams, COUNT(DISTINCT m.user_id) AS people')
            ->get()->keyBy('direction_id');

        $att = $base()->join('event_registrations as r', 'r.event_id', '=', 'e.id')->join('registration_members as m', 'm.registration_id', '=', 'r.id')
            ->where('e.status', 'finished')->where('r.status', 'confirmed')->whereNotNull('m.attended')->groupBy('e.direction_id')
            ->selectRaw('e.direction_id, SUM(m.attended = 1) AS present, COUNT(*) AS marked')
            ->get()->keyBy('direction_id');

        return $rows->map(function ($r) use ($fill, $people, $att) {
            $p = $people[$r->id] ?? null;
            $t = $att[$r->id] ?? null;

            return [
                'name' => $r->name, 'total' => (int) $r->total,
                'open' => (int) $r->s_open, 'closed' => (int) $r->s_closed, 'finished' => (int) $r->s_finished, 'cancelled' => (int) $r->s_cancelled,
                'teams' => (int) ($p->teams ?? 0), 'people' => (int) ($p->people ?? 0),
                'fill' => isset($fill[$r->id]) ? round((float) $fill[$r->id], 1) : null,
                'attendance' => $t && $t->marked > 0 ? round($t->present / $t->marked * 100, 1) : null,
            ];
        })->values()->all();
    }

    public function topVolunteers(Carbon $a, Carbon $b)
    {
        return DB::table('registration_members as m')
            ->join('event_registrations as r', 'r.id', '=', 'm.registration_id')
            ->join('events as e', 'e.id', '=', 'r.event_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.attended', 1)->where('e.status', 'finished')
            ->where('e.starts_at', '>=', $a)->where('e.starts_at', '<', $b)
            ->groupBy('u.id', 'u.name')->orderByDesc('visits')->orderBy('u.name')->limit(10)
            ->selectRaw('u.id, u.name, COUNT(*) AS visits')->get();
    }

    public function eventsInPeriod(Carbon $a, Carbon $b)
    {
        return Event::query()->where('status', '!=', 'draft')->where('starts_at', '>=', $a)->where('starts_at', '<', $b)
            ->orderByDesc('starts_at')->orderBy('id')->paginate(15)->withQueryString();
    }

    /** Данные отчёта по мероприятию: регистрации с составом из снимка (2 запроса + событие). */
    public function eventReport(Event $event): array
    {
        $event->loadMissing('direction');
        $regs = $event->registrations()->where('status', 'confirmed')->with(['team:id,name', 'members.user:id,name,phone,email'])->orderBy('id')->get();

        $taken = (int) $regs->sum('team_size');
        $members = $regs->flatMap->members;
        $marked = $members->whereNotNull('attended');
        $present = $marked->where('attended', true)->count();

        return [
            'event' => $event, 'regs' => $regs,
            'totals' => [
                'teams' => $regs->count(), 'people' => $members->count(), 'taken' => $taken, 'capacity' => $event->capacity,
                'fill' => round($taken / max(1, $event->capacity) * 100, 1),
                'present' => $present, 'marked' => $marked->count(),
                'attendance' => $marked->count() > 0 ? round($present / $marked->count() * 100, 1) : null,
            ],
        ];
    }
}
