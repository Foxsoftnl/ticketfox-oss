<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Behandelaarsgroep ("bak"). De taken bepalen in welke keuzelijsten de groep verschijnt.
 */
class OperatorGroup extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['tasks' => 'array'];

    public const TASKS = [
        'first_line' => 'First-line ticket operator',
        'second_line' => 'Second-line ticket operator',
        'changes' => 'Change operator',
        'problems' => 'Problem operator',
        'tasks' => 'Task operator',
        'knowledge' => 'Knowledge base manager',
        'installer' => 'Installer',
        'external' => 'External help desk party',
        'account_manager' => 'Account manager',
        'planning' => 'Visible on planner',
    ];

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function operators(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function permissionGroups(): BelongsToMany
    {
        return $this->belongsToMany(PermissionGroup::class);
    }

    public function hasTask(string $task): bool
    {
        return in_array($task, $this->tasks ?? [], true);
    }
}
