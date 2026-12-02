<?php

namespace App\Models;

use App\Models\Concerns\HasPortalAudience;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Formulier van een dienst. Velden (jsonb) zijn bv. [{key, type, label, required, help, options, maps_to}].
 * Resultaat: melding (1e/2e lijn), eenvoudige wijziging of een link naar een externe site.
 */
class PortalForm extends Model
{
    use HasPortalAudience;

    protected $fillable = ['portal_service_id', 'name', 'intro', 'position', 'active', 'result', 'link_url', 'fields', 'defaults',
        'needs_approval', 'knowledge_item_ids', 'organisation_ids', 'location_ids', 'person_group_ids'];

    protected $casts = ['active' => 'boolean', 'needs_approval' => 'boolean', 'fields' => 'array', 'defaults' => 'array', 'knowledge_item_ids' => 'array',
        'organisation_ids' => 'array', 'person_group_ids' => 'array'];

    protected $attributes = ['result' => 'ticket1', 'active' => true, 'needs_approval' => false, 'position' => 0];

    public const RESULTS = ['ticket1' => 'First-line ticket', 'ticket2' => 'Second-line ticket', 'change' => 'Simple change', 'link' => 'Link to a website'];

    /** Veldsoorten in de formulierbouwer. "Invoer" = levert een antwoord op. */
    public const FIELD_TYPES = [
        'text' => 'Text line', 'textarea' => 'Open question', 'date' => 'Date', 'select' => 'Dropdown list', 'radio' => 'Radio buttons',
        'checkbox' => 'Tick box', 'file' => 'Attachment', 'asset' => 'My item', 'person' => 'Colleague',
        // Gaan rechtstreeks naar de melding: categorie/subcategorie, soort melding, terugbelnummer
        'category' => 'Category', 'ticket_type' => 'Ticket type', 'phone' => 'Phone number',
        'heading' => 'Heading', 'info' => 'Information text',
    ];

    public const DISPLAY_TYPES = ['heading', 'info'];

    /** Voorwaardelijk veld: alleen zichtbaar (en gecontroleerd) als een eerdere keuze een bepaalde waarde heeft. */
    public static function fieldVisible(array $field, array $answers): bool
    {
        $if = $field['show_if'] ?? null;

        return ! $if || (string) ($answers[$if['key']] ?? '') === (string) $if['value'];
    }

    /** Formulieren die deze persoon mag zien (actief, "Beschikbaar voor" past; wijzigingsformulieren alleen met Wijzigingsbeheer aan). */
    public function scopeVisibleFor(Builder $q, Person $p): Builder
    {
        return $q->where('portal_forms.active', true)->forAudience($p)
            ->when(! Modules::enabled('changes'), fn ($w) => $w->where('portal_forms.result', '!=', 'change'));
    }

    /** Mag deze persoon dit formulier openen en versturen? (formulier én dienst) */
    public function visibleTo(Person $p): bool
    {
        return $this->active && $this->audienceAllows($p) && ($this->result !== 'change' || Modules::enabled('changes'))
            && $this->service && ! $this->service->archived_at && $this->service->active && $this->service->audienceAllows($p);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(PortalService::class, 'portal_service_id');
    }
}
