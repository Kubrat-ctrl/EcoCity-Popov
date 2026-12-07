<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\Tz;
use Illuminate\Database\Eloquent\Builder;

class AuditListService
{
    public function query(array $f): Builder
    {
        $q = AuditLog::query()->with('user:id,name,email');

        if (($u = trim((string) ($f['user'] ?? ''))) !== '') {
            if (mb_strtolower($u) === 'система') {
                $q->whereNull('user_id');
            } else {
                $like = '%'.addcslashes($u, '%_\\').'%';
                $q->whereIn('user_id', fn ($s) => $s->select('id')->from('users')->where('name', 'like', $like)->orWhere('email', 'like', $like));
            }
        }
        if (! empty($f['object_type'])) {
            $q->where('object_type', $f['object_type']);
        }
        if (! empty($f['action'])) {
            $q->where('action', $f['action']);
        }
        if (! empty($f['from'])) {
            $q->where('created_at', '>=', Tz::fromInput($f['from'].' 00:00'));
        }
        if (! empty($f['to'])) {
            $q->where('created_at', '<', Tz::fromInput($f['to'].' 00:00')->addDay());
        }

        return $q->orderByDesc('id');
    }

    public function actions(): array
    {
        return AuditLog::query()->distinct()->orderBy('action')->pluck('action')->all();
    }

    public function objectTypes(): array
    {
        return AuditLog::query()->whereNotNull('object_type')->distinct()->orderBy('object_type')->pluck('object_type')->all();
    }
}
