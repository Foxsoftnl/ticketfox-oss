<?php

namespace App\Services;

use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Room;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Html;
use App\Support\SettingsSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Taken opslaan: velden, afronden (Gereed / Overgeslagen / Afwijking met reden), een actie met bestede tijd in de
 * tijdlijn en systeemregels voor wat er veranderde. Ook gebruikt door de mobiele app en takenreeksen.
 */
class TaskService
{
    public const FIELDS = ['subject', 'task_type_id', 'category_id', 'subcategory_id', 'start_at', 'end_at',
        'operator_group_id', 'operator_id', 'status_id', 'description'];

    /** Instellingen → Taken → Algemeen. */
    public static function settings(): array
    {
        $s = SettingsSchema::values('taken-algemeen');

        return [
            'plan_ahead_months' => max(1, min(36, (int) ($s['plan_ahead_months'] ?? 12))),
            'default_status_id' => ((int) ($s['default_status_id'] ?? 0)) ?: null,
            'default_duration' => max(5, (int) ($s['default_duration'] ?? 60)),
            'categories' => (bool) ($s['categories'] ?? true),
            'reason_done' => (bool) ($s['reason_done'] ?? false),
            'reason_skipped' => (bool) ($s['reason_skipped'] ?? true),
            'reason_anomaly' => (bool) ($s['reason_anomaly'] ?? true),
            'time_registration' => (bool) ($s['time_registration'] ?? true),
            'time_ask_complete' => (bool) ($s['time_ask_complete'] ?? false),
            'time_ask_status' => (bool) ($s['time_ask_status'] ?? false),
            'time_required' => (bool) ($s['time_required'] ?? false),
            'time_reason' => (bool) ($s['time_reason'] ?? false),
        ];
    }

    /** Standaardstatus voor nieuwe taken: de instelling, anders de standaard van de opzoeklijst, anders de eerste. */
    public static function defaultStatus(): ?int
    {
        $id = self::settings()['default_status_id'];
        if ($id && LookupValue::query()->where('list', 'task_statuses')->whereKey($id)->whereNull('archived_at')->exists()) {
            return $id;
        }

        return LookupValue::defaultId('task_statuses') ?? LookupValue::query()->list('task_statuses')->active()->value('id');
    }

    /**
     * Opslaan. $data bevat (een deel van) FIELDS plus optioneel outcome, outcome_reason, action, time_spent,
     * time_reason, time_reason_id.
     */
    public function save(Task $task, array $data, ?User $user): Task
    {
        $new = ! $task->exists;
        $settings = self::settings();

        return DB::transaction(function () use ($task, $data, $user, $new, $settings) {
            $before = $task->only([...self::FIELDS, 'outcome', 'outcome_reason']);
            foreach (self::FIELDS as $f) {
                if (array_key_exists($f, $data)) {
                    $task->{$f} = $f === 'description' ? (Html::isEmpty($data[$f]) ? null : Html::clean((string) $data[$f])) : $data[$f];
                }
            }
            if (! $settings['categories'] && $new) {
                $task->category_id = $task->subcategory_id = null;
            }
            // Behandelaar hoort bij de groep (anders vervalt hij)
            if ($task->operator_id && $task->operator_group_id
                && ! DB::table('operator_group_user')->where('operator_group_id', $task->operator_group_id)->where('user_id', $task->operator_id)->exists()) {
                $task->operator_id = null;
            }

            // Afronden of heropenen
            if (array_key_exists('outcome', $data)) {
                $outcome = $data['outcome'] ?: null;
                if ($outcome && ! isset(Task::OUTCOMES[$outcome])) {
                    $outcome = null;
                }
                $reason = trim((string) ($data['outcome_reason'] ?? ''));
                if ($outcome && $reason === '' && $settings['reason_'.($outcome === 'done' ? 'done' : $outcome)]) {
                    throw ValidationException::withMessages(['outcome_reason' => __('Enter a reason (:outcome).', ['outcome' => mb_strtolower(__(Task::OUTCOMES[$outcome]))])]);
                }
                if ($outcome !== $task->outcome) {
                    $task->completed_at = $outcome ? now() : null;
                    $task->completed_by = $outcome ? $user?->id : null;
                }
                $task->outcome = $outcome;
                $task->outcome_reason = $outcome ? ($reason ?: null) : null;
            }
            if ($new) {
                $task->created_by ??= $user?->id;
                $task->status_id ??= self::defaultStatus();
            }
            $task->save();

            $minutes = $settings['time_registration'] ? max(0, min(100000, (int) ($data['time_spent'] ?? 0))) : 0;
            $action = $data['action'] ?? null;
            if (! Html::isEmpty($action) || $minutes > 0) {
                $task->cardActions()->create([
                    'type' => 'action', 'body' => Html::isEmpty($action) ? '' : Html::clean((string) $action), 'author_id' => $user?->id,
                ])->forceFill([
                    'time_spent_minutes' => $minutes ?: null,
                    'time_reason' => $minutes ? (trim((string) ($data['time_reason'] ?? '')) ?: null) : null,
                    'time_reason_id' => $minutes ? ($data['time_reason_id'] ?? null) : null,
                ])->save();
            }

            $new ? $task->logSystem(__('Task created'), $user?->id) : $this->logChanges($task, $before, $user);

            return $task;
        });
    }

    /** Systeemregels in de tijdlijn voor wat er veranderde (de volledige geschiedenis staat in het auditlog). */
    protected function logChanges(Task $task, array $before, ?User $user): void
    {
        $name = fn (string $class, $id) => $id ? ($class::query()->find($id)?->name ?? '—') : '—';
        $lines = [];
        if (($before['operator_group_id'] ?? null) != $task->operator_group_id || ($before['operator_id'] ?? null) != $task->operator_id) {
            $lines[] = __('Assigned to: :name', ['name' => trim(($task->operator_id ? $name(User::class, $task->operator_id) : '').($task->operator_group_id ? ' ('.$name(OperatorGroup::class, $task->operator_group_id).')' : ''))]);
        }
        if (($before['status_id'] ?? null) != $task->status_id) {
            $lines[] = __('Status: :status', ['status' => $name(LookupValue::class, $task->status_id)]);
        }
        if (($before['outcome'] ?? null) !== $task->outcome) {
            $lines[] = $task->outcome
                ? __(Task::OUTCOMES[$task->outcome]).($task->outcome_reason ? ': '.$task->outcome_reason : '')
                : __('Reopened');
        }
        if (($before['start_at'] ?? null)?->ne($task->start_at) || ($before['end_at'] ?? null)?->ne($task->end_at)) {
            $lines[] = __('Schedule: :start – :end', ['start' => $task->start_at?->format('d-m-Y H:i') ?? '—', 'end' => $task->end_at?->format('d-m-Y H:i') ?? '—']);
        }
        foreach ($lines as $line) {
            $task->logSystem($line, $user?->id);
        }
    }

    /* ------------------------------------------------------------------ Koppelingen */

    /** soort (in het adres) => [model, tabel, label (Engelse brontekst)] */
    public const LINK_TYPES = [
        'meldingen' => [Ticket::class, 'tickets', 'Ticket'],
        'vestigingen' => [Location::class, 'locations', 'Site'],
        'locaties' => [Room::class, 'rooms', 'Location'],
    ];

    /** Tijdlijnregel bij koppelen/ontkoppelen (hele zin per soort). */
    protected static function linkLine(string $type, bool $linked, string $items): string
    {
        return match ([$type, $linked]) {
            ['meldingen', true] => __('Ticket linked: :items', ['items' => $items]),
            ['meldingen', false] => __('Ticket unlinked: :items', ['items' => $items]),
            ['vestigingen', true] => __('Site linked: :items', ['items' => $items]),
            ['vestigingen', false] => __('Site unlinked: :items', ['items' => $items]),
            ['locaties', true] => __('Location linked: :items', ['items' => $items]),
            default => __('Location unlinked: :items', ['items' => $items]),
        };
    }

    /** @param  list<int>  $ids */
    public function link(Model $owner, string $type, array $ids, ?User $user): void
    {
        [$class] = self::LINK_TYPES[$type];
        $morph = (new $class)->getMorphClass();
        $col = $owner instanceof Task ? 'task_id' : 'task_series_id';
        $existing = DB::table('task_links')->where($col, $owner->getKey())->where('linkable_type', $morph)->pluck('linkable_id')->map(fn ($v) => (int) $v)->all();
        $new = array_values(array_diff(array_map('intval', $ids), $existing));
        foreach ($new as $id) {
            DB::table('task_links')->insert([$col => $owner->getKey(), 'linkable_type' => $morph, 'linkable_id' => $id, 'created_at' => now()]);
        }
        if ($new && $owner instanceof Task) {
            $owner->logSystem(self::linkLine($type, true, $class::query()->whereKey($new)->get()->map(fn ($m) => $m->number ?? $m->name)->implode(', ')), $user?->id);
        }
    }

    public function unlink(Model $owner, string $type, int $id, ?User $user): void
    {
        [$class] = self::LINK_TYPES[$type];
        $col = $owner instanceof Task ? 'task_id' : 'task_series_id';
        $deleted = DB::table('task_links')->where($col, $owner->getKey())->where('linkable_type', (new $class)->getMorphClass())->where('linkable_id', $id)->delete();
        if ($deleted && $owner instanceof Task && ($m = $class::query()->find($id))) {
            $owner->logSystem(self::linkLine($type, false, (string) ($m->number ?? $m->name)), $user?->id);
        }
    }

    /** Voor de kaart: gekoppelde meldingen en locaties. */
    public static function linkRows(Model $owner): array
    {
        $col = $owner instanceof Task ? 'task_id' : 'task_series_id';
        $links = DB::table('task_links')->where($col, $owner->getKey())->get(['linkable_type', 'linkable_id']);
        $ids = fn (string $class) => $links->where('linkable_type', (new $class)->getMorphClass())->pluck('linkable_id');

        return [
            'meldingen' => Ticket::query()->whereKey($ids(Ticket::class))->with('status:id,name')->orderBy('number')->get()->map(fn (Ticket $t) => [
                'id' => $t->id, 'number' => $t->number, 'title' => $t->subject, 'sub' => $t->status?->name, 'line' => $t->line,
                'done' => (bool) ($t->completed_at || $t->closed_at), 'url' => '/meldingen/'.$t->id,
            ])->values()->all(),
            'vestigingen' => Location::query()->whereKey($ids(Location::class))->with('organisation:id,name')->orderBy('name')->get()->map(fn (Location $l) => [
                'id' => $l->id, 'number' => null, 'title' => $l->name, 'sub' => $l->organisation?->name, 'url' => '/vestigingen/'.$l->id,
            ])->values()->all(),
            'locaties' => Room::query()->whereKey($ids(Room::class))->with('location:id,name')->orderBy('name')->get()->map(fn (Room $r) => [
                'id' => $r->id, 'number' => null, 'title' => $r->name, 'sub' => $r->location?->name, 'url' => '/locaties/'.$r->id,
            ])->values()->all(),
        ];
    }
}
