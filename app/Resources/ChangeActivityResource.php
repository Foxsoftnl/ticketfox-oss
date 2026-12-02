<?php

namespace App\Resources;

use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\OperatorGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Overzicht wijzigingsactiviteiten (bv. "aan mij / mijn groepen", lopend). */
class ChangeActivityResource extends Resource
{
    public static function slug(): string
    {
        return 'activiteiten';
    }

    public static function model(): string
    {
        return ChangeActivity::class;
    }

    public static function permission(): string
    {
        return 'changes.activities';
    }

    public static function singular(): string
    {
        return __('Activity');
    }

    public static function plural(): string
    {
        return __('Change activities');
    }

    public static function icon(): string
    {
        return 'change';
    }

    public function query(): Builder
    {
        return ChangeActivity::query()->with(['change', 'operator', 'operatorGroup', 'status'])
            ->whereHas('change', fn ($q) => $q->whereNull('archived_at'));
    }

    public function search(Builder $query, string $term): void
    {
        $n = preg_replace('/\s+/', '', $term);
        $query->where(fn ($q) => $q->where('subject', 'ilike', "%{$term}%")->orWhereRaw("replace(number, ' ', '') ilike ?", ["%{$n}%"]));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderBy('planned_end_at')->orderBy('id');
    }

    public function filters(): array
    {
        return [
            ['key' => 'bak', 'label' => __('Operator group'), 'default' => 'alle', 'options' => ['alle' => __('All operator groups')]
                + OperatorGroup::query()->active()->whereJsonContains('tasks', 'changes')->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all()],
            ['key' => 'van', 'label' => __('Operator'), 'default' => 'mijn-groepen', 'options' => ['mij' => __('Assigned to me'), 'mijn-groepen' => __('Me and my groups'),
                'niet-toegewezen' => __('My groups (no operator)'), 'alle' => __('All activities')]],
            ['key' => 'status', 'label' => __('Status'), 'default' => 'te-doen', 'options' => ['te-doen' => __('To do (phase started)'), 'open' => __('Not completed'), 'klaar' => __('Completed'), 'alle' => __('All')]],
        ];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        $user = request()->user();
        if (ctype_digit((string) ($values['bak'] ?? ''))) {
            $query->where('operator_group_id', (int) $values['bak']);
        }
        match ($values['van'] ?? 'mijn-groepen') {
            'mij' => $query->where('operator_id', $user->id),
            'niet-toegewezen' => $query->whereNull('operator_id')->when(! ctype_digit((string) ($values['bak'] ?? '')),
                fn ($q) => $q->whereIn('operator_group_id', $user->operatorGroups()->pluck('operator_groups.id'))),
            'mijn-groepen' => $query->where(fn ($q) => $q->where('operator_id', $user->id)->orWhereIn('operator_group_id', $user->operatorGroups()->pluck('operator_groups.id'))),
            default => null,
        };
        $open = fn ($q) => $q->whereNull('completed_at')->where('skipped', false)->where(fn ($x) => $x->where('kind', 'normal')->orWhereNull('approval')->orWhere('approval', '!=', 'approved'));
        match ($values['status'] ?? 'te-doen') {
            // Alleen activiteiten waarvan de fase al loopt
            'te-doen' => $open($query)->whereHas('change', fn ($c) => $c->whereNotIn('phase', ['closed', 'rejected']))
                ->whereRaw(Change::phaseOrderSql('change_activities.phase').' <= (select '.Change::phaseOrderSql('phase').' from changes where changes.id = change_activities.change_id)'),
            'open' => $open($query),
            'klaar' => $query->where(fn ($q) => $q->whereNotNull('completed_at')->orWhere('skipped', true)->orWhere('approval', 'approved')),
            default => null,
        };
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Activity number')],
            ['key' => 'subject', 'label' => __('Brief description')],
            ['key' => 'kind', 'label' => __('Type')],
            ['key' => 'change', 'label' => __('Change')],
            ['key' => 'phase', 'label' => __('Planned phase')],
            ['key' => 'status', 'label' => __('Status')],
            ['key' => 'operator', 'label' => __('Operator')],
            ['key' => 'end', 'label' => __('Planned end date')],
            ['key' => 'done', 'label' => __('Completed')],
        ];
    }

    public function sorts(): array
    {
        return ['number' => 'id', 'subject' => 'subject', 'phase' => 'phase', 'end' => 'planned_end_at'];
    }

    public function row(Model $m): array
    {
        return [
            'number' => $m->number, 'subject' => $m->subject, 'kind' => __(ChangeActivity::KINDS[$m->kind] ?? $m->kind),
            'change' => $m->change?->number, 'phase' => __(Change::PHASES[$m->phase] ?? $m->phase),
            'status' => $m->kind === 'authorization' ? match ($m->approval) {
                'approved' => __('Approved'), 'rejected' => __('Not approved'), default => __('Awaiting approval')
            } : $m->status?->name,
            'operator' => $m->operator?->name ?? $m->operatorGroup?->name, 'end' => $m->planned_end_at?->format('d-m-Y H:i'),
            'done' => $m->skipped ? __('Skipped') : ($m->isDone() ? __('Yes') : __('No')),
        ];
    }

    public function rowFlags(Model $m): array
    {
        return ['danger' => ! $m->isDone() && $m->planned_end_at?->isPast()];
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
}
