<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрывает регистрацию на мероприятиях, у которых закончился период регистрации (идемпотентно)';

    public function handle(EventStatusService $service): int
    {
        $this->info('Обработано мероприятий: '.$service->closeExpired());

        return self::SUCCESS;
    }
}
