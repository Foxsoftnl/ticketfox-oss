<?php

namespace App\Mail;

use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Er is nog geen mailserver ingesteld (niet in de omgeving, niet in het beheerportaal): niet stil "versturen"
 * naar het logboek, maar weigeren met een duidelijke melding voor de behandelaar.
 */
class UnconfiguredTransport extends AbstractTransport
{
    public const MESSAGE = 'Email not sent: no mail server has been set up yet. Please contact your organisation\'s IT department.';

    protected function doSend(SentMessage $message): void
    {
        throw new TransportException(__(self::MESSAGE));
    }

    public function __toString(): string
    {
        return 'unconfigured';
    }
}
