<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\LookupValue;
use App\Models\Ticket;
use App\Support\Locales;
use App\Support\SettingsSchema;
use Illuminate\Support\Facades\DB;

/**
 * "Automatisch status bepalen" bij middelen: een middel is niet operationeel zolang er een open melding van een
 * storingssoort aan hangt (als object of via Koppelingen → Middelen), en wordt vanzelf weer operationeel als die
 * gereed is. Per omgeving uit te zetten (Instellingen → Asset Management); "Status handmatig" op het middel gaat altijd voor.
 */
class AssetStatus
{
    /** Status (operationeel / niet operationeel) überhaupt bijhouden; uit = nergens tonen. */
    public static function tracked(): bool
    {
        return (bool) (SettingsSchema::values('assets-algemeen')['status_enabled'] ?? true);
    }

    public static function enabled(): bool
    {
        return self::tracked() && (bool) (SettingsSchema::values('assets-algemeen')['auto_status_enabled'] ?? true);
    }

    /** @return list<int> meldingsoorten die als storing tellen (standaard "Storing") */
    public static function ticketTypes(): array
    {
        $types = SettingsSchema::values('assets-algemeen')['auto_status_types'] ?? null;

        return array_map('intval', $types ?: LookupValue::query()->list('ticket_types')->whereIn('name', array_unique(['Storing', __('Incident', [], Locales::default())]))->pluck('id')->all());
    }

    /** De open storingsmelding die het middel niet operationeel maakt (de oudste), of null. */
    public static function blockingTicket(Asset $asset): ?Ticket
    {
        return Ticket::query()->whereNull('completed_at')->whereNull('archived_at')
            ->whereIn('ticket_type_id', self::ticketTypes() ?: [0])
            ->where(fn ($q) => $q->where('asset_id', $asset->id)->orWhereHas('assets', fn ($a) => $a->whereKey($asset->id)))
            ->oldest('id')->first(['id', 'number', 'subject']);
    }

    /** Status van deze middelen opnieuw bepalen (na opslaan/koppelen van een melding of aanzetten van automatisch). De regel in de geschiedenis staat op naam van het systeem. */
    public static function refresh(iterable $assets, ?int $userId = null): void
    {
        if (! self::enabled()) {
            return;
        }
        foreach ($assets as $asset) {
            if (! $asset instanceof Asset || ! ($asset->auto_status ?? true)) {
                continue;
            }
            $blocking = self::blockingTicket($asset);
            $operational = $blocking === null;
            if ((bool) ($asset->operational ?? true) === $operational) {
                continue;
            }
            DB::transaction(function () use ($asset, $operational, $blocking) {
                $asset->forceFill(['operational' => $operational])->save();
                $asset->history()->create(['user_id' => null, 'event' => 'changed', 'field' => __('Status'),
                    'old' => $operational ? __('Not operational') : __('Operational'),
                    'new' => $operational ? __('Operational (fault resolved)') : __('Not operational because of ticket :number', ['number' => $blocking->number])]);
            });
        }
    }

    /** Alle middelen van een melding (object + Koppelingen → Middelen), plus een eventueel vorig object. */
    public static function refreshForTicket(Ticket $ticket, ?int $previousAssetId = null, ?int $userId = null): void
    {
        if (! self::enabled()) {
            return;
        }
        $ids = $ticket->assets()->pluck('assets.id')->push($ticket->asset_id)->push($previousAssetId)->filter()->unique()->all();
        self::refresh(Asset::whereIn('id', $ids)->get(), $userId);
    }
}
