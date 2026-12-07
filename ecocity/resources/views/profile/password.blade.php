@extends('layouts.app')
@section('title', 'Смена пароля')
@section('content')
    <section class="card narrow">
        <h1>Смена пароля</h1>
        @if($forced)
            <p class="flash flash-warning" role="status">Вы вошли с временным паролем. Для продолжения работы задайте новый пароль.</p>
        @endif
        <form method="POST" action="{{ route('profile.password.update') }}" novalidate>
            @csrf
            @method('PUT')
            <x-field name="current_password" label="Текущий пароль" type="password" required autocomplete="current-password" />
            <x-field name="password" label="Новый пароль" type="password" required autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
            <x-field name="password_confirmation" label="Подтверждение нового пароля" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn">Сменить пароль</button>
        </form>
    </section>
@endsection
