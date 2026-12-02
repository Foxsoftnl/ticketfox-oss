<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Logboek van verzonden mails (centrale database van deze server). Alleen de envelop: van, aan, cc, onderwerp,
 * via welke mailserver en of het gelukt is. Loggen mag het versturen nooit laten mislukken.
 */
class MailLog
{
    /** Mailservers van Foxsoft zelf (niet die van de klant) */
    public const OURS = ['platform', 'default'];

    public static function record(Email $message, string $status = 'sent', ?string $error = null): void
    {
        try {
            $list = fn (array $a) => implode(', ', array_map(fn (Address $x) => $x->getAddress(), $a)) ?: null;
            DB::connection(config('tenancy.database.central_connection'))->table('mail_log')->insert([
                'tenant_id' => tenant()?->getTenantKey(),
                'via' => MailRouting::via(),
                'route' => mb_substr(MailRouting::describe(), 0, 250),
                'from' => $list($message->getFrom()),
                'to' => $list($message->getTo()),
                'cc' => $list(array_merge($message->getCc(), $message->getBcc())),
                'subject' => mb_substr((string) $message->getSubject(), 0, 500),
                'status' => $status,
                'error' => $error ? mb_substr($error, 0, 2000) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * @param  array{tenant?: ?string, ours?: bool, q?: ?string, limit?: int}  $p
     * @return list<array<string, mixed>>
     */
    public static function rows(array $p): array
    {
        $q = trim((string) ($p['q'] ?? ''));
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';

        return DB::connection(config('tenancy.database.central_connection'))->table('mail_log')
            ->when($p['tenant'] ?? null, fn ($w, $t) => $w->where('tenant_id', $t))
            ->when(! empty($p['ours']), fn ($w) => $w->whereIn('via', self::OURS))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('to', 'ilike', $like)->orWhere('cc', 'ilike', $like)
                ->orWhere('subject', 'ilike', $like)->orWhere('from', 'ilike', $like)))
            ->orderByDesc('id')->limit(min(1000, (int) ($p['limit'] ?? 500)))->get()
            ->map(fn ($r) => (array) $r)->all();
    }
}
