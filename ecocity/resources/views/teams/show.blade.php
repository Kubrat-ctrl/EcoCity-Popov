@extends('layouts.app')
@section('title', $team->name)
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', (string) $team->description)) ?: 'Команда волонтёров EcoCity.', 157, '…'))
@push('head')<link rel="stylesheet" href="{{ asset('css/teams.css') }}">@endpush
@section('content')
    <h1>{{ $team->name }}@if($team->isDisbanded())<span class="pill">Расформирована</span>@endif</h1>

    @if(session('new_invite_link'))
        <section class="card" aria-labelledby="new-invite">
            <h2 id="new-invite">Ссылка-приглашение</h2>
            <p>Скопируйте ссылку сейчас: повторно она показана не будет (в базе хранится только её хеш).</p>
            <label class="visually-hidden" for="invite-link">Ссылка-приглашение</label>
            <input class="copy-box" id="invite-link" type="text" readonly value="{{ session('new_invite_link') }}">
        </section>
    @endif

    <section class="card">
        <dl class="dl">
            <dt>Капитан</dt><dd>{{ $captain?->name ?? '—' }}</dd>
            <dt>Участников</dt><dd>{{ $members->count() }} из {{ config('ecocity.max_team_size') }}</dd>
            <dt>Описание</dt><dd class="pre">{{ $team->description ?: '—' }}</dd>
        </dl>

        <div class="actions">
            @switch($state)
                @case('free')
                    @if($reapplyAt)
                        <p class="muted">{{ trans('ecocity.reapply', ['team' => $team->name, 'datetime' => \App\Support\Tz::dt($reapplyAt)]) }}</p>
                    @else
                        <form method="POST" action="{{ route('requests.store', $team) }}">@csrf<button class="btn" type="submit">Подать заявку</button></form>
                    @endif
                    @break
                @case('pending')
                    <p>Ваша заявка подана {{ \App\Support\Tz::dt($pending->created_at) }} и ожидает решения капитана.</p>
                    <form method="POST" action="{{ route('requests.withdraw', $pending) }}">@csrf<button class="btn btn-outline" type="submit">Отозвать заявку</button></form>
                    @break
                @case('busy')
                    <p class="muted">{{ trans('ecocity.already_in_team', ['team' => $busyTeam->name]) }}</p>
                    @break
                @case('member')
                @case('captain')
                    @if($state === 'captain')<a class="btn btn-outline" href="{{ route('teams.edit', $team) }}">Редактировать описание</a>@endif
                    <details class="confirm">
                        <summary>Покинуть команду</summary>
                        @if($state === 'captain' && $members->count() > 1)
                            <p class="subtle">{{ trans('ecocity.captain_leave') }}</p>
                        @else
                            @if($state === 'captain')<p class="subtle">Вы — единственный участник: команда будет расформирована.</p>@endif
                            <form method="POST" action="{{ route('teams.leave', $team) }}">@csrf<button class="btn btn-danger" type="submit">Подтвердить выход</button></form>
                        @endif
                    </details>
                    @break
            @endswitch
        </div>
    </section>

    <section class="card">
        <h2>Участники</h2>
        <div class="table-wrap">
            <table>
                <caption class="visually-hidden">Состав команды</caption>
                <thead><tr><th scope="col">Имя</th><th scope="col">Дата вступления</th>@if($isCaptain)<th scope="col">Действия</th>@endif</tr></thead>
                <tbody>
                @forelse($members as $m)
                    <tr>
                        <th scope="row">{{ $m->user->name }}@if($m->is_captain)<span class="pill">Капитан</span>@endif</th>
                        <td>{{ \App\Support\Tz::dt($m->joined_at) }}</td>
                        @if($isCaptain)
                            <td>
                                @unless($m->is_captain)
                                    <details class="confirm">
                                        <summary>Исключить<span class="visually-hidden"> {{ $m->user->name }}</span></summary>
                                        <form method="POST" action="{{ route('teams.kick', [$team, $m]) }}">@csrf<button class="btn btn-danger" type="submit">Подтвердить исключение</button></form>
                                    </details>
                                @endunless
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">В команде нет участников.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>Регистрации на мероприятия</h2>
        <div class="table-wrap">
            <table>
                <caption class="visually-hidden">Регистрации команды на мероприятия</caption>
                <thead><tr><th scope="col">Мероприятие</th><th scope="col">Дата проведения</th><th scope="col">Статус регистрации</th><th scope="col">Людей</th></tr></thead>
                <tbody>
                @forelse($registrations as $r)
                    <tr>
                        <th scope="row"><a href="{{ url('events/'.$r->event_id) }}">{{ $r->event->title }}</a></th>
                        <td>{{ \App\Support\Tz::dt($r->event->starts_at) }}</td>
                        <td>{{ $r->status->label() }}</td>
                        <td>{{ $r->team_size }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">Регистраций на мероприятия нет.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($isCaptain)
        <section class="card">
            <h2>Заявки на вступление</h2>
            <div class="table-wrap">
                <table>
                    <caption class="visually-hidden">Заявки на рассмотрении</caption>
                    <thead><tr><th scope="col">Пользователь</th><th scope="col">Подана</th><th scope="col">Решение</th></tr></thead>
                    <tbody>
                    @forelse($requests as $rq)
                        <tr>
                            <th scope="row">{{ $rq->user->name }}</th>
                            <td>{{ \App\Support\Tz::dt($rq->created_at) }}</td>
                            <td>
                                <div class="row-actions">
                                    <form method="POST" action="{{ route('requests.approve', $rq) }}">@csrf<button class="btn" type="submit">Одобрить<span class="visually-hidden"> заявку {{ $rq->user->name }}</span></button></form>
                                    <details class="confirm">
                                        <summary>Отклонить<span class="visually-hidden"> заявку {{ $rq->user->name }}</span></summary>
                                        <form method="POST" action="{{ route('requests.reject', $rq) }}">
                                            @csrf
                                            <label for="comment-{{ $rq->id }}">Комментарий (необязательно)</label>
                                            <input type="text" id="comment-{{ $rq->id }}" name="comment" maxlength="500">
                                            <button class="btn btn-danger" type="submit">Отклонить</button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted">Заявок на рассмотрении нет.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <p class="subtle">Одобрение заявки не даёт прав капитана.</p>
        </section>

        <section class="card">
            <h2>Приглашения</h2>
            <form method="POST" action="{{ route('invites.store', $team) }}">@csrf<button class="btn" type="submit">Создать ссылку-приглашение</button></form>
            <p class="subtle">Срок действия — {{ config('ecocity.invite_ttl_hours') }} ч., использований — до {{ config('ecocity.invite_max_uses') }}.</p>
            <div class="table-wrap">
                <table>
                    <caption class="visually-hidden">Приглашения команды</caption>
                    <thead><tr><th scope="col">Создано</th><th scope="col">Действует до</th><th scope="col">Использовано</th><th scope="col">Статус</th><th scope="col">Действия</th></tr></thead>
                    <tbody>
                    @forelse($invites as $inv)
                        <tr>
                            <td>{{ \App\Support\Tz::dt($inv->created_at) }}</td>
                            <td>{{ \App\Support\Tz::dt($inv->expires_at) }}</td>
                            <td>{{ $inv->uses }} из {{ $inv->max_uses }}</td>
                            <td>{{ $inv->statusLabel() }}</td>
                            <td>
                                @if($inv->isUsable())
                                    <form method="POST" action="{{ route('invites.revoke', $inv) }}">@csrf<button class="btn btn-outline" type="submit">Отозвать<span class="visually-hidden"> приглашение от {{ \App\Support\Tz::dt($inv->created_at) }}</span></button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Приглашений пока нет.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if($members->count() > 1)
            <section class="card">
                <h2>Передача прав капитана</h2>
                <form method="POST" action="{{ route('teams.transfer', $team) }}" novalidate>
                    @csrf
                    <div class="field{{ $errors->has('member') ? ' has-error' : '' }}">
                        <label for="f-member">Новый капитан</label>
                        <select id="f-member" name="member" required @if($errors->has('member')) aria-invalid="true" aria-describedby="f-member-err" @endif>
                            <option value="">— выберите участника —</option>
                            @foreach($members->where('is_captain', false) as $m)
                                <option value="{{ $m->id }}" @selected((string) old('member') === (string) $m->id)>{{ $m->user->name }}</option>
                            @endforeach
                        </select>
                        @error('member')<p class="error" id="f-member-err">{{ $message }}</p>@enderror
                    </div>
                    <x-field name="password" label="Ваш текущий пароль" type="password" required autocomplete="current-password" hint="Для подтверждения передачи прав." />
                    <button class="btn btn-danger" type="submit">Передать права капитана</button>
                </form>
            </section>
        @endif
    @endif

    @if($state === 'admin')
        <section class="card">
            <h2>История членства</h2>
            <div class="table-wrap">
                <table>
                    <caption class="visually-hidden">История членства в команде</caption>
                    <thead><tr><th scope="col">Участник</th><th scope="col">Вступил</th><th scope="col">Вышел</th><th scope="col">Причина</th><th scope="col">Кем</th></tr></thead>
                    <tbody>
                    @forelse($history as $h)
                        <tr>
                            <th scope="row">{{ $h->user->name }}@if($h->is_captain)<span class="pill">Капитан</span>@endif</th>
                            <td>{{ \App\Support\Tz::dt($h->joined_at) }}</td>
                            <td>{{ $h->left_at ? \App\Support\Tz::dt($h->left_at) : '—' }}</td>
                            <td>{{ $h->end_reason?->label() ?? '—' }}</td>
                            <td>{{ $h->endedBy?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">История пуста.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <p><a href="{{ url('teams') }}">← К списку команд</a></p>
@endsection
