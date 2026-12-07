<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TeamListService
{
    public const SORTS = [
        'name_asc' => ['name', 'asc'], 'name_desc' => ['name', 'desc'],
        'members_desc' => ['members_count', 'desc'], 'members_asc' => ['members_count', 'asc'],
    ];

    /** Фиксированное число запросов независимо от числа команд (withCount + with). */
    public function query(array $f, User $viewer): Builder
    {
        $q = Team::query()
            ->with('captainMembership.user:id,name')
            ->withCount([
                'activeMembers as members_count',
                'registrations as events_count' => fn ($r) => $r->where('status', 'confirmed'),
            ]);

        // расформированные видит только администратор и только по фильтру
        if (! ($viewer->isAdmin() && ($f['disbanded'] ?? '') === '1')) {
            $q->active();
        }

        if (($s = trim((string) ($f['q'] ?? ''))) !== '') {
            $q->where('name', 'like', '%'.addcslashes($s, '%_\\').'%');
        }

        if (($f['free'] ?? '') === '1') {
            $q->active()->whereRaw(
                '(select count(*) from team_members where team_members.team_id = teams.id and team_members.left_at is null) < ?',
                [(int) config('ecocity.max_team_size')]
            );
        }

        [$col, $dir] = self::SORTS[$f['sort'] ?? ''] ?? self::SORTS['name_asc'];

        return $q->orderBy($col, $dir)->orderBy('name')->orderBy('id');
    }
}
