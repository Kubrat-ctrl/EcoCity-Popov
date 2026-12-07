@extends('layouts.app')
@section('title', 'Журнал аудита')
@push('head')<link rel="stylesheet" href="{{ asset('css/ops.css') }}">@endpush
@section('content')
    <h1>Журнал аудита</h1>
    @if($errors->any())
        <div class="errors" role="alert"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <form method="GET" action="{{ url('audit') }}" class="filters">
        <div class="field"><label for="user">Пользователь (имя, email или «Система»)</label><input type="search" id="user" name="user" value="{{ $filters['user'] ?? '' }}"></div>
        <div class="field"><label for="object_type">Тип объекта</label>
            <select id="object_type" name="object_type"><option value="">Все</option>
                @foreach($types as $t)<option value="{{ $t }}" @selected(($filters['object_type'] ?? '') === $t)>{{ $t }}</option>@endforeach
            </select></div>
        <div class="field"><label for="action">Действие</label>
            <select id="action" name="action"><option value="">Все</option>
                @foreach($actions as $a)<option value="{{ $a }}" @selected(($filters['action'] ?? '') === $a)>{{ $a }}</option>@endforeach
            </select></div>
        <div class="field"><label for="from">С даты</label><input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div class="field"><label for="to">По дату</label><input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        <div class="field"><button class="btn" type="submit">Применить</button></div>
    </form>

    <div class="table-wrap">
        <table>
            <caption class="visually-hidden">Журнал аудита</caption>
            <thead><tr><th scope="col">Дата</th><th scope="col">Пользователь</th><th scope="col">Действие</th><th scope="col">Объект</th><th scope="col">Изменения</th><th scope="col">IP</th></tr></thead>
            <tbody>
            @forelse($logs as $l)
                <tr>
                    <td>{{ \App\Support\Tz::dt($l->created_at) }}</td>
                    <td>{{ $l->user?->name ?? 'Система' }}</td>
                    <td>{{ $l->action }}</td>
                    <td>{{ $l->object_type ?? '—' }}@if($l->object_id) #{{ $l->object_id }}@endif</td>
                    <td>
                        @if($l->old_values || $l->new_values)
                            <details><summary>Показать</summary>
                                @if($l->old_values)<strong>Было:</strong><div class="json">{{ json_encode($l->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</div>@endif
                                @if($l->new_values)<strong>Стало:</strong><div class="json">{{ json_encode($l->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</div>@endif
                            </details>
                        @else — @endif
                    </td>
                    <td>{{ $l->ip ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Записей не найдено.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection
