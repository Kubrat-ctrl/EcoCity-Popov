@extends('layouts.app')
@section('title', 'Уведомления')
@section('content')
    <h1>Уведомления</h1>
    @if($notifications->total() > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <button class="btn btn-outline" type="submit">Отметить все как прочитанные</button>
        </form>
    @endif
    <ul class="notif-list">
        @forelse($notifications as $n)
            <li class="card notif {{ $n->read_at ? 'is-read' : 'is-unread' }}">
                <p>
                    @unless($n->read_at)<span class="pill">Новое</span>@endunless
                    {{ $n->data['message'] ?? '' }}
                </p>
                <p class="muted"><small>{{ \App\Support\Tz::dt($n->created_at) }}</small>
                    @if(!empty($n->data['url']))
                        · <a href="{{ $n->data['url'] }}">Перейти</a>
                    @endif
                </p>
                @unless($n->read_at)
                    <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
                        <button class="btn btn-outline" type="submit">Отметить прочитанным</button>
                    </form>
                @endunless
            </li>
        @empty
            <li class="muted">Уведомлений пока нет.</li>
        @endforelse
    </ul>
    {{ $notifications->links() }}
@endsection
@push('head')<link rel="stylesheet" href="{{ asset('css/ops.css') }}">@endpush
