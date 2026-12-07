<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Services\HomeService;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home(Request $request, HomeService $home)
    {
        [$ctaLabel, $ctaUrl] = $home->cta($request->user());

        return view('pages.home', [
            'events' => $home->upcoming(3),
            'ctaLabel' => $ctaLabel,
            'ctaUrl' => $ctaUrl,
        ]);
    }

    public function about()
    {
        $directions = Direction::withCount(['events' => fn ($q) => $q->where('status', '!=', 'draft')])->orderBy('id')->get();

        return view('pages.about', compact('directions'));
    }
}
