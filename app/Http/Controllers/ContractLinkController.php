<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\Contract;
use App\Models\Problem;
use App\Models\Ticket;
use App\Support\Audit;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Contracten koppelen aan meldingen, wijzigingen en problemen, en contracten zoeken (keuzelijst met aanvullen). */
class ContractLinkController extends Controller
{
    /** kaartsoort (in het adres) => model */
    public const KINDS = ['meldingen' => Ticket::class, 'wijzigingen' => Change::class, 'problemen' => Problem::class];

    protected function card(Request $request, string $kind, int $id): Model
    {
        abort_unless(Modules::enabled('contracts') && $request->user()->permits('contracts.contracts', 'read'), 403);
        $card = (self::KINDS[$kind] ?? abort(404))::query()->findOrFail($id);
        $perm = match ($kind) {
            'meldingen' => $card->line === 2 ? 'tickets.second_line' : 'tickets.first_line',
            'wijzigingen' => 'changes.changes',
            default => 'problems.problems',
        };
        abort_unless($request->user()->permits($perm, 'write'), 403);

        return $card;
    }

    public function store(Request $request, string $kind, int $id): RedirectResponse
    {
        $card = $this->card($request, $kind, $id);
        $contract = Contract::query()->findOrFail($request->validate(['contract_id' => ['required', 'integer', Rule::exists('contracts', 'id')]])['contract_id']);
        if (count($contract->{self::relation($kind)}()->syncWithoutDetaching([$card->getKey() => ['created_at' => now()]])['attached'])) {
            Audit::linked($card, $contract);
        }

        return back();
    }

    public function destroy(Request $request, string $kind, int $id, Contract $contract): RedirectResponse
    {
        $card = $this->card($request, $kind, $id);
        if ($contract->{self::relation($kind)}()->detach($card->getKey())) {
            Audit::linked($card, $contract, true);
        }

        return back();
    }

    protected static function relation(string $kind): string
    {
        return ['meldingen' => 'linkedTickets', 'wijzigingen' => 'linkedChanges', 'problemen' => 'linkedProblems'][$kind];
    }

    /**
     * Keuzelijst met aanvullen: contracten waarvan naam of nummer begint met de invoer. Met een organisatie eerst alleen
     * de contracten van die organisatie (X-Contractfilter: aan); met alle=1 alles (uit). Geen contracten van die
     * organisatie: meteen alles, zonder filter.
     */
    public function complete(Request $request): JsonResponse
    {
        abort_unless(Modules::enabled('contracts') && $request->user()->permits('contracts.contracts', 'read'), 403);
        $prefix = mb_strtolower((string) $request->query('begin', ''));
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix).'%';
        $org = $request->integer('organisatie') ?: null;
        $hasOwn = $org && Contract::query()->active()->where('organisation_id', $org)->exists();
        $state = $hasOwn ? ($request->boolean('alle') ? 'uit' : 'aan') : null;
        $rows = Contract::query()->active()->with('supplier:id,name', 'organisation:id,name', 'contractType')
            ->when($state === 'aan', fn ($q) => $q->where('organisation_id', $org))
            ->when($prefix !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(reference) like ?', [$like])))
            ->orderBy('name')->limit($request->boolean('lijst') ? 51 : 1)->get()
            ->map(fn (Contract $c) => ['id' => $c->id, 'text' => $c->name, 'sub' => collect([$c->reference, $c->isSale() ? $c->organisation?->name : $c->supplier?->name,
                $c->end_date ? __('until :date', ['date' => $c->end_date->format('d-m-Y')]) : null])->filter()->implode(' · ')]);

        return response()->json($rows)->withHeaders($state ? ['X-Contractfilter' => $state] : []);
    }

    /** Voor de kaart: gekoppelde contracten en (verkoop)contracten van de klant als suggestie. @return array{linked: list<array<string, mixed>>, suggested: list<array<string, mixed>>} */
    public static function cardData(Model $card, ?int $organisationId): ?array
    {
        $user = request()->user();
        if (! Modules::enabled('contracts') || ! $user?->permits('contracts.contracts', 'read') || ! $card->exists) {
            return null;
        }
        $row = fn (Contract $c) => ['id' => $c->id, 'name' => $c->name, 'reference' => $c->reference, 'kind' => $c->contractType?->name,
            'end_date' => $c->end_date?->format('d-m-Y'), 'expired' => $c->state() === 'expired'];
        $linked = Contract::linkedTo($card)->orderBy('name')->get();
        $suggested = $organisationId ? Contract::query()->active()->where('organisation_id', $organisationId)->whereIn('contract_type_id', Contract::saleTypeIds())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()))
            ->whereNotIn('id', $linked->pluck('id'))->orderBy('name')->limit(5)->get() : collect();

        return ['linked' => $linked->map($row)->values()->all(), 'suggested' => $suggested->map($row)->values()->all(), 'organisation_id' => $organisationId];
    }
}
