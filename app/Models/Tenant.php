<?php

namespace App\Models;

use App\Contracts\TenantHosting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

/**
 * Een TicketFox-omgeving (organisatie). Elke tenant heeft een eigen PostgreSQL-database.
 *
 * @property string $id Subdomein-slug, bv. "foxsoft"
 * @property string $name
 * @property string $status active|suspended|archived
 * @property string $mode internal|service_provider|hybrid
 * @property string $kind production|acceptance
 * @property string|null $production_id Bij acceptatie: de productieomgeving waarvan de gegevens komen
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    public const MODES = [
        'internal' => 'Internal (employees)',
        'service_provider' => 'Service provider (customers)',
        'hybrid' => 'Hybrid (both)',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'importing' => 'Importing',
        'suspended' => 'Paused',
        'archived' => 'Archived',
        'refreshing' => 'Refreshing',
    ];

    public const KINDS = [
        'production' => 'Production',
        'acceptance' => 'Acceptance',
    ];

    /** Achtervoegsel van een acceptatieomgeving: foxsoft → foxsoft-acc. */
    public const ACCEPTANCE_SUFFIX = '-acc';

    /** Subdomeinen die nooit een tenant mogen worden. */
    public const RESERVED_SLUGS = [
        'admin', 'www', 'api', 'app', 'mail', 'smtp', 'imap', 'status', 'docs',
        'static', 'cdn', 'assets', 'help', 'support', 'portal', 'ticketfox',
    ];

    protected static function booted(): void
    {
        // Herkende omgevingen staan in de cache (TenancyServiceProvider): bij elke wijziging direct vergeten
        $forget = fn (self $tenant) => app(DomainTenantResolver::class)->invalidateCache($tenant);
        static::saved($forget);
        static::deleting($forget);
    }

    /** ID is de slug (string), niet auto-increment. */
    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }

    /** Extra echte kolommen (bv. server_id van TicketFox Cloud). @var list<string> */
    public static array $extraCustomColumns = [];

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'status', 'mode', 'plan', 'primary_color', 'logo_path',
            'kind', 'production_id', 'refreshed_at', ...static::$extraCustomColumns];
    }

    protected function casts(): array
    {
        return ['refreshed_at' => 'datetime'];
    }

    /** Productie: de (eerste) acceptatieomgeving (als die er is). */
    public function acceptance(): HasOne
    {
        return $this->hasOne(self::class, 'production_id')->orderBy('id');
    }

    /** Productie: alle acceptatieomgevingen (naam-acc, naam-acc2, …). */
    public function acceptances(): HasMany
    {
        return $this->hasMany(self::class, 'production_id')->orderBy('id');
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(self::class, 'production_id');
    }

    /**
     * Omgevingen die op déze installatie draaien (niet: registraties van het beheerportaal voor andere servers).
     * Voor geplande taken (mail ophalen, automatisch afmelden, …).
     */
    public function scopeHostedHere(Builder $q): Builder
    {
        return app(TenantHosting::class)->scopeHostedHere($q);
    }

    public function isAcceptance(): bool
    {
        return $this->kind === 'acceptance';
    }

    public function url(string $path = '/'): string
    {
        // Eigen installatie: het adres van de installatie zelf (APP_URL), bv. https://servicedesk.bedrijf.nl
        if (config('ticketfox.single')) {
            $base = $this->kind === 'acceptance' ? (config('ticketfox.acceptance_url') ?: config('app.url')) : config('app.url');

            return rtrim((string) $base, '/').$path;
        }
        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $port = parse_url(config('app.url'), PHP_URL_PORT);

        return $scheme.'://'.$this->id.'.'.config('ticketfox.domain').($port ? ':'.$port : '').$path;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
