@extends('layouts.app')
@section('title', 'Вход')
@section('description', 'Войдите в личный кабинет EcoCity.')
@section('content')
    <section class="card narrow">
        <h1>Вход</h1>
        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <x-field name="email" label="Электронная почта" type="email" required autocomplete="email" />
            <x-field name="password" label="Пароль" type="password" required autocomplete="current-password" />
            <div class="check">
                <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                <label for="remember">Запомнить меня</label>
            </div>
            <button type="submit" class="btn">Войти</button>
        </form>
        <p>Нет аккаунта? <a href="{{ route('register') }}">Зарегистрироваться</a></p>
    </section>
@endsection
