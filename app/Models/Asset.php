<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Middel (asset), bv. PC-260001. Veldwaarden volgens het sjabloon van de middelsoort staan in `data`. */
class Asset extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['data' => 'array', 'auto_status' => 'boolean', 'operational' => 'boolean'];

    public function type(): BelongsTo
    {
        return $this->belongsTo(AssetType::class, 'asset_type_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(AssetHistory::class)->latest('created_at')->latest('id');
    }

    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class);
    }

    /** Gerelateerde middelen in beide richtingen. */
    /** Zoeken op middel-ID (met of zonder streepje), omschrijving, naam/hostname of serienummer; exacte ID-treffer eerst. */
    public function scopeMatching($query, string $term)
    {
        $norm = preg_replace('/[\s-]+/', '', $term);
        $like = '%'.$term.'%';

        return $query->where(fn ($x) => $x->whereRaw("replace(replace(number, '-', ''), ' ', '') ilike ?", ["%{$norm}%"])
            ->orWhere('summary', 'ilike', $like)
            ->orWhereRaw("data->>'naam' ilike ?", [$like])
            ->orWhereRaw("data->>'serienummer' ilike ?", [$like]))
            ->orderByRaw("(replace(replace(number, '-', ''), ' ', '') ilike ?) desc", [$norm]);
    }

    public function relatedAssets()
    {
        $ids = AssetRelation::where('asset_id', $this->id)->pluck('related_asset_id')
            ->merge(AssetRelation::where('related_asset_id', $this->id)->pluck('asset_id'));

        return Asset::query()->whereIn('id', $ids)->with('type');
    }

    /** Samenvatting opnieuw berekenen uit de samenvattingsvelden van de soort. */
    public function refreshSummary(): void
    {
        $this->summary = $this->renderTemplate($this->type?->summaryTemplate() ?? '');
    }

    /** Omschrijving in de selfserviceportal (Mijn objecten) volgens het sjabloon; zonder eigen tekst: de samenvatting. */
    public function portalDescription(): ?string
    {
        $template = (string) $this->type?->portal_template;

        return $template !== '' ? $this->renderTemplate($template) : $this->summary;
    }

    /** Tekst met {veld}-codes invullen met de gegevens van dit middel. */
    public function renderTemplate(string $template): ?string
    {
        // Velden per tekst één keer ophalen (lijsten met veel middelen)
        static $cache = [];
        $fields = $cache[(string) tenant('id').'|'.$template] ??= AssetField::whereIn('key', AssetType::templateKeys($template))->get()->keyBy('key');

        return AssetType::renderSummary($template, function (string $key) use ($fields) {
            $v = $this->data[$key] ?? null;
            if (($fields[$key] ?? null)?->type === 'checkbox') {
                return $v ? $fields[$key]->label : null;
            }
            if (($fields[$key] ?? null)?->type === 'supplier') {
                return AssetField::displayValue($fields[$key], $v);
            }

            return is_scalar($v) ? trim((string) $v) : null;
        });
    }

    public function title(): string
    {
        return trim($this->number.' '.($this->summary ?? ''));
    }
}
