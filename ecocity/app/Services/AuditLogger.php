<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    private const HIDDEN = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token', 'token_hash'];

    public static function log(string $action, ?Model $object = null, ?array $old = null, ?array $new = null, ?int $userId = null): void
    {
        AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'object_type' => $object ? class_basename($object) : null,
            'object_id' => $object?->getKey(),
            'old_values' => $old === null ? null : array_diff_key($old, array_flip(self::HIDDEN)),
            'new_values' => $new === null ? null : array_diff_key($new, array_flip(self::HIDDEN)),
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
