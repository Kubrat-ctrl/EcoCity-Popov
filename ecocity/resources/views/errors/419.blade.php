@extends('layouts.app')
@section('title', 'Срок действия страницы истёк')
@section('description', 'Обновите страницу и повторите действие.')
@section('content')
    <section class="card narrow error-page">
        <p class="error-code" aria-hidden="true">419</p>
        <h1>Срок действия страницы истёк</h1>
        <p>Обновите страницу и повторите действие.</p>
        <p><a class="btn" href="{{ url('/') }}">На главную</a></p>
    </section>
@endsection
