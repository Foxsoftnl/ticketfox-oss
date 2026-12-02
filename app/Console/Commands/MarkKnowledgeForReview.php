<?php

namespace App\Console\Commands;

use App\Models\KnowledgeItem;
use App\Models\Tenant;
use App\Support\SettingsSchema;
use Illuminate\Console\Command;

/**
 * Kennisitems die lang niet zijn bijgewerkt automatisch op "Gemarkeerd voor controle" zetten
 * (Instellingen → Kennisbeheer → Algemeen). Alleen items "In gebruik"; ze blijven bruikbaar.
 */
class MarkKnowledgeForReview extends Command
{
    protected $signature = 'knowledge:review {--tenant= : Alleen deze omgeving}';

    protected $description = 'Verouderde kennisitems markeren voor controle';

    public function handle(): int
    {
        $tenants = $this->option('tenant') ? Tenant::whereKey($this->option('tenant'))->get() : Tenant::query()->hostedHere()->where('status', 'active')->get();
        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($tenant) {
                $months = (int) (SettingsSchema::values('kennis-algemeen')['review_months'] ?? 0);
                if ($months <= 0) {
                    return;
                }
                // Zonder updated_at aan te passen: de datum van de laatste echte wijziging blijft zichtbaar
                $n = KnowledgeItem::query()->whereNull('archived_at')->where('status', 'in_use')
                    ->where('updated_at', '<=', now()->subMonths($months))->toBase()->update(['status' => 'review']);
                if ($n) {
                    $this->info("{$tenant->id}: {$n} kennisitems gemarkeerd voor controle");
                }
            });
        }

        return self::SUCCESS;
    }
}
