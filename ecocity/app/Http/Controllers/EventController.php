<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Services\EventListService;
use App\Services\EventPageService;
use App\Services\EventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function index(Request $request, EventListService $list)
    {
        Gate::authorize('viewAny', Event::class);
        $filters = $request->only(['q', 'direction', 'status', 'from', 'to', 'free', 'sort']);
        $events = $list->query($filters, $request->user())->paginate(9)->withQueryString();

        return view('events.index', [
            'events' => $events,
            'filters' => $filters,
            'directions' => $list->directions(),
            'teamRegs' => $list->teamRegistrations($request->user(), $events->items()),
        ]);
    }

    public function show(Request $request, Event $event, EventPageService $page)
    {
        Gate::authorize('view', $event);

        return view('events.show', $page->data($event, $request->user()));
    }

    public function create(EventListService $list)
    {
        Gate::authorize('create', Event::class);

        return view('events.form', ['event' => null, 'directions' => $list->directions()]);
    }

    public function store(EventRequest $request, EventService $service)
    {
        Gate::authorize('create', Event::class);
        $event = $service->create($request->validated(), $request->user(), $request->file('image'));

        return redirect()->route('events.show', $event)->with('success', 'Мероприятие создано в статусе «Черновик».');
    }

    public function edit(Event $event, EventListService $list)
    {
        Gate::authorize('update', $event);

        return view('events.form', ['event' => $event->load('direction'), 'directions' => $list->directions()]);
    }

    public function update(EventRequest $request, Event $event, EventService $service)
    {
        Gate::authorize('update', $event);
        $service->update($event, $request->validated(), (int) $request->input('version'), $request->file('image'), $request->boolean('remove_image'), $request->user());

        return redirect()->route('events.show', $event)->with('success', 'Изменения мероприятия сохранены.');
    }

    public function destroy(Request $request, Event $event, EventService $service)
    {
        Gate::authorize('delete', $event);
        $service->delete($event, $request->user());

        return redirect()->route('events.index')->with('success', 'Мероприятие удалено.');
    }
}
