@extends('layouts.app')
@section('title', 'Отчёты')
@push('head')<link rel="stylesheet" href="{{ asset('css/ops.css') }}">@endpush
@section('content')
    <h1>Отчёты</h1>
    @if($errors->any())
        <div class="errors" role="alert"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <form method="GET" action="{{ url('reports') }}" class="filters">
        <div class="field"><label for="from">Период с (по дате проведения)</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
        <div class="field"><label for="to">по</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
        <div class="field"><button class="btn" type="submit">Сформировать</button></div>
    </form>

    <h2>Сводка по направлениям</h2>
    <div class="table-wrap">
        <table class="stat-table">
            <caption class="visually-hidden">Сводный отчёт по направлениям</caption>
            <thead><tr>
                <th scope="col">Направление</th><th scope="col" class="num">Всего</th><th scope="col" class="num">Регистр. открыта</th><th scope="col" class="num">Регистр. закрыта</th>
                <th scope="col" class="num">Завершено</th><th scope="col" class="num">Отменено</th><th scope="col" class="num">Команд</th><th scope="col" class="num">Участников</th>
                <th scope="col" class="num">Заполняемость, %</th><th scope="col" class="num">Присутствие, %</th>
            </tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <th scope="row">{{ $r['name'] }}</th>
                    <td class="num">{{ $r['total'] }}</td><td class="num">{{ $r['open'] }}</td><td class="num">{{ $r['closed'] }}</td>
                    <td class="num">{{ $r['finished'] }}</td><td class="num">{{ $r['cancelled'] }}</td>
                    <td class="num">{{ $r['teams'] }}</td><td class="num">{{ $r['people'] }}</td>
                    <td class="num">{{ $r['fill'] ?? '—' }}</td><td class="num">{{ $r['attendance'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="muted">За выбранный период мероприятий нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h2>Топ-10 волонтёров по посещённым мероприятиям</h2>
    <div class="table-wrap">
        <table class="stat-table">
            <caption class="visually-hidden">Топ-10 волонтёров</caption>
            <thead><tr><th scope="col">№</th><th scope="col">Волонтёр</th><th scope="col" class="num">Посещено</th></tr></thead>
            <tbody>
            @forelse($top as $i => $t)
                <tr><td>{{ $i + 1 }}</td><td>{{ $t->name }}</td><td class="num">{{ $t->visits }}</td></tr>
            @empty
                <tr><td colspan="3" class="muted">Нет данных о посещении за период.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h2>Отчёты по мероприятиям</h2>
    <div class="table-wrap">
        <table>
            <caption class="visually-hidden">Мероприятия периода</caption>
            <thead><tr><th scope="col">Мероприятие</th><th scope="col">Дата</th><th scope="col">Статус</th><th scope="col">Отчёт</th></tr></thead>
            <tbody>
            @forelse($events as $e)
                <tr>
                    <td>{{ $e->title }}</td><td>{{ \App\Support\Tz::dt($e->starts_at) }}</td><td>{{ $e->status->label() }}</td>
                    <td><a href="{{ route('reports.event', $e) }}">Открыть</a> · <a href="{{ url('reports/events/'.$e->id.'.csv') }}">CSV</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Мероприятий нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $events->links() }}
@endsection
