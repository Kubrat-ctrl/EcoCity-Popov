@extends('layouts.app')
@section('title', 'Экологические мероприятия')
@section('description', 'Экологические мероприятия EcoCity: уборка парков и берегов, озеленение территорий. Выберите мероприятие и зарегистрируйте свою команду.')
@push('head')<link rel="stylesheet" href="{{ asset('css/events.css') }}">@endpush
@section('content')
    <h1>Экологические мероприятия</h1>
    <p class="lead">Субботники, очистка берегов, высадка деревьев. Участие — только в составе команды.</p>
    @can('create', \App\Models\Event::class)
        <p><a class="btn" href="{{ url('events/new') }}">Создать мероприятие</a></p>
    @endcan

    <form method="GET" action="{{ url('events') }}" class="filters">
        <div class="field"><label for="q">Поиск по названию и адресу</label><input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}"></div>
        <div class="field"><label for="direction">Направление</label>
            <select id="direction" name="direction">
                <option value="">Все направления</option>
                @foreach($directions as $d)
                    <option value="{{ $d->id }}" @selected((string) ($filters['direction'] ?? '') === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select></div>
        <div class="field"><label for="status">Статус</label>
            <select id="status" name="status">
                <option value="">Любой статус</option>
                @foreach(\App\Enums\EventStatus::cases() as $s)
                    @if($s->value !== 'draft' || auth()->user()?->isAdmin())
                        <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                    @endif
                @endforeach
            </select></div>
        <div class="field"><label for="from">Проведение с</label><input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div class="field"><label for="to">Проведение по</label><input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        <div class="field"><label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                @foreach(\App\Services\EventListService::SORTS as $k => $l)
                    <option value="{{ $k }}" @selected(($filters['sort'] ?? 'date') === $k)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="field check"><input type="checkbox" id="free" name="free" value="1" @checked(($filters['free'] ?? '') === '1')><label for="free">Только со свободными местами</label></div>
        <div class="field"><button class="btn" type="submit">Применить</button> <a class="btn btn-outline" href="{{ url('events') }}">Сбросить</a></div>
    </form>

    @if($events->isEmpty())
        <p class="card muted">Мероприятия по заданным условиям не найдены.</p>
    @else
        <div class="cards">
            @foreach($events as $event)
                @include('partials.event-card', ['event' => $event, 'regStatus' => $teamRegs->get($event->id)])
            @endforeach
        </div>
    @endif
    {{ $events->links() }}
@endsection
