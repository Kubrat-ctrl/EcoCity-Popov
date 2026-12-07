<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserBlockService
{
    public function __construct(private TeamMembershipService $membership)
    {
    }

    public function block(User $target, User $admin, string $reason): void
    {
        if ($target->isAdmin()) {
            throw new BusinessRuleException('Нельзя заблокировать администратора.');
        }
        if ($target->is_blocked) {
            throw new BusinessRuleException('Пользователь уже заблокирован.');
        }

        DB::transaction(function () use ($target, $admin, $reason) {
            // исключение из команды — по тем же правилам, что и обычный выход (раздел 5.5);
            // если правила запрещают, выбрасывается исключение и блокировка не выполняется
            $this->membership->removeForBlock($target, $admin);

            $target->is_blocked = true;
            $target->block_reason = $reason;
            $target->save();
            DB::table('sessions')->where('user_id', $target->id)->delete();
            AuditLogger::log('user_blocked', $target, ['is_blocked' => false], ['is_blocked' => true, 'reason' => $reason]);
        });
    }

    public function unblock(User $target): void
    {
        DB::transaction(function () use ($target) {
            $target->is_blocked = false;
            $target->block_reason = null;
            $target->save();
            AuditLogger::log('user_unblocked', $target, ['is_blocked' => true], ['is_blocked' => false]);
        });
    }
}
