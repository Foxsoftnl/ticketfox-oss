<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Asset;
use App\Models\ChangeActivity;
use App\Models\Contract;
use App\Models\KnowledgeItem;
use App\Models\Problem;
use App\Models\Task;
use App\Models\TaskSeries;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Objecten (assets) koppelen aan / ontkoppelen van een probleem, wijzigingsactiviteit of kennisitem. */
class AssetLinkController extends Controller
{
    /** kaartsoort (in het adres) => [model, recht] */
    public const KINDS = [
        'problemen' => [Problem::class, 'problems.problems'],
        'activiteiten' => [ChangeActivity::class, 'changes.activities'],
        'kennis' => [KnowledgeItem::class, 'knowledge.items'],
        'contracten' => [Contract::class, 'contracts.contracts'],
        'overeenkomsten' => [Agreement::class, 'contracts.agreements'],
        'taken' => [Task::class, 'tasks.tasks'],
        'takenreeksen' => [TaskSeries::class, 'tasks.series'],
    ];

    protected function card(Request $request, string $kind, int $id): Model
    {
        [$class, $perm] = self::KINDS[$kind] ?? abort(404);
        abort_unless($request->user()->permits($perm, 'write'), 403);

        return $class::query()->findOrFail($id);
    }

    public function store(Request $request, string $kind, int $id): RedirectResponse
    {
        $card = $this->card($request, $kind, $id);
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer', Rule::exists('assets', 'id')]])['ids'];
        $new = $card->linkedAssets()->syncWithoutDetaching(collect($ids)->mapWithKeys(fn ($a) => [$a => ['created_at' => now()]])->all())['attached'];
        // Alleen echt nieuwe koppelingen in de tijdlijn (nogmaals koppelen geeft geen extra regel)
        if ($new && method_exists($card, 'logSystem')) {
            $numbers = Asset::whereKey($new)->orderBy('number')->pluck('number')->implode(', ');
            $card->logSystem(count($new) === 1 ? __('Object linked: :numbers', ['numbers' => $numbers]) : __('Objects linked: :numbers', ['numbers' => $numbers]));
        }

        return back();
    }

    public function destroy(Request $request, string $kind, int $id, Asset $asset): RedirectResponse
    {
        $card = $this->card($request, $kind, $id);
        $card->linkedAssets()->detach($asset->id);
        if (method_exists($card, 'logSystem')) {
            $card->logSystem(__('Object unlinked: :number', ['number' => $asset->number]));
        }

        return back();
    }
}
