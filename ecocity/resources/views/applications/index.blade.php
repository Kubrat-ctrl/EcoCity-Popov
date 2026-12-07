@extends('layouts.app')
@section('title', 'Заявки волонтёров')
@section('content')
    <h1>Заявки волонтёров</h1>
    <form method="GET" action="{{ url('applications') }}" class="filters">
        <div class="field"><label for="status">Статус</label>
            <select id="status" name="status">
                @foreach(['pending' => 'На рассмотрении', 'approved' => 'Одобрена', 'rejected' => 'Отклонена'] as $k => $l)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="field"><label for="q">Поиск по имени или email</label><input type="search" id="q" name="q" value="{{ $q }}"></div>
        <div class="field"><button class="btn" type="submit">Найти</button></div>
    </form>

    <div class="table-wrap">
        <table>
            <caption class="visually-hidden">Список заявок волонтёров</caption>
            <thead><tr><th scope="col">№</th><th scope="col">Имя</th><th scope="col">Email</th><th scope="col">Формат</th><th scope="col">Направление</th><th scope="col">Подана</th><th scope="col">Статус</th><th scope="col"></th></tr></thead>
            <tbody>
            @forelse($apps as $a)
                <tr>
                    <td>{{ $a->id }}</td><td>{{ $a->name }}</td><td>{{ $a->email }}</td>
                    <td>{{ $a->format->label() }}@if($a->team_name): «{{ $a->team_name }}»@endif</td>
                    <td>{{ $a->direction->name }}</td><td>{{ \App\Support\Tz::dt($a->created_at) }}</td>
                    <td>{{ $a->status->label() }}</td>
                    <td><a href="{{ route('applications.show', $a) }}">Открыть<span class="visually-hidden"> заявку №{{ $a->id }}</span></a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">Заявок не найдено.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $apps->links() }}
@endsection
