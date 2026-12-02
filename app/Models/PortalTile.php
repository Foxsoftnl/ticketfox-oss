<?php

namespace App\Models;

use App\Http\Controllers\PortalController;
use App\Models\Concerns\Archivable;
use App\Support\Audit;
use App\Support\Modules;
use App\Support\PortalStarterForm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Tegel op de startpagina (of een subpagina) van de selfserviceportal, ingedeeld in de SSP-designer.
 * Ingebouwde tegels (melding maken, mijn aanvragen, …), tegels met een doel (dienst, formulier, kennisitem, snelkoppeling)
 * en structuur (subpagina met eigen tegels, tekst).
 */
class PortalTile extends Model
{
    use Archivable;

    /** Soorten, in groepen zoals het venster "Tegel toevoegen". */
    public const TYPES = [
        'new_ticket' => ['group' => 'Built-in', 'label' => 'Create ticket', 'title' => 'Create a ticket', 'text' => 'Something isn\'t working or you have a question', 'icon' => 'plus', 'href' => null],
        'my_requests' => ['group' => 'Built-in', 'label' => 'My requests', 'title' => 'My requests', 'text' => 'View and follow your tickets and requests', 'icon' => 'messages', 'href' => '/portaal/meldingen'],
        'my_assets' => ['group' => 'Built-in', 'label' => 'My items', 'title' => 'My items', 'text' => 'Your laptop, phone and other belongings', 'icon' => 'monitor', 'href' => '/portaal/objecten'],
        'knowledge' => ['group' => 'Built-in', 'label' => 'Knowledge library', 'title' => 'Knowledge library', 'text' => 'Manuals and answers to frequently asked questions', 'icon' => 'book', 'href' => '/portaal/kennis'],
        'service' => ['group' => 'Services', 'label' => 'Service', 'title' => null, 'text' => null, 'icon' => null, 'href' => null],
        'form' => ['group' => 'Services', 'label' => 'Form', 'title' => null, 'text' => null, 'icon' => 'file', 'href' => null],
        'knowledge_item' => ['group' => 'Knowledge system', 'label' => 'Knowledge article', 'title' => null, 'text' => null, 'icon' => 'book', 'href' => null],
        'link' => ['group' => 'Structure', 'label' => 'Shortcut', 'title' => 'Shortcut', 'text' => null, 'icon' => 'link', 'href' => null],
        'page' => ['group' => 'Structure', 'label' => 'Subpage', 'title' => 'New page', 'text' => null, 'icon' => 'folder', 'href' => null],
        'text' => ['group' => 'Structure', 'label' => 'Text', 'title' => 'Text', 'text' => null, 'icon' => 'info', 'href' => null],
        // Kopje boven een groep tegels (volle breedte), bv. "Melden & aanvragen" of "Producten"
        'heading' => ['group' => 'Structure', 'label' => 'Heading', 'title' => 'Heading', 'text' => null, 'icon' => 'info', 'href' => null],
        // Widgets: alleen in de rasterindeling, op de startpagina
        'w_requests' => ['group' => 'Widgets', 'label' => 'My open requests', 'title' => 'My open requests', 'text' => null, 'icon' => 'messages', 'href' => '/portaal/meldingen', 'widget' => true],
        'w_majors' => ['group' => 'Widgets', 'label' => 'Current outages', 'title' => 'Current outages', 'text' => null, 'icon' => 'alert', 'href' => '/portaal/verstoringen', 'widget' => true],
        'w_popular' => ['group' => 'Widgets', 'label' => 'Popular knowledge articles', 'title' => 'Most read', 'text' => null, 'icon' => 'book', 'href' => '/portaal/kennis', 'widget' => true],
        'w_news' => ['group' => 'Widgets', 'label' => 'News', 'title' => 'News', 'text' => null, 'icon' => 'info', 'href' => '/portaal/nieuws', 'widget' => true],
        'w_search' => ['group' => 'Widgets', 'label' => 'Search the knowledge base', 'title' => 'Find an answer', 'text' => null, 'icon' => 'help', 'href' => null, 'widget' => true],
        'announcement' => ['group' => 'Widgets', 'label' => 'Announcement', 'title' => 'Announcement', 'text' => null, 'icon' => 'info', 'href' => null, 'widget' => true],
        // Eigen HTML in een afgeschermd frame (sandbox): geen toegang tot het portaal, de inlog of cookies
        'html' => ['group' => 'Widgets', 'label' => 'HTML (own code)', 'title' => '', 'text' => null, 'icon' => 'globe', 'href' => null, 'widget' => true],
        'contact' => ['group' => 'Widgets', 'label' => 'Contact and opening hours', 'title' => 'Contact', 'text' => null, 'icon' => 'phone', 'href' => null, 'widget' => true],
    ];

    /** Tegelgrootte in de rasterindeling: breedte (1–6 kolommen) × hoogte (1–4 rijen) in cellen, of de volle breedte. */
    public const SIZE_PATTERN = '/^(full|[1-6]x[1-4])$/';

    public static function validSize(mixed $size): bool
    {
        return is_string($size) && preg_match(self::SIZE_PATTERN, $size) === 1;
    }

    /** Soorten met opgemaakte tekst (body is HTML uit de editor). */
    public const RICH = ['text', 'announcement', 'contact'];

    /** Bij een tegel uit een ontwerp (JSON): vaste sleutel en adres van de subpagina. */
    public ?string $uid = null;

    public ?string $pageHref = null;

    /** Pictogrammen: die van diensten plus een paar voor ingebouwde en structuurtegels. */
    public const ICONS = ['ticket', 'alert', 'laptop', 'monitor', 'printer', 'phone', 'key', 'user-plus', 'shield', 'wifi', 'mail',
        'cart', 'package', 'wrench', 'globe', 'database', 'file', 'calendar', 'building', 'help', 'plus', 'messages', 'book', 'folder', 'link', 'info'];

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['organisation_ids' => 'array', 'new_tab' => 'boolean', 'active' => 'boolean', 'wide' => 'boolean', 'options' => 'array'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    /** Tegel mag deze persoon zien (organisatie), los van het doel. */
    public function scopeForAudience(Builder $q, Person $p): Builder
    {
        return $q->whereNull('archived_at')->where('active', true)
            ->where(fn ($w) => $w->whereNull('organisation_ids')->orWhereRaw("organisation_ids = '[]'::jsonb")
                ->when($p->organisation_id, fn ($x) => $x->orWhereJsonContains('organisation_ids', (int) $p->organisation_id)));
    }

    /**
     * Tegel zoals het portaal hem toont, of null als het doel voor deze persoon niet (meer) beschikbaar is
     * (dienst niet zichtbaar, formulier uit, kennisitem niet in het portaal, module of onderdeel uitgezet).
     *
     * @return array{id: int, type: string, title: string, text: ?string, icon: string, href: ?string, new_tab: bool, body: ?string}|null
     */
    public function present(Person $p, array $settings): ?array
    {
        $def = self::TYPES[$this->type] ?? null;
        if (! $def) {
            return null;
        }
        // Tekst-tegel: titel is optioneel (alleen de opgemaakte tekst)
        $title = $this->title ?: ($this->type === 'text' || ! $def['title'] ? '' : __($def['title']));
        $text = $this->subtitle ?: ($def['text'] ? __($def['text']) : null);
        $icon = $this->icon ?: $def['icon'];
        $href = $def['href'];

        switch ($this->type) {
            case 'new_ticket':
                // Opent het formulier dat bij Instellingen → Selfserviceportal achter "Melding maken" staat
                $f = PortalStarterForm::current();
                if (! $f || ! $f->visibleTo($p)) {
                    return null;
                }
                $href = '/portaal/formulieren/'.$f->id;
                break;
            case 'my_assets':
                if (! ($settings['show_assets'] ?? true) || ! Modules::enabled('assets')) {
                    return null;
                }
                break;
            case 'knowledge':
                if (! $settings['show_knowledge'] || ! Modules::enabled('knowledge')) {
                    return null;
                }
                break;
            case 'service':
                $s = PortalService::query()->visibleFor($p)->find($this->target_id);
                if (! $s) {
                    return null;
                }
                [$title, $text, $icon, $href] = [$this->title ?: $s->name, $this->subtitle ?: $s->description, $this->icon ?: $s->icon, '/portaal/diensten/'.$s->id];
                break;
            case 'form':
                $f = PortalForm::query()->where('active', true)->with('service')->find($this->target_id);
                if (! $f || ! $f->visibleTo($p)) {
                    return null;
                }
                [$title, $href] = [$this->title ?: $f->name, '/portaal/formulieren/'.$f->id];
                $text = $this->subtitle ?: ($f->intro ? Str::limit(trim(html_entity_decode(strip_tags($f->intro))), 120) : null);
                break;
            case 'knowledge_item':
                if (! $settings['show_knowledge'] || ! Modules::enabled('knowledge')) {
                    return null;
                }
                $k = KnowledgeItem::query()->forPortal($p)->find($this->target_id);
                if (! $k) {
                    return null;
                }
                [$title, $href] = [$this->title ?: $k->title, '/portaal/kennis/'.$k->id];
                break;
            case 'link':
                $href = $this->url;
                if (! $href) {
                    return null;
                }
                break;
            case 'page':
                $href = $this->pageHref ?? '/portaal/pagina/'.$this->id;
                break;
            case 'text':
            case 'heading':
            case 'contact':
            case 'w_search':
            case 'html':
                $href = null;
                break;
            case 'announcement':
                // Alleen binnen de periode (van/tot, beide optioneel)
                $o = (array) $this->options;
                $today = now()->toDateString();
                if ((! empty($o['from']) && $o['from'] > $today) || (! empty($o['until']) && $o['until'] < $today)) {
                    return null;
                }
                $href = null;
                break;
            case 'w_popular':
            case 'w_news':
                if (! $settings['show_knowledge'] || ! Modules::enabled('knowledge')) {
                    return null;
                }
                break;
        }

        return ['id' => $this->id ?? $this->uid, 'type' => $this->type, 'title' => (string) $title, 'text' => $text, 'icon' => (string) $icon,
            'href' => $href, 'new_tab' => $this->type === 'link' && $this->new_tab, 'body' => in_array($this->type, [...self::RICH, 'html'], true) ? $this->body : null,
            'wide' => (bool) $this->wide, 'size' => self::validSize($this->size) ? $this->size : ($this->wide ? '2x1' : '1x1'),
            'options' => ! empty($def['widget']) ? (array) $this->options : null];
    }

    /** Nog geen enkele tegel (nieuwe omgeving): de standaardindeling aanmaken — ingebouwde tegels plus alle diensten. */
    public static function ensureDefaults(): void
    {
        if (self::query()->exists()) {
            return;
        }
        $pos = 0;
        // Nieuwe omgeving: een eigen formulier "Melding maken" om mee te beginnen (aan te passen in de formulierdesigner)
        $starter = Audit::mute(fn () => PortalStarterForm::ensure());
        foreach (['new_ticket', 'my_requests', 'my_assets', 'knowledge'] as $type) {
            self::create(['type' => $type, 'position' => $pos++]);
        }
        foreach (PortalService::query()->whereNull('archived_at')->whereKeyNot($starter->portal_service_id)->orderBy('position')->orderBy('name')->pluck('id') as $id) {
            self::create(['type' => 'service', 'target_id' => $id, 'position' => $pos++]);
        }
    }

    /** Tegels onder een pagina (null = startpagina) zoals deze persoon ze ziet. @return list<array<string, mixed>> */
    public static function forPage(?int $parentId, Person $p): array
    {
        self::ensureDefaults();
        $settings = PortalController::settings();

        $tiles = self::query()->where('parent_id', $parentId)->forAudience($p)->orderBy('position')->get()
            ->map(fn (self $t) => $t->present($p, $settings))->filter()->values()->all();

        return self::withoutEmptyHeadings($tiles);
    }

    /** Tegel uit een ontwerp (JSON uit de designer) als (niet opgeslagen) model, om hem net zo te tonen. */
    public static function fromNode(array $n, int $layoutId): self
    {
        $t = new self([
            'type' => (string) ($n['type'] ?? 'text'), 'title' => ($n['title'] ?? '') ?: null, 'subtitle' => ($n['subtitle'] ?? '') ?: null,
            'icon' => ($n['icon'] ?? '') ?: null, 'target_id' => ctype_digit((string) ($n['target_id'] ?? '')) ? (int) $n['target_id'] : null,
            'url' => ($n['url'] ?? '') ?: null, 'new_tab' => (bool) ($n['new_tab'] ?? false), 'body' => ($n['body'] ?? '') ?: null,
            'active' => (bool) ($n['active'] ?? true), 'wide' => (bool) ($n['wide'] ?? false), 'size' => ($n['size'] ?? '') ?: null,
            'options' => (array) ($n['options'] ?? []),
            'organisation_ids' => array_values(array_map(fn ($o) => (int) ($o['id'] ?? 0), $n['organisations'] ?? [])) ?: null,
        ]);
        $t->uid = (string) ($n['uid'] ?? '');
        if ($t->type === 'page') {
            $t->pageHref = "/portaal/ontwerp/{$layoutId}/{$t->uid}";
        }

        return $t;
    }

    /** Mag deze persoon de tegel zien (actief, organisatie)? Voor tegels uit een ontwerp. */
    public function visibleTo(Person $p): bool
    {
        $orgs = $this->organisation_ids ?? [];

        return $this->active && ($orgs === [] || ($p->organisation_id && in_array((int) $p->organisation_id, $orgs, true)));
    }

    /** Tegels van een pagina in een ontwerp (null = startpagina) zoals deze persoon ze ziet. @return list<array<string, mixed>> */
    public static function forDesign(PortalLayout $layout, array $nodes, Person $p): array
    {
        $settings = PortalController::settings();
        $tiles = collect($nodes)->map(fn ($n) => self::fromNode($n, $layout->id))->filter(fn (self $t) => $t->visibleTo($p))
            ->map(fn (self $t) => $t->present($p, $settings))->filter()->values()->all();

        return self::withoutEmptyHeadings($tiles);
    }

    /** @param list<array<string, mixed>> $tiles @return list<array<string, mixed>> */
    protected static function withoutEmptyHeadings(array $tiles): array
    {
        // Een kopje zonder zichtbare tegels eronder (tot het volgende kopje) weglaten
        return array_values(array_filter($tiles, function ($t, $i) use ($tiles) {
            if ($t['type'] !== 'heading') {
                return true;
            }
            $next = $tiles[$i + 1] ?? null;

            return $next && $next['type'] !== 'heading';
        }, ARRAY_FILTER_USE_BOTH));
    }
}
