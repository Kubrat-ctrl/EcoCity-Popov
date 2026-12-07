@extends('layouts.app')
@section('title', 'Ошибка сервера')
@section('description', 'Что-то пошло не так. Мы уже работаем над этим. Попробуйте зайти позже.')
@section('content')
    <section class="card narrow error-page">
        <p class="error-code" aria-hidden="true">500</p>
        <h1>Ошибка сервера</h1>
        <p>Что-то пошло не так. Мы уже работаем над этим. Попробуйте зайти позже.</p>
        <p><a class="btn" href="{{ url('/') }}">На главную</a></p>
    </section>
@endsection
