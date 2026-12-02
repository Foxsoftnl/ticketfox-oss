<?php

namespace App\Listeners;

use App\Support\SettingsSchema;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;

/**
 * E-mailinstellingen van de omgeving toepassen vlak voor verzenden:
 * afzender, antwoordadres en restricties (alleen toegestane domeinen, anders omleiden of niet versturen).
 */
class ApplyMailRestrictions
{
    public function handle(MessageSending $event): bool
    {
        if (! tenant()) {
            return true;
        }
        $cfg = SettingsSchema::values('e-mail');
        $message = $event->message;

        // Afzender alleen bij een eigen mailserver; via de mailserver van Foxsoft blijft de afzender van Foxsoft
        $ownServer = ($cfg['out_mode'] ?? 'platform') !== 'platform';
        if ($ownServer && ($cfg['from_address'] || $cfg['from_name'])) {
            $current = $message->getFrom()[0] ?? null;
            $message->from(new Address($cfg['from_address'] ?: ($current?->getAddress() ?? config('mail.from.address')), $cfg['from_name'] ?: (tenant('name') ?? '')));
        }
        if ($ownServer && $cfg['reply_to']) {
            $message->replyTo($cfg['reply_to']);
        }

        if ($cfg['allowed'] === 'all') {
            return true;
        }
        $domains = collect(preg_split('/[\s,;]+/', (string) $cfg['domains']))->map(fn ($d) => strtolower(ltrim(trim($d), '@')))->filter()->all();
        $allowed = fn (Address $a) => $cfg['allowed'] === 'domains' && in_array(strtolower(substr((string) strrchr($a->getAddress(), '@'), 1)), $domains, true);

        // Alle ontvangers controleren: Aan, CC én BCC (anders gaat CC/BCC ongefilterd naar buiten)
        $to = array_values(array_filter($message->getTo(), $allowed));
        $cc = array_values(array_filter($message->getCc(), $allowed));
        $bcc = array_values(array_filter($message->getBcc(), $allowed));
        if (count($to) === count($message->getTo()) && count($cc) === count($message->getCc()) && count($bcc) === count($message->getBcc())) {
            return true;
        }
        if ($cfg['redirect_to']) {
            $message->to(new Address($cfg['redirect_to']));
            $message->cc();
            $message->bcc();
            $message->getHeaders()->addTextHeader('X-TicketFox-Omgeleid', 'ja');

            return true;
        }
        if (! $to && ! $cc && ! $bcc) {
            return false; // niets toegestaan → niet versturen
        }
        $message->to(...$to);
        $message->cc(...$cc);
        $message->bcc(...$bcc);

        return true;
    }
}
