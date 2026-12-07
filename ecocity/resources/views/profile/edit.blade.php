@extends('layouts.app')
@section('title', 'Редактирование профиля')
@section('content')
    <section class="card narrow">
        <h1>Редактирование профиля</h1>
        <form method="POST" action="{{ route('profile.update') }}" novalidate>
            @csrf
            @method('PUT')
            <x-field name="name" label="Имя" :value="$user->name" required autocomplete="name" />
            <x-field name="phone" label="Номер телефона" type="tel" :value="\App\Support\Phone::format($user->phone)" required autocomplete="tel" />
            <x-field name="email" label="Электронная почта" type="email" :value="$user->email" required autocomplete="email" />
            <button type="submit" class="btn">Сохранить</button>
            <a class="btn btn-outline" href="{{ route('profile') }}">Отмена</a>
        </form>
    </section>
@endsection
