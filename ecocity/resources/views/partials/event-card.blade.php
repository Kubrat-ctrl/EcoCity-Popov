<article class="event-card">
    <img src="{{ $event->imageUrl('400') }}" alt="" width="400" height="225" loading="lazy">
    <div class="event-body">
        <p class="event-meta"><span class="pill">{{ $event->direction->name }}</span> <span class="pill status">{{ $event->status->label() }}</span></p>
        <h3><a href="{{ url('events/'.$event->id) }}">{{ $event->title }}</a></h3>
        <p>{{ $event->shortDescription(200) }}</p>
        <ul class="event-facts plain">
            <li><img src="{{ asset('assets/icons/calendar.svg') }}" alt="" width="20" height="20"> {{ \App\Support\Tz::dt($event->starts_at) }}</li>
            <li><img src="{{ asset('assets/icons/location.svg') }}" alt="" width="20" height="20"> {{ $event->address }}</li>
            <li><img src="{{ asset('assets/icons/team.svg') }}" alt="" width="20" height="20"> Занято {{ $event->taken() }}, свободно {{ $event->free() }}</li>
            @if(isset($regStatus) && $regStatus)
                <li class="team-reg"><img src="{{ asset('assets/icons/check.svg') }}" alt="" width="20" height="20"> Ваша команда: {{ $regStatus->status->label() }}</li>
            @endif
        </ul>
        <a class="btn btn-outline" href="{{ url('events/'.$event->id) }}">Подробнее<span class="visually-hidden"> о мероприятии «{{ $event->title }}»</span></a>
    </div>
</article>
