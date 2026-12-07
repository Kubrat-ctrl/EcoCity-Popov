@extends('layouts.app')
@section('title', 'Заявка №'.$app->id)
@section('content')
    <h1>Заявка №{{ $app->id }}</h1>
    <section class="card">
        <dl class="dl">
            <dt>Статус</dt><dd>{{ $app->status->label() }}</dd>
            <dt>Имя</dt><dd>{{ $app->name }}</dd>
            <dt>Email</dt><dd>{{ $app->email }}</dd>
            <dt>Телефон</dt><dd>{{ \App\Support\Phone::format($app->phone) }}</dd>
            <dt>Формат</dt><dd>{{ $app->format->label() }}@if($app->team_name): «{{ $app->team_name }}»@endif</dd>
            <dt>Направление</dt><dd>{{ $app->direction->name }}</dd>
            <dt>Удобное время</dt><dd>{{ collect($app->time_slots)->map(fn ($s) => \App\Models\VolunteerApplication::TIME_SLOTS[$s] ?? $s)->implode(', ') }}</dd>
            <dt>Комментарий</dt><dd class="pre">{{ $app->comment ?: '—' }}</dd>
            <dt>Подана</dt><dd>{{ \App\Support\Tz::dt($app->created_at) }}</dd>
            @if($app->reviewed_at)
                <dt>Рассмотрена</dt><dd>{{ \App\Support\Tz::dt($app->reviewed_at) }}@if($app->reviewer), {{ $app->reviewer->name }}@endif</dd>
            @endif
            @if($app->reject_reason)<dt>Причина отказа</dt><dd class="pre">{{ $app->reject_reason }}</dd>@endif
            @if($app->user)<dt>Пользователь</dt><dd>{{ $app->user->name }} ({{ $app->user->email }})</dd>@endif
        </dl>
    </section>

    @if($app->status->value === 'pending')
        <section class="card">
            <h2>Рассмотрение</h2>
            <form method="POST" action="{{ route('applications.approve', $app) }}">
                @csrf
                <button type="submit" class="btn">Одобрить заявку</button>
            </form>
            <hr>
            <form method="POST" action="{{ route('applications.reject', $app) }}">
                @csrf
                <div class="field{{ $errors->has('reason') ? ' has-error' : '' }}">
                    <label for="reason">Причина отказа (не менее 10 символов)</label>
                    <textarea id="reason" name="reason" rows="3" required @if($errors->has('reason')) aria-invalid="true" aria-describedby="reason-err" @endif>{{ old('reason') }}</textarea>
                    @error('reason')<p class="error" id="reason-err">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn-danger">Отклонить заявку</button>
            </form>
        </section>
    @endif
    <p><a href="{{ url('applications') }}">← К списку заявок</a></p>
@endsection
