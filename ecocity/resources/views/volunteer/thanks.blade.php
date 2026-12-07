@extends('layouts.app')
@section('title', 'Заявка отправлена')
@section('content')
    <section class="card narrow">
        <h1>Спасибо за заявку!</h1>
        <p>Номер вашей заявки: <strong>№{{ $id }}</strong>. Администратор рассмотрит её, и вы получите письмо на указанный адрес электронной почты.</p>
        <p><a class="btn" href="{{ url('/') }}">На главную</a></p>
    </section>
@endsection
