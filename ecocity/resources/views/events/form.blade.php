@extends('layouts.app')
@section('title', $event ? 'Редактирование мероприятия' : 'Новое мероприятие')
@section('description', $event ? 'Изменение данных мероприятия EcoCity.' : 'Создание мероприятия EcoCity в статусе «Черновик».')
@push('head')<link rel="stylesheet" href="{{ asset('css/events.css') }}">@endpush
@php
    $lockDates = $event && in_array($event->status->value, ['closed', 'finished', 'cancelled'], true);
    $f = fn (string $k) => $event?->{$k};
    $dt = fn (string $k) => $event ? \App\Support\Tz::toInput($event->{$k}) : null;
@endphp
@section('content')
    <section class="card narrow wide">
        <h1>{{ $event ? 'Редактирование мероприятия' : 'Новое мероприятие' }}</h1>
        @if($event)<p class="muted">Статус: {{ $event->status->label() }}. Время вводится и отображается в часовом поясе Asia/Almaty.</p>@endif
        @if($lockDates)<p class="flash flash-warning" role="note">В текущем статусе нельзя изменить дату, время проведения и максимальное количество участников.</p>@endif
        <form method="POST" action="{{ $event ? route('events.update', $event) : route('events.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            @if($event) @method('PUT') <input type="hidden" name="version" value="{{ old('version', $event->version) }}"> @endif

            <x-field name="title" label="Название" :value="$f('title')" required maxlength="150" hint="От 5 до 150 символов." />

            <div class="field{{ $errors->has('direction_id') ? ' has-error' : '' }}">
                <label for="f-direction_id">Направление деятельности <span aria-hidden="true">*</span></label>
                <select id="f-direction_id" name="direction_id" required @if($errors->has('direction_id')) aria-invalid="true" aria-describedby="f-direction_id-err" @endif>
                    <option value="">Выберите направление</option>
                    @foreach($directions as $d)
                        <option value="{{ $d->id }}" @selected((string) old('direction_id', $f('direction_id')) === (string) $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
                @error('direction_id')<p class="error" id="f-direction_id-err">{{ $message }}</p>@enderror
            </div>

            <div class="field{{ $errors->has('description') ? ' has-error' : '' }}">
                <label for="f-description">Описание <span aria-hidden="true">*</span></label>
                <textarea id="f-description" name="description" rows="8" required maxlength="10000"
                          @if($errors->has('description')) aria-invalid="true" aria-describedby="f-description-err" @endif>{{ old('description', $f('description')) }}</textarea>
                <p class="hint">От 50 до 10000 символов. Переносы строк сохраняются.</p>
                @error('description')<p class="error" id="f-description-err">{{ $message }}</p>@enderror
            </div>

            <div class="grid-2">
                <x-field name="starts_at" label="Начало мероприятия" type="datetime-local" :value="$dt('starts_at')" required :readonly="$lockDates" />
                <x-field name="ends_at" label="Окончание мероприятия" type="datetime-local" :value="$dt('ends_at')" required :readonly="$lockDates"
                         hint="Позже начала, не более 12 часов." />
                <x-field name="reg_starts_at" label="Начало регистрации" type="datetime-local" :value="$dt('reg_starts_at')" required />
                <x-field name="reg_ends_at" label="Окончание регистрации" type="datetime-local" :value="$dt('reg_ends_at')" required
                         hint="Не раньше начала регистрации и не позже начала мероприятия." />
            </div>

            <x-field name="address" label="Адрес места проведения" :value="$f('address')" required maxlength="255" />
            <x-field name="capacity" label="Максимальное количество участников" type="number" :value="$f('capacity')" required :readonly="$lockDates"
                     min="{{ config('ecocity.min_team_size') }}" max="1000" hint="От {{ config('ecocity.min_team_size') }} до 1000 человек." />

            <div class="field{{ $errors->has('image') ? ' has-error' : '' }}">
                <label for="f-image">Изображение</label>
                @if($event?->image_path)
                    <p><img class="form-preview" src="{{ $event->imageUrl('400') }}" alt="Текущее изображение мероприятия" width="400" height="225"></p>
                @endif
                <input id="f-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                       aria-describedby="f-image-hint{{ $errors->has('image') ? ' f-image-err' : '' }}" @if($errors->has('image')) aria-invalid="true" @endif>
                <p class="hint" id="f-image-hint">JPEG, PNG или WebP, до 2 МБ, не менее 800×450 пикселей. Изображение будет обрезано по центру до 16:9.</p>
                @error('image')<p class="error" id="f-image-err">{{ $message }}</p>@enderror
                @if($event?->image_path)
                    <p class="check"><input type="checkbox" id="f-remove_image" name="remove_image" value="1" @checked(old('remove_image'))><label for="f-remove_image">Удалить изображение</label></p>
                @endif
            </div>

            <p class="actions">
                <button class="btn" type="submit">{{ $event ? 'Сохранить' : 'Создать мероприятие' }}</button>
                <a class="btn btn-outline" href="{{ $event ? url('events/'.$event->id) : url('events') }}">Отмена</a>
            </p>
        </form>
    </section>
@endsection
