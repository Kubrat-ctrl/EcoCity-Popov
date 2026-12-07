@extends('layouts.app')
@section('title', $event->title)
@section('description', $event->shortDescription(160))
@section('og_image', $event->imageUrl('1200'))
@push('head')<link rel="stylesheet" href="{{ asset('css/events.css') }}">@endpush
@section('content')
    <article>
        <p class="breadcrumb"><a href="{{ url('events') }}">← Все мероприятия</a></p>
        <h1>{{ $event->title }}</h1>
        <p class="event-meta"><span class="pill">{{ $event->direction->name }}</span> <span class="pill status">{{ $event->status->label() }}</span></p>

        @if($event->status->value === 'cancelled')
            <div class="flash flash-error" role="status"><strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}</div>
        @endif

        <div class="event-layout">
            <div>
                <img class="event-hero" src="{{ $event->imageUrl('1200') }}" alt="" width="1200" height="675">
                <section class="card">
                    <h2>Описание</h2>
                    <p class="prewrap">{{ $event->description }}</p>
                </section>
            </div>

            <aside>
                <section class="card">
                    <h2>Информация</h2>
                    <dl class="facts">
                        <dt>Дата и время</dt><dd>{{ \App\Support\Tz::dt($event->starts_at) }} — {{ \App\Support\Tz::dt($event->ends_at) }}</dd>
                        <dt>Продолжительность</dt><dd>{{ $duration }}</dd>
                        <dt>Место</dt><dd>{{ $event->address }}</dd>
                        <dt>Направление</dt><dd>{{ $event->direction->name }}</dd>
                        <dt>Места</dt><dd>Занято {{ $event->taken() }}, свободно {{ $event->free() }} (всего {{ $event->capacity }})</dd>
                        <dt>Регистрация</dt><dd>{{ \App\Support\Tz::dt($event->reg_starts_at) }} — {{ \App\Support\Tz::dt($event->reg_ends_at) }}</dd>
                        <dt>Лист ожидания</dt><dd>{{ $waitlistCount }} (команд в очереди)</dd>
                    </dl>
                </section>

                <section class="card" aria-labelledby="reg-title">
                    <h2 id="reg-title">Участие команды</h2>
                    @switch($state)
                        @case('guest')
                            <p>Чтобы зарегистрировать команду, <a href="{{ route('login') }}">войдите</a> или <a href="{{ route('register') }}">зарегистрируйтесь</a>.</p>
                            @break
                        @case('admin')
                            <p class="muted">Администратор управляет мероприятием в блоке ниже.</p>
                            @break
                        @case('noteam')
                            <p>Участие возможно только в составе команды. <a href="{{ url('teams') }}">Найдите команду</a> или создайте свою.</p>
                            @break
                        @case('member')
                            @if($myReg)
                                <p>Команда «{{ $team->name }}»: <strong>{{ $myReg->status->label() }}</strong>.</p>
                                @if($myReg->status->value === 'confirmed')
                                    <p>{{ $inRoster ? 'Вы входите в состав регистрации.' : 'Вы не входите в состав этой регистрации.' }}</p>
                                @endif
                            @else
                                <p>Команда «{{ $team->name }}» не зарегистрирована на это мероприятие. Регистрацию выполняет капитан.</p>
                            @endif
                            @break
                        @case('captain')
                            @if($myReg)
                                <p>Команда «{{ $team->name }}»: <strong>{{ $myReg->status->label() }}</strong> ({{ $myReg->team_size }} чел.).</p>
                                @if($position)<p>Позиция в листе ожидания: <strong>{{ $position }}</strong>.</p>@endif
                                @if($phase === 'open' || $phase === 'not_started')
                                    <form method="POST" action="{{ route('registrations.cancel', $myReg) }}">@csrf
                                        <button class="btn btn-danger" type="submit">{{ $myReg->status->value === 'waitlist' ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}</button>
                                    </form>
                                @else
                                    <p class="muted">Регистрация закрыта: отменить участие может только администратор.</p>
                                @endif
                            @else
                                @if($lastReg)<p class="muted">Предыдущая регистрация: {{ $lastReg->status->label() }}.</p>@endif
                                @if($phase === 'open')
                                    <p>В команде «{{ $team->name }}» — {{ $teamSize }} чел.</p>
                                    <div class="row-actions">
                                        <form method="POST" action="{{ route('events.register', $event) }}">@csrf<button class="btn" type="submit">Зарегистрировать команду</button></form>
                                        @if($needWaitlist)
                                            <form method="POST" action="{{ route('events.waitlist', $event) }}">@csrf<button class="btn btn-outline" type="submit">Встать в лист ожидания</button></form>
                                        @endif
                                    </div>
                                    @if($needWaitlist)<p class="hint">Свободных мест меньше, чем людей в команде.</p>@endif
                                @endif
                            @endif
                            @break
                    @endswitch

                    @if(! ($state === 'captain' && $phase === 'open' && ! $myReg))
                        @if($phase === 'not_started')
                            <p class="muted">Регистрация начнётся {{ \App\Support\Tz::dt($event->reg_starts_at) }}.</p>
                        @elseif(in_array($phase, ['closed', 'period_over'], true))
                            <p class="muted">Регистрация закрыта.</p>
                        @elseif($phase === 'finished')
                            <p class="muted">Мероприятие завершено.</p>
                        @endif
                    @endif
                </section>
            </aside>
        </div>

        <section class="card">
            <h2>Зарегистрированные команды</h2>
            <div class="table-wrap">
                <table>
                    <caption class="visually-hidden">Команды с подтверждённой регистрацией</caption>
                    <thead><tr><th scope="col">Команда</th><th scope="col">Участников</th></tr></thead>
                    <tbody>
                    @forelse($confirmed as $r)
                        <tr><th scope="row"><a href="{{ url('teams/'.$r->team_id) }}">{{ $r->team->name }}</a></th><td>{{ $r->team_size }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="muted">Подтверждённых регистраций пока нет.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if($isAdmin)
            @include('events.admin')
        @endif
    </article>
@endsection
