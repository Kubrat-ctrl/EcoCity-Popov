@extends('layouts.app')
@section('title', 'Регистрация')
@section('description', 'Создайте учётную запись EcoCity, чтобы вступить в команду и участвовать в экологических мероприятиях.')
@section('content')
    <section class="card narrow">
        <h1>Регистрация</h1>
        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <x-field name="name" label="Имя" required autocomplete="name" />
            <x-field name="phone" label="Номер телефона" type="tel" required autocomplete="tel" hint="Например: +7 (701) 123-45-67" />
            <x-field name="email" label="Электронная почта" type="email" required autocomplete="email" />
            <x-field name="password" label="Пароль" type="password" required autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
            <x-field name="password_confirmation" label="Подтверждение пароля" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn">Зарегистрироваться</button>
        </form>
        <p>Уже есть аккаунт? <a href="{{ route('login') }}">Войти</a></p>
    </section>
@endsection
