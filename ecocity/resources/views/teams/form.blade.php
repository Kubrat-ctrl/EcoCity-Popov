@extends('layouts.app')
@section('title', $team ? 'Редактирование команды' : 'Новая команда')
@section('description', $team ? 'Изменение названия и описания команды.' : 'Создайте команду волонтёров EcoCity и станьте её капитаном.')
@section('content')
    <section class="card narrow">
        <h1>{{ $team ? 'Редактирование команды' : 'Новая команда' }}</h1>
        <form method="POST" action="{{ $team ? route('teams.update', $team) : route('teams.store') }}" novalidate>
            @csrf
            @if($team) @method('PUT') @endif
            <x-field name="name" label="Название" :value="$team?->name" required maxlength="50"
                     hint="От 3 до 50 символов. Название должно быть уникальным среди действующих команд." />
            <div class="field{{ $errors->has('description') ? ' has-error' : '' }}">
                <label for="f-description">Описание</label>
                <textarea id="f-description" name="description" rows="5" maxlength="2000"
                          @if($errors->has('description')) aria-invalid="true" aria-describedby="f-description-err" @endif>{{ old('description', $team?->description) }}</textarea>
                <p class="hint">Необязательно, до 2000 символов.</p>
                @error('description')<p class="error" id="f-description-err">{{ $message }}</p>@enderror
            </div>
            <p class="actions">
                <button class="btn" type="submit">{{ $team ? 'Сохранить' : 'Создать команду' }}</button>
                <a class="btn btn-outline" href="{{ $team ? url('teams/'.$team->id) : url('teams') }}">Отмена</a>
            </p>
        </form>
    </section>
@endsection
