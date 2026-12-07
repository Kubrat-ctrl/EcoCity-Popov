@extends('layouts.app')
@section('title', 'Главная')
@section('description', 'EcoCity — волонтёрские экологические мероприятия: уборка парков, берегов рек и улиц, озеленение. Вступайте в команду и меняйте город к лучшему.')
@section('content')
    <section class="hero">
        <div class="hero-text">
            <h1>Чистый город начинается с вас</h1>
            <p>EcoCity объединяет волонтёров, чтобы вместе убирать парки, берега рек и улицы и делать город зелёнее.</p>
            <a class="btn btn-light" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
        </div>
    </section>

    <section class="block" aria-labelledby="mission">
        <h2 id="mission">Наша миссия</h2>
        <p>Мы создаём сообщество людей, которым небезразлична городская среда. Наши цели — сделать участие в экологических акциях простым и доступным, сформировать культуру бережного отношения к природе и ежегодно возвращать горожанам десятки чистых общественных пространств.</p>
    </section>

    <section class="block" aria-labelledby="benefits">
        <h2 id="benefits">Почему стоит участвовать</h2>
        <ul class="benefits plain">
            <li><img src="{{ asset('assets/icons/team.svg') }}" alt="" width="48" height="48"><h3>Команда единомышленников</h3><p>Находите друзей и вместе делайте полезное дело.</p></li>
            <li><img src="{{ asset('assets/icons/leaf.svg') }}" alt="" width="48" height="48"><h3>Видимый результат</h3><p>Чистый парк или берег — итог вашей работы уже в тот же день.</p></li>
            <li><img src="{{ asset('assets/icons/broom.svg') }}" alt="" width="48" height="48"><h3>Всё необходимое</h3><p>Перчатки, мешки и инвентарь выдаёт организатор.</p></li>
            <li><img src="{{ asset('assets/icons/heart.svg') }}" alt="" width="48" height="48"><h3>Польза городу</h3><p>Каждая акция делает среду вокруг нас комфортнее.</p></li>
        </ul>
    </section>

    <section class="block" aria-labelledby="upcoming">
        <h2 id="upcoming">Ближайшие мероприятия</h2>
        @if($events->isEmpty())
            <p class="muted">Пока нет запланированных мероприятий. Загляните позже!</p>
        @else
            <div class="cards">
                @foreach($events as $event)
                    @include('partials.event-card', ['event' => $event])
                @endforeach
            </div>
        @endif
        <p><a class="btn" href="{{ url('events') }}">Все экологические мероприятия</a></p>
    </section>

    <x-stats />

    @guest
        <section class="cta">
            <h2>Станьте волонтёром EcoCity</h2>
            <p>Оставьте заявку — это займёт пару минут.</p>
            <a class="btn btn-light" href="{{ url('volunteer') }}">Стать волонтёром</a>
        </section>
    @endguest
@endsection
