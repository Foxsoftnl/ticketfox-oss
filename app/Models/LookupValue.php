<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LookupValue extends Model
{
    use Archivable;

    protected $guarded = ['id'];

    protected $casts = ['meta' => 'array'];

    /** Alle beheerbare lijsten met hun extra kolommen (meta). */
    public const LISTS = [
        'ticket_types' => ['label' => 'Ticket type', 'module' => 'tickets'],
        'entry_types' => ['label' => 'Entry type', 'module' => 'tickets'],
        'impacts' => ['label' => 'Impact', 'module' => 'tickets'],
        'urgencies' => ['label' => 'Urgency', 'module' => 'tickets'],
        'priorities' => ['label' => 'Priority', 'module' => 'tickets', 'meta' => [
            ['key' => 'duration_id', 'label' => 'Duration 1st line', 'type' => 'lookup', 'list' => 'durations'],
            // Tweede lijn heeft vaak een andere SLA; leeg = zelfde als 1e lijn
            ['key' => 'duration_id_2', 'label' => 'Duration 2nd line', 'type' => 'lookup', 'list' => 'durations'],
            ['key' => 'color', 'label' => 'Colour', 'type' => 'color'],
        ]],
        'durations' => ['label' => 'Duration', 'module' => 'tickets', 'meta' => [
            ['key' => 'minutes', 'label' => 'Duration (working minutes)', 'type' => 'duration'],
        ]],
        'statuses' => ['label' => 'Status', 'module' => 'tickets', 'meta' => [
            ['key' => 'on_hold', 'label' => 'On hold (SLA paused)', 'type' => 'boolean'],
            ['key' => 'completes', 'label' => 'Means resolved', 'type' => 'boolean'],
            ['key' => 'closes', 'label' => 'Means closed', 'type' => 'boolean'],
        ]],
        'closure_codes' => ['label' => 'Closure code', 'module' => 'tickets'],
        // Keuzes voor het objectveld zonder assetkaart (bv. "Overig", "Bestelling"): handig als Object verplicht is
        'objects_without_asset' => ['label' => 'Objects without asset card', 'module' => 'tickets'],
        'escalation_reasons' => ['label' => 'Reasons for escalation', 'module' => 'tickets'],
        'deescalation_reasons' => ['label' => 'Reasons for de-escalation', 'module' => 'tickets'],
        'problem_types' => ['label' => 'Problem type', 'module' => 'problems'],
        'problem_statuses' => ['label' => 'Problem status', 'module' => 'problems', 'meta' => [
            ['key' => 'completes', 'label' => 'Means resolved (solved)', 'type' => 'boolean'],
            ['key' => 'closes', 'label' => 'Means closed', 'type' => 'boolean'],
        ]],
        'problem_closure_codes' => ['label' => 'Problem closure code', 'module' => 'problems'],
        'known_error_causes' => ['label' => 'Known error cause', 'module' => 'problems'],
        'known_error_statuses' => ['label' => 'Known error status', 'module' => 'problems', 'meta' => [
            ['key' => 'completes', 'label' => 'Means resolved', 'type' => 'boolean'],
            ['key' => 'closes', 'label' => 'Means closed', 'type' => 'boolean'],
        ]],
        'change_types' => ['label' => 'Change type', 'module' => 'changes'],
        'contract_types' => ['label' => 'Contract type', 'module' => 'contracts', 'meta' => [
            ['key' => 'sale', 'label' => 'Sale (we supply to a customer)', 'type' => 'boolean'],
        ]],
        'contract_attachment_types' => ['label' => 'Attachment type (contracts)', 'module' => 'contracts'],
        'change_statuses' => ['label' => 'Change statuses', 'module' => 'changes', 'meta' => [
            ['key' => 'closes', 'label' => 'Means closed (set when closing)', 'type' => 'boolean'],
        ]],
        'activity_statuses' => ['label' => 'Activity status', 'module' => 'changes', 'meta' => [
            ['key' => 'completes', 'label' => 'Means completed', 'type' => 'boolean'],
        ]],
        'task_types' => ['label' => 'Task type', 'module' => 'tasks'],
        'task_statuses' => ['label' => 'Task status', 'module' => 'tasks'],
        'archive_reasons' => ['label' => 'Archive reason', 'module' => 'general'],
        'change_reasons' => ['label' => 'Reason for change', 'module' => 'general'],
        'attention' => ['label' => 'Attention', 'module' => 'general', 'meta' => [
            ['key' => 'color', 'label' => 'Colour', 'type' => 'color'],
        ]],
        'time_reasons' => ['label' => 'Time registration reason', 'module' => 'general'],
    ];

    public function scopeList(Builder $query, string $list): Builder
    {
        // Instelling per lijst: alfabetisch sorteren i.p.v. eigen volgorde
        return self::options($list)['alpha'] ?? false
            ? $query->where('list', $list)->orderByRaw('lower(name)')
            : $query->where('list', $list)->orderBy('position')->orderBy('name');
    }

    /** Opties per lijst: standaardwaarde (id) en alfabetisch sorteren. @return array{default?: int|null, alpha?: bool} */
    public static function options(string $list): array
    {
        return (array) (((array) Setting::get('lookups.options', []))[$list] ?? []);
    }

    /** Standaardwaarde van een lijst ("Stel in als standaard"), alleen als die nog actief is. */
    public static function defaultId(string $list): ?int
    {
        $id = self::options($list)['default'] ?? null;

        return $id && self::query()->where('list', $list)->whereKey($id)->whereNull('archived_at')->exists() ? (int) $id : null;
    }
}
