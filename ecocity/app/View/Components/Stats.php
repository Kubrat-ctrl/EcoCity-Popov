<?php

namespace App\View\Components;

use App\Services\StatsService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Stats extends Component
{
    public array $stats;

    public function __construct(StatsService $service)
    {
        $this->stats = $service->get();
    }

    public function render(): View
    {
        return view('components.stats');
    }
}
