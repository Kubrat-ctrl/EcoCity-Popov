<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Event;
use App\Services\AuditLogger;
use App\Services\ReportService;
use App\Support\Phone;
use App\Support\Tz;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportService $reports)
    {
        Gate::authorize('admin');

        [$from, $to, $a, $b] = $reports->period($request->validated());

        return view('reports.index', [
            'from' => $from, 'to' => $to,
            'rows' => $reports->summary($a, $b),
            'top' => $reports->topVolunteers($a, $b),
            'events' => $reports->eventsInPeriod($a, $b),
        ]);
    }

    public function event(Event $event, ReportService $reports)
    {
        Gate::authorize('admin');

        return view('reports.event', $reports->eventReport($event));
    }

    public function eventCsv(Event $event, ReportService $reports)
    {
        Gate::authorize('admin');
        $data = $reports->eventReport($event);
        AuditLogger::log('event_report_exported', $event);
        $t = $data['totals'];

        return response()->streamDownload(function () use ($data, $event, $t) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM для Excel
            fputcsv($out, ['Команда', 'Участник', 'Телефон', 'Электронная почта', 'Присутствие'], ';');
            foreach ($data['regs'] as $reg) {
                foreach ($reg->members as $m) {
                    fputcsv($out, [
                        $reg->team->name, $m->user->name, Phone::format($m->user->phone), $m->user->email,
                        $m->attended === null ? 'Не отмечено' : ($m->attended ? 'Присутствовал' : 'Отсутствовал'),
                    ], ';');
                }
            }
            fputcsv($out, [], ';');
            fputcsv($out, ['Мероприятие', $event->title, Tz::dt($event->starts_at)], ';');
            fputcsv($out, ['Команд', $t['teams'], 'Участников', $t['people']], ';');
            fputcsv($out, ['Занято мест', $t['taken'].' из '.$t['capacity'], 'Заполняемость, %', $t['fill']], ';');
            fputcsv($out, ['Присутствовало', $t['present'].' из '.$t['marked'], 'Посещаемость, %', $t['attendance'] ?? ''], ';');
            fclose($out);
        }, 'event-'.$event->id.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
