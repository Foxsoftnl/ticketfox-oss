<?php

namespace App\Resources;

use App\Models\OperatorGroup;
use App\Models\Ticket;
use App\Support\Terminology;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Meldingen-overzicht (eerstelijns of tweedelijns, volgens de route-parameter "line").
 * De kaart zelf is een eigen scherm (TicketController).
 */
class TicketResource extends Resource
{
    public static function slug(): string
    {
        return 'meldingen';
    }

    public static function model(): string
    {
        return Ticket::class;
    }

    public static function permission(): string
    {
        return self::line() === 2 ? 'tickets.second_line' : 'tickets.first_line';
    }

    public static function singular(): string
    {
        return __('Ticket');
    }

    public static function plural(): string
    {
        return __('Tickets');
    }

    public static function icon(): string
    {
        return self::line() === 2 ? 'ticket2' : 'ticket1';
    }

    public static function line(): ?int
    {
        $line = request()?->route('line');

        return $line ? (int) $line : null;
    }

    /** Sterrenparade: meldingen met feedback van de aanmelder (route meldingen/sterrenparade). */
    public static function sterrenparade(): bool
    {
        return (bool) request()?->route('sterrenparade');
    }

    /** Eigen inrichting per lijn, en binnen een lijn per behandelaarsgroep (filter "bak"). */
    public function viewKey(): string
    {
        if (self::sterrenparade()) {
            return 'meldingen-sterrenparade';
        }
        $bak = request()?->query('bak');

        return 'meldingen-'.(self::line() ?? 'alle').($bak && $bak !== 'alle' && ctype_digit((string) $bak) ? '-bak-'.(int) $bak : '');
    }

    public function viewKeys(): array
    {
        return array_values(array_unique([$this->viewKey(), 'meldingen-'.(self::line() ?? 'alle')]));
    }

    public function indexTitle(): string
    {
        if (self::sterrenparade()) {
            return __('Star parade');
        }
        $bak = request()->query('bak');
        if ($bak && $bak !== 'alle' && ($name = OperatorGroup::find((int) $bak)?->name)) {
            return request()->query('van') === 'mij' ? __(':group (Me)', ['group' => $name]) : __(':group (All)', ['group' => $name]);
        }

        return match (self::line()) {
            1 => __('First-line tickets'),
            2 => __('Second-line tickets'),
            default => __('Tickets'),
        };
    }

    public function indexUrl(): string
    {
        if (self::sterrenparade()) {
            return '/meldingen/sterrenparade';
        }

        return match (self::line()) {
            1 => '/meldingen/eerstelijns',
            2 => '/meldingen/tweedelijns',
            default => '/meldingen',
        };
    }

    public function createUrl(): string
    {
        return '/meldingen/nieuw?lijn='.(self::line() ?? 1);
    }

    public function query(): Builder
    {
        $q = Ticket::query()->with(['caller', 'callerOrganisation', 'callerLocation', 'ticketType', 'entryType', 'category', 'subcategory', 'status', 'operatorGroup', 'operator', 'priority', 'impact', 'urgency', 'duration', 'closureCode', 'createdBy', 'actions' => fn ($a) => $a->whereIn('type', ['request', 'action'])->latest()]);
        if ($line = self::line()) {
            $q->where('line', $line);
        }

        return $q;
    }

    public function filters(): array
    {
        if (self::sterrenparade()) {
            return [
                ['key' => 'wie', 'label' => __('Feedback for'), 'default' => 'mij', 'options' => ['mij' => __('Me'), 'alle' => __('All operators')]],
                ['key' => 'sterren', 'label' => __('Stars'), 'default' => 'alle', 'options' => [
                    'alle' => __('All ratings'), '5' => __(':count stars', ['count' => 5]), '4' => __(':count stars', ['count' => 4]), '3' => __(':count stars', ['count' => 3]), '2' => __(':count stars', ['count' => 2]), '1' => __('1 star'), 'laag' => __('1 to 3 stars'),
                ]],
            ];
        }
        $groups = OperatorGroup::query()->active()->orderBy('name')->get()
            ->filter(fn ($g) => self::line() === 2 ? $g->hasTask('second_line') : (self::line() === 1 ? $g->hasTask('first_line') : true))
            ->mapWithKeys(fn ($g) => [(string) $g->id => $g->name])->all();

        return [
            ['key' => 'bak', 'label' => __('Operator group'), 'default' => 'alle', 'options' => ['alle' => __('All operator groups')] + $groups],
            ['key' => 'van', 'label' => __('Operator'), 'default' => 'mijn-bakken', 'options' => [
                'mij' => __('Assigned to me'),
                'groepen' => __('My operator groups (no operator)'),
                'eigen-groepen' => __('Me and my operator groups (no operator)'),
                'mijn-bakken' => __('Me and my operator groups'),
                'niet-toegewezen' => __('Unassigned'),
                'zonder-behandelaar' => __('No operator'),
                'eigen-groepen-niet' => __('Me, my operator groups (no operator) and unassigned'),
                'mijn-bakken-niet' => __('Me, my operator groups and unassigned'),
                'alle' => __('All tickets'),
            ]],
            ['key' => 'status', 'label' => __('Status'), 'default' => 'open', 'options' => [
                'open' => __('Not resolved'),
                'te-laat' => __('Past target date'),
                'gereed' => __('Resolved'),
                'alle' => __('All'),
            ]],
            ['key' => 'soort', 'label' => __('Type'), 'default' => 'alle', 'options' => [
                'alle' => __('All tickets'),
                'major' => __('Major incidents'),
                'gekoppeld' => __('Linked to a major incident'),
                'deelmeldingen' => __('Sub-tickets'),
            ]],
        ];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        $user = request()->user() ?? auth()->user();
        if (self::sterrenparade()) {
            $query->whereNotNull('feedback_at');
            if (($values['wie'] ?? 'mij') === 'mij') {
                $query->where('feedback_operator_id', $user->id);
            }
            $stars = $values['sterren'] ?? 'alle';
            match (true) {
                $stars === 'laag' => $query->where('feedback_rating', '<=', 3),
                ctype_digit((string) $stars) => $query->where('feedback_rating', (int) $stars),
                default => null,
            };

            return;
        }
        if (($values['bak'] ?? 'alle') !== 'alle') {
            $query->where('operator_group_id', (int) $values['bak']);
        }
        // Toewijzing volgens de To do-varianten
        $van = $values['van'] ?? 'mijn-bakken';
        if ($van !== 'alle') {
            $groups = $user->operatorGroups()->pluck('operator_groups.id');
            $query->where(function ($q) use ($van, $user, $groups) {
                $own = in_array($van, ['mij', 'eigen-groepen', 'mijn-bakken', 'eigen-groepen-niet', 'mijn-bakken-niet'], true);
                $groupsOnly = in_array($van, ['groepen', 'eigen-groepen', 'eigen-groepen-niet'], true);
                $groupsAll = in_array($van, ['mijn-bakken', 'mijn-bakken-niet'], true);
                $unassigned = in_array($van, ['niet-toegewezen', 'eigen-groepen-niet', 'mijn-bakken-niet'], true);
                if ($own) {
                    $q->orWhere('operator_id', $user->id);
                }
                if ($groupsOnly) {
                    $q->orWhere(fn ($g) => $g->whereIn('operator_group_id', $groups)->whereNull('operator_id'));
                }
                if ($groupsAll) {
                    $q->orWhereIn('operator_group_id', $groups);
                }
                if ($unassigned) {
                    $q->orWhere(fn ($g) => $g->whereNull('operator_group_id')->whereNull('operator_id'));
                }
                // Zonder behandelaar (bv. vanuit Mijn taken: in de gekozen groep, nog niet toegewezen)
                if ($van === 'zonder-behandelaar') {
                    $q->orWhereNull('operator_id');

                    return;
                }
                if (! $own && ! $groupsOnly && ! $groupsAll && ! $unassigned) {
                    $q->whereRaw('false');
                }
            });
        }
        match ($values['status'] ?? 'open') {
            'open' => $query->whereNull('completed_at'),
            'te-laat' => $query->whereNull('completed_at')->where('on_hold', false)->where('deadline_at', '<', now()),
            'gereed' => $query->whereNotNull('completed_at'),
            default => null,
        };
        match ($values['soort'] ?? 'alle') {
            'major' => $query->where('is_major', true),
            'gekoppeld' => $query->whereNotNull('major_ticket_id'),
            'deelmeldingen' => $query->whereNotNull('parent_ticket_id'),
            default => null,
        };
    }

    public function search(Builder $query, string $term): void
    {
        $normalized = preg_replace('/\s+/', '', $term);
        $query->orderByRaw("(replace(number, ' ', '') = ?) desc", [$normalized]);
        $query->where(fn ($q) => $q
            ->whereRaw("replace(number, ' ', '') ilike ?", ["%{$normalized}%"])
            ->orWhere('subject', 'ilike', "%{$term}%")
            ->orWhere('external_number', 'ilike', "%{$term}%")
            ->orWhere('caller_name', 'ilike', "%{$term}%")
            ->orWhereHas('caller', fn ($p) => $p->where('last_name', 'ilike', "%{$term}%")->orWhere('first_name', 'ilike', "%{$term}%")->orWhere('number', 'ilike', $term))
            ->orWhereHas('callerOrganisation', fn ($o) => $o->where('name', 'ilike', "%{$term}%")));
    }

    public function defaultOrder(Builder $query): void
    {
        if (self::sterrenparade()) {
            $query->orderByDesc('feedback_at');
        }
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Ticket number')],
            ['key' => 'caller', 'label' => __('Requester')],
            ['key' => 'organisation', 'label' => __('Organisation')],
            ['key' => 'subject', 'label' => __('Brief description')],
            ['key' => 'type', 'label' => __('Type')],
            ['key' => 'category', 'label' => __('Category')],
            ['key' => 'subcategory', 'label' => __('Subcategory')],
            ['key' => 'priority', 'label' => __('Priority')],
            ['key' => 'deadline', 'label' => __('Target date')],
            ['key' => 'status', 'label' => __('Status')],
            ['key' => 'group', 'label' => __('Operator group')],
            ['key' => 'operator', 'label' => __('Operator')],
            // Beschikbaar, standaard niet zichtbaar
            ['key' => 'created_at', 'label' => __('Date reported'), 'hidden' => true],
            ['key' => 'days_open', 'label' => __('Days open'), 'hidden' => true],
            ['key' => 'created_by', 'label' => __('Card created by'), 'hidden' => true],
            ['key' => 'updated_at', 'label' => __('Last modified'), 'hidden' => true],
            ['key' => 'entry_type', 'label' => __('Entry type'), 'hidden' => true],
            ['key' => 'impact', 'label' => __('Impact'), 'hidden' => true],
            ['key' => 'urgency', 'label' => __('Urgency'), 'hidden' => true],
            ['key' => 'duration', 'label' => __('Duration'), 'hidden' => true],
            ['key' => 'external_number', 'label' => __('External number'), 'hidden' => true],
            ['key' => 'caller_number', 'label' => __(':label (requester)', ['label' => Terminology::personNumber()]), 'hidden' => true],
            ['key' => 'caller_phone', 'label' => __('Phone (requester)'), 'hidden' => true],
            ['key' => 'location', 'label' => __('Site (requester)'), 'hidden' => true],
            ['key' => 'completed_at', 'label' => __('Resolved'), 'hidden' => true],
            ['key' => 'closed_at', 'label' => __('Closed'), 'hidden' => true],
            ['key' => 'closure_code', 'label' => __('Closure code'), 'hidden' => true],
            ['key' => 'escalated_at', 'label' => __('Escalated on'), 'hidden' => true],
            ['key' => 'major', 'label' => __('Major incident'), 'hidden' => true],
            ['key' => 'on_hold', 'label' => __('On hold'), 'hidden' => true],
            // Feedback (klanttevredenheid); standaard zichtbaar in de Sterrenparade
            ['key' => 'feedback', 'label' => __('Feedback'), 'hidden' => ! self::sterrenparade()],
            ['key' => 'feedback_comment', 'label' => __('Feedback comment'), 'hidden' => ! self::sterrenparade()],
            ['key' => 'feedback_at', 'label' => __('Feedback on'), 'hidden' => ! self::sterrenparade()],
        ];
    }

    public function sorts(): array
    {
        return [
            'number' => 'id',
            'caller' => fn ($q, $d) => $q->orderBy(DB::table('persons')->selectRaw("coalesce(last_name, '')")->whereColumn('persons.id', 'tickets.caller_id')->limit(1), $d)->orderBy('caller_name', $d),
            'organisation' => self::sortByRelated('organisations', 'caller_organisation_id'),
            'subject' => 'subject',
            'type' => self::sortByRelated('lookup_values', 'ticket_type_id'),
            'category' => self::sortByRelated('categories', 'category_id'),
            'subcategory' => self::sortByRelated('categories', 'subcategory_id'),
            'priority' => self::sortByRelated('lookup_values', 'priority_id', 'position'),
            'deadline' => fn ($q, $d) => $q->orderByRaw('deadline_at '.$d.' nulls last'),
            'status' => self::sortByRelated('lookup_values', 'status_id'),
            'group' => self::sortByRelated('operator_groups', 'operator_group_id'),
            'operator' => self::sortByRelated('users', 'operator_id'),
            'created_at' => 'created_at',
            'days_open' => fn ($q, $d) => $q->orderBy('created_at', $d === 'asc' ? 'desc' : 'asc'),
            'created_by' => self::sortByRelated('users', 'created_by'),
            'updated_at' => 'updated_at',
            'entry_type' => self::sortByRelated('lookup_values', 'entry_type_id'),
            'impact' => self::sortByRelated('lookup_values', 'impact_id', 'position'),
            'urgency' => self::sortByRelated('lookup_values', 'urgency_id', 'position'),
            'duration' => self::sortByRelated('lookup_values', 'duration_id', 'position'),
            'external_number' => 'external_number',
            'caller_number' => self::sortByRelated('persons', 'caller_id', 'number'),
            'caller_phone' => self::sortByRelated('persons', 'caller_id', 'phone'),
            'location' => self::sortByRelated('locations', 'caller_location_id'),
            'completed_at' => 'completed_at',
            'closed_at' => 'closed_at',
            'closure_code' => self::sortByRelated('lookup_values', 'closure_code_id'),
            'escalated_at' => 'escalated_at',
            'major' => 'is_major',
            'on_hold' => 'on_hold',
            'feedback' => 'feedback_rating',
            'feedback_at' => 'feedback_at',
        ];
    }

    public function row(Model $t): array
    {
        return [
            'number' => $t->number,
            'caller' => $t->callerDisplayName(),
            'organisation' => $t->callerOrganisation?->name,
            'subject' => $t->subject,
            'type' => $t->ticketType?->name,
            'category' => $t->category?->name,
            'subcategory' => $t->subcategory?->name,
            'priority' => $t->priority?->name,
            'deadline' => $t->deadline_at?->format('d-m-Y H:i'),
            'status' => $t->completed_at ? ($t->closed_at ? __('Closed') : __('Resolved')) : ($t->status?->name.($t->on_hold ? ' ⏸' : '')),
            'group' => $t->operatorGroup?->name,
            'operator' => $t->operator?->name,
            'created_at' => $t->created_at->format('d-m-Y H:i'),
            'days_open' => (string) (int) $t->created_at->diffInDays($t->completed_at ?? now()),
            'created_by' => $t->createdBy?->name,
            'updated_at' => $t->updated_at->format('d-m-Y H:i'),
            'entry_type' => $t->entryType?->name,
            'impact' => $t->impact?->name,
            'urgency' => $t->urgency?->name,
            'duration' => $t->duration?->name,
            'external_number' => $t->external_number,
            'caller_number' => $t->caller?->number,
            'caller_phone' => $t->caller ? ($t->caller->phone ?: $t->caller->mobile) : $t->caller_phone,
            'location' => $t->callerLocation?->name,
            'completed_at' => $t->completed_at?->format('d-m-Y H:i'),
            'closed_at' => $t->closed_at?->format('d-m-Y H:i'),
            'closure_code' => $t->closureCode?->name,
            'escalated_at' => $t->escalated_at?->format('d-m-Y H:i'),
            'major' => $t->is_major ? __('Yes') : '',
            'on_hold' => $t->on_hold ? __('Yes') : '',
            'feedback' => $t->feedback_rating ? str_repeat('★', $t->feedback_rating).str_repeat('☆', 5 - $t->feedback_rating) : null,
            'feedback_comment' => $t->feedback_comment,
            'feedback_at' => $t->feedback_at?->format('d-m-Y H:i'),
        ];
    }

    public function rowFlags(Model $t): array
    {
        return ['danger' => $t->isOverdue(), 'muted' => (bool) $t->completed_at, 'priorityColor' => $t->priority?->meta['color'] ?? null, 'icon' => ($t->line === 2 ? 'ticket2' : 'ticket1').($t->closed_at ? '_closed' : ($t->completed_at ? '_done' : ''))];
    }

    public function bulkActions(): ?array
    {
        $user = request()->user();

        return ['url' => '/meldingen/bulk', 'printUrl' => '/meldingen/afdrukken', 'actions' => array_values(array_filter([
            self::allows($user, 'write') ? ['key' => 'gereed', 'label' => __('Resolve tickets'), 'prompt' => true] : null,
            self::allows($user, 'write') && $user->permits('tickets.close', 'write') ? ['key' => 'afmelden', 'label' => __('Close tickets'), 'prompt' => true] : null,
            self::allows($user, 'archive') ? ['key' => 'archiveren', 'label' => __('Archive'), 'confirm' => __('Archive the selected tickets?')] : null,
            ['key' => 'mandje', 'label' => __('Add to basket')],
            ['key' => 'afdrukken', 'label' => __('Print'), 'print' => true],
        ]))];
    }

    public function preview(Model $t): array
    {
        $request = $t->actions->firstWhere('type', 'request');
        $last = $t->actions->firstWhere('type', 'action');

        return [
            [__('Request'), $request ? Str::limit(trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], "\n", $request->body)))), 1500) : '—'],
            [__('Action'), $last ? $last->created_at->format('d-m-Y H:i').' · '.$last->author?->name."\n".Str::limit(trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], "\n", $last->body)))), 1500) : '—'],
            [__('Attachments'), '—'],
        ];
    }

    public function title(Model $t): string
    {
        return $t->number.' '.$t->subject;
    }

    public function subtitle(Model $t): ?string
    {
        return collect([$t->callerDisplayName(), $t->callerOrganisation?->name])->filter()->implode(' · ') ?: null;
    }

    public function option(Model $t): array
    {
        return ['id' => $t->id, 'label' => $this->title($t), 'sub' => $this->subtitle($t)];
    }

    public function sections(): array
    {
        return [];
    }

    public function rules(?Model $model): array
    {
        return [];
    }
}
