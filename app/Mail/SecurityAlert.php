<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent at once (not queued) when an address is blocked for repeated failed sign-ins. */
class SecurityAlert extends Mailable
{
    public function __construct(public string $ip, public int $attempts, public \DateTimeInterface $until, public array $emails = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Security alert: failed admin sign-ins from '.$this->ip);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.security-alert');
    }
}
