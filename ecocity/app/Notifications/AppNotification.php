<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Универсальное внутреннее уведомление (канал database): текст + необязательная ссылка. */
class AppNotification extends Notification
{
    public function __construct(public string $message, public ?string $url = null)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
