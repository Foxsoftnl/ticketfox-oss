import { Head, router, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    ClipboardPaste,
    Copy,
    CopyPlus,
    ExternalLink,
    FolderOpen,
    Plus,
    Rocket,
    Save,
    Trash2,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import { RelationsMulti } from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';
import { useTab } from '@/components/operator/tabs';
import { PortalIcon } from '@/components/portal-icons';
import {
    PortalGridTile,
    PortalTileView,
    gridSpanClass,
    parseSize,
    portalGridClass,
    portalGridClassV2,
    tileSpanClass,
} from '@/components/portal-tiles';
import type {
    PortalColumns,
    PortalTileData,
    PortalTileSize,
    PortalWidgetData,
} from '@/components/portal-tiles';
import { PortalHero } from '@/components/portal-hero';
import { RichEditor } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { t, tc } from '@/lib/i18n';

type Opt = { value: string; label: string };
type Target = Opt & {
    title?: string;
    text?: string | null;
    icon?: string;
    active?: boolean;
};
/** Tegel in het concept; `key` is alleen voor de browser, `id` is de tegel in het portaal (null = nieuw). */
type DTile = {
    key: string;
    id: number | null;
    type: string;
    title: string;
    subtitle: string;
    icon: string;
    target_id: string;
    url: string;
    new_tab: boolean;
    body: string;
    active: boolean;
    wide: boolean;
    /** Vaste sleutel (subpagina's in een ontwerp per organisatie/groep) */
    uid: string;
    /** Grootte in de rasterindeling ('' = 1×1) */
    size: PortalTileSize | '';
    options: {
        limit?: number;
        style?: 'info' | 'warning' | 'success';
        from?: string;
        until?: string;
        height?: number;
    };
    organisations: Option[];
    children: DTile[];
};
/** Tegel zoals de server hem kent (zonder browsersleutel). */
type RawTile = Omit<DTile, 'key' | 'children'> & { children: RawTile[] };
type Home = {
    welcome: string;
    subtitle: string;
    search_placeholder: string;
    tab_title: string;
    tile_size: 'large' | 'small';
    /** Klassiek (zoals altijd) of Raster (kolommen, grootte per tegel en widgets) */
    mode: 'classic' | 'grid';
    columns: number;
    hero: 'brand' | 'light' | 'photo' | 'none';
    /** Eigen foto voor de bovenbalk (anders die van het inlogscherm) */
    hero_image: string;
    hero_align: 'center' | 'left';
    hero_size: 'compact' | 'normal' | 'large';
    show_greeting: boolean;
    show_major: boolean;
    show_knowledge: boolean;
    show_requests: boolean;
};
type Draft = { home: Home; tiles: DTile[] };
type LayoutRow = {
    id: number;
    name: string;
    description: string;
    is_live: boolean;
    audience_live: boolean;
    published_at: string | null;
    updated_at: string | null;
};
type TypeDef = Opt & {
    group: string;
    icon: string;
    title: string | null;
    text: string | null;
    widget: boolean;
};
/** Voor wie een ontwerp naast het standaardontwerp live staat */
type Audience = {
    audience_live: boolean;
    priority: number;
    organisations: Option[];
    person_groups: Option[];
};
type Props = {
    layouts: LayoutRow[];
    layout: {
        id: number;
        name: string;
        description: string;
        is_live: boolean;
    } & Audience;
    draft: { home: Home; tiles: RawTile[] };
    /** Versie bij het laden (gelijktijdig opslaan herkennen) */
    version: string;
    known_max: number;
    loaded_at: string;
    defaults: { search: string; title: string };
    types: TypeDef[];
    icons: string[];
    photo: string | null;
    targets: { services: Target[]; forms: Target[]; knowledge: Target[] };
    features: { assets: boolean; knowledge: boolean };
    can: { write: boolean; create: boolean; delete: boolean };
};

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';
const label = 'mb-0.5 block text-[12px] text-gray-600 dark:text-slate-400';
const CLIPBOARD = 'tf:ssp-klembord';
const TARGETED = ['service', 'form', 'knowledge_item'];
const BUILTIN = ['new_ticket', 'my_requests', 'my_assets', 'knowledge'];

/** Voorbeeldgegevens voor widgets in de designer. */
const sample = (): PortalWidgetData => ({
    open: [
        {
            id: 1,
            number: '26 11 26 001',
            subject: t('Laptop will not start'),
            status: t('In progress (portal)'),
            created: '26-11-2026',
        },
        {
            id: 2,
            number: '26 11 25 014',
            subject: t('Access to shared folder'),
            status: t('Waiting for customer'),
            created: '25-11-2026',
        },
        {
            id: 3,
            number: '26 11 24 007',
            subject: t('Request a new phone'),
            status: t('New (status)'),
            created: '24-11-2026',
        },
    ],
    majors: [],
    popular: [
        { id: 1, title: t('Forgot password'), number: null },
        { id: 2, title: t('Connecting to the VPN'), number: null },
        { id: 3, title: t('Adding a printer'), number: null },
    ],
    news: [
        {
            id: 1,
            title: t('Maintenance on Saturday'),
            date: '26-11-2026',
            snippet: t(
                'On Saturday, email will be unavailable between 8:00 and 10:00.',
            ),
        },
    ],
});

/** Afbeeldingen uploaden naar de omgeving (openbaar te tonen in het portaal): tekst-tegels en de bovenbalk. */
async function uploadImages(
    files: File[],
): Promise<{ name: string; url: string }[]> {
    const body = new FormData();
    files.forEach((f) => body.append('files[]', f));
    const xsrf = decodeURIComponent(
        document.cookie
            .split('; ')
            .find((c) => c.startsWith('XSRF-TOKEN='))
            ?.split('=')[1] ?? '',
    );
    const r = await fetch('/portaaldesigner/afbeeldingen', {
        method: 'POST',
        body,
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf },
    });
    return r.ok ? ((await r.json()) as { name: string; url: string }[]) : [];
}

let seq = 0;
const newKey = () => `n${Date.now().toString(36)}${(seq++).toString(36)}`;
const withKeys = (tiles: RawTile[]): DTile[] =>
    tiles.map((t) => ({
        ...t,
        key: t.id ? `t${t.id}` : newKey(),
        children: withKeys(t.children ?? []),
    }));
/** Kopie zonder ids en met nieuwe sleutels (kopiëren/plakken, dupliceren). */
const cloneTile = (t: DTile): DTile => ({
    ...t,
    id: null,
    uid: '',
    key: newKey(),
    children: t.children.map(cloneTile),
});
const stripKeys = (tiles: DTile[]): RawTile[] =>
    tiles.map(({ key: _k, ...t }) => ({
        ...t,
        children: stripKeys(t.children),
    })); // eslint-disable-line @typescript-eslint/no-unused-vars

/** Tegels op de pagina waar je nu bent (pad = sleutels van de geopende subpagina's). */
function listAt(tiles: DTile[], path: string[]): DTile[] {
    let list = tiles;
    for (const k of path) list = list.find((t) => t.key === k)?.children ?? [];
    return list;
}
function mapList(
    tiles: DTile[],
    path: string[],
    fn: (list: DTile[]) => DTile[],
): DTile[] {
    if (!path.length) return fn(tiles);
    const [head, ...rest] = path;
    return tiles.map((t) =>
        t.key === head ? { ...t, children: mapList(t.children, rest, fn) } : t,
    );
}
function mapTile(
    tiles: DTile[],
    key: string,
    fn: (t: DTile) => DTile,
): DTile[] {
    return tiles.map((t) =>
        t.key === key
            ? fn(t)
            : { ...t, children: mapTile(t.children, key, fn) },
    );
}
function findTile(tiles: DTile[], key: string): DTile | null {
    for (const t of tiles) {
        if (t.key === key) return t;
        const c = findTile(t.children, key);
        if (c) return c;
    }
    return null;
}
const countTiles = (tiles: DTile[]): number =>
    tiles.reduce((n, t) => n + 1 + countTiles(t.children), 0);

/**
 * SSP-designer: links het portaal als voorbeeld, rechts de eigenschappen van de gekozen tegel of
 * de pagina. Je bewerkt een concept: alles is direct te zien in het voorbeeld, maar pas na Opslaan in het portaal
 * (bij de live indeling) of in de indeling zelf. Naast de live indeling kun je indelingen voorbereiden en live zetten.
 */
export default function PortalDesigner(props: Props) {
    const { layouts, layout, types, can } = props;
    const { ask, askText, dialog } = useConfirm();
    const errors = (usePage().props.errors ?? {}) as Record<string, string>;

    const fresh = useCallback(
        (): Draft => ({
            home: props.draft.home,
            tiles: withKeys(props.draft.tiles),
        }),
        [props.draft],
    );
    const [draft, setDraft] = useState<Draft>(fresh);
    const [meta, setMeta] = useState({
        name: layout.name,
        description: layout.description,
    });
    const [audience, setAudience] = useState<Audience>({
        audience_live: layout.audience_live,
        priority: layout.priority,
        organisations: layout.organisations,
        person_groups: layout.person_groups,
    });
    const [initial, setInitial] = useState(() =>
        JSON.stringify([
            stripKeys(fresh().tiles),
            fresh().home,
            meta,
            audience,
        ]),
    );
    const [path, setPath] = useState<string[]>([]);
    const [selected, setSelected] = useState<string | null>(null);
    const [drag, setDrag] = useState<string | null>(null);
    const [adding, setAdding] = useState(false);
    const [saving, setSaving] = useState(false);
    const [clip, setClip] = useState<DTile | null>(() => {
        try {
            return JSON.parse(localStorage.getItem(CLIPBOARD) ?? 'null');
        } catch {
            return null;
        }
    });

    // Na opslaan of wisselen van indeling: concept opnieuw uit de server (nieuwe tegels hebben nu een id).
    // Alleen als wat er opgeslagen is echt anders is: een herlaadactie op de achtergrond (live-updates) laat je
    // niet-opgeslagen wijzigingen staan.
    const serverKey = JSON.stringify([
        props.draft,
        layout.id,
        layout.name,
        layout.description,
        layout.audience_live,
        layout.priority,
        layout.organisations,
        layout.person_groups,
    ]);
    const lastServer = useRef(serverKey);
    useEffect(() => {
        if (lastServer.current === serverKey) return;
        lastServer.current = serverKey;
        const d = fresh();
        setDraft(d);
        const m = { name: layout.name, description: layout.description };
        setMeta(m);
        const a: Audience = {
            audience_live: layout.audience_live,
            priority: layout.priority,
            organisations: layout.organisations,
            person_groups: layout.person_groups,
        };
        setAudience(a);
        setInitial(JSON.stringify([stripKeys(d.tiles), d.home, m, a]));
        setPath((p) => {
            const keep: string[] = [];
            for (const k of p) {
                if (!listAt(d.tiles, keep).some((t) => t.key === k)) break;
                keep.push(k);
            }
            return keep;
        });
        setSelected((s) => (s && findTile(d.tiles, s) ? s : null));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [serverKey]);

    const dirty =
        JSON.stringify([stripKeys(draft.tiles), draft.home, meta, audience]) !==
        initial;
    useTab({
        title: t('Portal designer'),
        subtitle: layout.is_live
            ? t('Self-service portal')
            : t('Portal layout: :name', { name: layout.name }),
        icon: 'portal',
        dirty,
    });

    const list = listAt(draft.tiles, path);
    const pageTile = path.length
        ? findTile(draft.tiles, path[path.length - 1])
        : null;
    const current = selected ? findTile(draft.tiles, selected) : null;
    const typeDef = (t: string) => types.find((x) => x.value === t);

    const setTiles = (fn: (tiles: DTile[]) => DTile[]) =>
        setDraft((d) => ({ ...d, tiles: fn(d.tiles) }));
    const patchTile = (key: string, patch: Partial<DTile>) =>
        setTiles((tiles) => mapTile(tiles, key, (t) => ({ ...t, ...patch })));
    const insert = (tile: DTile, afterKey?: string | null) => {
        setTiles((tiles) =>
            mapList(tiles, path, (l) => {
                const at = afterKey
                    ? l.findIndex((t) => t.key === afterKey) + 1
                    : l.length;
                const next = [...l];
                next.splice(at || l.length, 0, tile);
                return next;
            }),
        );
        setSelected(tile.key);
    };
    const remove = (key: string) => {
        setTiles((tiles) =>
            mapList(tiles, path, (l) => l.filter((t) => t.key !== key)),
        );
        setSelected(null);
    };
    const copy = (t: DTile) => {
        const c = JSON.parse(JSON.stringify(t)) as DTile;
        localStorage.setItem(CLIPBOARD, JSON.stringify(c));
        setClip(c);
    };
    const paste = () => {
        if (!clip) return;
        // Subpagina's niet dieper dan 3 lagen
        if (clip.type === 'page' && path.length >= 2) return;
        insert(cloneTile(clip), selected);
    };
    const preview = (t: DTile): PortalTileData => {
        const def = typeDef(t.type);
        const target =
            t.type === 'service'
                ? props.targets.services.find((x) => x.value === t.target_id)
                : t.type === 'form'
                  ? props.targets.forms.find((x) => x.value === t.target_id)
                  : t.type === 'knowledge_item'
                    ? props.targets.knowledge.find(
                          (x) => x.value === t.target_id,
                      )
                    : null;
        return {
            id: 0,
            type: t.type,
            // Tekst-tegel: titel is optioneel
            title:
                t.type === 'text' || t.type === 'html'
                    ? t.title
                    : t.title ||
                      target?.title ||
                      (t.type === 'service' ? target?.label : null) ||
                      def?.title ||
                      def?.label ||
                      '',
            text:
                t.subtitle ||
                (target && 'text' in target ? (target.text ?? null) : null) ||
                def?.text ||
                null,
            icon:
                t.icon ||
                (t.type === 'service' ? target?.icon : null) ||
                def?.icon ||
                'ticket',
            href: null,
            new_tab: false,
            body: ['text', 'announcement', 'contact', 'html'].includes(t.type)
                ? t.body
                : null,
            wide: t.wide,
            size: t.size || undefined,
            options: t.options,
        };
    };
    const note = (tile: DTile): string | null => {
        if (TARGETED.includes(tile.type)) {
            const pool =
                tile.type === 'service'
                    ? props.targets.services
                    : tile.type === 'form'
                      ? props.targets.forms
                      : props.targets.knowledge;
            const target = pool.find((x) => x.value === tile.target_id);
            if (!target) return t('Choose a target');
            if (target.active === false) return t('Target is switched off');
        }
        if (tile.type === 'link' && !tile.url) return t('No address');
        if (tile.type === 'my_assets' && !props.features.assets)
            return t('Feature is switched off');
        if (
            (tile.type === 'knowledge' || tile.type === 'knowledge_item') &&
            !props.features.knowledge
        )
            return t('Feature is switched off');
        return null;
    };

    const save = () => {
        if (!can.write || saving) return;
        setSaving(true);
        router.put(
            `/portaaldesigner/indelingen/${layout.id}`,
            {
                name: meta.name,
                description: meta.description,
                ...(layout.is_live ? {} : audience),
                draft: { home: draft.home, tiles: stripKeys(draft.tiles) },
                version: props.version,
                known_max: props.known_max,
                loaded_at: props.loaded_at,
            },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    };
    const leave = async (go: () => void) => {
        if (
            !dirty ||
            (await ask({
                title: t('Changes have not been saved'),
                message: t(
                    'You have changes that have not been saved yet. Discard them?',
                ),
                confirmLabel: t('Throw away'),
                destructive: true,
            }))
        )
            go();
    };
    const openLayout = (id: number) =>
        leave(() =>
            router.get(
                '/portaaldesigner',
                { indeling: id },
                { preserveScroll: true },
            ),
        );
    const newLayout = async () => {
        const name = await askText({
            title: t('New portal layout'),
            message: t(
                'Starts as a copy of ":name". You can prepare it at your own pace and make it live later.',
                { name: layout.name },
            ),
            confirmLabel: t('Create'),
            input: {
                label: t('Name'),
            },
        });
        if (name?.trim())
            leave(() =>
                router.post('/portaaldesigner/indelingen', {
                    name: name.trim(),
                    copy_of: layout.id,
                }),
            );
    };
    const publish = async () => {
        if (dirty) {
            await ask({
                title: t('Save first'),
                message: t(
                    'Save your changes first, then you can make the layout live.',
                ),
                notice: true,
            });
            return;
        }
        if (
            await ask({
                title: t('Make ":name" live as the default?', {
                    name: layout.name,
                }),
                message: t(
                    'All requesters (except those with their own design for their organisation or group) will see this layout in the portal immediately. The current default layout is kept, so you can go back.',
                ),
                confirmLabel: t('Make live'),
            })
        )
            router.post(`/portaaldesigner/indelingen/${layout.id}/live`);
    };
    const removeLayout = async () => {
        if (
            await ask({
                title: t('Delete portal layout ":name"?', {
                    name: layout.name,
                }),
                confirmLabel: t('Delete'),
                destructive: true,
            })
        )
            router.delete(`/portaaldesigner/indelingen/${layout.id}`);
    };

    // Sneltoetsen: Ctrl+S opslaan; Ctrl+C / Ctrl+V tegel kopiëren en plakken (niet tijdens typen); Delete = verwijderen
    const askRemove = async (tile: DTile) =>
        (await ask({
            title:
                tile.type === 'page'
                    ? t('Delete subpage?')
                    : t('Delete tile?'),
            message:
                tile.type === 'page' && tile.children.length
                    ? t(
                          'The :count tiles on this page will also be removed. Only final after saving.',
                          { count: countTiles(tile.children) },
                      )
                    : t(
                          'The service, form or knowledge article itself remains. Only final after saving.',
                      ),
            confirmLabel: t('Delete'),
            destructive: true,
        })) && remove(tile.key);
    const keys = useRef({ save, copy, paste, current, askRemove });
    keys.current = { save, copy, paste, current, askRemove };
    useEffect(() => {
        const onKey = (e: KeyboardEvent) => {
            const typing = (e.target as HTMLElement)?.closest?.(
                'input, textarea, select, [contenteditable="true"]',
            );
            const mod = e.ctrlKey || e.metaKey || e.altKey;
            const k = keys.current;
            if (mod && e.key.toLowerCase() === 's') {
                e.preventDefault();
                k.save();
            } else if (
                !typing &&
                mod &&
                e.key.toLowerCase() === 'c' &&
                k.current
            ) {
                e.preventDefault();
                k.copy(k.current);
            } else if (!typing && mod && e.key.toLowerCase() === 'v') {
                e.preventDefault();
                k.paste();
            } else if (!typing && !mod && e.key === 'Delete' && k.current) {
                e.preventDefault();
                void k.askRemove(k.current);
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const over = (key: string) => {
        if (drag === null || drag === key) return;
        setTiles((tiles) =>
            mapList(tiles, path, (l) => {
                const from = l.findIndex((t) => t.key === drag);
                const to = l.findIndex((t) => t.key === key);
                if (from < 0 || to < 0) return l;
                const next = [...l];
                next.splice(to, 0, next.splice(from, 1)[0]);
                return next;
            }),
        );
    };
    const home = draft.home;
    const size = home.tile_size;
    const grid = home.mode === 'grid';
    // Raster: tegel groter/kleiner slepen aan de rechteronderhoek (in hele cellen; breder dan het raster = volle breedte)
    const gridRef = useRef<HTMLDivElement>(null);
    const startResize = (e: React.MouseEvent, t: DTile) => {
        e.preventDefault();
        e.stopPropagation();
        const el = gridRef.current;
        if (!el) return;
        const cols = Math.max(
            1,
            getComputedStyle(el).gridTemplateColumns.split(' ').length,
        );
        const cellW = el.clientWidth / cols;
        const rowH = 116;
        const { w: w0, h: h0 } = parseSize(t.size || undefined, cols);
        const x0 = e.clientX;
        const y0 = e.clientY;
        const move = (m: MouseEvent) => {
            const w = Math.max(
                1,
                Math.min(cols, w0 + Math.round((m.clientX - x0) / cellW)),
            );
            const h = Math.max(
                1,
                Math.min(4, h0 + Math.round((m.clientY - y0) / rowH)),
            );
            const next = w === 1 && h === 1 ? '' : `${w}x${h}`;
            patchTile(t.key, { size: next });
        };
        const up = () => {
            window.removeEventListener('mousemove', move);
            window.removeEventListener('mouseup', up);
        };
        window.addEventListener('mousemove', move);
        window.addEventListener('mouseup', up);
    };
    const draftErrors = Object.entries(errors)
        .filter(
            ([k]) => k === 'draft' || k === 'version' || k.startsWith('draft.'),
        )
        .map(([, v]) => v);

    return (
        <>
            <Head title={t('Portal designer')} />
            {dialog}
            <div className="flex h-full min-h-0 text-[13px]">
                <main className="min-w-0 flex-1 overflow-y-auto bg-gray-100 p-5 dark:bg-slate-950">
                    {/* Indeling kiezen en beheren */}
                    <div className="mb-3 flex flex-wrap items-center gap-2 rounded-lg bg-white px-3 py-2 shadow-sm ring-1 ring-gray-200 dark:bg-slate-900 dark:ring-slate-800">
                        <span className="text-gray-500">{t('Portal layout')}</span>
                        <div className="w-64">
                            <ValueOptionComplete
                                value={String(layout.id)}
                                options={layouts.map((l) => ({
                                    value: String(l.id),
                                    label: l.is_live
                                        ? t(':name (default, live)', {
                                              name: l.name,
                                          })
                                        : l.audience_live
                                          ? t(':name (live for audience)', {
                                                name: l.name,
                                            })
                                          : l.name,
                                }))}
                                onChange={(v) =>
                                    Number(v) !== layout.id &&
                                    openLayout(Number(v))
                                }
                            />
                        </div>
                        {layout.is_live ? (
                            <span className="rounded bg-green-100 px-1.5 py-0.5 text-[11px] font-semibold text-green-800 dark:bg-green-950 dark:text-green-300">
                                {t('Default, live in the portal')}
                            </span>
                        ) : layout.audience_live ? (
                            <span className="rounded bg-green-100 px-1.5 py-0.5 text-[11px] font-semibold text-green-800 dark:bg-green-950 dark:text-green-300">
                                {t('Live for organisations/groups')}
                            </span>
                        ) : (
                            <span className="rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                                {t('Not live (in preparation)')}
                            </span>
                        )}
                        <div className="ml-auto flex flex-wrap gap-2">
                            {can.create && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={newLayout}
                                >
                                    <CopyPlus /> {t('New portal layout')}
                                </Button>
                            )}
                            {!layout.is_live && can.write && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={publish}
                                >
                                    <Rocket /> {t('Make live as default')}
                                </Button>
                            )}
                            {!layout.is_live && can.delete && (
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={removeLayout}
                                    title={t('Delete portal layout')}
                                >
                                    <Trash2 />
                                </Button>
                            )}
                        </div>
                    </div>

                    <div className="mb-3 flex flex-wrap items-center gap-2">
                        <nav className="flex flex-wrap items-center gap-1 text-[13px]">
                            <button
                                type="button"
                                className={cn(
                                    'hover:underline',
                                    !path.length && 'font-semibold',
                                )}
                                onClick={() => {
                                    setPath([]);
                                    setSelected(null);
                                }}
                            >
                                {t('Home')}
                            </button>
                            {path.map((k, i) => (
                                <span
                                    key={k}
                                    className="flex items-center gap-1"
                                >
                                    <ChevronRight className="size-3.5 text-gray-400" />
                                    <button
                                        type="button"
                                        className={cn(
                                            'hover:underline',
                                            i === path.length - 1 &&
                                                'font-semibold',
                                        )}
                                        onClick={() => {
                                            setPath(path.slice(0, i + 1));
                                            setSelected(null);
                                        }}
                                    >
                                        {findTile(draft.tiles, k)?.title ||
                                            t('Page')}
                                    </button>
                                </span>
                            ))}
                        </nav>
                        <div className="ml-auto flex flex-wrap gap-2">
                            {layout.is_live && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        window.open(
                                            pageTile?.id
                                                ? `/portaal/pagina/${pageTile.id}`
                                                : '/portaal',
                                            '_blank',
                                        )
                                    }
                                >
                                    <ExternalLink /> {t('View portal')}
                                </Button>
                            )}
                            {clip && can.create && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={paste}
                                    disabled={
                                        clip.type === 'page' && path.length >= 2
                                    }
                                    title={t('Paste: :name (Ctrl+V)', {
                                        name:
                                            clip.title ||
                                            typeDef(clip.type)?.label,
                                    })}
                                >
                                    <ClipboardPaste /> {t('Paste')}
                                </Button>
                            )}
                            {can.create && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setAdding(true)}
                                >
                                    <Plus /> {t('Add tile')}
                                </Button>
                            )}
                            {can.write && (
                                <Button
                                    size="sm"
                                    onClick={save}
                                    disabled={!dirty || saving}
                                    title={t('Save everything at once (Ctrl+S)')}
                                >
                                    <Save />{' '}
                                    {saving
                                        ? t('Saving…')
                                        : layout.is_live || layout.audience_live
                                          ? t('Save')
                                          : t('Save (not live)')}
                                </Button>
                            )}
                        </div>
                    </div>
                    {dirty && (
                        <p className="mb-3 rounded-md bg-amber-50 px-3 py-1.5 text-[12px] text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            {layout.is_live || layout.audience_live
                                ? t(
                                      'Unsaved changes. Requesters will only see them after saving.',
                                  )
                                : t(
                                      'Unsaved changes. This layout is not live.',
                                  )}
                        </p>
                    )}
                    {draftErrors.length > 0 && (
                        <ul className="mb-3 list-disc rounded-md bg-red-50 py-1.5 pr-3 pl-7 text-[12px] text-red-800 dark:bg-red-950/40 dark:text-red-200">
                            {draftErrors.map((e) => (
                                <li key={e}>{e}</li>
                            ))}
                        </ul>
                    )}

                    {/* Voorbeeld zoals in het portaal */}
                    <div
                        className="mx-auto max-w-5xl rounded-xl bg-gray-50 p-5 shadow-sm ring-1 ring-gray-200 dark:bg-slate-900/60 dark:ring-slate-800"
                        onClick={() => setSelected(null)}
                    >
                        {pageTile ? (
                            <div className="mb-4">
                                <h1 className="text-2xl font-bold">
                                    {pageTile.title || t('Page')}
                                </h1>
                                {pageTile.subtitle && (
                                    <p className="text-gray-600 dark:text-slate-400">
                                        {pageTile.subtitle}
                                    </p>
                                )}
                            </div>
                        ) : (
                            <PortalHero
                                preview
                                settings={{
                                    hero: home.hero,
                                    photo: home.hero_image || props.photo,
                                    hero_align: home.hero_align,
                                    hero_size: home.hero_size,
                                }}
                                greeting={
                                    home.show_greeting ? t('Hello Jan') : null
                                }
                                welcome={
                                    home.welcome || t('How can we help you?')
                                }
                                subtitle={home.subtitle}
                                search={
                                    home.search_placeholder ||
                                    props.defaults.search
                                }
                            />
                        )}
                        {list.length === 0 && (
                            <p className="rounded-lg border border-dashed border-gray-300 p-8 text-center text-gray-500 dark:border-slate-700">
                                {t('No tiles yet. Click "Add tile".')}
                            </p>
                        )}
                        <div
                            ref={gridRef}
                            className={
                                grid
                                    ? portalGridClassV2(home.columns)
                                    : portalGridClass(
                                          size,
                                          home.columns === 4 ? 4 : 3,
                                      )
                            }
                        >
                            {list.map((tile) => {
                                const n = note(tile);
                                return (
                                    <div
                                        key={tile.key}
                                        draggable={can.write}
                                        onDragStart={() => setDrag(tile.key)}
                                        onDragOver={(e) => (
                                            e.preventDefault(),
                                            over(tile.key)
                                        )}
                                        onDragEnd={() => setDrag(null)}
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            setSelected(tile.key);
                                        }}
                                        onDoubleClick={() => {
                                            if (tile.type !== 'page') return;
                                            setPath([...path, tile.key]);
                                            setSelected(null);
                                        }}
                                        title={
                                            tile.type === 'page'
                                                ? t('Double-click to open the subpage')
                                                : undefined
                                        }
                                        className={cn(
                                            'group/tile relative grid cursor-pointer rounded-xl',
                                            grid
                                                ? gridSpanClass(
                                                      {
                                                          type: tile.type,
                                                          size:
                                                              tile.size ||
                                                              undefined,
                                                      },
                                                      home.columns,
                                                  )
                                                : tileSpanClass(tile),
                                            selected === tile.key &&
                                                'ring-2 ring-primary ring-offset-2 ring-offset-gray-50 dark:ring-offset-slate-900',
                                            (!tile.active || n) && 'opacity-50',
                                            drag === tile.key && 'opacity-30',
                                        )}
                                    >
                                        {grid ? (
                                            <PortalGridTile
                                                tile={preview(tile)}
                                                data={sample()}
                                                preview
                                            />
                                        ) : (
                                            <PortalTileView
                                                tile={preview(tile)}
                                                size={size}
                                                preview
                                            />
                                        )}
                                        {grid &&
                                            can.write &&
                                            tile.type !== 'heading' && (
                                                <span
                                                    title={t(
                                                        'Drag to make the tile larger or smaller',
                                                    )}
                                                    onClick={(e) =>
                                                        e.stopPropagation()
                                                    }
                                                    onMouseDown={(e) =>
                                                        startResize(e, tile)
                                                    }
                                                    className="absolute right-0.5 bottom-0.5 z-10 size-4 cursor-se-resize rounded-sm border-r-2 border-b-2 border-gray-400 opacity-0 group-hover/tile:opacity-100 hover:border-primary"
                                                />
                                            )}
                                        <span className="pointer-events-none absolute top-1.5 right-2 flex gap-1 text-[10px]">
                                            {tile.type === 'page' && (
                                                <span className="rounded bg-gray-100 px-1 text-gray-600 dark:bg-slate-800">
                                                    {tc(':count tile|:count tiles', tile.children.length)}
                                                </span>
                                            )}
                                            {tile.organisations.length > 0 && (
                                                <span className="rounded bg-gray-100 px-1 text-gray-600 dark:bg-slate-800">
                                                    {t('Specific')}
                                                </span>
                                            )}
                                            {(!tile.active || n) && (
                                                <span className="rounded bg-gray-200 px-1 text-gray-700 dark:bg-slate-700">
                                                    {n ?? t('Not visible')}
                                                </span>
                                            )}
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                        {!path.length && grid && (
                            <p className="mt-5 text-center text-[12px] text-gray-500">
                                {t(
                                    'Grid: you add ongoing requests, news and more as a widget (Add tile → Widgets). Widgets show sample data here.',
                                )}
                            </p>
                        )}
                        {!path.length && !grid && (
                            <p className="mt-5 text-center text-[12px] text-gray-500">
                                {(() => {
                                    const items =
                                        home.show_requests &&
                                        home.show_knowledge
                                            ? t('ongoing requests and news')
                                            : home.show_requests
                                              ? t('ongoing requests')
                                              : home.show_knowledge
                                                ? t('news')
                                                : t('nothing');
                                    return home.show_major
                                        ? t(
                                              'Below the tiles: :items; disruptions appear at the top when there are any.',
                                              { items },
                                          )
                                        : t('Below the tiles: :items.', {
                                              items,
                                          });
                                })()}
                            </p>
                        )}
                    </div>
                </main>

                <aside className="w-96 shrink-0 overflow-y-auto border-l border-gray-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                    {current ? (
                        <TilePanel
                            key={current.key}
                            tile={current}
                            grid={grid}
                            columns={home.columns}
                            props={props}
                            preview={preview(current)}
                            onChange={(p) => patchTile(current.key, p)}
                            onOpen={() => {
                                setPath([...path, current.key]);
                                setSelected(null);
                            }}
                            onCopy={() => copy(current)}
                            onDuplicate={() =>
                                insert(cloneTile(current), current.key)
                            }
                            onRemove={() => void askRemove(current)}
                        />
                    ) : pageTile ? (
                        <TilePanel
                            key={pageTile.key}
                            tile={pageTile}
                            grid={grid}
                            columns={home.columns}
                            props={props}
                            preview={preview(pageTile)}
                            isPage
                            onChange={(p) => patchTile(pageTile.key, p)}
                        />
                    ) : (
                        <HomePanel
                            home={home}
                            audience={audience}
                            onAudience={(a) =>
                                setAudience((x) => ({ ...x, ...a }))
                            }
                            meta={meta}
                            layout={layout}
                            props={props}
                            onChange={(h) =>
                                setDraft((d) => ({
                                    ...d,
                                    home: { ...d.home, ...h },
                                }))
                            }
                            onMeta={(m) => setMeta((x) => ({ ...x, ...m }))}
                        />
                    )}
                </aside>
            </div>
            <AddTileDialog
                open={adding}
                onOpenChange={setAdding}
                types={types.filter(
                    (t) =>
                        (t.value !== 'page' || path.length < 2) &&
                        // Widgets alleen op de startpagina van een raster
                        (!t.widget || (grid && path.length === 0)),
                )}
                onAdd={(type) => {
                    const def = typeDef(type);
                    insert(
                        {
                            key: newKey(),
                            id: null,
                            type,
                            title:
                                [
                                    'link',
                                    'page',
                                    'text',
                                    'heading',
                                    'announcement',
                                    'contact',
                                ].includes(type) || def?.widget
                                    ? (def?.title ?? '')
                                    : '',
                            subtitle: '',
                            icon: '',
                            target_id: '',
                            url: '',
                            new_tab: false,
                            body: '',
                            active: true,
                            wide: false,
                            uid: '',
                            size:
                                grid &&
                                ['w_requests', 'w_popular', 'w_news'].includes(
                                    type,
                                )
                                    ? '2x1'
                                    : grid && type === 'announcement'
                                      ? 'full'
                                      : '',
                            options: {},
                            organisations: [],
                            children: [],
                        },
                        selected,
                    );
                    setAdding(false);
                }}
            />
        </>
    );
}

function AddTileDialog({
    open,
    onOpenChange,
    types,
    onAdd,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    types: TypeDef[];
    onAdd: (type: string) => void;
}) {
    const groups = [...new Set(types.map((t) => t.group))];
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('Add tile')}</DialogTitle>
                </DialogHeader>
                <div className="space-y-4 text-[13px]">
                    {groups.map((g) => (
                        <div key={g}>
                            <h3 className="mb-1.5 text-[12px] font-semibold text-gray-500 uppercase">
                                {g}
                            </h3>
                            <div className="grid grid-cols-2 gap-2">
                                {types
                                    .filter((t) => t.group === g)
                                    .map((t) => (
                                        <button
                                            key={t.value}
                                            type="button"
                                            onClick={() => onAdd(t.value)}
                                            className="flex items-center gap-2 rounded border border-gray-200 px-3 py-2 text-left hover:border-primary hover:bg-brand-soft dark:border-slate-700"
                                        >
                                            <PortalIcon
                                                name={t.icon}
                                                className="size-4 text-primary"
                                            />
                                            {t.label}
                                        </button>
                                    ))}
                            </div>
                        </div>
                    ))}
                </div>
            </DialogContent>
        </Dialog>
    );
}

/** Eigenschappen van de startpagina en de indeling (alles direct in het voorbeeld, opslaan met de knop bovenaan). */
function HomePanel({
    home,
    audience,
    onAudience,
    meta,
    layout,
    props,
    onChange,
    onMeta,
}: {
    home: Home;
    audience: Audience;
    onAudience: (a: Partial<Audience>) => void;
    meta: { name: string; description: string };
    layout: Props['layout'];
    props: Props;
    onChange: (h: Partial<Home>) => void;
    onMeta: (m: Partial<{ name: string; description: string }>) => void;
}) {
    const { can, defaults } = props;
    return (
        <div className="space-y-3">
            <h2 className="text-sm font-semibold">{t('Portal layout')}</h2>
            <fieldset disabled={!can.write} className="space-y-3">
                <div>
                    <span className={label}>{t('Name')}</span>
                    <input
                        className={input}
                        value={meta.name}
                        onChange={(e) => onMeta({ name: e.target.value })}
                    />
                </div>
                {!layout.is_live && (
                    <div className="space-y-2 rounded border border-gray-200 p-2.5 dark:border-slate-700">
                        <label className="flex items-center gap-2 font-medium">
                            <Checkbox
                                checked={audience.audience_live}
                                onCheckedChange={(v) =>
                                    onAudience({ audience_live: v === true })
                                }
                            />
                            {t('Live for specific organisations or groups')}
                        </label>
                        <p className="text-[12px] text-gray-500">
                            {t(
                                'These people see this design instead of the default design. Everyone else sees the default design.',
                            )}
                        </p>
                        <div>
                            <span className={label}>{t('Organisations')}</span>
                            <RelationsMulti
                                resource="organisaties"
                                value={audience.organisations}
                                disabled={!can.write}
                                onChange={(v) =>
                                    onAudience({ organisations: v })
                                }
                            />
                        </div>
                        <div>
                            <span className={label}>{t('Person groups')}</span>
                            <RelationsMulti
                                resource="persoonsgroepen"
                                value={audience.person_groups}
                                disabled={!can.write}
                                onChange={(v) =>
                                    onAudience({ person_groups: v })
                                }
                            />
                        </div>
                        <div>
                            <span className={label}>
                                {t(
                                    'Order (if someone matches several designs, the lowest number counts)',
                                )}
                            </span>
                            <input
                                type="number"
                                min={0}
                                max={999}
                                className={cn(input, 'w-24')}
                                value={audience.priority}
                                onChange={(e) =>
                                    onAudience({
                                        priority: Number(e.target.value),
                                    })
                                }
                            />
                        </div>
                    </div>
                )}
                {!layout.is_live && (
                    <div>
                        <span className={label}>{t('Note (layout)')}</span>
                        <input
                            className={input}
                            value={meta.description}
                            onChange={(e) =>
                                onMeta({ description: e.target.value })
                            }
                        />
                    </div>
                )}
            </fieldset>

            <h2 className="border-t border-gray-200 pt-3 text-sm font-semibold dark:border-slate-700">
                {t('Home')}
            </h2>
            <p className="text-gray-600 dark:text-slate-400">
                {t(
                    'Click a tile to edit it, drag to change the order. Everything is visible immediately; requesters only see it after saving.',
                )}
            </p>
            <fieldset disabled={!can.write} className="space-y-3">
                <div>
                    <span className={label}>{t('Welcome text')}</span>
                    <input
                        className={input}
                        value={home.welcome}
                        placeholder={t('How can we help you?')}
                        onChange={(e) => onChange({ welcome: e.target.value })}
                    />
                </div>
                <div>
                    <span className={label}>
                        {t('Text below the welcome text')}
                    </span>
                    <input
                        className={input}
                        value={home.subtitle}
                        onChange={(e) => onChange({ subtitle: e.target.value })}
                    />
                </div>
                <div>
                    <span className={label}>{t('Text in the search bar')}</span>
                    <input
                        className={input}
                        value={home.search_placeholder}
                        placeholder={defaults.search}
                        onChange={(e) =>
                            onChange({ search_placeholder: e.target.value })
                        }
                    />
                </div>
                <div>
                    <span className={label}>{t('Header')}</span>
                    <ValueOptionComplete
                        value={home.hero}
                        options={[
                            { value: 'brand', label: t('Brand colour') },
                            { value: 'light', label: t('Light') },
                            { value: 'photo', label: t('Photo') },
                            { value: 'none', label: t('No header') },
                        ]}
                        onChange={(v) => onChange({ hero: v as Home['hero'] })}
                    />
                    {home.hero === 'photo' && (
                        <div className="mt-1.5 flex flex-wrap items-center gap-2">
                            {(home.hero_image || props.photo) && (
                                <img
                                    src={home.hero_image || props.photo || ''}
                                    alt=""
                                    className="h-10 w-16 rounded object-cover ring-1 ring-gray-200"
                                />
                            )}
                            <label className="cursor-pointer rounded border border-gray-300 px-2 py-1 text-[12px] hover:bg-gray-50 dark:border-slate-600 dark:hover:bg-slate-800">
                                {home.hero_image
                                    ? t('Other photo')
                                    : t('Upload your own photo')}
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    className="hidden"
                                    onChange={async (e) => {
                                        const f = e.target.files?.[0];
                                        e.target.value = '';
                                        if (!f) return;
                                        const [r] = await uploadImages([f]);
                                        if (r) onChange({ hero_image: r.url });
                                    }}
                                />
                            </label>
                            {home.hero_image && (
                                <button
                                    type="button"
                                    className="text-[12px] text-gray-500 hover:underline"
                                    onClick={() => onChange({ hero_image: '' })}
                                >
                                    {t('Use the login screen photo')}
                                </button>
                            )}
                            {!home.hero_image && !props.photo && (
                                <span className="text-[12px] text-gray-500">
                                    {t('Without a photo, the brand colour is used.')}
                                </span>
                            )}
                        </div>
                    )}
                    {home.hero !== 'none' && (
                        <label className="mt-2 flex items-center gap-2">
                            <Checkbox
                                checked={home.show_greeting}
                                onCheckedChange={(v) =>
                                    onChange({ show_greeting: v === true })
                                }
                            />
                            {t('Show greeting (Hello [first name])')}
                        </label>
                    )}
                    {home.hero !== 'none' && (
                        <div className="mt-2 grid grid-cols-2 gap-2">
                            <div>
                                <span className={label}>{t('Alignment')}</span>
                                <ValueOptionComplete
                                    value={home.hero_align}
                                    options={[
                                        {
                                            value: 'center',
                                            label: t('Centred'),
                                        },
                                        { value: 'left', label: t('Left') },
                                    ]}
                                    onChange={(v) =>
                                        onChange({
                                            hero_align:
                                                v === 'left'
                                                    ? 'left'
                                                    : 'center',
                                        })
                                    }
                                />
                            </div>
                            <div>
                                <span className={label}>{t('Height')}</span>
                                <ValueOptionComplete
                                    value={home.hero_size}
                                    options={[
                                        {
                                            value: 'compact',
                                            label: t('Compact'),
                                        },
                                        { value: 'normal', label: t('Normal') },
                                        { value: 'large', label: t('Large') },
                                    ]}
                                    onChange={(v) =>
                                        onChange({
                                            hero_size: (v ??
                                                'normal') as Home['hero_size'],
                                        })
                                    }
                                />
                            </div>
                        </div>
                    )}
                </div>
                <div>
                    <span className={label}>{t('Tile layout')}</span>
                    <ValueOptionComplete
                        value={home.mode}
                        options={[
                            {
                                value: 'classic',
                                label: t('Classic (tiles in a fixed grid)'),
                            },
                            {
                                value: 'grid',
                                label: t('Grid (size per tile, widgets)'),
                            },
                        ]}
                        onChange={(v) =>
                            onChange({
                                mode: v === 'grid' ? 'grid' : 'classic',
                                columns:
                                    v === 'grid'
                                        ? home.columns
                                        : home.columns === 4
                                          ? 4
                                          : 3,
                            })
                        }
                    />
                </div>
                <div className="grid grid-cols-2 gap-2">
                    <div className={cn(home.mode === 'grid' && 'hidden')}>
                        <span className={label}>{t('Tile size')}</span>
                        <ValueOptionComplete
                            value={home.tile_size}
                            options={[
                                { value: 'large', label: t('Large') },
                                { value: 'small', label: t('Small') },
                            ]}
                            onChange={(v) =>
                                onChange({
                                    tile_size: v as Home['tile_size'],
                                })
                            }
                        />
                    </div>
                    <div>
                        <span className={label}>{t('Columns')}</span>
                        <ValueOptionComplete
                            value={String(home.columns)}
                            options={(home.mode === 'grid'
                                ? [2, 3, 4, 6]
                                : [3, 4]
                            ).map((n) => ({
                                value: String(n),
                                label: t(':count columns', { count: n }),
                            }))}
                            onChange={(v) =>
                                onChange({
                                    columns: Number(v) as PortalColumns,
                                })
                            }
                        />
                    </div>
                </div>
                <div>
                    <span className={label}>
                        {t('Browser tab title')}
                    </span>
                    <input
                        className={input}
                        value={home.tab_title}
                        placeholder={t('Self-service portal')}
                        onChange={(e) =>
                            onChange({ tab_title: e.target.value })
                        }
                    />
                </div>
                <div className="space-y-1.5">
                    <span className={label}>{t('Blocks')}</span>
                    {(
                        [
                            [
                                'show_major',
                                t(
                                    'Show disruptions (bar at the top and the Disruptions page)',
                                ),
                            ],
                            [
                                'show_requests',
                                t('Show my ongoing requests'),
                            ],
                            [
                                'show_knowledge',
                                t('Show knowledge articles and news'),
                            ],
                        ] as const
                    )
                        // Raster: aanvragen en nieuws zijn widgets
                        .filter(
                            ([k]) =>
                                home.mode !== 'grid' ||
                                k === 'show_major' ||
                                k === 'show_knowledge',
                        )
                        .map(([k, l]) => (
                            <label key={k} className="flex items-center gap-2">
                                <Checkbox
                                    checked={home[k]}
                                    onCheckedChange={(v) =>
                                        onChange({ [k]: v === true })
                                    }
                                />
                                {l}
                            </label>
                        ))}
                </div>
                <p className="text-[12px] text-gray-500">
                    {
                        t(
                            'You set the logo, colour and login screen photo in :link.',
                        ).split(':link')[0]
                    }
                    <button
                        type="button"
                        className="text-primary hover:underline"
                        onClick={() =>
                            window.dispatchEvent(
                                new CustomEvent('tf:open', {
                                    detail: '/instellingen/huisstijl',
                                }),
                            )
                        }
                    >
                        Look &amp; Feel
                    </button>
                    {
                        t(
                            'You set the logo, colour and login screen photo in :link.',
                        ).split(':link')[1]
                    }
                </p>
            </fieldset>
        </div>
    );
}

/** Eigenschappen van één tegel (of van de geopende subpagina); elke wijziging staat direct in het voorbeeld. */
function TilePanel({
    tile,
    grid,
    columns,
    props,
    preview,
    isPage,
    onChange,
    onOpen,
    onCopy,
    onDuplicate,
    onRemove,
}: {
    tile: DTile;
    grid: boolean;
    columns: number;
    props: Props;
    preview: PortalTileData;
    isPage?: boolean;
    onChange: (p: Partial<DTile>) => void;
    onOpen?: () => void;
    onCopy?: () => void;
    onDuplicate?: () => void;
    onRemove?: () => void;
}) {
    const { icons, targets, can, types } = props;
    const [specific, setSpecific] = useState(tile.organisations.length > 0);
    const [copied, setCopied] = useState(false);
    const def = types.find((x) => x.value === tile.type);
    const pool = useMemo(
        () =>
            tile.type === 'service'
                ? targets.services
                : tile.type === 'form'
                  ? targets.forms
                  : tile.type === 'knowledge_item'
                    ? targets.knowledge
                    : null,
        [tile.type, targets],
    );
    const builtin = BUILTIN.includes(tile.type);
    const titleRequired = ['link', 'page', 'heading'].includes(tile.type);
    const rich = ['text', 'announcement', 'contact'].includes(tile.type);
    const widget = !!def?.widget;
    const opt = (o: Partial<DTile['options']>) =>
        onChange({ options: { ...tile.options, ...o } });
    // Raster: breedte (1 tot het aantal kolommen) × hoogte (1–4)
    const dims = parseSize(tile.size || undefined, columns);
    const setDims = (w: number, h: number) => {
        const cw = Math.max(1, Math.min(columns, Math.round(w) || 1));
        const ch = Math.max(1, Math.min(4, Math.round(h) || 1));
        onChange({ size: cw === 1 && ch === 1 ? '' : `${cw}x${ch}` });
    };
    const upload = uploadImages;

    return (
        <div className="space-y-3">
            <div className="flex items-center gap-2">
                <h2 className="text-sm font-semibold">
                    {isPage ? t('Subpage') : def?.label}
                </h2>
                {tile.type === 'page' && !isPage && onOpen && (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="ml-auto"
                        onClick={onOpen}
                    >
                        <FolderOpen /> {t('Open')}
                    </Button>
                )}
            </div>
            <fieldset disabled={!can.write} className="space-y-3">
                {pool && (
                    <div className={cn(!tile.target_id && 'tf-invalid')}>
                        <span className={label}>
                            {tile.type === 'service'
                                ? t('Service')
                                : tile.type === 'form'
                                  ? t('Form')
                                  : t('Knowledge article')}
                        </span>
                        <ValueOptionComplete
                            value={tile.target_id}
                            options={pool}
                            invalid={!tile.target_id}
                            onChange={(v) => onChange({ target_id: v })}
                        />
                    </div>
                )}
                {tile.type === 'link' && (
                    <div>
                        <span className={label}>{t('Address')}</span>
                        <input
                            className={cn(input, !tile.url && 'border-red-400')}
                            value={tile.url}
                            placeholder={t('https://… or mailto:…')}
                            onChange={(e) => onChange({ url: e.target.value })}
                        />
                        <label className="mt-1.5 flex items-center gap-2">
                            <Checkbox
                                checked={tile.new_tab}
                                onCheckedChange={(v) =>
                                    onChange({ new_tab: v === true })
                                }
                            />
                            {t('Open in a new tab')}
                        </label>
                    </div>
                )}
                <div>
                    <span className={label}>
                        {t('Title')}
                        {titleRequired ? ' *' : ''}
                    </span>
                    <input
                        className={cn(
                            input,
                            titleRequired && !tile.title && 'border-red-400',
                        )}
                        value={tile.title}
                        placeholder={preview.title}
                        onChange={(e) => onChange({ title: e.target.value })}
                    />
                </div>
                {(!rich && !widget) || tile.type === 'w_search' ? (
                    <div>
                        <span className={label}>
                            {tile.type === 'w_search'
                                ? t('Text in the search field')
                                : isPage || tile.type === 'heading'
                                  ? t('Text below the title')
                                  : t('Description')}
                        </span>
                        <input
                            className={input}
                            value={tile.subtitle}
                            placeholder={
                                isPage || tile.type === 'heading'
                                    ? ''
                                    : (preview.text ?? '')
                            }
                            onChange={(e) =>
                                onChange({ subtitle: e.target.value })
                            }
                        />
                    </div>
                ) : null}
                {rich && (
                    <div>
                        <span className={label}>{t('Text')}</span>
                        <RichEditor
                            portal
                            value={
                                /<[a-z][\s\S]*>/i.test(tile.body)
                                    ? tile.body
                                    : tile.body
                                          .split('\n')
                                          .map(
                                              (l) =>
                                                  `<p>${l.replace(/&/g, '&amp;').replace(/</g, '&lt;')}</p>`,
                                          )
                                          .join('')
                            }
                            onChange={(html) => onChange({ body: html })}
                            onAttach={upload}
                            minHeight={140}
                            disabled={!can.write}
                        />
                    </div>
                )}
                {tile.type === 'html' && (
                    <div className="space-y-2">
                        <div>
                            <span className={label}>HTML</span>
                            <textarea
                                rows={10}
                                spellCheck={false}
                                className="w-full rounded border border-gray-300 bg-white p-2 font-mono text-[12px] dark:border-slate-600 dark:bg-slate-900"
                                value={tile.body}
                                placeholder={
                                    '<div style="font-family:sans-serif">…</div>'
                                }
                                onChange={(e) =>
                                    onChange({ body: e.target.value })
                                }
                            />
                            <p className="text-[12px] text-gray-500">
                                {t(
                                    "Runs isolated in its own frame: scripts work, but have no access to the portal, the login or the requester's data.",
                                )}
                            </p>
                        </div>
                        <div>
                            <span className={label}>{t('Height (pixels)')}</span>
                            <input
                                type="number"
                                min={80}
                                max={1200}
                                className={cn(input, 'w-28')}
                                value={tile.options.height ?? 240}
                                onChange={(e) =>
                                    opt({ height: Number(e.target.value) })
                                }
                            />
                        </div>
                    </div>
                )}
                {tile.type === 'announcement' && (
                    <div className="grid grid-cols-2 gap-2">
                        <div className="col-span-2">
                            <span className={label}>{t('Colour')}</span>
                            <ValueOptionComplete
                                value={tile.options.style ?? 'info'}
                                options={[
                                    {
                                        value: 'info',
                                        label: t('Brand (information)'),
                                    },
                                    {
                                        value: 'warning',
                                        label: t('Orange (attention)'),
                                    },
                                    {
                                        value: 'success',
                                        label: t('Green (good news)'),
                                    },
                                ]}
                                onChange={(v) =>
                                    opt({
                                        style: (v ??
                                            'info') as DTile['options']['style'],
                                    })
                                }
                            />
                        </div>
                        <div>
                            <span className={label}>{t('Show from (date)')}</span>
                            <input
                                type="date"
                                className={input}
                                value={tile.options.from ?? ''}
                                onChange={(e) => opt({ from: e.target.value })}
                            />
                        </div>
                        <div>
                            <span className={label}>{t('Show until (inclusive)')}</span>
                            <input
                                type="date"
                                className={input}
                                value={tile.options.until ?? ''}
                                onChange={(e) => opt({ until: e.target.value })}
                            />
                        </div>
                    </div>
                )}
                {['w_requests', 'w_popular', 'w_news'].includes(tile.type) && (
                    <div>
                        <span className={label}>{t('Number of rows')}</span>
                        <input
                            type="number"
                            min={1}
                            max={10}
                            className={cn(input, 'w-24')}
                            value={tile.options.limit ?? 5}
                            onChange={(e) =>
                                opt({ limit: Number(e.target.value) })
                            }
                        />
                    </div>
                )}
                {grid && !isPage && tile.type !== 'heading' && (
                    <div>
                        <span className={label}>
                            {t(
                                'Size in the grid (can also be dragged at the bottom-right corner)',
                            )}
                        </span>
                        <div className="flex flex-wrap items-center gap-2">
                            <label className="flex items-center gap-1">
                                {t('Wide (columns)')}
                                <input
                                    type="number"
                                    min={1}
                                    max={columns}
                                    disabled={dims.full}
                                    className={cn(input, 'w-16')}
                                    value={dims.w}
                                    onChange={(e) =>
                                        setDims(Number(e.target.value), dims.h)
                                    }
                                />
                            </label>
                            <label className="flex items-center gap-1">
                                {t('High (rows)')}
                                <input
                                    type="number"
                                    min={1}
                                    max={4}
                                    disabled={dims.full}
                                    className={cn(input, 'w-16')}
                                    value={dims.h}
                                    onChange={(e) =>
                                        setDims(dims.w, Number(e.target.value))
                                    }
                                />
                            </label>
                            <label className="flex items-center gap-1.5">
                                <Checkbox
                                    checked={dims.full}
                                    onCheckedChange={(v) =>
                                        onChange({
                                            size: v === true ? 'full' : '',
                                        })
                                    }
                                />
                                {t('Full width')}
                            </label>
                        </div>
                    </div>
                )}
                {!['text', 'heading', 'announcement', 'html'].includes(
                    tile.type,
                ) && (
                    <div>
                        <span className={label}>
                            {t('Icon')}{' '}
                            {(builtin || pool) && !tile.icon && t('(default)')}
                        </span>
                        <div className="grid grid-cols-9 gap-1">
                            {icons.map((i) => (
                                <button
                                    key={i}
                                    type="button"
                                    title={i}
                                    onClick={() =>
                                        onChange({
                                            icon: tile.icon === i ? '' : i,
                                        })
                                    }
                                    className={cn(
                                        'flex size-8 items-center justify-center rounded border',
                                        (tile.icon || preview.icon) === i
                                            ? 'border-primary bg-primary text-white'
                                            : 'border-gray-200 text-gray-600 hover:border-gray-400 dark:border-slate-700 dark:text-slate-300',
                                    )}
                                >
                                    <PortalIcon name={i} className="size-4" />
                                </button>
                            ))}
                        </div>
                    </div>
                )}
                {!grid && !isPage && tile.type !== 'heading' && (
                    <label className="flex items-center gap-2">
                        <Checkbox
                            checked={tile.wide}
                            onCheckedChange={(v) =>
                                onChange({ wide: v === true })
                            }
                        />
                        {t('Wide tile (two columns)')}
                    </label>
                )}
                <div>
                    <span className={label}>{t('Visible to')}</span>
                    <ValueOptionComplete
                        value={specific ? 'specific' : 'all'}
                        options={[
                            { value: 'all', label: t('Everyone') },
                            {
                                value: 'specific',
                                label: t('Only specific organisations'),
                            },
                        ]}
                        onChange={(v) => {
                            setSpecific(v === 'specific');
                            if (v !== 'specific')
                                onChange({ organisations: [] });
                        }}
                    />
                    {specific && (
                        <div className="mt-1.5">
                            <RelationsMulti
                                resource="organisaties"
                                value={tile.organisations}
                                disabled={!can.write}
                                onChange={(v) => onChange({ organisations: v })}
                            />
                        </div>
                    )}
                    {tile.type === 'service' && (
                        <p className="mt-1 text-[12px] text-gray-500">
                            {t('The visibility of the service itself also applies.')}
                        </p>
                    )}
                </div>
                <label className="flex items-center gap-2">
                    <Checkbox
                        checked={tile.active}
                        onCheckedChange={(v) =>
                            onChange({ active: v === true })
                        }
                    />
                    {t('Show in the portal')}
                </label>
            </fieldset>
            {!isPage && (
                <div className="flex flex-wrap gap-2 border-t border-gray-200 pt-3 dark:border-slate-700">
                    {onCopy && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            title={t(
                                'Copy (Ctrl+C), then paste on another page or in another layout',
                            )}
                            onClick={() => {
                                onCopy();
                                setCopied(true);
                                window.setTimeout(() => setCopied(false), 900);
                            }}
                        >
                            <Copy /> {copied ? t('Copied') : t('Copy')}
                        </Button>
                    )}
                    {onDuplicate && can.create && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={onDuplicate}
                        >
                            <CopyPlus /> {t('Duplicate')}
                        </Button>
                    )}
                    {onRemove && can.delete && (
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            className="ml-auto"
                            title={t('Delete')}
                            onClick={onRemove}
                        >
                            <Trash2 />
                        </Button>
                    )}
                </div>
            )}
        </div>
    );
}
