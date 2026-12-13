<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailChangeVerificationCode extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $code,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verifikasi perubahan email CampusEvent',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.email-change-verification',
            with: [
                'name' => $this->name,
                'code' => $this->code,
                'expiresInMinutes' => (int) config('email_verification.expires_after_minutes', 10),
            ],
        );
    }
}
