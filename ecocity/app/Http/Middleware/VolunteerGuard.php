<?php

namespace App\Http\Middleware;

use App\Services\VolunteerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Honeypot и ограничение частоты отправки формы волонтёра (по числу созданных заявок с IP). */
class VolunteerGuard
{
    public function __construct(private VolunteerService $service)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->filled('website')) {
            // бот: делаем вид, что заявка принята, но ничего не сохраняем
            $request->session()->put('application_id', random_int(1000, 9999));

            return redirect()->route('volunteer.thanks');
        }

        abort_if($this->service->tooManyFromIp($request->ip()), 429);

        return $next($request);
    }
}
