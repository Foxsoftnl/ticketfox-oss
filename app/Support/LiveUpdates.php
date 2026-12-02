<?php

namespace App\Support;

use App\Events\CardChanged;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Resources\Registry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Verzamelt per request welke kaarten gewijzigd zijn en stuurt aan het eind één bericht via Reverb.
 * Een fout bij het versturen mag het opslaan nooit laten mislukken.
 */
class LiveUpdates
{
    /** Wijzigingen in deze kolommen tellen niet als "kaart gewijzigd". */
    public const IGNORED = ['preferences', 'remember_token', 'updated_at', 'last_login_at', 'last_seen_at', 'two_factor_confirmed_at'];

    /** @var array<string, array{url: string, kind: string}> */
    protected array $pending = [];

    protected bool $flushRegistered = false;

    /** Modellen koppelen: model → kaartadres + soort (voor lijsten). */
    public static function register(): void
    {
        $map = [
            Ticket::class => fn (Ticket $m) => ['/meldingen/'.$m->id, 'meldingen'],
            TicketAction::class => fn (TicketAction $m) => ['/meldingen/'.$m->ticket_id, 'meldingen'],
            Asset::class => fn (Asset $m) => ['/assets/'.$m->id, 'assets'],
            AssetType::class => fn (AssetType $m) => ['/assets/sjablonen/'.$m->id, 'assets'],
        ];
        foreach (Registry::all() as $slug => $resource) {
            $map[$resource::model()] ??= fn (Model $m) => ['/'.$slug.'/'.$m->getKey(), $slug];
        }

        foreach ($map as $model => $resolve) {
            $handler = function (Model $m) use ($resolve) {
                // Alleen echte inhoudelijke wijzigingen (niet: voorkeuren, inlogtoken, tijdstempels)
                if ($m->exists && ! $m->wasRecentlyCreated && array_diff(array_keys($m->getChanges()), self::IGNORED) === []) {
                    return;
                }
                [$url, $kind] = $resolve($m);
                app(self::class)->queue($url, $kind);
            };
            $model::saved($handler);
            $model::deleted($handler);
        }
    }

    public function queue(string $url, string $kind): void
    {
        if (! tenant()) {
            return;
        }
        $this->pending[$url] = ['url' => $url, 'kind' => $kind];
        if (! $this->flushRegistered) {
            $this->flushRegistered = true;
            app()->terminating(fn () => $this->flush());
            // Console/scheduler: direct na de opdracht
            if (app()->runningInConsole()) {
                register_shutdown_function(fn () => $this->flush());
            }
        }
    }

    /** Wachtende meldingen weggooien (bv. na een proefrun die is teruggedraaid). */
    public function discard(): void
    {
        $this->pending = [];
    }

    /** Direct versturen met een eigen afzender, bv. "Mailimport". */
    public function flush(?string $actor = null): void
    {
        if (! $this->pending || ! tenant()) {
            return;
        }
        $cards = array_values($this->pending);
        $this->pending = [];
        $user = auth('web')->user();
        $portal = auth('portal')->user();
        // Aanmelder in het selfserviceportal: met "via het selfserviceportal", zodat je ziet dat het de klant was
        $by = $actor ?? $user?->name ?? ($portal ? __(':name (via the self-service portal)', ['name' => $portal->display_name]) : __('System'));
        try {
            broadcast(new CardChanged((string) tenant('id'), $cards, $user?->id, $by, now()->toIso8601String()));
        } catch (Throwable $e) {
            Log::warning('Live update niet verstuurd: '.$e->getMessage());
        }
    }
}
