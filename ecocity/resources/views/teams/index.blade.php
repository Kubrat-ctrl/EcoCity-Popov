@extends('layouts.app')
@section('title', 'Команды')
@section('description', 'Команды волонтёров EcoCity: найдите свою команду или создайте новую и приглашайте друзей на экологические мероприятия.')
@section('content')
    <h1>Команды</h1>
    @can('create', \App\Models\Team::class)
        <p><a class="btn" href="{{ url('teams/new') }}">Создать команду</a></p>
    @endcan

    <form method="GET" action="{{ url('teams') }}" class="filters">
        <div class="field"><label for="q">Поиск по названию</label><input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}"></div>
        <div class="field"><label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                @foreach(['name_asc' => 'Название А–Я', 'name_desc' => 'Название Я–А', 'members_desc' => 'Больше участников', 'members_asc' => 'Меньше участников'] as $k => $l)
                    <option value="{{ $k }}" @selected(($filters['sort'] ?? 'name_asc') === $k)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="field"><label><input type="checkbox" name="free" value="1" @checked(($filters['free'] ?? '') === '1')> Есть свободные места</label></div>
        @if(auth()->user()->isAdmin())
            <div class="field"><label><input type="checkbox" name="disbanded" value="1" @checked(($filters['disbanded'] ?? '') === '1')> Показать расформированные</label></div>
        @endif
        <div class="field"><button class="btn" type="submit">Применить</button></div>
    </form>

    <div class="table-wrap">
        <table>
            <caption class="visually-hidden">Список команд</caption>
            <thead><tr><th scope="col">Название</th><th scope="col">Капитан</th><th scope="col">Участники</th><th scope="col">Мероприятия</th></tr></thead>
            <tbody>
            @forelse($teams as $t)
                <tr>
                    <th scope="row"><a href="{{ url('teams/'.$t->id) }}">{{ $t->name }}</a>@if($t->isDisbanded())<span class="pill">Расформирована</span>@endif</th>
                    <td>{{ $t->captainMembership?->user?->name ?? '—' }}</td>
                    <td>{{ $t->members_count }} из {{ config('ecocity.max_team_size') }}</td>
                    <td>{{ $t->events_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Команды не найдены.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $teams->links() }}
@endsection
