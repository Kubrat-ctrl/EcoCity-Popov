<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlockUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserBlockService;
use App\Services\UserListService;
use App\Support\Phone;
use App\Support\Tz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    private const FILTERS = ['q', 'team', 'status', 'sort'];

    public function index(Request $request, UserListService $list)
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->only(self::FILTERS);
        $users = $list->query($filters)->paginate(15)->withQueryString();

        return view('users.index', compact('users', 'filters'));
    }

    public function export(Request $request, UserListService $list)
    {
        Gate::authorize('viewAny', User::class);

        $query = $list->query($request->only(self::FILTERS));
        AuditLogger::log('users_exported', null, null, $request->only(self::FILTERS));

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM для Excel
            fputcsv($out, ['Имя', 'Телефон', 'Электронная почта', 'Команда', 'Капитан', 'Статус', 'Дата регистрации'], ';');

            foreach ($query->lazy(500) as $u) {
                $m = $u->activeMembership;
                fputcsv($out, [
                    $u->name, Phone::format($u->phone), $u->email,
                    $m?->team?->name ?? '', $m ? ($m->is_captain ? 'Да' : 'Нет') : '',
                    $u->is_blocked ? 'Заблокирован' : 'Активен', Tz::dt($u->created_at),
                ], ';');
            }
            fclose($out);
        }, 'users-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function block(BlockUserRequest $request, User $user, UserBlockService $service)
    {
        Gate::authorize('block', $user);
        $service->block($user, $request->user(), $request->validated('reason'));

        return back()->with('success', "Пользователь «{$user->name}» заблокирован.");
    }

    public function unblock(Request $request, User $user, UserBlockService $service)
    {
        Gate::authorize('block', $user);
        $service->unblock($user);

        return back()->with('success', "Пользователь «{$user->name}» разблокирован.");
    }
}
