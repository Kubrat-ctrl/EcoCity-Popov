<?php

namespace App\Mail;

use App\Models\VolunteerApplication;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicationRejectedMail extends Mailable
{
    public function __construct(public VolunteerApplication $application, public string $reason)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: заявка отклонена');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-rejected');
    }
}
