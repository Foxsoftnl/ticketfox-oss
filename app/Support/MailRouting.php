<?php

namespace App\Support;

use App\Models\MailAccount;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Via welke mailserver gaat de mail van deze omgeving?
 *  1. Eigen mailserver van de omgeving (Instellingen → E-mailinstellingen): SMTP of een Microsoft 365-mailbox;
 *  2. anders de mailserver van Foxsoft (beheerportaal → E-mail): SMTP of Microsoft 365;
 *  3. anders de standaard uit de serverconfiguratie (.env, bv. Mailpit in ontwikkeling).
 */
class MailRouting
{
    protected static ?array $original = null;

    /** Na het starten (of beëindigen) van een omgeving: standaardmailer instellen. */
    public static function apply(): void
    {
        $route = tenant() ? self::tenantRoute() : null;
        $route ??= self::platformRoute();
        // Server zonder mailserver (MAIL_MAILER=log, zie installeer-ticketfox.sh) en ook niets ingesteld:
        // niet stil in het logboek, maar weigeren met een duidelijke melding
        $default = config('mail.default') === 'routed' ? (self::$original['default'] ?? null) : config('mail.default');
        if (! $route && $default === 'log') {
            $route = ['mailer' => ['transport' => 'unconfigured']];
        }
        if ($route) {
            // Oorspronkelijke instelling bewaren, zodat een volgende omgeving zonder eigen server weer de standaard krijgt
            if (config('mail.default') !== 'routed') {
                self::$original = ['default' => config('mail.default'), 'from' => config('mail.from.address')];
            }
            config(['mail.mailers.routed' => $route['mailer'], 'mail.default' => 'routed']);
            if (! empty($route['from'])) {
                config(['mail.from.address' => $route['from']]);
            }
        } elseif (config('mail.default') === 'routed' && self::$original) {
            config(['mail.default' => self::$original['default'], 'mail.from.address' => self::$original['from']]);
        }
        Mail::purge('routed');
    }

    /** @return array{mailer: array<string, mixed>, from?: string|null}|null */
    public static function tenantRoute(): ?array
    {
        try {
            $s = SettingsSchema::values('e-mail');
        } catch (Throwable) {
            return null;
        }

        return match ($s['out_mode'] ?? 'platform') {
            'smtp' => filled($s['smtp_host'] ?? null) ? ['mailer' => self::smtp($s['smtp_host'], (int) ($s['smtp_port'] ?: 587), $s['smtp_encryption'] ?? 'tls',
                $s['smtp_username'] ?? null, self::decrypt($s['smtp_password'] ?? null)), 'from' => $s['from_address'] ?: ($s['smtp_username'] ?? null)] : null,
            // Microsoft 365: een mailbox van Mailboxen, of de eigen app-registratie (tenant-ID, client-ID, geheim, mailbox)
            'microsoft' => ($a = MailAccount::query()->where('provider', 'microsoft')->find((int) ($s['out_account_id'] ?? 0)))
                ? ['mailer' => ['transport' => 'graph', 'tenant_id' => $a->ms_tenant_id, 'client_id' => $a->ms_client_id, 'client_secret' => (string) $a->ms_client_secret, 'mailbox' => $a->mailbox],
                    'from' => $s['from_address'] ?: $a->mailbox]
                : (filled($s['ms_tenant_id'] ?? null) && filled($s['ms_client_id'] ?? null) && filled($s['ms_mailbox'] ?? null)
                    ? ['mailer' => ['transport' => 'graph', 'tenant_id' => $s['ms_tenant_id'], 'client_id' => $s['ms_client_id'],
                        'client_secret' => (string) self::decrypt($s['ms_client_secret'] ?? null), 'mailbox' => $s['ms_mailbox']],
                        'from' => $s['from_address'] ?: $s['ms_mailbox']]
                    : null),
            default => null,
        };
    }

    /** @return array{mailer: array<string, mixed>, from?: string|null}|null */
    public static function platformRoute(): ?array
    {
        $p = PlatformSettings::get('mail');

        return match ($p['mode'] ?? 'env') {
            'smtp' => filled($p['smtp_host'] ?? null) ? ['mailer' => self::smtp($p['smtp_host'], (int) ($p['smtp_port'] ?? 587), $p['smtp_encryption'] ?? 'tls',
                $p['smtp_username'] ?? null, $p['smtp_password'] ?? null), 'from' => $p['from_address'] ?? null] : null,
            'microsoft' => filled($p['ms_mailbox'] ?? null) ? ['mailer' => ['transport' => 'graph', 'tenant_id' => $p['ms_tenant_id'] ?? '', 'client_id' => $p['ms_client_id'] ?? '',
                'client_secret' => $p['ms_client_secret'] ?? '', 'mailbox' => $p['ms_mailbox']], 'from' => $p['from_address'] ?? $p['ms_mailbox']] : null,
            default => null,
        };
    }

    /** Via welke mailserver gaat de mail nu: platform/default (Foxsoft) of smtp/microsoft (eigen server van de klant). */
    public static function via(): string
    {
        if ($t = tenant() ? self::tenantRoute() : null) {
            return $t['mailer']['transport'] === 'graph' ? 'microsoft' : 'smtp';
        }

        return self::platformRoute() ? 'platform' : 'default';
    }

    /** Leesbare omschrijving voor het scherm ("Mailserver van Foxsoft", "Eigen SMTP-server smtp.x.nl", …). */
    public static function describe(): string
    {
        if ($t = tenant() ? self::tenantRoute() : null) {
            $target = (string) ($t['mailer']['mailbox'] ?? $t['mailer']['host']);

            return $t['mailer']['transport'] === 'graph' ? __('Own Microsoft 365 mailbox :mailbox', ['mailbox' => $target]) : __('Own SMTP server :host', ['host' => $target]);
        }

        return self::providerLabel();
    }

    /** "Mailserver van Foxsoft" (TicketFox Cloud) of "Mailserver van deze installatie". */
    public static function providerLabel(): string
    {
        $name = config('ticketfox.mail_provider_name');

        return $name ? __('Mail server of :name', ['name' => $name]) : __('Mail server of this installation');
    }

    protected static function smtp(string $host, int $port, string $enc, ?string $user, ?string $pass): array
    {
        return ['transport' => 'smtp', 'host' => $host, 'port' => $port, 'scheme' => $enc === 'ssl' ? 'smtps' : null,
            'username' => $user ?: null, 'password' => $pass ?: null, 'timeout' => 20, 'local_domain' => null];
    }

    protected static function decrypt(?string $v): ?string
    {
        if (blank($v)) {
            return null;
        }
        try {
            return Crypt::decryptString($v);
        } catch (Throwable) {
            return $v;
        }
    }
}
