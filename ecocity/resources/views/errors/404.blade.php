@extends('layouts.app')
@section('title', 'Страница не найдена')
@section('description', 'Такой страницы не существует или она была удалена.')
@section('content')
    <section class="card narrow error-page">
        <p class="error-code" aria-hidden="true">404</p>
        <h1>Страница не найдена</h1>
        <p>Такой страницы не существует или она была удалена.</p>
        <p><a class="btn" href="{{ url('/') }}">На главную</a></p>
    </section>
@endsection
