<section class="card admin-block" aria-labelledby="admin-title">
    <h2 id="admin-title">Управление мероприятием</h2>

    @if($errors->any())
        <div class="flash flash-error" role="alert">
            <ul class="plain">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row-actions">
        <a class="btn btn-outline" href="{{ route('events.edit', $event) }}">Редактировать</a>
        @if($event->status->value === 'draft')
            <details class="confirm">
                <summary>Удалить мероприятие</summary>
                <form method="POST" action="{{ route('events.destroy', $event) }}">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Подтвердить удаление</button></form>
            </details>
        @endif
    </div>

    <h3>Смена статуса</h3>
    @if(count($transitions))
        <form method="POST" action="{{ route('events.status', $event) }}" class="filters">
            @csrf
            <div class="field"><label for="st-status">Новый статус</label>
                <select id="st-status" name="status" required>
                    @foreach($transitions as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                </select></div>
            <div class="field"><label for="st-comment">Комментарий</label>
                <input id="st-comment" name="comment" type="text" maxlength="500" aria-describedby="st-hint">
                <p class="hint" id="st-hint">Для отмены обязательна причина (не менее 10 символов).</p></div>
            <div class="field"><button class="btn" type="submit">Изменить статус</button></div>
        </form>
    @else
        <p class="muted">Из статуса «{{ $event->status->label() }}» переходы не предусмотрены.</p>
    @endif

    <h3>Регистрации команд</h3>
    <div class="table-wrap">
        <table>
            <caption class="visually-hidden">Все регистрации мероприятия</caption>
            <thead><tr><th scope="col">Команда</th><th scope="col">Статус</th><th scope="col">Людей</th><th scope="col">Состав</th><th scope="col">Действия</th></tr></thead>
            <tbody>
            @forelse($allRegistrations as $r)
                <tr>
                    <th scope="row"><a href="{{ url('teams/'.$r->team_id) }}">{{ $r->team->name }}</a></th>
                    <td>{{ $r->status->label() }}@if($r->end_reason)<br><span class="subtle">{{ $r->end_reason }}</span>@endif</td>
                    <td>{{ $r->team_size }}</td>
                    <td>
                        @if($r->members->isNotEmpty())
                            <details class="confirm"><summary>Показать ({{ $r->members->count() }})</summary>
                                <ul class="plain">@foreach($r->members as $m)<li>{{ $m->user->name }}</li>@endforeach</ul></details>
                        @else <span class="muted">—</span> @endif
                    </td>
                    <td>
                        @if($r->status->isActive() && in_array($event->status->value, ['open', 'closed'], true))
                            <details class="confirm"><summary>Исключить<span class="visually-hidden"> команду «{{ $r->team->name }}»</span></summary>
                                <form method="POST" action="{{ route('registrations.exclude', $r) }}">@csrf
                                    <div class="field"><label for="ex-{{ $r->id }}">Причина (не менее 10 символов)</label>
                                        <input id="ex-{{ $r->id }}" name="reason" type="text" required minlength="10" maxlength="500"></div>
                                    <button class="btn btn-danger" type="submit">Исключить команду</button>
                                </form></details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Регистраций нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($event->status->value === 'finished')
        <h3>Присутствие участников</h3>
        @if($attendanceEditable)
            <p class="muted">Отметки можно изменять до {{ \App\Support\Tz::dt($attendanceDeadline) }}.</p>
            <form method="POST" action="{{ route('events.attendance', $event) }}">
                @csrf
                @foreach($allRegistrations->where('status.value', 'confirmed') as $r)
                    <fieldset><legend>{{ $r->team->name }}</legend>
                        @foreach($r->members as $m)
                            <p class="check"><input type="checkbox" id="at-{{ $m->id }}" name="attended[]" value="{{ $m->id }}" @checked($m->attended)><label for="at-{{ $m->id }}">{{ $m->user->name }}</label></p>
                        @endforeach
                    </fieldset>
                @endforeach
                <button class="btn" type="submit">Сохранить отметки</button>
            </form>
        @else
            <p class="muted">Срок изменения отметок истёк (7 дней после окончания) — только просмотр.</p>
            @foreach($allRegistrations->where('status.value', 'confirmed') as $r)
                <p><strong>{{ $r->team->name }}:</strong>
                    @foreach($r->members as $m){{ $m->user->name }} — {{ $m->attended === null ? 'не отмечен' : ($m->attended ? 'присутствовал' : 'отсутствовал') }}@if(! $loop->last); @endif @endforeach</p>
            @endforeach
        @endif
    @endif

    <h3>История статусов</h3>
    <div class="table-wrap">
        <table>
            <caption class="visually-hidden">История смены статусов</caption>
            <thead><tr><th scope="col">Когда</th><th scope="col">Кто</th><th scope="col">Из статуса</th><th scope="col">В статус</th><th scope="col">Комментарий</th></tr></thead>
            <tbody>
            @foreach($history as $h)
                <tr>
                    <td>{{ \App\Support\Tz::dt($h->created_at) }}</td>
                    <td>{{ $h->user?->name ?? 'Система' }}</td>
                    <td>{{ $h->from_status?->label() ?? '—' }}</td>
                    <td>{{ $h->to_status->label() }}</td>
                    <td>{{ $h->comment }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
