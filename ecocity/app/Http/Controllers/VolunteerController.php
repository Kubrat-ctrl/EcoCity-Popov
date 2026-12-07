<?php

namespace App\Http\Controllers;

use App\Http\Requests\VolunteerApplicationRequest;
use App\Models\Direction;
use App\Models\VolunteerApplication;
use App\Services\VolunteerService;

class VolunteerController extends Controller
{
    public function show()
    {
        return view('volunteer.index', [
            'directions' => Direction::orderBy('id')->get(),
            'slots' => VolunteerApplication::TIME_SLOTS,
        ]);
    }

    public function store(VolunteerApplicationRequest $request, VolunteerService $service)
    {
        $app = $service->submit($request->validated(), $request->ip());
        $request->session()->put('application_id', $app->id);

        return redirect()->route('volunteer.thanks');
    }

    public function thanks()
    {
        $id = session('application_id');

        return $id ? view('volunteer.thanks', compact('id')) : redirect()->route('volunteer');
    }
}
