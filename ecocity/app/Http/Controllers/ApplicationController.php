<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\ApplicationReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', VolunteerApplication::class);

        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true) ? $request->query('status') : 'pending';
        $q = trim((string) $request->query('q', ''));

        $apps = VolunteerApplication::with('direction')
            ->where('status', $status)
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->orderBy('created_at', $status === 'pending' ? 'asc' : 'desc')->orderBy('id')
            ->paginate(15)->withQueryString();

        return view('applications.index', compact('apps', 'status', 'q'));
    }

    public function show(VolunteerApplication $application)
    {
        Gate::authorize('view', $application);

        return view('applications.show', ['app' => $application->load('direction', 'reviewer', 'user')]);
    }

    public function approve(Request $request, VolunteerApplication $application, ApplicationReviewService $service)
    {
        Gate::authorize('review', $application);

        $result = $service->approve($application, $request->user());
        $redirect = redirect()->route('applications.show', $application)
            ->with('success', "Заявка №{$application->id} одобрена. Временный пароль отправлен на {$result['user']->email}.");

        return $result['team_found'] === false
            ? $redirect->with('warning', 'Команда с указанным названием не найдена: заявка на вступление не создана.')
            : $redirect;
    }

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, ApplicationReviewService $service)
    {
        Gate::authorize('review', $application);

        $service->reject($application, $request->user(), $request->validated('reason'));

        return redirect()->route('applications.show', $application)->with('success', "Заявка №{$application->id} отклонена.");
    }
}
