<?php

namespace App\Console\Commands;

use App\Models\LookupValue;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Services\NotificationService;
use App\Services\TicketService;
use Illuminate\Console\Command;

/**
 * Gereedgemelde meldingen na X dagen automatisch afmelden (Instellingen → Meldingenbeheer → Algemeen).
 * Binnen die termijn kan de aanmelder nog melden dat het niet is opgelost; daarna = nieuwe melding.
 */
class AutoCloseTickets extends Command
{
    protected $signature = 'tickets:auto-close {--tenant= : Alleen deze omgeving}';

    protected $description = 'Gereedgemelde meldingen automatisch afmelden, afgemelde meldingen archiveren en stilliggende tweedelijns meldingen signaleren (volgens de instellingen)';

    public function handle(): int
    {
        $tenants = $this->option('tenant') ? Tenant::whereKey($this->option('tenant'))->get() : Tenant::query()->hostedHere()->where('status', 'active')->get();

        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($tenant) {
                $settings = app(TicketService::class)->settings();
                $this->archive($tenant->id, (int) ($settings['auto_archive_days'] ?? 0));
                $this->watch($tenant->id, (int) ($settings['watch_days'] ?? 0));
                $days = (int) ($settings['auto_close_days'] ?? 14);
                if ($days <= 0) {
                    return;
                }
                $closing = LookupValue::query()->list('statuses')->active()->get()->first(fn ($s) => $s->meta['closes'] ?? false)?->id;
                $count = 0;
                Ticket::query()->whereNull('archived_at')->whereNull('closed_at')->whereNotNull('completed_at')
                    ->where('completed_at', '<=', now()->subDays($days))
                    ->each(function (Ticket $t) use ($closing, $days, &$count) {
                        $t->forceFill(['closed_at' => now(), 'status_id' => $closing ?? $t->status_id])->save();
                        $t->actions()->create(['type' => 'system', 'body' => __('Closed automatically by the system (:days days after resolving)', ['days' => $days]), 'visible_to_caller' => false]);
                        $count++;
                    });
                if ($count) {
                    $this->info("{$tenant->id}: {$count} melding(en) afgemeld");
                }
            });
        }

        return self::SUCCESS;
    }

    /** Afgemelde meldingen na X dagen archiveren (uit de overzichten, wel vindbaar via Archief). */
    protected function archive(string $tenant, int $days): void
    {
        if ($days <= 0) {
            return;
        }
        // Per melding: regel in de acties en de geschiedenis (door het systeem), zonder mail of notificatie
        $n = 0;
        Ticket::query()->whereNull('archived_at')->whereNotNull('closed_at')->where('closed_at', '<=', now()->subDays($days))
            ->each(function (Ticket $t) use ($days, &$n) {
                $t->forceFill(['archived_at' => now()])->saveQuietly();
                $t->actions()->create(['type' => 'system', 'body' => __('Archived automatically by the system (:days days after closing)', ['days' => $days]), 'visible_to_caller' => false]);
                $t->history()->create(['user_id' => null, 'field' => __('Archive status'), 'old' => null, 'new' => __('Archived automatically (:days days after closing)', ['days' => $days])]);
                $n++;
            });
        if ($n) {
            $this->info("{$tenant}: {$n} melding(en) gearchiveerd");
        }
    }

    /**
     * Bewaakte periode: open tweedelijns meldingen zonder nieuwe actie in X dagen → notificatie aan behandelaar (of
     * groep), één keer per stilstand (opnieuw pas na een nieuwe actie).
     */
    protected function watch(string $tenant, int $days): void
    {
        if ($days <= 0) {
            return;
        }
        $last = "coalesce((select max(a.created_at) from ticket_actions a where a.ticket_id = tickets.id and a.type in ('action', 'request')), tickets.created_at)";
        $n = 0;
        Ticket::query()->where('line', 2)->whereNull('completed_at')->whereNull('archived_at')->where('on_hold', false)
            ->whereRaw("{$last} <= ?", [now()->subDays($days)])
            ->where(fn ($q) => $q->whereNull('watch_notified_at')->orWhereRaw("watch_notified_at < {$last}"))
            ->each(function (Ticket $t) use ($days, &$n) {
                app(NotificationService::class)->notify($t->operator_id, $t->operator_id ? null : $t->operator_group_id, 'updated', null,
                    fn () => __('Ticket :number has been idle for :days+ days', ['number' => $t->number, 'days' => $days]), $t->subject, "/meldingen/{$t->id}");
                $t->forceFill(['watch_notified_at' => now()])->saveQuietly();
                $n++;
            });
        if ($n) {
            $this->info("{$tenant}: {$n} stilliggende melding(en) gesignaleerd");
        }
    }
}
