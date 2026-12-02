<?php

namespace App\Resources;

use App\Models\Change;
use App\Models\OperatorGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Wijzigingenoverzicht (de kaart zelf is ChangeController). */
class ChangeResource extends Resource
{
    public static function slug(): string
    {
        return 'wijzigingen';
    }

    public static function model(): string
    {
        return Change::class;
    }

    public static function permission(): string
    {
        return 'changes.changes';
    }

    public static function singular(): string
    {
        return __('Change');
    }

    public static function plural(): string
    {
        return __('Changes');
    }

    public static function icon(): string
    {
        return 'change';
    }

    public function createUrl(): string
    {
        return '/wijzigingen/nieuw';
    }

    public function query(): Builder
    {
        return Change::query()->with(['caller', 'status', 'priority', 'impact', 'category', 'subcategory', 'coordinator', 'operator', 'operatorGroup', 'changeType']);
    }

    public function search(Builder $query, string $term): void
    {
        $n = preg_replace('/\s+/', '', $term);
        $query->where(fn ($q) => $q->where('subject', 'ilike', "%{$term}%")->orWhereRaw("replace(number, ' ', '') ilike ?", ["%{$n}%"]));
    }

    /** Lopende noodwijzigingen altijd bovenaan (spoed mag niet ondersneeuwen), daarna nieuwste eerst. */
    public function defaultOrder(Builder $query): void
    {
        $query->orderByRaw("case when phase in ('closed', 'rejected') then 2 when emergency then 0 when asap then 1 else 2 end")->orderByDesc('id');
    }

    public function indexTitle(): string
    {
        $bak = request()->query('bak');
        if ($bak && $bak !== 'alle' && ($name = OperatorGroup::find((int) $bak)?->name)) {
            return request()->query('van') === 'mij' ? __('Changes :group (Me)', ['group' => $name]) : __('Changes :group (All)', ['group' => $name]);
        }

        return __('Changes');
    }

    public function rowFlags(Model $m): array
    {
        return ['danger' => $m->emergency && $m->isOpen()];
    }

    public function filters(): array
    {
        return [
            ['key' => 'soort', 'label' => __('Type'), 'default' => 'alle', 'options' => ['alle' => __('All changes'), 'eenvoudig' => __('Simple changes'), 'uitgebreid' => __('Extended changes')]],
            ['key' => 'fase', 'label' => __('Phase'), 'default' => 'open', 'options' => ['open' => __('Ongoing'), 'request' => __('Change request'), 'acceptance' => __('Acceptance'), 'acc_eval' => __('Acceptance evaluation'), 'progress' => __('In progress (phase)'), 'evaluation' => __('Evaluation'), 'gesloten' => __('Closed/rejected'), 'alle' => __('All')]],
            ['key' => 'bak', 'label' => __('Operator group'), 'default' => 'alle', 'options' => ['alle' => __('All operator groups')] + OperatorGroup::query()->active()->orderBy('name')->get()
                ->filter(fn ($g) => $g->hasTask('changes'))->mapWithKeys(fn ($g) => [(string) $g->id => $g->name])->all()],
            ['key' => 'van', 'label' => __('Operator'), 'default' => 'alle', 'options' => [
                'mij' => __('Assigned to me (operator or coordinator)'), 'mijn-bakken' => __('Me and my operator groups'),
                'niet-toegewezen' => __('My operator groups (no operator)'), 'alle' => __('Everyone'),
            ]],
            ['key' => 'spoed', 'label' => __('Urgent'), 'default' => 'alle', 'options' => ['alle' => __('All'), 'nood' => __('Emergency changes only')]],
        ];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        match ($values['soort'] ?? 'alle') {
            'eenvoudig' => $query->where('kind', 'simple'), 'uitgebreid' => $query->where('kind', 'extended'), default => null,
        };
        match ($values['fase'] ?? 'open') {
            'open' => $query->whereNotIn('phase', ['closed', 'rejected']),
            'gesloten' => $query->whereIn('phase', ['closed', 'rejected']),
            'alle' => null,
            default => $query->where('phase', $values['fase']),
        };
        $user = request()->user();
        if (($values['bak'] ?? 'alle') !== 'alle') {
            $query->where('operator_group_id', (int) $values['bak']);
        }
        match ($values['van'] ?? 'alle') {
            'mij' => $query->where(fn ($q) => $q->where('operator_id', $user->id)->orWhere('coordinator_id', $user->id)),
            'mijn-bakken' => $query->where(fn ($q) => $q->where('operator_id', $user->id)->orWhere('coordinator_id', $user->id)
                ->orWhereIn('operator_group_id', $user->operatorGroups()->pluck('operator_groups.id'))),
            // Zonder behandelaar: in de gekozen groep, anders in mijn groepen
            'niet-toegewezen' => $query->whereNull('operator_id')->when(($values['bak'] ?? 'alle') === 'alle',
                fn ($q) => $q->whereIn('operator_group_id', $user->operatorGroups()->pluck('operator_groups.id'))),
            default => null,
        };
        if (($values['spoed'] ?? 'alle') === 'nood') {
            $query->where('emergency', true);
        }
    }

    public function columns(): array
    {
        return [
            ['key' => 'kind', 'label' => __('Type')],
            ['key' => 'number', 'label' => __('Change number')],
            ['key' => 'caller', 'label' => __('Requester (change)')],
            ['key' => 'subject', 'label' => __('Brief description')],
            ['key' => 'phase', 'label' => __('Phase')],
            ['key' => 'status', 'label' => __('Status')],
            ['key' => 'type', 'label' => __('Change type')],
            ['key' => 'category', 'label' => __('Category')],
            ['key' => 'subcategory', 'label' => __('Subcategory')],
            ['key' => 'impact', 'label' => __('Impact')],
            ['key' => 'priority', 'label' => __('Priority')],
            ['key' => 'emergency', 'label' => __('Emergency')],
            ['key' => 'group', 'label' => __('Operator group')],
            ['key' => 'operator', 'label' => __('Operator')],
            ['key' => 'coordinator', 'label' => __('Coordinator')],
            ['key' => 'planned', 'label' => __('Planned implementation')],
        ];
    }

    public function sorts(): array
    {
        return ['number' => 'id', 'subject' => 'subject', 'phase' => 'phase', 'kind' => 'kind', 'planned' => 'planned_implementation_at',
            'status' => self::sortByRelated('lookup_values', 'status_id'), 'coordinator' => self::sortByRelated('users', 'coordinator_id')];
    }

    public function row(Model $m): array
    {
        return [
            'kind' => $m->kind === 'extended' ? __('Extended') : __('Simple'), 'number' => $m->number, 'caller' => $m->caller?->display_name,
            'subject' => $m->subject, 'phase' => isset(Change::PHASES[$m->phase]) ? __(Change::PHASES[$m->phase]) : $m->phase, 'status' => $m->status?->name, 'type' => $m->changeType?->name,
            'category' => $m->category?->name, 'subcategory' => $m->subcategory?->name, 'impact' => $m->impact?->name, 'priority' => $m->priority?->name,
            'coordinator' => $m->coordinator?->name, 'planned' => $m->asap ? __('ASAP') : $m->planned_implementation_at?->format('d-m-Y H:i'),
            'emergency' => $m->emergency ? __('Emergency change') : null, 'group' => $m->operatorGroup?->name, 'operator' => $m->operator?->name,
        ];
    }

    public function preview(Model $m): array
    {
        return [[__('Request'), $m->request ? trim(html_entity_decode(strip_tags($m->request))) : null]];
    }

    public function sections(): array
    {
        return [];
    }

    public function rules(?Model $model): array
    {
        return [];
    }

    public function title(Model $m): string
    {
        return trim($m->number.' '.$m->subject);
    }

    public function subtitle(Model $m): ?string
    {
        return __(Change::KINDS[$m->kind] ?? '').' · '.__(Change::PHASES[$m->phase] ?? '');
    }
}
