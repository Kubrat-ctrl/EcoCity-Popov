<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuditFilterRequest;
use App\Services\AuditListService;
use Illuminate\Support\Facades\Gate;

class AuditController extends Controller
{
    public function index(AuditFilterRequest $request, AuditListService $list)
    {
        Gate::authorize('admin');

        $filters = $request->validated();
        $logs = $list->query($filters)->paginate(25)->withQueryString();
        $actions = $list->actions();
        $types = $list->objectTypes();

        return view('audit.index', compact('logs', 'filters', 'actions', 'types'));
    }
}
