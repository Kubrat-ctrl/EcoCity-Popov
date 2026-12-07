@extends('layouts.app')
@section('title', 'Отчёт: '.$event->title)
@push('head')<link rel="stylesheet" href="{{ asset('css/ops.css') }}">@endpush
@section('content')
    <h1>Отчёт по мероприятию</h1>
    <p><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a> · {{ $event->direction->name }} · {{ \App\Support\Tz::dt($event->starts_at) }} · {{ $event->status->label() }}</p>
    <p>
        Команд: <strong>{{ $totals['teams'] }}</strong> · участников: <strong>{{ $totals['people'] }}</strong> ·
        занято мест: <strong>{{ $totals['taken'] }} из {{ $totals['capacity'] }}</strong> ({{ $totals['fill'] }}%) ·
        присутствовало: <strong>{{ $totals['present'] }} из {{ $totals['marked'] }}</strong>@if($totals['attendance'] !== null) ({{ $totals['attendance'] }}%)@endif
    </p>
    <p><a class="btn btn-outline" href="{{ url('reports/events/'.$event->id.'.csv') }}">Экспорт в CSV</a>
       <a class="btn btn-outline" href="{{ url('reports') }}">К отчётам</a></p>
    @forelse($regs as $reg)
        <h2>{{ $reg->team->name }} <span class="pill">{{ $reg->members->count() }} чел.</span></h2>
        <div class="table-wrap">
            <table>
                <caption class="visually-hidden">Состав команды {{ $reg->team->name }}</caption>
                <thead><tr><th scope="col">Участник</th><th scope="col">Телефон</th><th scope="col">Email</th><th scope="col">Присутствие</th></tr></thead>
                <tbody>
                @foreach($reg->members as $m)
                    <tr>
                        <td>{{ $m->user->name }}</td><td>{{ \App\Support\Phone::format($m->user->phone) }}</td><td>{{ $m->user->email }}</td>
                        <td>{{ $m->attended === null ? 'Не отмечено' : ($m->attended ? 'Присутствовал' : 'Отсутствовал') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">Подтверждённых регистраций нет.</p>
    @endforelse
@endsection
