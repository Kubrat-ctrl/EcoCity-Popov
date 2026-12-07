<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\EventStatusRequest;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Support\Facades\Gate;

class EventStatusController extends Controller
{
    public function store(EventStatusRequest $request, Event $event, EventStatusService $service)
    {
        Gate::authorize('changeStatus', $event);
        $to = EventStatus::from($request->validated('status'));
        $service->change($event, $to, $request->validated('comment'), $request->user());

        return redirect()->route('events.show', $event)->with('success', "Статус мероприятия изменён: «{$to->label()}».");
    }
}
