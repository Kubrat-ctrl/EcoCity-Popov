<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TemporaryPasswordMail extends Mailable
{
    public function __construct(public User $user, public string $password)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: ваша заявка одобрена');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.temp-password');
    }
}
