<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OperatorInvitation extends Mailable
{
    use Queueable;

    public function __construct(
        public string $tenantName,
        public string $operatorName,
        public string $inviteUrl,
        public string $tenantUrl,
        public bool $reset = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reset
            ? __('Set a new password for TicketFox – :tenant', ['tenant' => $this->tenantName])
            : __("You've been invited to TicketFox – :tenant", ['tenant' => $this->tenantName]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.operator-invitation');
    }
}
