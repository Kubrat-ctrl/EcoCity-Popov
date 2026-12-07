<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Tz;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Список мероприятий /events: фильтры, поиск, сортировка. Число SQL-запросов не зависит от количества записей. */
class EventListService
{
    public const SORTS = [
        'date' => 'По дате проведения',
        'seats_desc' => 'Больше свободных мест',
        'seats_asc' => 'Меньше свободных мест',
    ];

    public function query(array $f, ?User $viewer): Builder
    {
        $isAdmin = (bool) $viewer?->isAdmin();
        $q = Event::query()->with('direction')->withSeats();

        if (! $isAdmin) {
            $q->where('status', '!=', EventStatus::Draft->value);
        }
        if (! empty($f['direction']) && ctype_digit((string) $f['direction'])) {
            $q->where('direction_id', (int) $f['direction']);
        }
        $status = EventStatus::tryFrom((string) ($f['status'] ?? ''));
        if ($status && ($isAdmin || $status !== EventStatus::Draft)) {
            $q->where('status', $status->value);
        }
        if ($from = $this->day($f['from'] ?? null)) {
            $q->where('starts_at', '>=', $from);
        }
        if ($to = $this->day($f['to'] ?? null)) {
            $q->where('starts_at', '<', $to->copy()->addDay());
        }
        if (($term = trim((string) ($f['q'] ?? ''))) !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('address', 'like', $like));
        }
        if (($f['free'] ?? '') === '1') {
            $q->whereRaw("capacity > COALESCE((SELECT SUM(team_size) FROM event_registrations r WHERE r.event_id = events.id AND r.status = 'confirmed'), 0)");
        }

        return match ($f['sort'] ?? 'date') {
            'seats_desc' => $q->orderByRaw('(capacity - COALESCE(seats_taken, 0)) DESC')->orderBy('starts_at')->orderBy('id'),
            'seats_asc' => $q->orderByRaw('(capacity - COALESCE(seats_taken, 0)) ASC')->orderBy('starts_at')->orderBy('id'),
            default => $this->byDate($q),
        };
    }

    /** Сначала ближайшие предстоящие, затем прошедшие в обратном порядке. */
    private function byDate(Builder $q): Builder
    {
        $now = now()->utc()->format('Y-m-d H:i:s');

        return $q->orderByRaw('(starts_at < ?) ASC', [$now])
            ->orderByRaw('CASE WHEN starts_at >= ? THEN starts_at END ASC', [$now])
            ->orderByRaw('CASE WHEN starts_at < ? THEN starts_at END DESC', [$now])
            ->orderBy('id');
    }

    /** Начало дня (Asia/Almaty) в UTC или null при неверном формате. */
    private function day(?string $value)
    {
        return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? Tz::fromInput($value.'T00:00') : null;
    }

    public function directions(): Collection
    {
        return Direction::orderBy('name')->get(['id', 'name']);
    }

    /** Статус регистрации команды капитана на мероприятия страницы (один запрос): event_id => регистрация. */
    public function teamRegistrations(?User $viewer, iterable $events): Collection
    {
        $teamId = $viewer && ! $viewer->isAdmin() ? app(EventRegistrationService::class)->captainTeam($viewer)?->id : null;
        if (! $teamId) {
            return collect();
        }
        $ids = collect($events)->pluck('id');

        return EventRegistration::where('team_id', $teamId)->whereIn('event_id', $ids)->orderBy('id')->get()
            ->groupBy('event_id')
            ->map(fn ($regs) => $regs->first(fn ($r) => $r->status->isActive()) ?? $regs->last());
    }
}
