<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Veld uit de gedeelde veldbibliotheek van Asset Management. */
class AssetField extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['options' => 'array'];

    /** Uniek: niet, binnen de middelsoort, of over alle middelsoorten. */
    public const UNIQUE = ['' => 'Not unique', 'type' => 'Unique within this template', 'all' => 'Unique across all templates'];

    public const TYPES = [
        'text' => 'Text',
        'textarea' => 'Text (multiple lines)',
        'number' => 'Number',
        'lookup' => 'Lookup list',
        'date' => 'Date',
        'datetime' => 'Date/time',
        'checkbox' => 'Check box',
        'supplier' => 'Supplier (link)',
    ];

    /** Leesbare waarde (leverancier-ID → naam, keuzevakje → Ja/Nee). */
    public static function displayValue(?self $field, mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if ($field?->type === 'supplier') {
            // Alleen een heel getal is een leverancier-id; anders de tekst zelf
            return is_int($v) || (is_string($v) && ctype_digit($v)) ? (Supplier::query()->whereKey((int) $v)->value('name') ?? '#'.$v) : (string) $v;
        }
        if (is_bool($v)) {
            return $v ? __('Yes') : __('No');
        }

        return is_scalar($v) ? (string) $v : null;
    }
}
