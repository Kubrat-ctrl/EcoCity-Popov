<?php

namespace App\Services;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;

class UserListService
{
    public const SORTS = [
        'created_desc' => ['created_at', 'desc'], 'created_asc' => ['created_at', 'asc'],
        'name_asc' => ['name', 'asc'], 'name_desc' => ['name', 'desc'],
    ];

    public function query(array $f): Builder
    {
        $q = User::query()->with('activeMembership.team');

        if (($s = trim((string) ($f['q'] ?? ''))) !== '') {
            $like = '%'.addcslashes($s, '%_\\').'%';
            $digits = preg_replace('/\D+/', '', $s);
            $norm = Phone::normalize($s);

            $q->where(function ($w) use ($like, $digits, $norm) {
                $w->where('name', 'like', $like)->orWhere('email', 'like', $like);
                if ($norm) {
                    $w->orWhere('phone', $norm);
                } elseif (strlen($digits) >= 3) {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
            });
        }

        match ($f['team'] ?? '') {
            'in' => $q->whereHas('activeMembership'),
            'none' => $q->whereDoesntHave('activeMembership'),
            default => null,
        };

        match ($f['status'] ?? '') {
            'active' => $q->where('is_blocked', false),
            'blocked' => $q->where('is_blocked', true),
            default => null,
        };

        [$col, $dir] = self::SORTS[$f['sort'] ?? ''] ?? self::SORTS['created_desc'];

        return $q->orderBy($col, $dir)->orderBy('id');
    }
}
