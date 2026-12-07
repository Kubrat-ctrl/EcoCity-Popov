@extends('layouts.app')
@section('title', 'Доступ запрещён')
@section('description', 'У вас нет прав для просмотра этой страницы или выполнения этого действия.')
@section('content')
    <section class="card narrow error-page">
        <p class="error-code" aria-hidden="true">403</p>
        <h1>Доступ запрещён</h1>
        <p>У вас нет прав для просмотра этой страницы или выполнения этого действия.</p>
        <p><a class="btn" href="{{ url('/') }}">На главную</a></p>
    </section>
@endsection
