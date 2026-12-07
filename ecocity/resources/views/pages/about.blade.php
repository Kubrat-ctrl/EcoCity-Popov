@extends('layouts.app')
@section('title', 'О компании')
@section('description', 'EcoCity — компания, организующая волонтёрские экологические мероприятия: миссия, принципы, направления и результаты.')
@section('content')
    <h1>О компании EcoCity</h1>
    <section class="block split">
        <div>
            <p>EcoCity организует экологические мероприятия по уборке городских территорий, парков, скверов и берегов водоёмов. Мы привлекаем волонтёров, формируем экологические инициативы и помогаем добровольцам участвовать в улучшении городской среды.</p>
            <h2>Принципы</h2>
            <ul>
                <li>Открытость: участвовать может каждый.</li>
                <li>Командная работа: мероприятия проходят в составе команд.</li>
                <li>Безопасность и забота о природе на каждой акции.</li>
            </ul>
        </div>
        <img src="{{ asset('assets/images/about-team.jpg') }}" alt="Команда волонтёров EcoCity" width="600" height="400">
    </section>

    <section class="block" aria-labelledby="dirs">
        <h2 id="dirs">Направления деятельности</h2>
        <ul class="cards plain">
            @foreach($directions as $d)
                <li class="card">
                    <h3>{{ $d->name }}</h3>
                    <p>Мероприятий: {{ $d->events_count }}</p>
                    <a href="{{ url('events').'?'.http_build_query(['direction' => $d->id]) }}">Смотреть мероприятия<span class="visually-hidden"> по направлению «{{ $d->name }}»</span></a>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="block">
        <h2>Значение волонтёрского движения</h2>
        <p>Волонтёры — главная сила экологических перемен: именно их участие делает городские пространства чище, а жителей — ближе друг к другу.</p>
    </section>

    <x-stats />
@endsection
