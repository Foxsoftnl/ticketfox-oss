<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\LookupValue;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Audit;
use App\Support\Locales;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Contractbeheer op de achtergrond (RunContracts): automatisch verlengen op de einddatum en een herinneringsmelding
 * op het ingestelde moment. Nooit dubbel: per contract een rijlock, en reminded_for onthoudt voor welke einddatum
 * de herinnering al gemaakt is.
 */
class ContractService
{
    public function __construct(protected TicketService $tickets) {}

    /** @return array{renewed: int, reminded: int} */
    public function runDue(?CarbonInterface $now = null): array
    {
        $today = CarbonImmutable::instance($now ?? now())->startOfDay();
        $renewed = $reminded = 0;

        // 1. Automatisch verlengen: einddatum voorbij → één (of zo nodig meer) looptijd(en) verder
        $ids = Contract::query()->whereNull('archived_at')->where('auto_renew', true)->where('end_date', '<', $today->toDateString())->pluck('id');
        foreach ($ids as $id) {
            $renewed += $this->locked($id, function (Contract $c) use ($today) {
                if (! $c->auto_renew || ! $c->end_date || $c->end_date->format('Y-m-d') >= $today->toDateString()) {
                    return 0;
                }
                $to = CarbonImmutable::parse($c->end_date->format('Y-m-d'));
                while ($to->lessThan($today)) {
                    $to = $to->addMonthsNoOverflow(max(1, (int) $c->renewal_months));
                }
                $this->renew($c, $to, null, true);

                return 1;
            });
        }

        // 2. Herinnering: moment bereikt, einddatum nog niet voorbij, en voor deze einddatum nog niet herinnerd
        $ids = Contract::query()->whereNull('archived_at')->whereNotNull('end_date')->where('end_date', '>=', $today->toDateString())
            ->where(fn ($q) => $q->whereNull('reminded_for')->orWhereColumn('reminded_for', '!=', 'end_date'))->pluck('id');
        foreach ($ids as $id) {
            $reminded += $this->locked($id, function (Contract $c) use ($today) {
                $at = $c->reminderDate();
                if (! $at || $at->greaterThan($today) || $c->reminded_for?->format('Y-m-d') === $c->end_date->format('Y-m-d')) {
                    return 0;
                }
                $this->remind($c);
                $c->forceFill(['reminded_for' => $c->end_date->format('Y-m-d')])->save();

                return 1;
            });
        }

        return ['renewed' => $renewed, 'reminded' => $reminded];
    }

    protected function locked(int $id, callable $fn): int
    {
        try {
            return DB::transaction(function () use ($id, $fn) {
                $c = Contract::query()->lockForUpdate()->find($id);

                return $c && ! $c->archived_at ? (int) $fn($c) : 0;
            });
        } catch (Throwable $e) {
            Log::warning("Contract {$id}: {$e->getMessage()}");

            return 0;
        }
    }

    /** Herinneringsmelding met verwijzing naar het contract (via TicketService: nummering, Actiebeheer, SLA). */
    public function remind(Contract $c): Ticket
    {
        $s = Contract::settings();
        $notice = $c->noticeDate();
        $deadline = $notice ?? CarbonImmutable::parse($c->end_date->format('Y-m-d'));
        $url = url("/contracten/{$c->id}");
        $sale = $c->isSale();
        $files = $c->attachments()->get()->map(fn ($a) => '<a href="'.e(url("/contracten/bijlagen/{$a->id}")).'">'.e($a->name).'</a>'
            .($a->category_id ? ' ('.e((string) LookupValue::find($a->category_id)?->name).')' : ''))->implode(', ');
        // Opgeslagen als verzoek van de melding: in de taal van dat moment (bij de planner de hoofdtaal)
        $rows = array_filter([
            __('Contract') => '<a href="'.e($url).'">'.e($c->name).'</a>'.($c->reference ? ' ('.e($c->reference).')' : ''),
            __('Type') => e((string) $c->contractType?->name),
            __('Supplier') => $sale ? null : e((string) $c->supplier?->name), $sale ? __('Customer') : __('Organisation') => e((string) $c->organisation?->name),
            __('Contact person') => e((string) $c->contactPerson?->display_name),
            __('End date') => $c->end_date->format('d-m-Y'), __('Cancel before') => $notice?->format('d-m-Y'),
            __('Renew automatically') => $c->auto_renew ? __('yes') : __('no'), __('Costs') => $c->costsText(), __('Attachments') => $files,
        ]);
        $intro = $sale
            ? ($notice ? __('The notice period of this sales contract is ending. Offer the customer a renewal in good time or adjust the price.') : __('This sales contract is ending. Offer the customer a renewal or adjust the price.'))
            : ($notice ? __('The notice period of this contract is ending. Renew or cancel in good time.') : __('This contract is ending. Renew it or let it expire.'));
        $request = '<p>'.$intro.'</p><p>'.collect($rows)->map(fn ($v, $k) => "<strong>{$k}:</strong> {$v}")->implode('<br>').'</p>';
        $subject = $sale
            ? ($notice ? __('Offer renewal before :date', ['date' => $notice->format('d-m-Y')]) : __('Offer renewal (ends on :date)', ['date' => $c->end_date->format('d-m-Y')]))
            : ($notice ? __('Cancel or renew contract before :date', ['date' => $notice->format('d-m-Y')]) : __('Contract ends on :date', ['date' => $c->end_date->format('d-m-Y')]));
        $data = array_filter([
            'line' => $s['line'],
            'subject' => Str::limit($subject.': '.$c->name, 200, ''),
            // Verkoop: de klant (contactpersoon) als aanmelder
            'caller_id' => $sale ? $c->contact_person_id : null,
            'request' => $request,
            'operator_group_id' => $c->operator_group_id ?? $s['operator_group_id'],
            'operator_id' => $c->operator_id,
            'asset_id' => $c->linkedAssets()->orderBy('number')->value('assets.id'),
        ], fn ($v) => $v !== null && $v !== '');
        if ($deadline->isFuture()) {
            $data['deadline_at'] = $deadline->setTime(17, 0)->toDateTimeString();
            $data['deadline_manual'] = true;
        }
        $ticket = $this->tickets->save(new Ticket, $data, null);
        $ticket->forceFill(['contract_id' => $c->id])->saveQuietly();
        $c->linkedTickets()->syncWithoutDetaching([$ticket->id => ['created_at' => now()]]);
        $ticket->actions()->create(['type' => 'system', 'visible_to_caller' => false, 'body' => e(__('Contract reminder: :name', ['name' => $c->name]))]);

        return $ticket;
    }

    /** Einddatum verzetten, met een regel in de geschiedenis ("Verlengd van … tot …"); herinnering gaat opnieuw lopen. */
    public function renew(Contract $c, CarbonInterface $to, ?User $user, bool $automatic = false): void
    {
        $from = $c->end_date?->format('d-m-Y') ?? '—';
        // Eén duidelijke regel in de geschiedenis in plaats van "Einddatum gewijzigd"
        Audit::mute(fn () => $c->forceFill(['end_date' => $to->format('Y-m-d')])->save());
        $params = ['from' => $from, 'to' => $to->format('d-m-Y')];
        // In de hoofdtaal: de regel staat vast in de auditlog en hangt zo niet af van wie (of welke taak) verlengde
        $locale = Locales::default();
        Audit::record('updated', $c, [], $automatic ? __('Renewed from :from to :to (automatic)', $params, $locale) : __('Renewed from :from to :to', $params, $locale));
    }
}
