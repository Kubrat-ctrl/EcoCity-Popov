@extends('layouts.app')
@section('title', 'Приглашение недействительно')
@section('description', 'Ссылка-приглашение недействительна или срок её действия истёк.')
@section('content')
    <section class="card narrow error-page">
        <p class="error-code" aria-hidden="true">404</p>
        <h1>Приглашение недействительно</h1>
        <p>{{ $message }}</p>
        <p><a class="btn" href="{{ url('/') }}">На главную</a></p>
    </section>
@endsection
