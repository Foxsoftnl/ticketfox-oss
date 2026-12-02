<?php

namespace App\Http\Controllers;

use App\Models\CardAction;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\Problem;
use App\Models\Task;
use App\Support\Html;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Acties in de tijdlijn van een probleem, wijziging of activiteit: markeren, bewerken en verwijderen (zoals bij meldingen).
 * Markeren mag iedereen met schrijfrechten op de kaart; bewerken/verwijderen alleen je eigen actie (of applicatiebeheerder).
 */
class CardActionController extends Controller
{
    public function update(Request $request, CardAction $cardAction): RedirectResponse
    {
        $this->authorizeCard($request, $cardAction);
        $data = $request->validate(['flagged' => ['sometimes', 'boolean'], 'body' => ['sometimes', 'string', 'max:50000']]);
        if (array_key_exists('body', $data)) {
            abort_unless($cardAction->editableBy($request->user()), 403, __('You can only edit your own actions.'));
            abort_if($cardAction->type === 'action' && Html::isEmpty($data['body']), 422, __('The action cannot be empty.'));
            $cardAction->body = Html::clean($data['body']);
            $cardAction->edited_at = now();
            $cardAction->edited_by = $request->user()->id;
        }
        if (array_key_exists('flagged', $data)) {
            abort_if($cardAction->type !== 'action', 403);
            $cardAction->flagged = $data['flagged'];
        }
        $cardAction->save();

        return back();
    }

    public function destroy(Request $request, CardAction $cardAction): RedirectResponse
    {
        $this->authorizeCard($request, $cardAction);
        abort_unless($cardAction->deletableBy($request->user()), 403, __('You can only delete your own actions; a decision stays.'));
        $cardAction->subject?->logSystem(__('Action deleted'), $request->user()->id);
        $cardAction->delete();

        return back();
    }

    /** Schrijfrechten op de kaart waar de actie bij hoort. */
    protected function authorizeCard(Request $request, CardAction $a): void
    {
        $permission = match ($a->subject_type) {
            (new Problem)->getMorphClass() => 'problems.problems',
            (new Change)->getMorphClass() => 'changes.changes',
            (new ChangeActivity)->getMorphClass() => 'changes.activities',
            (new Task)->getMorphClass() => 'tasks.tasks',
            default => null,
        };
        abort_unless($permission && $request->user()->permits($permission, 'write'), 403, __('You do not have permission for this card.'));
    }
}
