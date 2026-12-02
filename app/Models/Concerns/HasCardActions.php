<?php

namespace App\Models\Concerns;

use App\Models\CardAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Tijdlijn (acties + systeemregels) op een kaart. */
trait HasCardActions
{
    public function cardActions(): MorphMany
    {
        return $this->morphMany(CardAction::class, 'subject');
    }

    public function logAction(string $html, ?int $authorId = null, string $type = 'action', ?int $authorPersonId = null, ?array $meta = null): CardAction
    {
        // Door een persoon (bv. via het portaal): nooit de (toevallig ook ingelogde) behandelaar als auteur
        return $this->cardActions()->create(['type' => $type, 'body' => $html, 'author_id' => $authorPersonId ? null : ($authorId ?? auth('web')->id()),
            'author_person_id' => $authorPersonId, 'meta' => $meta]);
    }

    /** Besluit (akkoord/afgewezen) met wie, en de toelichting. */
    public function logDecision(bool $approved, ?string $note, ?int $userId, ?int $personId = null, ?string $about = null): CardAction
    {
        // Als opgemaakte tekst (alinea, regels behouden), zodat aanhalingstekens e.d. netjes getoond worden
        $text = trim((string) $note);

        return $this->logAction($text === '' ? '' : '<p>'.nl2br(e($text), false).'</p>', $userId, 'decision', $personId, ['decision' => $approved ? 'approved' : 'rejected', 'about' => $about]);
    }

    public function logSystem(string $text, ?int $authorId = null): CardAction
    {
        return $this->logAction(e($text), $authorId, 'system');
    }

    /** Voor de kaart: nieuwste eerst. @return list<array<string, mixed>> */
    public function timeline(): array
    {
        $user = auth('web')->user();

        return $this->cardActions()->with(['author:id,name', 'authorPerson'])->latest('id')->limit(300)->get()->map(fn (CardAction $a) => [
            'id' => $a->id, 'type' => $a->type, 'body' => $a->body, 'at' => $a->created_at->format('d-m-Y H:i'),
            'author' => $a->author?->name ?? $a->authorPerson?->display_name ?? 'Systeem', 'via_portal' => (bool) $a->author_person_id,
            'decision' => $a->meta['decision'] ?? null, 'about' => $a->meta['about'] ?? null,
            // Markeren, bewerken en verwijderen (zoals bij meldingen)
            'flagged' => (bool) $a->flagged, 'edited_at' => $a->edited_at?->format('d-m-Y H:i'),
            'can_edit' => $user instanceof User && $a->editableBy($user),
            'can_delete' => $user instanceof User && $a->deletableBy($user),
        ])->all();
    }
}
