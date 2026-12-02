<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    /**
     * Gearchiveerde kaart: alleen lezen. Wijzigen kan pas na de-archiveren (ook via een oud tabblad of de API).
     *
     * @throws ValidationException
     */
    protected function abortIfArchived(?Model $model): void
    {
        if ($model && $model->getAttribute('archived_at')) {
            throw ValidationException::withMessages(['archived' => __('This card is archived and cannot be changed. Unarchive it first.')]);
        }
    }

    /**
     * Labels van een vaste lijst (constante met Engelse brontekst) vertaald naar de taal van dit verzoek.
     *
     * @param  array<string|int, mixed>  $labels
     * @return array<string|int, mixed>
     */
    protected static function translated(array $labels): array
    {
        return array_map(fn ($l) => is_string($l) ? __($l) : $l, $labels);
    }
}
