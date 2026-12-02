<?php

namespace App\Jobs;

use App\Manager\Acceptance;
use App\Manager\Backups;
use App\Manager\ManagerStore;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Langere taak van de beheerpagina (back-up maken of terugzetten, acceptatie aanmaken/verversen/wissen). De status
 * staat in storage/manager/status/task.json, zodat de pagina kan laten zien wat er gebeurt.
 */
class ManagerTask implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 7200;

    public const ACTIONS = ['backup', 'restore', 'acceptance.create', 'acceptance.refresh', 'acceptance.delete'];

    public function __construct(public string $action, public ?string $argument = null) {}

    public static function start(string $action, ?string $argument = null): void
    {
        $running = ManagerStore::read('status', 'task');
        if (($running['status'] ?? null) === 'running') {
            throw new \RuntimeException(__('Another task is still running. Wait until it has finished.'));
        }
        ManagerStore::write('status', 'task', ['action' => $action, 'argument' => $argument, 'status' => 'running', 'started_at' => now()->toIso8601String()]);
        self::dispatch($action, $argument);
    }

    public function handle(): void
    {
        $status = ManagerStore::read('status', 'task') ?? [];
        try {
            $result = match ($this->action) {
                'backup' => Backups::make(),
                'restore' => Backups::restore((string) $this->argument),
                'acceptance.create' => Acceptance::create()->id,
                'acceptance.refresh' => Acceptance::refresh(),
                'acceptance.delete' => Acceptance::delete(),
            };
            ManagerStore::write('status', 'task', [...$status, 'status' => 'done', 'result' => is_string($result) ? $result : null, 'finished_at' => now()->toIso8601String()]);
        } catch (Throwable $e) {
            report($e);
            ManagerStore::write('status', 'task', [...$status, 'status' => 'failed', 'error' => Str::limit($e->getMessage(), 300), 'finished_at' => now()->toIso8601String()]);
        }
    }
}
