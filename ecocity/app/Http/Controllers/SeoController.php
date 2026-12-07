<?php

namespace App\Http\Controllers;

use App\Models\Event;

class SeoController extends Controller
{
    public function sitemap()
    {
        $pages = collect(['/', 'about', 'events', 'volunteer'])->map(fn ($p) => ['loc' => url($p), 'lastmod' => null]);
        $events = Event::where('status', '!=', 'draft')->get(['id', 'updated_at'])
            ->map(fn ($e) => ['loc' => url('events/'.$e->id), 'lastmod' => $e->updated_at->toAtomString()]);

        return response()->view('sitemap', ['urls' => $pages->concat($events)])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $body = "User-agent: *\n";
        foreach (['profile', 'teams', 'invite', 'users', 'applications', 'reports', 'audit', 'notifications', 'login', 'register', 'logout'] as $p) {
            $body .= "Disallow: /{$p}\n";
        }
        $body .= 'Sitemap: '.url('sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
