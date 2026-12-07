<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Http\Requests\ExcludeRegistrationRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\AttendanceService;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EventRegistrationController extends Controller
{
    public function register(Request $request, Event $event, EventRegistrationService $service)
    {
        Gate::authorize('view', $event);
        Gate::authorize('registerTeam', $event);
        $reg = $service->register($event, $request->user());

        return redirect()->route('events.show', $event)->with('success', "Команда «{$reg->team->name}» зарегистрирована на мероприятие.");
    }

    public function waitlist(Request $request, Event $event, EventRegistrationService $service)
    {
        Gate::authorize('view', $event);
        Gate::authorize('registerTeam', $event);
        $reg = $service->joinWaitlist($event, $request->user());
        $text = $reg->status->value === 'confirmed' ? 'Мест хватило: регистрация подтверждена.' : 'Команда поставлена в лист ожидания.';

        return redirect()->route('events.show', $event)->with('success', $text);
    }

    public function cancel(Request $request, EventRegistration $registration, EventRegistrationService $service)
    {
        Gate::authorize('cancel', $registration);
        $service->cancel($registration, $request->user());

        return redirect()->route('events.show', $registration->event_id)->with('success', 'Регистрация отменена.');
    }

    public function exclude(ExcludeRegistrationRequest $request, EventRegistration $registration, EventRegistrationService $service)
    {
        Gate::authorize('exclude', $registration);
        $service->exclude($registration, $request->user(), $request->validated('reason'));

        return redirect()->route('events.show', $registration->event_id)->with('success', 'Команда исключена из мероприятия.');
    }

    public function attendance(AttendanceRequest $request, Event $event, AttendanceService $service)
    {
        Gate::authorize('markAttendance', $event);
        $service->mark($event, array_map('intval', $request->validated('attended') ?? []), $request->user());

        return redirect()->route('events.show', $event)->with('success', 'Отметки присутствия сохранены.');
    }
}
