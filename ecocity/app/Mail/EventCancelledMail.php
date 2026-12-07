<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Письмо об отмене мероприятия; отправляется через очередь (ShouldQueue) только после фиксации транзакции. */
class EventCancelledMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $userName, public string $eventTitle, public string $reason, public string $eventUrl)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "EcoCity: мероприятие «{$this->eventTitle}» отменено");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.event-cancelled');
    }
}
