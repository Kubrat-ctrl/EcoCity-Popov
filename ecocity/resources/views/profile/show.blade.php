@extends('layouts.app')
@section('title', 'Профиль')
@section('description', 'Ваш профиль EcoCity: контактные данные, команда и участие в мероприятиях.')
@section('content')
    <h1>Профиль</h1>

    <section class="card">
        <h2>Мои данные</h2>
        <dl class="dl">
            <dt>Имя</dt><dd>{{ $user->name }}</dd>
            <dt>Телефон</dt><dd>{{ \App\Support\Phone::format($user->phone) }}</dd>
            <dt>Электронная почта</dt><dd>{{ $user->email }}</dd>
            <dt>Дата регистрации</dt><dd>{{ \App\Support\Tz::dt($user->created_at) }}</dd>
            @unless($user->isAdmin())
                <dt>Команда</dt>
                <dd>
                    @if($membership)
                        <a href="{{ url('teams/'.$membership->team_id) }}">{{ $membership->team->name }}</a>
                        @if($membership->is_captain)<span class="pill">Капитан</span>@endif
                    @else
                        Не состоите в команде
                    @endif
                </dd>
            @endunless
            @if($application)
                <dt>Предпочтения из заявки</dt>
                <dd>
                    {{ $application->direction->name }};
                    {{ collect($application->time_slots)->map(fn ($s) => \App\Models\VolunteerApplication::TIME_SLOTS[$s] ?? $s)->implode(', ') }}
                </dd>
            @endif
        </dl>
        <p class="actions">
            <a class="btn btn-outline" href="{{ route('profile.edit') }}">Редактировать</a>
            <a class="btn btn-outline" href="{{ route('profile.password') }}">Сменить пароль</a>
        </p>
    </section>

    @unless($user->isAdmin())
    <section class="card">
        <h2>Мои мероприятия</h2>

        <h3>Предстоящие</h3>
        @forelse($upcoming as $m)
            <p><a href="{{ url('events/'.$m->registration->event_id) }}">{{ $m->registration->event->title }}</a>
               — {{ \App\Support\Tz::dt($m->registration->event->starts_at) }}</p>
        @empty
            <p class="muted">Предстоящих мероприятий нет.</p>
        @endforelse

        <h3>История участия</h3>
        @forelse($history as $m)
            <p><a href="{{ url('events/'.$m->registration->event_id) }}">{{ $m->registration->event->title }}</a>
               — {{ \App\Support\Tz::dt($m->registration->event->starts_at) }}
               <span class="pill">{{ $m->attended === null ? 'Не отмечено' : ($m->attended ? 'Присутствовал' : 'Отсутствовал') }}</span></p>
        @empty
            <p class="muted">Вы ещё не участвовали в мероприятиях.</p>
        @endforelse
    </section>
    @endunless
@endsection
