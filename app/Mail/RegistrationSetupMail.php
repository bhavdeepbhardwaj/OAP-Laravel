<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationSetupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $setupUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'OAPFMP: Your registration is complete'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-setup',
            with: [
                'name' => $this->name,
                'setupUrl' => $this->setupUrl,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
