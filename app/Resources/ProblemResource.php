<?php

namespace App\Resources;

use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\ProblemService;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Probleem (Probleembeheer): links classificatie en planning, rechts omschrijving,
 * oorzaak, workaround, oplossing en de tijdlijn; tabblad Meldingen met de gekoppelde meldingen.
 */
class ProblemResource extends Resource
{
    public static function slug(): string
    {
        return 'problemen';
    }

    public static function model(): string
    {
        return Problem::class;
    }

    public static function permission(): string
    {
        return 'problems.problems';
    }

    public static function singular(): string
    {
        return __('Problem');
    }

    public static function plural(): string
    {
        return __('Problems');
    }

    public static function newLabel(): string
    {
        return __('New problem');
    }

    public static function icon(): string
    {
        return 'problem';
    }

    public function query(): Builder
    {
        return Problem::query()->with(['status', 'priority', 'operatorGroup', 'operator', 'category', 'problemType'])->withCount('tickets');
    }

    public function search(Builder $query, string $term): void
    {
        $n = preg_replace('/\s+/', '', $term);
        $query->where(fn ($q) => $q->where('subject', 'ilike', "%{$term}%")->orWhereRaw("replace(number, ' ', '') ilike ?", ["%{$n}%"]));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    public function filters(): array
    {
        return [
            ['key' => 'bak', 'label' => __('Operator group'), 'default' => 'alle', 'options' => ['alle' => __('All operator groups')]
                + OperatorGroup::query()->active()->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all()],
            ['key' => 'van', 'label' => __('Operator'), 'default' => 'alle', 'options' => ['mij' => __('Assigned to me'), 'mijn-bakken' => __('Me and my groups'),
                'niet-toegewezen' => __('My groups (no operator)'), 'alle' => __('All problems')]],
            ['key' => 'status', 'label' => __('Status'), 'default' => 'open', 'options' => ['open' => __('Not resolved'), 'bekend' => __('Known errors'), 'gereed' => __('Resolved'), 'alle' => __('All')]],
        ];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        $user = request()->user();
        if (ctype_digit((string) ($values['bak'] ?? ''))) {
            $query->where('operator_group_id', (int) $values['bak']);
        }
        match ($values['van'] ?? 'alle') {
            'mij' => $query->where('operator_id', $user->id),
            'niet-toegewezen' => $query->whereNull('operator_id')->when(! ctype_digit((string) ($values['bak'] ?? '')),
                fn ($q) => $q->whereIn('operator_group_id', $user->operatorGroups()->pluck('operator_groups.id'))),
            'mijn-bakken' => $query->where(fn ($q) => $q->where('operator_id', $user->id)->orWhereIn('operator_group_id', $user->operatorGroups()->pluck('operator_groups.id'))),
            default => null,
        };
        match ($values['status'] ?? 'open') {
            'open' => $query->whereNull('completed_at'),
            'bekend' => $query->where('known_error', true)->whereNull('closed_at'),
            'gereed' => $query->whereNotNull('completed_at'),
            default => null,
        };
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Problem number')],
            ['key' => 'subject', 'label' => __('Brief description')],
            ['key' => 'type', 'label' => __('Problem type')],
            ['key' => 'known_error', 'label' => __('Known error')],
            ['key' => 'status', 'label' => __('Status')],
            ['key' => 'priority', 'label' => __('Priority')],
            ['key' => 'group', 'label' => __('Operator group')],
            ['key' => 'operator', 'label' => __('Operator')],
            ['key' => 'tickets', 'label' => __('Tickets')],
            ['key' => 'deadline_at', 'label' => __('Target date')],
        ];
    }

    public function sorts(): array
    {
        return [
            'number' => 'id', 'subject' => 'subject', 'deadline_at' => 'deadline_at', 'known_error' => 'known_error',
            'status' => self::sortByRelated('lookup_values', 'status_id'),
            'priority' => self::sortByRelated('lookup_values', 'priority_id'),
            'group' => self::sortByRelated('operator_groups', 'operator_group_id'),
            'operator' => self::sortByRelated('users', 'operator_id'),
            'tickets' => fn (Builder $q, string $dir) => $q->orderBy('tickets_count', $dir),
        ];
    }

    public function row(Model $m): array
    {
        return [
            'number' => $m->number, 'subject' => $m->subject, 'type' => $m->problemType?->name,
            'known_error' => $m->known_error ? __('Yes') : '', 'status' => $m->status?->name, 'priority' => $m->priority?->name,
            'group' => $m->operatorGroup?->name, 'operator' => $m->operator?->name,
            'tickets' => $m->tickets_count ?? $m->tickets()->count(), 'deadline_at' => $m->deadline_at?->format('d-m-Y'),
        ];
    }

    public function rowFlags(Model $m): array
    {
        return ['danger' => ! $m->completed_at && $m->deadline_at?->isPast()];
    }

    public function preview(Model $m): array
    {
        $text = fn (?string $h) => $h ? trim(html_entity_decode(strip_tags($h))) : null;

        return [[__('Description'), $text($m->description)], [__('Cause'), $text($m->cause)], [__('Workaround'), $text($m->workaround)]];
    }

    protected static function lookup(string $list): array
    {
        return LookupValue::query()->list($list)->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all();
    }

    public function sections(): array
    {
        $cats = Category::query()->active()->orderBy('position')->orderBy('name')->get(['id', 'name', 'parent_id']);

        return [
            ['title' => __('Problem'), 'fields' => [
                self::text('subject', __('Brief description'), ['required' => true, 'autofocus' => true]),
                ['name' => 'problem_type_id', 'label' => __('Problem type'), 'type' => 'lookup', 'options' => self::lookup('problem_types')],
                ['name' => 'category_id', 'label' => __('Category'), 'type' => 'lookup', 'options' => $cats->whereNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()],
                ['name' => 'subcategory_id', 'label' => __('Subcategory'), 'type' => 'lookup', 'dependsOn' => 'category_id',
                    'options' => $cats->whereNotNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'parent' => $c->parent_id])->values()->all()],
                ['name' => 'asset_id', 'label' => __('Object'), 'type' => 'object'],
            ]],
            ['title' => __('Planning'), 'fields' => [
                ['name' => 'impact_id', 'label' => __('Impact'), 'type' => 'lookup', 'options' => self::lookup('impacts')],
                ['name' => 'urgency_id', 'label' => __('Urgency'), 'type' => 'lookup', 'options' => self::lookup('urgencies')],
                ['name' => 'priority_id', 'label' => __('Priority'), 'type' => 'lookup', 'options' => self::lookup('priorities'), 'help' => __('Follows from impact and urgency (priority matrix)')],
                self::text('deadline_at', __('Target date'), ['inputType' => 'datetime-local']),
                self::relation('operator_group_id', __('Operator group'), 'behandelaarsgroepen'),
                self::relation('operator_id', __('Operator'), 'behandelaars'),
                self::relation('manager_id', __('Problem manager'), 'behandelaars'),
                self::relation('supplier_id', __('Supplier'), 'leveranciers'),
                ['name' => 'status_id', 'label' => __('Status'), 'type' => 'lookup', 'options' => self::lookup('problem_statuses')],
            ]],
            ['title' => __('Known error'), 'fields' => [
                ['name' => 'known_error', 'label' => __('Known error'), 'type' => 'checkbox', 'help' => __('Cause and workaround are known; linked tickets show the workaround')],
            ]],
            ['title' => __('Description'), 'side' => 'right', 'fields' => [
                ['name' => 'description', 'label' => __('Description'), 'type' => 'richtext', 'hideLabel' => true, 'minHeight' => 90],
            ]],
            ['title' => __('Cause'), 'side' => 'right', 'fields' => [
                ['name' => 'cause', 'label' => __('Cause'), 'type' => 'richtext', 'hideLabel' => true, 'minHeight' => 70],
            ]],
            ['title' => __('Workaround'), 'side' => 'right', 'fields' => [
                ['name' => 'workaround', 'label' => __('Workaround'), 'type' => 'richtext', 'hideLabel' => true, 'minHeight' => 70],
            ]],
            ['title' => __('Solution'), 'side' => 'right', 'fields' => [
                ['name' => 'solution', 'label' => __('Solution'), 'type' => 'richtext', 'hideLabel' => true, 'minHeight' => 70],
            ]],
            ['title' => __('Action'), 'side' => 'right', 'fields' => [
                ['name' => 'action', 'label' => __('Action'), 'type' => 'timeline', 'hideLabel' => true],
            ]],
        ];
    }

    public function virtualFields(): array
    {
        return ['action', '_ticket'];
    }

    protected function fieldNames(): array
    {
        return [...parent::fieldNames(), '_ticket'];
    }

    public function values(Model $m): array
    {
        return array_replace(parent::values($m), [
            'deadline_at' => $m->deadline_at?->format('Y-m-d\TH:i'),
            'action' => '',
            '_timeline' => $m->exists ? $m->timeline() : [],
            '_asset' => $m->asset ? ['id' => $m->asset->id, 'number' => $m->asset->number, 'type' => $m->asset->type?->name, 'summary' => $m->asset->summary] : null,
        ]);
    }

    public function defaults(): array
    {
        $d = ['action' => '', '_timeline' => [], '_asset' => null, '_ticket' => null,
            'status_id' => LookupValue::query()->list('problem_statuses')->active()->value('id'),
            'problem_type_id' => LookupValue::query()->list('problem_types')->active()->value('id')];
        // Probleem aanmaken vanuit een melding (Aanmaken → Probleem): gegevens overnemen en de melding koppelen
        if (($id = request()->integer('melding')) && ($t = Ticket::with('asset.type')->find($id)) && request()->user()->permits($t->line === 2 ? 'tickets.second_line' : 'tickets.first_line', 'read')) {
            $request = $t->actions()->where('type', 'request')->oldest('id')->value('body');
            $d = array_replace($d, [
                '_ticket' => $t->id, 'subject' => $t->subject, 'category_id' => $t->category_id, 'subcategory_id' => $t->subcategory_id,
                'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'priority_id' => $t->priority_id,
                'operator_group_id' => $t->operator_group_id, 'asset_id' => $t->asset_id, 'description' => $request,
                '_asset' => $t->asset ? ['id' => $t->asset->id, 'number' => $t->asset->number, 'type' => $t->asset->type?->name, 'summary' => $t->asset->summary] : null,
            ]);
        }

        return $d;
    }

    public function rules(?Model $model): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];

        return [
            'subject' => ['required', 'string', 'max:255'],
            'problem_type_id' => $lookup('problem_types'), 'status_id' => $lookup('problem_statuses'),
            'impact_id' => $lookup('impacts'), 'urgency_id' => $lookup('urgencies'), 'priority_id' => $lookup('priorities'),
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'subcategory_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')],
            'operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'deadline_at' => ['nullable', 'date'],
            'known_error' => ['boolean'],
            'description' => ['nullable', 'string', 'max:200000'], 'cause' => ['nullable', 'string', 'max:200000'],
            'workaround' => ['nullable', 'string', 'max:200000'], 'solution' => ['nullable', 'string', 'max:200000'],
            'action' => ['nullable', 'string', 'max:200000'],
            '_ticket' => ['nullable', 'integer', Rule::exists('tickets', 'id')],
        ];
    }

    public function fill(Model $model, array $data): void
    {
        /** @var Problem $model */
        $isNew = ! $model->exists;
        foreach (['description', 'cause', 'workaround', 'solution'] as $f) {
            if (array_key_exists($f, $data)) {
                $data[$f] = Html::isEmpty($data[$f]) ? null : Html::clean($data[$f]);
            }
        }
        // Prioriteit uit de matrix als impact/urgentie wijzigen (en de prioriteit zelf niet handmatig gekozen is)
        $impact = $data['impact_id'] ?? null;
        $urgency = $data['urgency_id'] ?? null;
        if ($impact && $urgency && ($isNew ? empty($data['priority_id']) : (int) ($data['priority_id'] ?? 0) === (int) $model->priority_id)
            && ((int) $impact !== (int) $model->impact_id || (int) $urgency !== (int) $model->urgency_id)) {
            $data['priority_id'] = Setting::get('tickets.priority_matrix', [])[$urgency][$impact] ?? ($data['priority_id'] ?? null);
        }
        if ($isNew) {
            $model->created_by = request()->user()?->id;
        }

        $model->fill(collect($data)->only($this->fillable())->all());
        $status = $model->isDirty('status_id') ? LookupValue::find($model->status_id) : null;
        if ($status) {
            $model->completed_at = ($status->meta['completes'] ?? false) || ($status->meta['closes'] ?? false) ? ($model->completed_at ?? now()) : null;
            $model->closed_at = ($status->meta['closes'] ?? false) ? ($model->closed_at ?? now()) : null;
        }
        if ($model->isDirty('known_error')) {
            $model->known_error_at = $model->known_error ? now() : null;
        }
        $changes = $isNew ? [] : $this->describeChanges($model);
        $model->save();

        if ($isNew) {
            $model->logSystem(__('Problem created'));
            if (! empty($data['_ticket']) && ($t = Ticket::find($data['_ticket']))) {
                app(ProblemService::class)->linkTicket($model, $t, request()->user());
            }
        }
        foreach ($changes as $line) {
            $model->logSystem($line);
        }
        if (! Html::isEmpty($data['action'] ?? null)) {
            $model->logAction(Html::clean($data['action']));
        }
    }

    /** Systeemregels voor de tijdlijn (status, behandelaar, bekende fout). @return list<string> */
    protected function describeChanges(Problem $m): array
    {
        $out = [];
        if ($m->isDirty('status_id')) {
            $out[] = __('Status changed to :status', ['status' => LookupValue::find($m->status_id)?->name ?? __('empty')]);
        }
        if ($m->isDirty('operator_group_id') || $m->isDirty('operator_id')) {
            $m->load(['operatorGroup', 'operator']);
            $who = trim(($m->operatorGroup?->name ?? '').($m->operator ? ' / '.$m->operator->name : ''), ' /');
            $out[] = __('Assigned to :name', ['name' => $who ?: __('nobody')]);
        }
        if ($m->isDirty('known_error')) {
            $out[] = $m->known_error ? __('Marked as known error') : __('No longer marked as known error');
        }

        return $out;
    }

    public function tabs(Model $m): array
    {
        return [
            RelatedList::make('meldingen', __('Tickets'), $m->tickets()->with(['caller', 'status', 'operator', 'operatorGroup', 'category'])->latest('id')->get(), TicketResource::class, 'problem_id'),
        ];
    }

    public function title(Model $m): string
    {
        return trim($m->number.' '.$m->subject);
    }

    public function subtitle(Model $m): ?string
    {
        return trim(($m->status?->name ?? '').($m->known_error ? ' · '.__('Known error') : ''), ' ·') ?: null;
    }
}
