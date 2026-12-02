<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeItem;
use App\Models\Organisation;
use App\Models\PersonGroup;
use App\Models\PortalForm;
use App\Models\PortalLayout;
use App\Models\PortalService;
use App\Models\PortalTile;
use App\Models\Setting;
use App\Support\Html;
use App\Support\Locales;
use App\Support\LoginBranding;
use App\Support\SettingsSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * SSP-designer: de startpagina en subpagina's van de selfserviceportal indelen met tegels.
 *
 * Je bewerkt een indeling als concept in de browser (tegels toevoegen, slepen, kopiëren/plakken, startpagina) en slaat
 * alles in één keer op; aanmelders zien dus geen halve wijzigingen. Naast de live indeling kun je indelingen
 * voorbereiden (bv. voor de lancering van een nieuwe app) en die later live zetten; de vorige blijft bewaard.
 * De live indeling staat in portal_tiles (daar leest het portaal uit), andere indelingen als JSON in portal_layouts.
 */
class PortalDesignerController extends Controller
{
    /** Hoe diep subpagina's mogen gaan (startpagina → pagina → pagina). */
    public const MAX_DEPTH = 3;

    public const HERO = ['brand', 'light', 'photo', 'none'];

    protected function can(Request $request, string $action): void
    {
        abort_unless($request->user()->permits('portal.designer', $action), 403, __('You do not have permission for the SSP designer.'));
    }

    public function index(Request $request): Response
    {
        $this->can($request, 'read');
        PortalTile::ensureDefaults();
        $live = self::liveLayout();
        $layout = $request->integer('indeling') ? PortalLayout::findOrFail($request->integer('indeling')) : $live;
        $s = PortalController::settings();

        return Inertia::render('portaaldesigner/index', [
            'layouts' => PortalLayout::query()->orderByDesc('is_live')->orderByDesc('audience_live')->orderBy('priority')->orderBy('name')->get()->map(fn (PortalLayout $l) => [
                'id' => $l->id, 'name' => $l->name, 'description' => (string) $l->description, 'is_live' => $l->is_live, 'audience_live' => $l->audience_live,
                'published_at' => $l->published_at?->format('d-m-Y H:i'), 'updated_at' => $l->updated_at?->format('d-m-Y H:i'),
            ])->values(),
            'layout' => ['id' => $layout->id, 'name' => $layout->name, 'description' => (string) $layout->description, 'is_live' => $layout->is_live]
                + self::audience($layout),
            'draft' => $layout->is_live || ! $layout->data ? self::fromLive() : self::normalize($layout->data),
            // Versie bij het laden: bij opslaan controleren of niemand anders intussen iets heeft gewijzigd
            'version' => self::version($layout), 'known_max' => (int) PortalTile::max('id'), 'loaded_at' => now()->format('Y-m-d\\TH:i:s.uP'),
            'defaults' => PortalController::homeTexts(),
            'types' => collect(PortalTile::TYPES)->map(fn ($t, $k) => ['value' => $k, 'label' => __($t['label']), 'group' => is_string($t['group']) ? __($t['group']) : $t['group'], 'icon' => $t['icon'] ?? 'ticket',
                'title' => is_string($t['title']) && $t['title'] !== '' ? __($t['title']) : $t['title'], 'text' => is_string($t['text']) && $t['text'] !== '' ? __($t['text']) : $t['text'], 'widget' => ! empty($t['widget'])])->values(),
            'icons' => PortalTile::ICONS,
            'heroes' => self::HERO,
            'photo' => LoginBranding::url('portaal-foto') ?? LoginBranding::url('foto'),
            // Doelen van tegels, om het voorbeeld in de browser op te bouwen (titel, omschrijving en pictogram van het doel)
            'targets' => [
                'services' => PortalService::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'description', 'icon', 'active'])
                    ->map(fn ($x) => ['value' => (string) $x->id, 'label' => $x->name, 'text' => $x->description, 'icon' => $x->icon, 'active' => (bool) $x->active]),
                'forms' => PortalForm::query()->with('service:id,name')->orderBy('name')->get(['id', 'name', 'portal_service_id', 'active', 'intro'])
                    ->map(fn ($f) => ['value' => (string) $f->id, 'label' => $f->name.($f->service ? ' ('.$f->service->name.')' : '').($f->active ? '' : ' – '.__('not active')),
                        'title' => $f->name, 'text' => $f->intro ? Str::limit(trim(html_entity_decode(strip_tags($f->intro))), 120) : null, 'active' => (bool) $f->active]),
                'knowledge' => KnowledgeItem::query()->forPortal()->orderBy('title')->limit(1000)->get(['id', 'number', 'title'])
                    ->map(fn ($k) => ['value' => (string) $k->id, 'label' => $k->title.' ('.$k->number.')', 'title' => $k->title]),
            ],
            'features' => ['assets' => (bool) $s['show_assets'], 'knowledge' => (bool) $s['show_knowledge']],
            'can' => ['write' => $request->user()->permits('portal.designer', 'write'), 'create' => $request->user()->permits('portal.designer', 'create'),
                'delete' => $request->user()->permits('portal.designer', 'delete')],
        ]);
    }

    /** Indeling opslaan; is het de live indeling, dan staat alles in één keer in het portaal. */
    public function save(Request $request, PortalLayout $layout): RedirectResponse
    {
        $this->can($request, 'write');
        $meta = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:300'], 'draft' => ['required', 'array'],
            'version' => ['nullable', 'string'], 'known_max' => ['nullable', 'integer'], 'loaded_at' => ['nullable', 'date'],
            // Toepassen op organisaties/persoonsgroepen (niet bij het standaardontwerp)
            'audience_live' => ['sometimes', 'boolean'], 'priority' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'organisations' => ['sometimes', 'array', 'max:500'], 'organisations.*.id' => ['integer', Rule::exists('organisations', 'id')],
            'person_groups' => ['sometimes', 'array', 'max:500'], 'person_groups.*.id' => ['integer', Rule::exists('person_groups', 'id')]],
            ['name.required' => __('Give the layout a name.')]);
        if (! $layout->is_live && ! empty($meta['audience_live']) && empty($meta['organisations']) && empty($meta['person_groups'])) {
            throw ValidationException::withMessages(['audience' => __('Choose at least one organisation or person group to publish this design for.')]);
        }
        $draft = self::validateDraft($meta['draft']);
        $knownMax = $meta['known_max'] ?? null;

        DB::transaction(function () use ($layout, $meta, $draft, $request, $knownMax) {
            $layout = PortalLayout::query()->lockForUpdate()->findOrFail($layout->id);
            // Iemand anders heeft intussen opgeslagen: niet overschrijven. Nieuwe tegels van het systeem (bv. een nieuwe dienst) tellen niet mee.
            if (isset($meta['version']) && $meta['version'] !== self::version($layout, $knownMax)) {
                throw ValidationException::withMessages(['version' => __('Someone else has saved this layout in the meantime. Copy what you want to keep if needed and reload the designer.')]);
            }
            $layout->fill(['name' => trim($meta['name']), 'description' => $meta['description'] ?? null, 'updated_by' => $request->user()->id]);
            if (! $layout->is_live && array_key_exists('audience_live', $meta)) {
                $layout->fill(['audience_live' => (bool) $meta['audience_live'], 'priority' => (int) ($meta['priority'] ?? 0),
                    'organisation_ids' => array_values(array_unique(array_map(fn ($o) => (int) $o['id'], $meta['organisations'] ?? []))) ?: null,
                    'person_group_ids' => array_values(array_unique(array_map(fn ($o) => (int) $o['id'], $meta['person_groups'] ?? []))) ?: null]);
            }
            if ($layout->is_live) {
                self::writeLive($draft, $knownMax);
                $layout->data = null;
            } else {
                // Tegels die het systeem intussen heeft toegevoegd (nieuwe dienst) niet kwijtraken
                $loaded = isset($meta['loaded_at']) ? Carbon::parse($meta['loaded_at']) : null;
                foreach ($layout->data['tiles'] ?? [] as $t) {
                    if (! empty($t['added_at']) && $loaded && Carbon::parse($t['added_at'])->gt($loaded)) {
                        $draft['tiles'][] = self::normalize(['tiles' => [$t]])['tiles'][0];
                    }
                }
                $layout->data = $draft;
            }
            $layout->save();
        });

        return back();
    }

    /** Nieuwe indeling: leeg of een kopie van een bestaande (standaard de live indeling). */
    public function create(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $v = $request->validate(['name' => ['required', 'string', 'max:100'], 'copy_of' => ['nullable', 'integer', Rule::exists('portal_layouts', 'id')]],
            ['name.required' => __('Give the layout a name.')]);
        $source = isset($v['copy_of']) ? PortalLayout::find($v['copy_of']) : self::liveLayout();
        $data = $source->is_live || ! $source->data ? self::fromLive() : self::normalize($source->data);
        $layout = PortalLayout::create(['name' => trim($v['name']), 'data' => self::stripIds($data), 'is_live' => false, 'updated_by' => $request->user()->id]);

        return redirect('/portaaldesigner?indeling='.$layout->id);
    }

    /** Indeling live zetten; de huidige live indeling wordt bewaard zodat je terug kunt. */
    public function publish(Request $request, PortalLayout $layout): RedirectResponse
    {
        $this->can($request, 'write');
        abort_if($layout->is_live, 422, __('This layout is already live.'));
        $draft = self::validateDraft(self::normalize($layout->data ?? []));

        DB::transaction(function () use ($layout, $draft) {
            $old = self::liveLayout();
            $old->forceFill(['is_live' => false, 'data' => self::fromLive()])->save();
            self::writeLive($draft);
            $layout->forceFill(['is_live' => true, 'audience_live' => false, 'organisation_ids' => null, 'person_group_ids' => null, 'data' => null, 'published_at' => now()])->save();
        });

        return redirect('/portaaldesigner?indeling='.$layout->id)->with('notice', ['title' => __('Layout is live'), 'message' => __(':name is now live in the self-service portal. Customers will see this layout from now on.', ['name' => $layout->name])]);
    }

    public function destroy(Request $request, PortalLayout $layout): RedirectResponse
    {
        $this->can($request, 'delete');
        abort_if($layout->is_live, 422, __('You cannot delete the live layout.'));
        $layout->delete();

        return redirect('/portaaldesigner');
    }

    /* ------------------------------------------------------------------ Hulpfuncties */

    /** De live indeling (bestaat altijd precies één). */
    public static function liveLayout(): PortalLayout
    {
        return PortalLayout::query()->where('is_live', true)->first()
            ?? PortalLayout::create(['name' => __('Current layout', [], Locales::default()), 'is_live' => true, 'published_at' => now()]);
    }

    /** Startpagina-instellingen die bij een indeling horen. */
    public static function homeSettings(): array
    {
        $s = PortalController::settings();
        $h = (array) Setting::get('portal.home', []);

        return [
            'welcome' => (string) ($s['welcome'] ?? ''), 'subtitle' => (string) ($h['subtitle'] ?? ''),
            'search_placeholder' => (string) ($s['search_placeholder'] ?? ''), 'tab_title' => (string) ($s['tab_title'] ?? ''),
            'tile_size' => ($s['tile_size'] ?? 'large') === 'small' ? 'small' : 'large',
            // Klassiek (zoals altijd) of Raster (eigen kolommen, tegelgrootte per tegel en widgets)
            'mode' => ($h['mode'] ?? 'classic') === 'grid' ? 'grid' : 'classic',
            // Zonder eigen keuze: kleine tegels 4 kolommen, grote 3 (zoals voorheen)
            'columns' => in_array((int) ($h['columns'] ?? 0), [2, 3, 4, 6], true) ? (int) $h['columns'] : ((($s['tile_size'] ?? 'large') === 'small') ? 4 : 3),
            'hero' => in_array($h['hero'] ?? null, self::HERO, true) ? $h['hero'] : 'brand',
            // Bovenbalk: eigen foto (anders die van het inlogscherm), uitlijning en hoogte
            'hero_image' => (string) ($h['hero_image'] ?? ''), 'hero_align' => ($h['hero_align'] ?? '') === 'left' ? 'left' : 'center',
            'hero_size' => in_array($h['hero_size'] ?? '', ['compact', 'large'], true) ? $h['hero_size'] : 'normal',
            // Begroeting "Hallo [voornaam]" boven de welkomsttekst
            'show_greeting' => (bool) ($h['show_greeting'] ?? true),
            'show_major' => (bool) ($s['show_major'] ?? true), 'show_knowledge' => (bool) (SettingsSchema::values('selfserviceportal')['show_knowledge'] ?? true),
            'show_requests' => (bool) ($h['show_requests'] ?? true),
        ];
    }

    /**
     * Versie van een indeling, om gelijktijdig opslaan te herkennen. Voor de live indeling tellen tegels die na het laden
     * zijn aangemaakt (id boven $knownMax, bv. door een nieuwe dienst) niet mee; die blijven bij opslaan gewoon staan.
     */
    public static function version(PortalLayout $layout, ?int $knownMax = null): string
    {
        if ($layout->is_live || ! $layout->data) {
            return md5(json_encode(self::fromLive($knownMax ?? (int) PortalTile::max('id'))));
        }
        $data = $layout->data;
        $data['tiles'] = array_values(array_filter($data['tiles'] ?? [], fn ($t) => empty($t['added_at'])));

        return md5(json_encode(self::normalize($data)));
    }

    /** De live indeling als concept: startpagina + tegelboom uit portal_tiles (optioneel alleen tegels t/m $maxId). */
    public static function fromLive(?int $maxId = null): array
    {
        $all = PortalTile::query()->whereNull('archived_at')->when($maxId !== null, fn ($q) => $q->where('id', '<=', $maxId))
            ->orderBy('position')->orderBy('id')->get()->groupBy('parent_id');
        $orgs = Organisation::query()->whereIn('id', $all->flatten()->pluck('organisation_ids')->flatten()->filter()->unique())->pluck('name', 'id');
        $tree = function ($parent) use (&$tree, $all, $orgs) {
            return ($all[$parent ?? ''] ?? collect())->map(fn (PortalTile $t) => [
                'id' => $t->id, 'type' => $t->type, 'title' => (string) $t->title, 'subtitle' => (string) $t->subtitle, 'icon' => (string) $t->icon,
                'target_id' => $t->target_id ? (string) $t->target_id : '', 'url' => (string) $t->url, 'new_tab' => (bool) $t->new_tab,
                'body' => (string) $t->body, 'active' => (bool) $t->active, 'wide' => (bool) $t->wide,
                'uid' => 'tile'.str_pad((string) $t->id, 8, '0', STR_PAD_LEFT), 'size' => (string) $t->size, 'options' => (array) ($t->options ?? []),
                'organisations' => collect($t->organisation_ids ?? [])->map(fn ($id) => ['id' => (int) $id, 'label' => $orgs[$id] ?? __('Organisation :id', ['id' => $id])])->values()->all(),
                'children' => $t->type === 'page' ? $tree($t->id) : [],
            ])->values()->all();
        };

        return ['home' => self::homeSettings(), 'tiles' => $tree(null)];
    }

    /** Opgeslagen data aanvullen met standaardwaarden (oudere indelingen, nieuwe velden). */
    public static function normalize(array $data): array
    {
        $tile = function (array $t) use (&$tile) {
            return [
                'id' => $t['id'] ?? null, 'type' => (string) ($t['type'] ?? 'text'), 'title' => (string) ($t['title'] ?? ''), 'subtitle' => (string) ($t['subtitle'] ?? ''),
                'icon' => (string) ($t['icon'] ?? ''), 'target_id' => (string) ($t['target_id'] ?? ''), 'url' => (string) ($t['url'] ?? ''), 'new_tab' => (bool) ($t['new_tab'] ?? false),
                'body' => (string) ($t['body'] ?? ''), 'active' => (bool) ($t['active'] ?? true), 'wide' => (bool) ($t['wide'] ?? false),
                // Vaste sleutel (subpagina's in een ontwerp per organisatie/groep), grootte in het raster, instellingen van widgets
                'uid' => preg_match('/^[A-Za-z0-9]{6,32}$/', (string) ($t['uid'] ?? '')) ? (string) $t['uid'] : Str::random(12),
                'size' => PortalTile::validSize($t['size'] ?? '') ? $t['size'] : '',
                'options' => is_array($t['options'] ?? null) ? $t['options'] : [],
                'organisations' => array_values($t['organisations'] ?? []),
                'children' => array_map($tile, array_values($t['children'] ?? [])),
            ];
        };

        return ['home' => array_replace(self::homeSettings(), array_intersect_key((array) ($data['home'] ?? []), self::homeSettings())),
            'tiles' => array_map($tile, array_values($data['tiles'] ?? []))];
    }

    /** Ids weghalen (kopie van een indeling: bij live zetten nieuwe tegels). */
    protected static function stripIds(array $data): array
    {
        $strip = function (array $t) use (&$strip) {
            $t['id'] = null;
            $t['uid'] = Str::random(12);
            $t['children'] = array_map($strip, $t['children'] ?? []);

            return $t;
        };
        $data['tiles'] = array_map($strip, $data['tiles'] ?? []);

        return $data;
    }

    /** Concept controleren (alle tegels, ook in subpagina's); fouten in gewone taal met de naam van de tegel. */
    public static function validateDraft(array $draft): array
    {
        $draft = self::normalize($draft);
        $h = $draft['home'];
        $errors = [];
        foreach (['welcome' => 300, 'subtitle' => 300, 'search_placeholder' => 200, 'tab_title' => 100] as $k => $max) {
            $h[$k] = Str::of((string) $h[$k])->trim()->limit($max, '')->toString();
        }
        $h['tile_size'] = $h['tile_size'] === 'small' ? 'small' : 'large';
        $h['mode'] = $h['mode'] === 'grid' ? 'grid' : 'classic';
        $h['columns'] = $h['mode'] === 'grid' ? (in_array((int) $h['columns'], [2, 3, 4, 6], true) ? (int) $h['columns'] : 3) : ((int) $h['columns'] === 4 ? 4 : 3);
        $h['hero'] = in_array($h['hero'], self::HERO, true) ? $h['hero'] : 'brand';
        $h['hero_image'] = preg_match('#^/ssp-afbeelding/[A-Za-z0-9]{24}\.(png|jpe?g|webp|gif)$#', (string) $h['hero_image']) ? $h['hero_image'] : '';
        $h['hero_align'] = $h['hero_align'] === 'left' ? 'left' : 'center';
        $h['hero_size'] = in_array($h['hero_size'], ['compact', 'large'], true) ? $h['hero_size'] : 'normal';
        $h['show_greeting'] = (bool) $h['show_greeting'];
        $draft['home'] = $h;

        $orgIds = Organisation::query()->pluck('id')->all();
        $count = 0;
        $grid = $h['mode'] === 'grid';
        $check = function (array $t, int $depth) use (&$check, &$errors, &$count, $orgIds, $grid) {
            $count++;
            $def = PortalTile::TYPES[$t['type']] ?? null;
            $name = trim($t['title']) ?: (isset($def['label']) ? __($def['label']) : __('Tile'));
            if (! $def) {
                $errors[] = __('Unknown tile type for ":name".', ['name' => $name]);

                return $t;
            }
            if (! empty($def['widget']) && (! $grid || $depth > 1)) {
                $errors[] = __('":name": widgets can only be placed on the home page of a layout with Grid.', ['name' => $name]);
            }
            // Opgemaakte tekst (tekst, aankondiging, contact): alleen veilige opmaak, links en afbeeldingen
            if (in_array($t['type'], PortalTile::RICH, true)) {
                $t['body'] = Html::clean($t['body']);
            }
            $t['size'] = $grid && PortalTile::validSize($t['size']) ? $t['size'] : '';
            $o = $t['options'];
            $t['options'] = match ($t['type']) {
                'announcement' => ['style' => in_array($o['style'] ?? '', ['info', 'warning', 'success'], true) ? $o['style'] : 'info',
                    'from' => self::date($o['from'] ?? null), 'until' => self::date($o['until'] ?? null)],
                'w_requests', 'w_popular', 'w_news' => ['limit' => max(1, min(10, (int) ($o['limit'] ?? 5)))],
                // HTML-widget: hoogte van het frame (de code zelf draait afgeschermd, zie PortalWidget)
                'html' => ['height' => max(80, min(1200, (int) ($o['height'] ?? 240)))],
                default => [],
            };
            foreach (['title' => 150, 'subtitle' => 300, 'url' => 500, 'body' => $t['type'] === 'html' ? 50000 : 20000] as $k => $max) {
                if (mb_strlen($t[$k]) > $max) {
                    $errors[] = __('":name": :field is too long (max. :max characters).', ['name' => $name, 'field' => $k, 'max' => $max]);
                }
            }
            if (in_array($t['type'], ['link', 'page', 'heading'], true) && trim($t['title']) === '') {
                $errors[] = __('Give the tile ":label" a title.', ['label' => __($def['label'])]);
            }
            if ($t['icon'] !== '' && ! in_array($t['icon'], PortalTile::ICONS, true)) {
                $t['icon'] = '';
            }
            if (in_array($t['type'], ['service', 'form', 'knowledge_item'], true) && ! ctype_digit($t['target_id'])) {
                $errors[] = __('Choose where the tile ":name" leads to.', ['name' => $name]);
            }
            if ($t['type'] === 'link' && ! preg_match('/^(https?:\/\/|mailto:|\/)/i', $t['url'])) {
                $errors[] = __('Shortcut ":name": start the address with https://, mailto: or /.', ['name' => $name]);
            }
            if ($t['type'] === 'page' && $depth >= self::MAX_DEPTH && $t['children']) {
                $errors[] = __('Subpages go at most :levels levels deep.', ['levels' => self::MAX_DEPTH]);
            }
            $t['organisations'] = array_values(array_filter($t['organisations'], fn ($o) => in_array((int) ($o['id'] ?? 0), $orgIds, true)));
            $t['children'] = $t['type'] === 'page' ? array_map(fn ($c) => $check($c, $depth + 1), $t['children']) : [];

            return $t;
        };
        $draft['tiles'] = array_map(fn ($t) => $check($t, 1), $draft['tiles']);
        if ($count > 500) {
            $errors[] = __('At most 500 tiles per layout.');
        }
        if ($errors) {
            throw ValidationException::withMessages(['draft' => array_values(array_unique($errors))]);
        }

        return $draft;
    }

    /** Datum (jjjj-mm-dd) of leeg. */
    protected static function date(mixed $v): string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }

    /** Voor wie een ontwerp naast het standaardontwerp live staat (designer). */
    protected static function audience(PortalLayout $l): array
    {
        $orgs = Organisation::query()->whereIn('id', $l->organisation_ids ?? [])->orderBy('name')->get(['id', 'name']);
        $groups = PersonGroup::query()->whereIn('id', $l->person_group_ids ?? [])->orderBy('name')->get(['id', 'name']);

        return ['audience_live' => (bool) $l->audience_live, 'priority' => (int) $l->priority,
            'organisations' => $orgs->map(fn ($o) => ['id' => $o->id, 'label' => $o->name])->values()->all(),
            'person_groups' => $groups->map(fn ($g) => ['id' => $g->id, 'label' => $g->name])->values()->all()];
    }

    /** Afbeelding uploaden voor een tekst-tegel (in de editor "In de tekst"). */
    public function upload(Request $request): JsonResponse
    {
        $this->can($request, 'write');
        $files = $request->validate(['files' => ['required', 'array', 'max:10'], 'files.*' => ['file', 'mimes:png,jpg,jpeg,webp,gif', 'max:5120']],
            ['files.*.mimes' => __('Only images (png, jpg, webp or gif).'), 'files.*.max' => __('An image may be at most 5 MB.')])['files'];

        return response()->json(collect($files)->map(function ($f) {
            $name = Str::random(24).'.'.strtolower($f->extension());
            $f->storeAs('ssp/'.tenant('id'), $name, 'local');

            return ['name' => $f->getClientOriginalName(), 'url' => '/ssp-afbeelding/'.$name];
        })->values());
    }

    /** Afbeelding uit de SSP-designer tonen (openbaar, zoals het logo; de naam is niet te raden). */
    public function image(string $name): SymfonyResponse
    {
        $path = 'ssp/'.tenant('id').'/'.$name;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'public, max-age=604800', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }

    /**
     * Concept naar het portaal schrijven: bestaande tegels (op id) bijwerken, nieuwe aanmaken, weggehaalde verwijderen,
     * en de startpagina-instellingen opslaan. Tegels houden hun id, zodat links naar subpagina's blijven werken.
     */
    public static function writeLive(array $draft, ?int $protectAbove = null): void
    {
        $keep = [];
        $write = function (array $tiles, ?int $parent) use (&$write, &$keep) {
            foreach (array_values($tiles) as $pos => $t) {
                $tile = ($t['id'] ? PortalTile::query()->find($t['id']) : null) ?? new PortalTile;
                // Een tegel die in deze indeling elders staat dan in het portaal: niet per ongeluk dubbel gebruiken
                if ($tile->exists && in_array($tile->id, $keep, true)) {
                    $tile = new PortalTile;
                }
                $tile->fill([
                    'type' => $t['type'], 'parent_id' => $parent, 'position' => $pos,
                    'title' => $t['title'] !== '' ? $t['title'] : null, 'subtitle' => $t['subtitle'] !== '' ? $t['subtitle'] : null,
                    'icon' => $t['icon'] !== '' ? $t['icon'] : null, 'target_id' => ctype_digit($t['target_id']) ? (int) $t['target_id'] : null,
                    'url' => $t['url'] !== '' ? $t['url'] : null, 'new_tab' => $t['new_tab'], 'body' => $t['body'] !== '' ? $t['body'] : null,
                    'active' => $t['active'], 'wide' => $t['wide'], 'size' => $t['size'] !== '' ? $t['size'] : null, 'options' => $t['options'] ?: null,
                    'organisation_ids' => array_values(array_map(fn ($o) => (int) $o['id'], $t['organisations'])) ?: null,
                ]);
                $tile->archived_at = null;
                $tile->save();
                $keep[] = $tile->id;
                $write($t['children'], $tile->id);
            }
        };
        $write($draft['tiles'], null);
        // Weggehaalde tegels weg (tegels die we houden hebben hierboven al hun nieuwe plek gekregen)
        PortalTile::query()->whereNotIn('id', $keep ?: [0])->when($protectAbove !== null, fn ($q) => $q->where('id', '<=', $protectAbove))->delete();
        // Tegels die na het laden zijn bijgekomen (bv. een nieuwe dienst) achteraan op hun pagina
        if ($protectAbove !== null) {
            foreach (PortalTile::query()->where('id', '>', $protectAbove)->whereNotIn('id', $keep ?: [0])->orderBy('id')->get() as $t) {
                $t->update(['position' => (int) PortalTile::query()->where('parent_id', $t->parent_id)->whereKeyNot($t->id)->max('position') + 1]);
            }
        }

        $h = $draft['home'];
        Setting::put('portal.settings', array_replace(SettingsSchema::values('selfserviceportal'), array_intersect_key($h,
            array_flip(['welcome', 'search_placeholder', 'tab_title', 'tile_size', 'show_major', 'show_knowledge']))));
        Setting::put('portal.home', array_intersect_key($h, array_flip(['subtitle', 'columns', 'hero', 'show_requests', 'mode', 'hero_image', 'hero_align', 'hero_size', 'show_greeting'])));
    }
}
