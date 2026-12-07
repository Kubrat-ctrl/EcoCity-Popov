@extends('layouts.app')
@section('title', 'Слишком много запросов')
@section('description', 'Вы отправляете запросы слишком часто. Подождите немного и повторите попытку.')
@section('content')
    <section class="card narrow error-page">
        <p class="error-code" aria-hidden="true">429</p>
        <h1>Слишком много запросов</h1>
        <p>Вы отправляете запросы слишком часто. Подождите немного и повторите попытку.</p>
        <p><a class="btn" href="{{ url('/') }}">На главную</a></p>
    </section>
@endsection
