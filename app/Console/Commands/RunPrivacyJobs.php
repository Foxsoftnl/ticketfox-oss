<?php

namespace App\Console\Commands;

use App\Models\Attachment;
use App\Models\Location;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketEmail;
use App\Support\SettingsSchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Verantwoord datagebruik (elke nacht, per omgeving, volgens Instellingen → Verantwoord datagebruik):
 * gearchiveerde personen en aanmeldergegevens in afgemelde meldingen anonimiseren, en bijlagen/e-mails/bestanden
 * na de bewaartermijn verwijderen; auditlog opschonen na de bewaartermijn.
 */
class RunPrivacyJobs extends Command
{
    protected $signature = 'privacy:run {--tenant= : Alleen deze omgeving}';

    protected $description = 'Anonimiseren en bewaartermijnen toepassen (Verantwoord datagebruik)';

    public function handle(): int
    {
        $tenants = $this->option('tenant') ? Tenant::whereKey($this->option('tenant'))->get() : Tenant::query()->hostedHere()->where('status', 'active')->get();
        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($tenant) {
                $s = SettingsSchema::values('verantwoord-datagebruik');
                $done = array_filter([
                    'personen geanonimiseerd' => $this->anonymizePersons((int) ($s['anonymize_persons_months'] ?? 0)),
                    'meldingen geanonimiseerd' => $this->anonymizeTickets((int) ($s['anonymize_tickets_months'] ?? 0)),
                    'bijlagen verwijderd' => $this->ticketAttachments((int) ($s['attachment_retention_months'] ?? 0)),
                    'e-mails verwijderd' => $this->emails((int) ($s['email_retention_months'] ?? 0)),
                    'bestanden van gearchiveerde relaties verwijderd' => $this->archivedFiles((int) ($s['archived_files_months'] ?? 0)),
                    'regels uit de auditlog verwijderd' => $this->auditLog((int) ($s['audit_retention_months'] ?? 24)),
                    'portaalbezoeken verwijderd' => $this->portalVisits((int) ($s['portal_visits_months'] ?? 12)),
                ]);
                foreach ($done as $what => $n) {
                    $this->info("{$tenant->id}: {$n} {$what}");
                }
            });
        }

        return self::SUCCESS;
    }

    protected function anonymizePersons(int $months): int
    {
        if ($months <= 0) {
            return 0;
        }
        $n = 0;
        Person::query()->whereNotNull('archived_at')->where('archived_at', '<=', now()->subMonths($months))
            ->where(fn ($q) => $q->whereNull('last_name')->orWhere('last_name', 'not like', 'Geanonimiseerd%'))
            ->each(function (Person $p) use (&$n) {
                $p->forceFill([
                    'first_name' => null, 'name_prefix' => null, 'last_name' => "Geanonimiseerd {$p->id}", 'initials' => null, 'birth_name' => null, 'title' => null,
                    'email' => null, 'phone' => null, 'mobile' => null, 'fax' => null, 'network_login' => null, 'ssp_login' => null, 'ssp_password' => null, 'notes' => null,
                    'private_street' => null, 'private_postcode' => null, 'private_city' => null, 'private_phone' => null, 'private_mobile' => null,
                    'private_email' => null, 'birth_date' => null, 'extra_1' => null, 'extra_2' => null,
                ])->saveQuietly();
                $this->anonymizeAudit($p->id);
                $n++;
            });

        return $n;
    }

    /** AVG: persoonsgegevens ook uit de auditlog halen (de regels zelf blijven, zonder inhoud). */
    protected function anonymizeAudit(int $personId): void
    {
        DB::table('audit_logs')->where('subject_type', 'Person')->where('subject_id', $personId)
            ->update(['subject_label' => "Geanonimiseerd {$personId}", 'changes' => null]);
        DB::table('audit_logs')->where('actor_type', 'person')->where('actor_id', $personId)
            ->update(['actor_name' => "Geanonimiseerd {$personId}"]);
    }

    /** Auditlog opschonen na de bewaartermijn (rechtstreeks: het model zelf staat verwijderen niet toe). */
    /** Gebruik van de selfserviceportal (bezoeken per persoon per dag) na de bewaartermijn verwijderen. */
    protected function portalVisits(int $months): int
    {
        if ($months <= 0) {
            return 0;
        }

        return DB::table('portal_visits')->where('date', '<', now()->subMonths($months)->toDateString())->delete();
    }

    protected function auditLog(int $months): int
    {
        if ($months <= 0) {
            return 0;
        }

        return DB::table('audit_logs')->where('created_at', '<', now()->subMonths($months))->delete();
    }

    protected function anonymizeTickets(int $months): int
    {
        if ($months <= 0) {
            return 0;
        }

        return Ticket::query()->whereNotNull('closed_at')->where('closed_at', '<=', now()->subMonths($months))
            ->where(fn ($q) => $q->whereNotNull('caller_id')->orWhereNotNull('caller_email')->orWhereNotNull('caller_phone')
                ->orWhere(fn ($w) => $w->whereNotNull('caller_name')->where('caller_name', '!=', 'Geanonimiseerd')))
            ->update(['caller_id' => null, 'caller_name' => 'Geanonimiseerd', 'caller_email' => null, 'caller_phone' => null]);
    }

    protected function ticketAttachments(int $months): int
    {
        if ($months <= 0) {
            return 0;
        }
        $tickets = Ticket::query()->whereNotNull('closed_at')->where('closed_at', '<=', now()->subMonths($months))->select('id');
        $n = 0;
        // Per stuk verwijderen, zodat ook het bestand op schijf wordt opgeruimd
        Attachment::query()->where('attachable_type', Ticket::class)->whereIn('attachable_id', $tickets)->whereNotNull('path')
            ->each(function (Attachment $a) use (&$n) {
                $a->delete();
                $n++;
            });

        return $n;
    }

    protected function emails(int $months): int
    {
        if ($months <= 0) {
            return 0;
        }

        return TicketEmail::query()->whereIn('ticket_id', Ticket::query()->whereNotNull('closed_at')->where('closed_at', '<=', now()->subMonths($months))->select('id'))->delete();
    }

    protected function archivedFiles(int $months): int
    {
        if ($months <= 0) {
            return 0;
        }
        $n = 0;
        foreach ([Person::class, Organisation::class, Location::class] as $class) {
            $ids = $class::query()->whereNotNull('archived_at')->where('archived_at', '<=', now()->subMonths($months))->select('id');
            Attachment::query()->where('attachable_type', $class)->whereIn('attachable_id', $ids)->whereNotNull('path')
                ->each(function (Attachment $a) use (&$n) {
                    $a->delete();
                    $n++;
                });
        }

        return $n;
    }
}
