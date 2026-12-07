@extends('layouts.app')
@section('title', 'Приглашение в команду «'.$team->name.'»')
@section('description', 'Вас приглашают вступить в команду волонтёров EcoCity.')
@section('canonical', url('invite/'.$token))
@section('content')
    <section class="card narrow">
        <h1>Приглашение в команду «{{ $team->name }}»</h1>
        <dl class="dl">
            <dt>Капитан</dt><dd>{{ $team->captainMembership?->user?->name ?? '—' }}</dd>
            <dt>Участников</dt><dd>{{ $team->active_members_count }} из {{ config('ecocity.max_team_size') }}</dd>
            <dt>Описание</dt><dd class="pre">{{ $team->description ?: '—' }}</dd>
        </dl>

        @guest
            <p>Чтобы вступить в команду, войдите или зарегистрируйтесь — после этого вы вернётесь на эту страницу.</p>
            <p class="actions">
                <a class="btn" href="{{ route('login') }}">Войти</a>
                <a class="btn btn-outline" href="{{ route('register') }}">Зарегистрироваться</a>
            </p>
        @else
            @if(auth()->user()->isAdmin())
                <p class="muted">{{ trans('teams.admin_no_team') }}</p>
            @elseif($current && $current->team_id === $team->id)
                <p>Вы уже состоите в этой команде. <a href="{{ url('teams/'.$team->id) }}">Перейти к команде</a></p>
            @elseif($current)
                <p class="flash flash-warning">{{ trans('ecocity.already_in_team', ['team' => $current->team->name]) }}</p>
            @else
                <form method="POST" action="{{ route('invite.join', $token) }}">
                    @csrf
                    <button class="btn" type="submit">Вступить в команду</button>
                </form>
            @endif
        @endguest
    </section>
@endsection
