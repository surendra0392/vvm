<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class AuthorizedSystemTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $triggeredByName,
        public readonly string $triggeredAtIst,
        public readonly string $mailerDriver,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Visual Vibe Media — Authorized Mail Configuration Verification',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.system-test-mail',
            text: 'emails.system-test-mail-text',
        );
    }
}
