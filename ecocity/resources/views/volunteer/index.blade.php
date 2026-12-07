@extends('layouts.app')
@section('title', 'Как стать волонтёром')
@section('description', 'Пошаговая инструкция и форма предварительной заявки для тех, кто хочет стать волонтёром EcoCity.')
@section('content')
    <h1>Как стать волонтёром</h1>

    <section class="card">
        <h2>Инструкция</h2>
        <ol>
            <li>Ознакомиться с деятельностью EcoCity.</li>
            <li>Подать предварительную заявку на вступление в сообщество волонтёров (или сразу зарегистрироваться на платформе).</li>
            <li>Создать команду или присоединиться к существующей.</li>
            <li>Выбрать подходящее экологическое мероприятие.</li>
            <li>Принять участие в мероприятии в составе команды.</li>
        </ol>
    </section>

    @auth
        <section class="card">
            <h2>Вы уже участник сообщества</h2>
            <p>Выберите команду или создайте свою на странице <a href="{{ url('teams') }}">«Команды»</a>.</p>
        </section>
    @else
        <section class="card">
            <h2>Предварительная заявка</h2>
            <form method="POST" action="{{ route('volunteer.store') }}">
                @csrf
                <div class="hp" aria-hidden="true">
                    <label for="website">Не заполняйте это поле</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <x-field name="name" label="Имя и фамилия" required autocomplete="name" hint="Только буквы, пробел и дефис, минимум два слова" />
                <x-field name="email" label="Электронная почта" type="email" required autocomplete="email" />
                @if(session('email_exists'))
                    <p class="hint"><a href="{{ route('login') }}">Перейти на страницу входа</a></p>
                @endif
                <x-field name="phone" label="Номер телефона" type="tel" required autocomplete="tel" hint="Например: +7 (701) 123-45-67" />

                <fieldset aria-describedby="{{ $errors->has('format') ? 'format-err' : '' }}">
                    <legend>Формат участия <span aria-hidden="true">*</span></legend>
                    <div class="check"><input type="radio" id="fmt-ind" name="format" value="individual" required @checked(old('format') === 'individual')><label for="fmt-ind">Индивидуальное участие</label></div>
                    <div class="check"><input type="radio" id="fmt-team" name="format" value="team" @checked(old('format') === 'team')><label for="fmt-team">Участие в составе команды</label></div>
                    @error('format')<p class="error" id="format-err">{{ $message }}</p>@enderror
                </fieldset>

                <x-field name="team_name" label="Название команды" hint="Заполните, если выбрали участие в составе команды" />

                <div class="field{{ $errors->has('direction_id') ? ' has-error' : '' }}">
                    <label for="f-direction_id">Предпочтительное направление <span aria-hidden="true">*</span></label>
                    <select id="f-direction_id" name="direction_id" required @if($errors->has('direction_id')) aria-invalid="true" aria-describedby="f-direction_id-err" @endif>
                        <option value="">— выберите —</option>
                        @foreach($directions as $d)
                            <option value="{{ $d->id }}" @selected(old('direction_id') == $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                    @error('direction_id')<p class="error" id="f-direction_id-err">{{ $message }}</p>@enderror
                </div>

                <fieldset aria-describedby="{{ $errors->has('time_slots') ? 'slots-err' : '' }}">
                    <legend>Удобное время для участия <span aria-hidden="true">*</span></legend>
                    @foreach($slots as $key => $label)
                        <div class="check"><input type="checkbox" id="slot-{{ $key }}" name="time_slots[]" value="{{ $key }}" @checked(in_array($key, (array) old('time_slots', [])))><label for="slot-{{ $key }}">{{ $label }}</label></div>
                    @endforeach
                    @error('time_slots')<p class="error" id="slots-err">{{ $message }}</p>@enderror
                </fieldset>

                <div class="field{{ $errors->has('comment') ? ' has-error' : '' }}">
                    <label for="f-comment">Комментарий</label>
                    <textarea id="f-comment" name="comment" rows="4" maxlength="1000" @if($errors->has('comment')) aria-invalid="true" aria-describedby="f-comment-err" @endif>{{ old('comment') }}</textarea>
                    @error('comment')<p class="error" id="f-comment-err">{{ $message }}</p>@enderror
                </div>

                <div class="check">
                    <input type="checkbox" id="consent" name="consent" value="1" required @checked(old('consent')) @if($errors->has('consent')) aria-describedby="consent-err" aria-invalid="true" @endif>
                    <label for="consent">Согласен на обработку персональных данных <span aria-hidden="true">*</span></label>
                </div>
                @error('consent')<p class="error" id="consent-err">{{ $message }}</p>@enderror

                <button type="submit" class="btn">Отправить заявку</button>
            </form>
        </section>
    @endauth
@endsection
