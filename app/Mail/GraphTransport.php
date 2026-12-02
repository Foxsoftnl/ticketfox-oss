<?php

namespace App\Mail;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Versturen via Microsoft 365 (Microsoft Graph, app-registratie met client credentials en de toepassingsmachtiging
 * Mail.Send). Gebruikt voor de mailserver van Foxsoft (beheerportaal) of de eigen Microsoft 365-mailbox van een omgeving.
 */
class GraphTransport extends AbstractTransport
{
    public function __construct(
        protected string $tenantId,
        protected string $clientId,
        protected string $clientSecret,
        protected string $mailbox,
    ) {
        parent::__construct();
    }

    protected function token(): string
    {
        $key = 'ms-send-token:'.sha1($this->tenantId.'|'.$this->clientId.'|'.$this->clientSecret);

        return Cache::remember($key, 3000, function () {
            $r = Http::asForm()->timeout(20)->post("https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token", [
                'client_id' => $this->clientId, 'client_secret' => $this->clientSecret,
                'scope' => 'https://graph.microsoft.com/.default', 'grant_type' => 'client_credentials',
            ]);
            if (! $r->successful() || ! $r->json('access_token')) {
                throw new RuntimeException(__('Signing in to Microsoft failed: :error', ['error' => $r->json('error_description') ?? $r->json('error') ?? $r->status()]));
            }

            return (string) $r->json('access_token');
        });
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $list = fn (array $addresses) => array_map(fn (Address $a) => ['emailAddress' => array_filter(['address' => $a->getAddress(), 'name' => $a->getName() ?: null])], $addresses);
        $html = $email->getHtmlBody();
        $payload = [
            'message' => array_filter([
                'subject' => (string) $email->getSubject(),
                'body' => ['contentType' => $html !== null ? 'HTML' : 'Text', 'content' => (string) ($html ?? $email->getTextBody() ?? '')],
                'toRecipients' => $list($email->getTo()),
                'ccRecipients' => $list($email->getCc()),
                'bccRecipients' => $list($email->getBcc()),
                'replyTo' => $list($email->getReplyTo()),
                'attachments' => array_map(fn ($part) => [
                    '@odata.type' => '#microsoft.graph.fileAttachment',
                    'name' => $part->getFilename() ?? 'bijlage',
                    'contentType' => $part->getMediaType().'/'.$part->getMediaSubtype(),
                    'contentBytes' => base64_encode($part->getBody()),
                    'isInline' => $part->getDisposition() === 'inline',
                    'contentId' => $part->hasContentId() ? $part->getContentId() : null,
                ], $email->getAttachments()),
            ], fn ($v) => $v !== []),
            'saveToSentItems' => true,
        ];
        $r = Http::withToken($this->token())->timeout(60)->acceptJson()
            ->post('https://graph.microsoft.com/v1.0/users/'.rawurlencode($this->mailbox).'/sendMail', $payload);
        if (! $r->successful()) {
            throw new RuntimeException(__('Sending via Microsoft 365 failed: :error', ['error' => $r->json('error.message') ?? $r->status()]));
        }
    }

    public function __toString(): string
    {
        return 'graph://'.$this->mailbox;
    }
}
