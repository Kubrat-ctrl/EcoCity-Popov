@extends('layouts.app')
@section('title', 'Пользователи')
@section('content')
    <h1>Пользователи</h1>
    <form method="GET" action="{{ url('users') }}" class="filters">
        <div class="field"><label for="q">Поиск (имя, email, телефон)</label><input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}"></div>
        <div class="field"><label for="team">Команда</label>
            <select id="team" name="team">
                <option value="">Все</option>
                <option value="in" @selected(($filters['team'] ?? '') === 'in')>В команде</option>
                <option value="none" @selected(($filters['team'] ?? '') === 'none')>Без команды</option>
            </select></div>
        <div class="field"><label for="status">Статус</label>
            <select id="status" name="status">
                <option value="">Все</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Активен</option>
                <option value="blocked" @selected(($filters['status'] ?? '') === 'blocked')>Заблокирован</option>
            </select></div>
        <div class="field"><label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                @foreach(['created_desc' => 'Сначала новые', 'created_asc' => 'Сначала старые', 'name_asc' => 'Имя А–Я', 'name_desc' => 'Имя Я–А'] as $k => $l)
                    <option value="{{ $k }}" @selected(($filters['sort'] ?? 'created_desc') === $k)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="field"><button class="btn" type="submit">Применить</button></div>
    </form>
    <p><a class="btn btn-outline" href="{{ url('users/export.csv').'?'.http_build_query($filters) }}">Экспорт в CSV</a></p>

    <div class="table-wrap">
        <table>
            <caption class="visually-hidden">Список пользователей</caption>
            <thead><tr><th scope="col">Имя</th><th scope="col">Телефон</th><th scope="col">Email</th><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Регистрация</th><th scope="col">Действия</th></tr></thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ \App\Support\Phone::format($u->phone) }}</td>
                    <td>{{ $u->email }}</td>
                    <td>@if($u->activeMembership){{ $u->activeMembership->team->name }}@if($u->activeMembership->is_captain)<span class="pill">Капитан</span>@endif @else — @endif</td>
                    <td>{{ $u->is_blocked ? 'Заблокирован' : 'Активен' }}@if($u->is_blocked && $u->block_reason)<br><small>{{ $u->block_reason }}</small>@endif</td>
                    <td>{{ \App\Support\Tz::dt($u->created_at) }}</td>
                    <td>
                        @if($u->isAdmin())
                            <span class="muted">Администратор</span>
                        @elseif($u->is_blocked)
                            <form method="POST" action="{{ route('users.unblock', $u) }}">@csrf<button class="btn btn-outline" type="submit">Разблокировать<span class="visually-hidden"> {{ $u->name }}</span></button></form>
                        @else
                            <details>
                                <summary>Заблокировать<span class="visually-hidden"> {{ $u->name }}</span></summary>
                                <form method="POST" action="{{ route('users.block', $u) }}">
                                    @csrf
                                    <label for="reason-{{ $u->id }}">Причина</label>
                                    <input type="text" id="reason-{{ $u->id }}" name="reason" required maxlength="255">
                                    <button class="btn btn-danger" type="submit">Заблокировать</button>
                                </form>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Пользователи не найдены.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
