<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EcoCity') — EcoCity</title>
    @php
        $desc = trim($__env->yieldContent('description')) ?: 'EcoCity — платформа волонтёрских экологических мероприятий. Чистый город начинается с вас.';
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
        $ogImage = trim($__env->yieldContent('og_image')) ?: asset('assets/images/hero.jpg');
    @endphp
    <meta name="description" content="{{ $desc }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'EcoCity')">
    <meta property="og:description" content="{{ $desc }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ $canonical }}">
    <link rel="icon" href="{{ asset('assets/logo/ecocity-emblem.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    @stack('head')
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('assets/logo/ecocity-emblem.svg') }}" alt="" width="40" height="40">
            <span>EcoCity</span>
        </a>
        <a class="menu-open" href="#menu" role="button">Меню</a>
        <nav id="menu" class="nav" aria-label="Основная навигация">
            <a class="menu-close" href="#" role="button">Закрыть меню</a>
            <ul>
                @foreach($nav ?? [] as $item)
                    <li>
                        <a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" class="active" @endif>
                            {{ $item['label'] }}@if(!empty($item['badge']))<span class="badge"><span class="visually-hidden"> (</span>{{ $item['badge'] }}<span class="visually-hidden">)</span></span>@endif
                        </a>
                    </li>
                @endforeach
                @auth
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-btn">Выход</button>
                        </form>
                    </li>
                @endauth
            </ul>
        </nav>
    </div>
</header>

<main id="main" class="container main">
    @if(session('success'))<div class="flash flash-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="flash flash-error" role="alert">{{ session('error') }}</div>@endif
    @if(session('warning'))<div class="flash flash-warning" role="status">{{ session('warning') }}</div>@endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h2 class="footer-title">EcoCity</h2>
            <p>Чистый город · Зелёное будущее</p>
        </div>
        <div>
            <h2 class="footer-title">Контакты</h2>
            <address>
                г. Астана, ул. Кенесары, 40, офис 12<br>
                <a href="tel:+77172551234">+7 (7172) 55-12-34</a><br>
                <a href="mailto:info@ecocity.kz">info@ecocity.kz</a>
            </address>
        </div>
        <div>
            <h2 class="footer-title">Разделы</h2>
            <ul class="plain">
                <li><a href="{{ url('/') }}">Главная</a></li>
                <li><a href="{{ url('about') }}">О компании</a></li>
                <li><a href="{{ url('events') }}">Мероприятия</a></li>
                <li><a href="{{ url('volunteer') }}">Как стать волонтёром</a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer-title">Мы в соцсетях</h2>
            <ul class="plain">
                <li><a href="#">Instagram</a></li>
                <li><a href="#">Telegram</a></li>
                <li><a href="#">YouTube</a></li>
            </ul>
        </div>
    </div>
    <p class="container copyright">© {{ date('Y') }} EcoCity. Все права защищены.</p>
</footer>
</body>
</html>
