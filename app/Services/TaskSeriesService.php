<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskSeries;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Takenreeksen: bij activeren en daarna dagelijks de taken vooruit aanmaken tot "nu + vooruit plannen" (standaard een
 * jaar, Instellingen → Taken). Nooit dubbel: per reeks is het geplande moment uniek, en generated_until schuift mee.
 * Sjabloonwijzigingen gelden alleen voor taken die nog aangemaakt worden. Einddatum vervroegen haalt de toekomstige,
 * nog niet gestarte en niet afgeronde taken na die datum weg.
 */
class TaskSeriesService
{
    public function __construct(protected TaskService $tasks) {}

    public function activate(TaskSeries $series, ?User $user): int
    {
        if (! $series->activated_at) {
            $series->forceFill(['activated_at' => now(), 'activated_by' => $user?->id])->save();
        }

        return $this->generate($series, null, $user);
    }

    /** Alle actieve reeksen bijwerken (scheduler). @return int aantal aangemaakte taken */
    public function runAll(?CarbonInterface $now = null): int
    {
        $count = 0;
        foreach (TaskSeries::query()->whereNull('archived_at')->whereNotNull('activated_at')->pluck('id') as $id) {
            try {
                $count += $this->generate(TaskSeries::query()->findOrFail($id), $now, null);
            } catch (Throwable $e) {
                Log::warning("Takenreeks {$id}: {$e->getMessage()}");
            }
        }

        return $count;
    }

    /** Taken aanmaken tot de horizon. @return int aantal nieuwe taken */
    public function generate(TaskSeries $series, ?CarbonInterface $now = null, ?User $user = null): int
    {
        if (! $series->activated_at || $series->archived_at) {
            return 0;
        }
        $now = CarbonImmutable::instance($now ?? now());
        $until = $now->addMonthsNoOverflow(TaskService::settings()['plan_ahead_months'])->endOfDay();

        return DB::transaction(function () use ($series, $now, $until, $user) {
            /** @var TaskSeries $s */
            $s = TaskSeries::query()->lockForUpdate()->findOrFail($series->id);
            // Vanaf het laatst aangemaakte moment; bij de eerste keer vanaf vandaag (geen taken in het verleden)
            $from = $s->generated_until ? CarbonImmutable::instance($s->generated_until)->addSecond() : $now->startOfDay();
            if ($from->greaterThan($until)) {
                return 0;
            }
            $existing = $s->tasks()->whereNotNull('occurrence_at')->where('occurrence_at', '>=', $from)
                ->pluck('occurrence_at')->map(fn ($d) => $d->format('Y-m-d H:i'))->flip();
            $count = 0;
            foreach ($s->occurrencesBetween($from, $until) as $at) {
                if ($existing->has($at->format('Y-m-d H:i'))) {
                    continue;
                }
                $this->createFor($s, $at, $user);
                $count++;
            }
            $s->forceFill(['generated_until' => $until])->save();

            return $count;
        });
    }

    /** Eén taak volgens het sjabloon van de reeks. */
    public function createFor(TaskSeries $s, CarbonInterface $at, ?User $user): Task
    {
        $fill = fn (?string $text) => TaskSeries::fillPlaceholders((string) $text, $at);
        $task = new Task([
            'task_series_id' => $s->id, 'occurrence_at' => $at,
        ]);
        $task = $this->tasks->save($task, [
            'subject' => Str::limit($fill($s->subject), 255, ''),
            'description' => $fill($s->description),
            'task_type_id' => $s->task_type_id, 'category_id' => $s->category_id, 'subcategory_id' => $s->subcategory_id,
            'operator_group_id' => $s->operator_group_id, 'operator_id' => $s->operator_id,
            'status_id' => $s->status_id ?? TaskService::defaultStatus(),
            'start_at' => $at, 'end_at' => CarbonImmutable::instance($at)->addMinutes(max(1, (int) $s->duration_minutes)),
        ], $user);
        // Koppelingen uit het sjabloon (objecten, meldingen, locaties)
        $assets = $s->linkedAssets()->pluck('assets.id')->all();
        if ($assets) {
            $task->linkedAssets()->syncWithoutDetaching(collect($assets)->mapWithKeys(fn ($a) => [$a => ['created_at' => now()]])->all());
        }
        foreach (DB::table('task_links')->where('task_series_id', $s->id)->get(['linkable_type', 'linkable_id']) as $l) {
            DB::table('task_links')->insert(['task_id' => $task->id, 'linkable_type' => $l->linkable_type, 'linkable_id' => $l->linkable_id, 'created_at' => now()]);
        }

        return $task;
    }

    /** Herhalingspatroon: een wijziging plant de toekomstige taken opnieuw in. */
    public const SCHEDULE = ['frequency', 'weekdays', 'month_mode', 'month_day', 'month_week', 'month_weekday', 'time', 'start_date'];

    /** Sjabloon: een wijziging werkt de toekomstige taken bij. */
    public const TEMPLATE = ['subject', 'description', 'task_type_id', 'category_id', 'subcategory_id', 'operator_group_id', 'operator_id', 'status_id', 'duration_minutes'];

    /**
     * Toekomstige taken die nog vrij aan te passen zijn: niet afgerond, nog niet begonnen (begindatum in de toekomst)
     * en zonder actie in de tijdlijn.
     */
    public function adjustable(TaskSeries $s)
    {
        return $s->tasks()->whereNull('outcome')->whereNull('archived_at')->where('start_at', '>', now())
            ->whereDoesntHave('cardActions', fn ($q) => $q->where('type', 'action'));
    }

    /**
     * Wat er gebeurt als de reeks zo wordt opgeslagen (voor het venster vooraf).
     *
     * @param  list<string>  $changed  gewijzigde velden
     * @return array{action: ?string, count: int}
     */
    public function preview(TaskSeries $s, array $changed, ?string $newEnd): array
    {
        if (! $s->activated_at) {
            return ['action' => null, 'count' => 0];
        }
        if (array_intersect($changed, self::SCHEDULE)) {
            return ['action' => 'reschedule', 'count' => $this->adjustable($s)->count()];
        }
        if ($newEnd && in_array('end_date', $changed, true)) {
            $end = CarbonImmutable::parse($newEnd)->endOfDay();
            if ($n = $this->adjustable($s)->where('occurrence_at', '>', $end)->count()) {
                return ['action' => 'trim', 'count' => $n];
            }
        }
        if (array_intersect($changed, self::TEMPLATE)) {
            return ['action' => 'update', 'count' => $this->adjustable($s)->count()];
        }

        return ['action' => null, 'count' => 0];
    }

    /**
     * Na opslaan van een actieve reeks (alles blijft bewerkbaar). Gewijzigd patroon: toekomstige,
     * aanpasbare taken weg en opnieuw aanmaken tot de horizon. Gewijzigd sjabloon: die taken bijwerken. Daarna de
     * einddatum toepassen en aanvullen. Afgeronde en begonnen taken blijven altijd staan.
     *
     * @param  list<string>  $changed
     */
    public function applyChanges(TaskSeries $s, array $changed, ?User $user = null): void
    {
        if (! $s->activated_at || $s->archived_at) {
            return;
        }
        DB::transaction(function () use ($s, $changed, $user) {
            if (array_intersect($changed, self::SCHEDULE)) {
                $this->deleteTasks($this->adjustable($s)->pluck('id'));
                $s->forceFill(['generated_until' => now()])->save();
            } elseif (array_intersect($changed, self::TEMPLATE)) {
                foreach ($this->adjustable($s)->get() as $task) {
                    $at = $task->occurrence_at ?? $task->start_at;
                    $task->forceFill([
                        'subject' => Str::limit(TaskSeries::fillPlaceholders((string) $s->subject, $at), 255, ''),
                        'description' => $s->description ? TaskSeries::fillPlaceholders((string) $s->description, $at) : null,
                        'task_type_id' => $s->task_type_id, 'category_id' => $s->category_id, 'subcategory_id' => $s->subcategory_id,
                        'operator_group_id' => $s->operator_group_id, 'operator_id' => $s->operator_id, 'status_id' => $s->status_id ?? $task->status_id,
                        'end_at' => $task->start_at->copy()->addMinutes(max(1, (int) $s->duration_minutes)),
                    ])->save();
                    $task->logSystem(__('Updated according to the task series'), $user?->id);
                }
            }
            $this->trim($s);
        });
        $this->generate($s->fresh(), null, $user);
    }

    /** @param  Collection<int, int>  $ids */
    protected function deleteTasks($ids): void
    {
        if ($ids->isEmpty()) {
            return;
        }
        DB::table('card_actions')->where('subject_type', (new Task)->getMorphClass())->whereIn('subject_id', $ids)->delete();
        DB::table('asset_links')->where('linkable_type', (new Task)->getMorphClass())->whereIn('linkable_id', $ids)->delete();
        Task::query()->whereKey($ids)->delete();
    }

    /**
     * Na opslaan van de reeks: is de einddatum vervroegd, dan de toekomstige (niet gestarte, niet afgeronde) taken na die
     * datum weghalen en de horizon terugzetten. @return int aantal verwijderde taken
     */
    public function trim(TaskSeries $s): int
    {
        if (! $s->end_date) {
            return 0;
        }
        $end = CarbonImmutable::parse($s->end_date->format('Y-m-d'))->endOfDay();
        $ids = $s->tasks()->whereNull('outcome')->where('occurrence_at', '>', $end)->where('start_at', '>', now())
            // Taken waar al aan gewerkt is (een actie in de tijdlijn) blijven staan
            ->whereDoesntHave('cardActions', fn ($q) => $q->where('type', 'action'))->pluck('id');
        $this->deleteTasks($ids);
        if ($s->generated_until && $s->generated_until->greaterThan($end)) {
            $s->forceFill(['generated_until' => $end])->save();
        }

        return $ids->count();
    }
}
