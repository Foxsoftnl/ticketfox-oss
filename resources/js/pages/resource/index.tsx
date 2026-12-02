import { useConfirm } from '@/components/confirm-dialog';
import { Head, router, usePage } from '@inertiajs/react';
import {
    Archive,
    ArrowDown,
    ArrowUp,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Plus,
    RotateCcw,
    Search,
    Settings2,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { OptionComplete } from '@/components/fields/inline-complete';
import { OperatorIcon } from '@/components/operator/icons';
import type { OperatorIconName } from '@/components/operator/icons';
import { useIsActiveTab, useTab } from '@/components/operator/tabs';
import { RefreshButton } from '@/components/refresh-button';
import { SortableTh } from '@/components/sortable-th';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { useShortcut } from '@/hooks/use-shortcut';
import { intlLocale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { BulkAction, Column, ResourceMeta } from './types';

type Row = {
    id: number;
    title: string;
    subtitle: string | null;
    cells: Record<string, string | null>;
    /** [kop, tekst, eventueel een link eronder (opent als tabblad)] */
    preview: [
        string,
        string,
        { text: string; url: string; external?: boolean }[]?,
    ][];
    flags?: {
        danger?: boolean;
        muted?: boolean;
        priorityColor?: string | null;
        icon?: OperatorIconName;
    };
};

type Props = {
    /** Samenvatting onder het overzicht (bv. totale kosten per soort) */
    summary?: string | null;
    meta: ResourceMeta;
    filters: {
        q: string;
        archief: 'actief' | 'gearchiveerd' | 'alle';
        sort: string;
        dir: 'asc' | 'desc';
        values?: Record<string, string>;
    };
    rows: Row[];
    pagination: {
        current: number;
        last: number;
        total: number;
        from: number | null;
        to: number | null;
    };
};

/**
 * Overzicht: titel + filterregel, knoppen rechts, rustige tabel, voorbeeld onderin in kolommen.
 */
export default function ResourceIndex({
    meta,
    filters,
    rows,
    pagination,
    summary,
}: Props) {
    const { ask, dialog } = useConfirm();
    const title = meta.title ?? meta.plural;
    useTab({
        title,
        subtitle: meta.search
            ? meta.search.q
                ? t('For: :query', { query: meta.search.q })
                : t('For: search fields')
            : t('Overview'),
        icon: meta.icon,
    });
    const active = useIsActiveTab();
    const [q, setQ] = useState(filters.q ?? '');
    const [selected, setSelected] = useState(0);
    const [checked, setChecked] = useState<Set<number>>(new Set());
    const [previewHeight, setPreviewHeight] = useState(
        () => Number(localStorage.getItem('tf:preview-h')) || 240,
    );
    const search = useRef<HTMLInputElement>(null);
    const tableRef = useRef<HTMLDivElement>(null);
    const base = meta.base ?? `/${meta.slug}`;
    const cardBase = `/${meta.slug}`;
    const createUrl = meta.createUrl ?? `${cardBase}/nieuw`;
    const isTickets = meta.slug === 'meldingen';

    // ---------- Kolommen: volgorde, zichtbaarheid en breedte (per behandelaar, per soort overzicht) ----------
    type ColPref = { key: string; visible?: boolean; width?: number | null };
    const mergePrefs = (prefs: ColPref[] | null | undefined): ColPref[] => {
        const known = new Map(meta.columns.map((c) => [c.key, c]));
        const out: ColPref[] = (prefs ?? []).filter((p) => known.has(p.key));
        for (const c of meta.columns)
            if (!out.some((p) => p.key === c.key))
                out.push({
                    key: c.key,
                    visible: !prefs?.length ? !c.hidden : false,
                    width: null,
                });
        return out;
    };
    const [colPrefs, setColPrefs] = useState<ColPref[]>(() =>
        mergePrefs(meta.columnPrefs),
    );
    const [columnsOpen, setColumnsOpen] = useState(false);
    const columns = colPrefs
        .filter((p) => p.visible !== false)
        .map((p) => ({
            ...(meta.columns.find((c) => c.key === p.key) as Column),
            width: p.width,
        }));
    const [previewPrefs, setPreviewPrefs] = useState<string[] | null>(
        meta.previewPrefs ?? null,
    );
    const saveLayout = (
        scope: 'personal' | 'default',
        cols: ColPref[] | null,
        preview: string[] | null,
    ) => {
        if (scope === 'personal') {
            setColPrefs(mergePrefs(cols ?? meta.columnDefaults));
            setPreviewPrefs(preview ?? meta.previewDefaults ?? null);
        }
        router.patch(
            '/settings/preferences',
            { view: meta.viewKey ?? meta.slug, columns: cols, preview, scope },
            { preserveScroll: true, preserveState: true },
        );
    };

    // ---------- Automatisch vernieuwen (per overzichtsoort onthouden) ----------
    const autoKey = `tf:auto-refresh:${meta.viewKey ?? meta.slug}`;
    const { url: pageUrl } = usePage();
    const currentUrl = useRef(pageUrl);
    currentUrl.current = pageUrl;
    const [autoRefresh, setAutoRefresh] = useState(
        () => localStorage.getItem(autoKey) !== '0',
    );
    useEffect(() => {
        if (!autoRefresh || !active) return;
        const t = setInterval(() => {
            if (document.visibilityState === 'visible')
                router.visit(currentUrl.current, {
                    only: ['rows', 'pagination'],
                    preserveScroll: true,
                    preserveState: true,
                    replace: true,
                });
        }, 30000);
        return () => clearInterval(t);
    }, [autoRefresh, active]);
    /**
     * Kolom verbreden/versmallen: je pakt de rechterrand, dus alleen de kolommen rechts schikken in.
     * Bij de start worden alle breedtes vastgezet; groei gaat ten koste van de kolommen rechts (tot hun minimum),
     * daarna groeit de tabel (horizontaal scrollen). Versmallen geeft de ruimte aan de kolom ernaast.
     */
    const startColResize = (key: string, e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        const th = (e.currentTarget as HTMLElement).parentElement!;
        const all = Array.from(th.parentElement!.children) as HTMLElement[];
        const keys = columns.map((c) => c.key);
        const offset = all.length - keys.length; // selectievak/lijn-kolom vooraan
        const start = keys.map(
            (_, i) => all[i + offset].getBoundingClientRect().width,
        );
        const idx = keys.indexOf(key);
        const MIN = 40;
        const startX = e.clientX;
        let latest = start;
        const apply = (widths: number[]) =>
            setColPrefs((prev) =>
                prev.map((p) =>
                    keys.includes(p.key)
                        ? {
                              ...p,
                              width: Math.round(widths[keys.indexOf(p.key)]),
                          }
                        : p,
                ),
            );
        const move = (ev: MouseEvent) => {
            const w = [...start];
            const delta = ev.clientX - startX;
            w[idx] = Math.max(MIN, Math.min(1200, start[idx] + delta));
            let change = w[idx] - start[idx];
            if (change > 0) {
                for (let j = idx + 1; j < w.length && change > 0; j++) {
                    const take = Math.min(change, w[j] - MIN);
                    if (take > 0) {
                        w[j] -= take;
                        change -= take;
                    }
                }
            } else if (change < 0 && idx + 1 < w.length) {
                w[idx + 1] -= change; // vrijgekomen ruimte naar de kolom ernaast
            }
            latest = w;
            apply(w);
        };
        const up = () => {
            window.removeEventListener('mousemove', move);
            window.removeEventListener('mouseup', up);
            document.body.style.cursor = '';
            setColPrefs((prev) => {
                const next = prev.map((p) =>
                    keys.includes(p.key)
                        ? {
                              ...p,
                              width: Math.round(latest[keys.indexOf(p.key)]),
                          }
                        : p,
                );
                router.patch(
                    '/settings/preferences',
                    { view: meta.viewKey ?? meta.slug, columns: next },
                    { preserveScroll: true, preserveState: true, only: [] },
                );
                return next;
            });
        };
        document.body.style.cursor = 'col-resize';
        window.addEventListener('mousemove', move);
        window.addEventListener('mouseup', up);
    };

    const reload = (params: Record<string, unknown>) =>
        router.get(
            base,
            {
                ...(filters.values ?? {}),
                q: q || undefined,
                archief:
                    filters.archief !== 'actief' ? filters.archief : undefined,
                sort: filters.sort || undefined,
                dir: filters.sort ? filters.dir : undefined,
                ...params,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useEffect(() => {
        if (q === (filters.q ?? '')) return;
        const t = setTimeout(
            () => reload({ q: q || undefined, page: undefined }),
            250,
        );
        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const selectedId = useRef<number | null>(null);
    useEffect(() => {
        const keep = rows.findIndex((r) => r.id === selectedId.current);
        setSelected(keep >= 0 ? keep : 0);
        setChecked(
            (prev) =>
                new Set(
                    [...prev].filter((id) => rows.some((r) => r.id === id)),
                ),
        );
    }, [rows]);
    useEffect(() => {
        selectedId.current = rows[selected]?.id ?? null;
    }, [selected, rows]);

    const open = (row?: Row) => row && router.visit(`${cardBase}/${row.id}`);
    const current = rows[selected];
    const previewList: [
        string,
        string,
        { text: string; url: string; external?: boolean }[]?,
    ][] = current
        ? previewPrefs
            ? previewPrefs
                  .map((l) => current.preview.find((p) => p[0] === l))
                  .filter((p): p is [string, string] => !!p)
            : current.preview
        : [];
    const previewLabels = rows[0]?.preview.map((p) => p[0]) ?? [];

    useShortcut('ctrl+n', () => meta.can.create && router.visit(createUrl), {
        enabled: active,
    });
    useShortcut('ctrl+f', () => search.current?.focus(), { enabled: active });

    const onKeyDown = (e: React.KeyboardEvent) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setSelected((s) => Math.min(s + 1, rows.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setSelected((s) => Math.max(s - 1, 0));
        } else if (e.key === 'Enter') {
            e.preventDefault();
            open(current);
        } else if (e.key === ' ' && current) {
            // Spatie = vinkje bij de huidige regel
            e.preventDefault();
            toggleRow(selected, !checked.has(current.id), e.shiftKey);
        }
    };

    // ---------- Selectie: vinkjes, Shift-klik selecteert een reeks ----------
    const lastToggled = useRef<number | null>(null);
    const shiftDown = useRef(false);
    const toggleRow = (index: number, on: boolean, shift: boolean) => {
        const next = new Set(checked);
        const from =
            shift && lastToggled.current !== null
                ? Math.min(lastToggled.current, index)
                : index;
        const to =
            shift && lastToggled.current !== null
                ? Math.max(lastToggled.current, index)
                : index;
        for (let i = from; i <= to; i++) {
            const id = rows[i]?.id;
            if (id === undefined) continue;
            if (on) next.add(id);
            else next.delete(id);
        }
        lastToggled.current = index;
        setChecked(next);
    };

    // ---------- Bulkacties ("Meer"-menu): op de aangevinkte regels, anders op de huidige regel ----------
    const bulk = meta.bulk?.actions.length ? meta.bulk : null;
    const targets = checked.size
        ? rows.filter((r) => checked.has(r.id)).map((r) => r.id)
        : current
          ? [current.id]
          : [];
    const [bulkPrompt, setBulkPrompt] = useState<BulkAction | null>(null);
    const [bulkBusy, setBulkBusy] = useState(false);
    const [bulkResult, setBulkResult] = useState<BulkResult | null>(null);
    const [bulkNote, setBulkNote] = useState<string | null>(null);
    useEffect(() => {
        if (!bulkNote) return;
        const t = setTimeout(() => setBulkNote(null), 5000);
        return () => clearTimeout(t);
    }, [bulkNote]);
    const runBulk = async (
        action: BulkAction,
        extra: { text?: string; internal?: boolean } = {},
    ) => {
        if (!bulk || !targets.length) return;
        if (action.print) {
            window.open(
                `${bulk.printUrl}?ids=${targets.join(',')}`,
                '_blank',
                'noopener',
            );
            return;
        }
        if (
            action.confirm &&
            !(await ask({
                title: `${action.label}?`,
                message: action.confirm,
                confirmLabel: action.label,
                destructive: /archiv|verwijder/i.test(action.key),
            }))
        )
            return;
        setBulkBusy(true);
        const token = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );
        const res = await fetch(bulk.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': token,
            },
            body: JSON.stringify({
                action: action.key,
                ids: targets,
                ...extra,
            }),
        }).catch(() => null);
        setBulkBusy(false);
        setBulkPrompt(null);
        const data: Omit<BulkResult, 'label'> | null = res?.ok
            ? await res.json().catch(() => null)
            : null;
        if (!data) {
            setBulkResult({
                label: action.label,
                done: 0,
                skipped: targets.length,
                results: [],
                error:
                    (res && (await res.json().catch(() => null))?.message) ||
                    t('The action failed.'),
            });
            return;
        }
        // Gelukte regels uitvinken, overgeslagen blijven aangevinkt
        const ok = new Set(data.results.filter((r) => r.ok).map((r) => r.id));
        setChecked((prev) => new Set([...prev].filter((id) => !ok.has(id))));
        if (data.skipped) setBulkResult({ ...data, label: action.label });
        else
            setBulkNote(
                t(':action: :count :noun succeeded.', {
                    action: action.label,
                    count: data.done,
                    noun:
                        data.done === 1
                            ? meta.singular.toLowerCase()
                            : meta.plural.toLowerCase(),
                }),
            );
        router.reload({ only: ['rows', 'pagination'] });
    };

    // Filterregel: "FILTER: niet gereed · mijn bakken"
    const filterText = [
        ...(meta.filterDefs ?? []).map((f) => {
            const v = filters.values?.[f.key] ?? f.default;
            return v === f.default && f.key === 'bak' ? null : f.options[v];
        }),
        filters.archief === 'gearchiveerd'
            ? t('Only archived cards')
            : filters.archief === 'alle'
              ? t('Active and archived cards')
              : null,
        filters.q ? t('Search term ":term"', { term: filters.q }) : null,
    ]
        .filter(Boolean)
        .join(', ')
        .toLowerCase();

    const startResize = (e: React.MouseEvent) => {
        e.preventDefault();
        const startY = e.clientY;
        const startH = previewHeight;
        const move = (ev: MouseEvent) =>
            setPreviewHeight(
                Math.min(600, Math.max(80, startH - (ev.clientY - startY))),
            );
        const up = () => {
            window.removeEventListener('mousemove', move);
            window.removeEventListener('mouseup', up);
            localStorage.setItem(
                'tf:preview-h',
                String(previewHeightRef.current),
            );
        };
        window.addEventListener('mousemove', move);
        window.addEventListener('mouseup', up);
    };
    const previewHeightRef = useRef(previewHeight);
    previewHeightRef.current = previewHeight;

    const th =
        'border-b border-gray-300 bg-gray-100 px-2 py-1.5 text-left text-[13px] font-semibold whitespace-nowrap text-gray-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';

    return (
        <>
            {dialog}
            <Head title={title} />
            <div className="flex h-full flex-col px-6 pt-4 pb-3">
                {/* Kop */}
                <div className="mb-3 flex flex-wrap items-start gap-3">
                    <div className="min-w-0">
                        <h1 className="text-2xl text-gray-900 dark:text-slate-100">
                            {title}
                        </h1>
                        <FilterPopover
                            meta={meta}
                            filters={filters}
                            onChange={reload}
                            trigger={
                                <button
                                    type="button"
                                    className="text-[13px] text-primary hover:underline"
                                >
                                    {filterText
                                        ? t('FILTER: :filter', {
                                              filter: filterText,
                                          })
                                        : t('FILTER: none')}
                                </button>
                            }
                        />
                    </div>

                    <div className="ml-auto flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-gray-400" />
                            <input
                                ref={search}
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                onKeyDown={(e) => {
                                    if (
                                        e.key === 'ArrowDown' ||
                                        e.key === 'Enter'
                                    ) {
                                        e.preventDefault();
                                        tableRef.current?.focus();
                                        if (e.key === 'Enter') open(current);
                                    }
                                }}
                                placeholder={
                                    meta.search
                                        ? t('Search tickets…')
                                        : t('Search… (Ctrl+F)')
                                }
                                className={cn(
                                    'h-9 rounded-md border border-gray-300 bg-white pr-3 pl-8 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 dark:border-slate-700 dark:bg-slate-900',
                                    meta.search ? 'w-80' : 'w-56',
                                )}
                            />
                        </div>
                        {meta.search && (
                            // Naast het zoekveld door naar Uitgebreid zoeken (met de huidige zoektekst)
                            <button
                                type="button"
                                className="text-[13px] font-medium text-primary hover:underline"
                                onClick={() =>
                                    window.dispatchEvent(
                                        new CustomEvent('tf:open', {
                                            detail: `/meldingen/zoeken?q=${encodeURIComponent(q)}`,
                                        }),
                                    )
                                }
                            >
                                {t('Advanced search')}
                            </button>
                        )}
                        {meta.can.create &&
                            (isTickets ? (
                                <>
                                    <Button
                                        onClick={() =>
                                            router.visit(
                                                '/meldingen/nieuw?lijn=1',
                                            )
                                        }
                                        title="Ctrl+N"
                                    >
                                        {t('New first-line ticket')}
                                    </Button>
                                    <Button
                                        onClick={() =>
                                            router.visit(
                                                '/meldingen/nieuw?lijn=2',
                                            )
                                        }
                                    >
                                        {t('New second-line ticket')}
                                    </Button>
                                </>
                            ) : (
                                <Button
                                    onClick={() => router.visit(createUrl)}
                                    title="Ctrl+N"
                                >
                                    <Plus />{' '}
                                    {meta.newLabel ??
                                        t('New :name', {
                                            name: meta.singular.toLowerCase(),
                                        })}
                                </Button>
                            ))}
                        {bulk && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="outline"
                                        disabled={bulkBusy}
                                    >
                                        {t('More')} <ChevronDown />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="w-56"
                                >
                                    <DropdownMenuLabel className="text-[12px] font-normal text-gray-500">
                                        {checked.size
                                            ? t(':count selected', {
                                                  count: checked.size,
                                              })
                                            : current
                                              ? t('Current row')
                                              : t('Nothing selected')}
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    {bulk.actions.map((a) => (
                                        <DropdownMenuItem
                                            key={a.key}
                                            disabled={!targets.length}
                                            onSelect={() =>
                                                a.prompt
                                                    ? setBulkPrompt(a)
                                                    : void runBulk(a)
                                            }
                                        >
                                            {a.label}
                                            {a.prompt ? '…' : ''}
                                        </DropdownMenuItem>
                                    ))}
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                        <div className="tf-button-group">
                            <RefreshButton />
                            <Button
                                variant="outline"
                                onClick={() => {
                                    localStorage.setItem(
                                        autoKey,
                                        autoRefresh ? '0' : '1',
                                    );
                                    setAutoRefresh(!autoRefresh);
                                }}
                                title={
                                    autoRefresh
                                        ? t(
                                              'The overview refreshes itself. Click to pause.',
                                          )
                                        : t(
                                              'Paused: the overview stays as it is until you refresh it yourself.',
                                          )
                                }
                                className={cn(
                                    autoRefresh &&
                                        'bg-brand-soft text-primary hover:bg-brand-soft',
                                )}
                            >
                                {t('Auto refresh')}
                            </Button>
                            <Button
                                variant="outline"
                                size="icon"
                                title={t('Configure overview')}
                                onClick={() => setColumnsOpen(true)}
                            >
                                <Settings2 />
                            </Button>
                        </div>
                    </div>
                </div>

                {/* Tabel */}
                <div
                    ref={tableRef}
                    tabIndex={0}
                    onKeyDown={onKeyDown}
                    className="min-h-0 flex-1 overflow-auto border border-gray-300 bg-white outline-none focus-visible:ring-2 focus-visible:ring-ring/40 dark:border-slate-700 dark:bg-slate-900"
                >
                    <table className="tf-grid w-full table-fixed border-collapse text-[13px]">
                        <thead className="sticky top-0 z-10">
                            <tr>
                                <th className={cn(th, 'w-8')}>
                                    <Checkbox
                                        checked={
                                            rows.length > 0 &&
                                            checked.size === rows.length
                                        }
                                        onCheckedChange={(v) =>
                                            setChecked(
                                                v === true
                                                    ? new Set(
                                                          rows.map((r) => r.id),
                                                      )
                                                    : new Set(),
                                            )
                                        }
                                        aria-label={t('Select all')}
                                    />
                                </th>
                                {isTickets && (
                                    <th className={cn(th, 'w-12')}>
                                        {t('Line')}
                                    </th>
                                )}
                                {columns.map((c) => (
                                    <SortableTh
                                        key={c.key}
                                        label={c.label}
                                        sortKey={c.key}
                                        disabled={c.sortable === false}
                                        sort={
                                            filters.sort
                                                ? {
                                                      key: filters.sort,
                                                      dir: filters.dir,
                                                  }
                                                : null
                                        }
                                        onSort={(s) =>
                                            reload({
                                                sort: s?.key,
                                                dir: s?.dir,
                                                page: undefined,
                                            })
                                        }
                                        className={cn(
                                            th,
                                            'relative overflow-hidden',
                                        )}
                                        style={
                                            c.width
                                                ? { width: c.width }
                                                : undefined
                                        }
                                        resizeHandle={
                                            <span
                                                onMouseDown={(e) =>
                                                    startColResize(c.key, e)
                                                }
                                                onClick={(e) =>
                                                    e.stopPropagation()
                                                }
                                                className="absolute top-0 right-0 h-full w-1.5 cursor-col-resize hover:bg-primary/40"
                                                title={t(
                                                    'Drag to adjust the column width',
                                                )}
                                            />
                                        }
                                    />
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={columns.length + 2}
                                        className="px-4 py-10 text-center text-gray-500"
                                    >
                                        {t('No :items found.', {
                                            items: meta.plural.toLowerCase(),
                                        })}
                                    </td>
                                </tr>
                            )}
                            {rows.map((row, i) => (
                                <tr
                                    key={row.id}
                                    onClick={() => setSelected(i)}
                                    onDoubleClick={() => open(row)}
                                    className={cn(
                                        'cursor-default border-b border-gray-100 dark:border-slate-800',
                                        i === selected
                                            ? 'bg-brand-soft'
                                            : 'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                        row.flags?.danger &&
                                            'text-red-700 dark:text-red-400',
                                        row.flags?.muted &&
                                            'text-gray-400 dark:text-slate-500',
                                    )}
                                >
                                    <td
                                        className="px-2 py-[3px]"
                                        onClick={(e) => e.stopPropagation()}
                                        onMouseDown={(e) => {
                                            shiftDown.current = e.shiftKey;
                                            if (e.shiftKey) e.preventDefault(); // geen tekstselectie
                                        }}
                                    >
                                        <Checkbox
                                            checked={checked.has(row.id)}
                                            onCheckedChange={(v) => {
                                                toggleRow(
                                                    i,
                                                    v === true,
                                                    shiftDown.current,
                                                );
                                                shiftDown.current = false;
                                            }}
                                            aria-label={t(
                                                'Select (Shift-click: range)',
                                            )}
                                        />
                                    </td>
                                    {isTickets && (
                                        <td className="px-2 py-[3px]">
                                            <OperatorIcon
                                                name={
                                                    row.flags?.icon ?? 'ticket1'
                                                }
                                                className="size-[18px] text-primary"
                                            />
                                        </td>
                                    )}
                                    {columns.map((c, ci) => (
                                        <td
                                            key={c.key}
                                            className={cn(
                                                'truncate px-2 py-[3px]',
                                                ci === 0 && 'font-medium',
                                            )}
                                        >
                                            {c.key === 'priority' &&
                                                row.flags?.priorityColor && (
                                                    <span
                                                        className="mr-1.5 inline-block size-2.5 rounded-full align-middle"
                                                        style={{
                                                            backgroundColor:
                                                                row.flags
                                                                    .priorityColor,
                                                        }}
                                                    />
                                                )}
                                            {ci === 0 ? (
                                                <a
                                                    href={`${cardBase}/${row.id}`}
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        open(row);
                                                    }}
                                                    className="text-primary hover:underline"
                                                >
                                                    {row.cells[c.key] || '—'}
                                                </a>
                                            ) : (
                                                (row.cells[c.key] ?? '')
                                            )}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {/* Sleeprand */}
                <div
                    onMouseDown={startResize}
                    className="flex h-3 cursor-row-resize items-center justify-center"
                    title={t('Drag to make the preview larger or smaller')}
                >
                    <span className="h-1 w-10 rounded-full bg-gray-300 dark:bg-slate-600" />
                </div>

                {/* Voorbeeld in kolommen (Verzoek | Actie | Bijlagen) */}
                <div
                    style={{ height: previewHeight }}
                    className="shrink-0 overflow-hidden border border-gray-300 bg-gray-50 dark:border-slate-700 dark:bg-slate-900/60"
                >
                    {current ? (
                        <div
                            className="grid h-full divide-x divide-gray-300 dark:divide-slate-700"
                            style={{
                                gridTemplateColumns: `repeat(${Math.max(1, Math.min(previewList.length, 4))}, minmax(0, 1fr))`,
                            }}
                        >
                            {(previewList.length
                                ? previewList
                                : [
                                      ['', current.subtitle ?? ''] as [
                                          string,
                                          string,
                                      ],
                                  ]
                            ).map(([label, value, links]) => (
                                <div
                                    key={label}
                                    className="min-w-0 overflow-auto px-4 py-3"
                                >
                                    {label && (
                                        <div className="mb-1.5 text-[13px] font-bold">
                                            {label}
                                        </div>
                                    )}
                                    <p className="text-[13px] whitespace-pre-line text-gray-700 dark:text-slate-300">
                                        {value}
                                    </p>
                                    {links?.map((link) =>
                                        link.external ? (
                                            <a
                                                key={link.url}
                                                href={link.url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="block truncate text-[13px] text-primary hover:underline"
                                            >
                                                {link.text}
                                            </a>
                                        ) : (
                                            <button
                                                key={link.url}
                                                type="button"
                                                onClick={() =>
                                                    window.dispatchEvent(
                                                        new CustomEvent(
                                                            'tf:open',
                                                            {
                                                                detail: link.url,
                                                            },
                                                        ),
                                                    )
                                                }
                                                className="mt-1 block text-left text-[13px] text-primary hover:underline"
                                            >
                                                {link.text}
                                            </button>
                                        ),
                                    )}
                                </div>
                            ))}
                        </div>
                    ) : (
                        <p className="p-4 text-[13px] text-gray-400">
                            {t('Select a row to see a preview.')}
                        </p>
                    )}
                </div>

                {/* Voetregel */}
                <div className="flex items-center gap-2 border-x border-b border-gray-300 bg-gray-100 px-3 py-1 text-[12px] text-gray-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                    <span>
                        {t(':selected of :total selected', {
                            selected: checked.size,
                            total: pagination.total,
                        })}
                    </span>
                    {summary && <span>· {summary}</span>}
                    {bulkNote && (
                        <span className="text-primary">{bulkNote}</span>
                    )}
                    {pagination.last > 1 && (
                        <span className="ml-auto flex items-center gap-1">
                            {t(':from–:to of :total', {
                                from: pagination.from,
                                to: pagination.to,
                                total: pagination.total,
                            })}
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-6"
                                disabled={pagination.current <= 1}
                                onClick={() =>
                                    reload({ page: pagination.current - 1 })
                                }
                            >
                                <ChevronLeft />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-6"
                                disabled={pagination.current >= pagination.last}
                                onClick={() =>
                                    reload({ page: pagination.current + 1 })
                                }
                            >
                                <ChevronRight />
                            </Button>
                        </span>
                    )}
                </div>
            </div>

            {bulkPrompt && (
                <BulkPromptDialog
                    action={bulkPrompt}
                    count={targets.length}
                    noun={
                        targets.length === 1
                            ? meta.singular.toLowerCase()
                            : meta.plural.toLowerCase()
                    }
                    busy={bulkBusy}
                    onClose={() => setBulkPrompt(null)}
                    onSubmit={(text, internal) =>
                        void runBulk(bulkPrompt, { text, internal })
                    }
                />
            )}
            {bulkResult && (
                <BulkResultDialog
                    result={bulkResult}
                    onClose={() => setBulkResult(null)}
                />
            )}
            {columnsOpen && (
                <LayoutDialog
                    meta={meta}
                    personal={{
                        cols: colPrefs,
                        preview: previewPrefs ?? previewLabels,
                    }}
                    defaults={{
                        cols: mergePrefs(meta.columnDefaults),
                        preview: meta.previewDefaults ?? previewLabels,
                    }}
                    previewLabels={previewLabels}
                    onClose={() => setColumnsOpen(false)}
                    onSave={(scope, cols, preview) => {
                        saveLayout(scope, cols, preview);
                        setColumnsOpen(false);
                    }}
                />
            )}
        </>
    );
}

type BulkResult = {
    label: string;
    done: number;
    skipped: number;
    results: {
        id: number;
        number: string | null;
        ok: boolean;
        reason: string | null;
    }[];
    error?: string;
};

/** Gereed melden / afmelden van de selectie, met een optionele actietekst. */
function BulkPromptDialog({
    action,
    count,
    noun,
    busy,
    onClose,
    onSubmit,
}: {
    action: BulkAction;
    count: number;
    noun: string;
    busy: boolean;
    onClose: () => void;
    onSubmit: (text: string, internal: boolean) => void;
}) {
    const [text, setText] = useState('');
    const [internal, setInternal] = useState(false);
    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{action.label}</DialogTitle>
                    <DialogDescription>
                        {t(
                            ':Action :count :noun. Tickets with missing required fields are skipped.',
                            {
                                count,
                                noun,
                                action: action.label.toLowerCase(),
                            },
                        )}
                    </DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        onSubmit(text, internal);
                    }}
                    className="space-y-3"
                >
                    <label className="block text-[13px]">
                        <span className="mb-1 block text-gray-600 dark:text-slate-400">
                            {t('Action (optional)')}
                        </span>
                        <textarea
                            autoFocus
                            value={text}
                            onChange={(e) => setText(e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' && e.ctrlKey) {
                                    e.preventDefault();
                                    onSubmit(text, internal);
                                }
                            }}
                            rows={5}
                            className="w-full rounded-md border border-gray-300 bg-white px-2.5 py-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 dark:border-slate-700 dark:bg-slate-900"
                            placeholder={t(
                                'This text is added as an action to every ticket.',
                            )}
                        />
                    </label>
                    <label className="flex items-center gap-2 text-[13px]">
                        <Checkbox
                            checked={internal}
                            onCheckedChange={(v) => setInternal(v === true)}
                        />
                        {t('Internal (not visible to the requester)')}
                    </label>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            type="submit"
                            disabled={busy}
                            title="Ctrl+Enter"
                        >
                            {busy ? t('Busy…') : action.label}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Resultaat per kaart: wat gelukt is en wat is overgeslagen (met reden). */
function BulkResultDialog({
    result,
    onClose,
}: {
    result: BulkResult;
    onClose: () => void;
}) {
    const skipped = result.results.filter((r) => !r.ok);
    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{result.label}</DialogTitle>
                    <DialogDescription>
                        {result.error ??
                            t(':done succeeded, :skipped skipped.', {
                                done: result.done,
                                skipped: result.skipped,
                            })}
                    </DialogDescription>
                </DialogHeader>
                {skipped.length > 0 && (
                    <div className="max-h-72 overflow-auto border border-gray-200 dark:border-slate-700">
                        <table className="w-full text-[13px]">
                            <tbody>
                                {skipped.map((r) => (
                                    <tr
                                        key={r.id}
                                        className="border-b border-gray-100 last:border-0 dark:border-slate-800"
                                    >
                                        <td className="px-2 py-1 font-medium whitespace-nowrap">
                                            {r.number ?? `#${r.id}`}
                                        </td>
                                        <td className="px-2 py-1 text-gray-600 dark:text-slate-400">
                                            {r.reason}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <DialogFooter>
                    <Button autoFocus onClick={onClose}>
                        {t('Close')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

type ColPrefT = { key: string; visible?: boolean; width?: number | null };

/** Twee lijsten: Niet zichtbaar ↔ Zichtbaar, met pijlen en ↑↓ ("Overzicht inrichten"). */
function DualList({
    items,
    visible,
    onChange,
    label,
}: {
    items: { key: string; label: string }[];
    visible: string[];
    onChange: (visible: string[]) => void;
    label: (k: string) => string;
}) {
    const [selHidden, setSelHidden] = useState<string | null>(null);
    const [selShown, setSelShown] = useState<string | null>(null);
    const hidden = items
        .filter((i) => !visible.includes(i.key))
        .sort((a, b) => a.label.localeCompare(b.label, intlLocale()));
    const add = (k = selHidden) =>
        k && (onChange([...visible, k]), setSelHidden(null), setSelShown(k));
    const remove = (k = selShown) =>
        k &&
        (onChange(visible.filter((v) => v !== k)),
        setSelShown(null),
        setSelHidden(k));
    const move = (d: number) => {
        if (!selShown) return;
        const i = visible.indexOf(selShown);
        const j = i + d;
        if (j < 0 || j >= visible.length) return;
        const next = [...visible];
        [next[i], next[j]] = [next[j], next[i]];
        onChange(next);
    };
    const box =
        'h-48 overflow-auto rounded border border-gray-300 bg-white py-1 dark:border-slate-700 dark:bg-slate-900';
    const item = (active: boolean) =>
        cn(
            'cursor-pointer px-2.5 py-1 text-[13px] select-none',
            active
                ? 'bg-primary text-white'
                : 'hover:bg-gray-100 dark:hover:bg-slate-800',
        );
    const round =
        'flex size-8 items-center justify-center rounded-full border border-gray-300 text-gray-600 hover:border-primary hover:text-primary disabled:opacity-30 dark:border-slate-600 dark:text-slate-300';
    return (
        <div className="grid grid-cols-[1fr_auto_1fr_auto] items-center gap-3">
            <div>
                <div className="mb-1 text-[13px] font-semibold">
                    {t('Not visible')}
                </div>
                <ul className={box}>
                    {hidden.map((i) => (
                        <li
                            key={i.key}
                            className={item(selHidden === i.key)}
                            onClick={() => setSelHidden(i.key)}
                            onDoubleClick={() => add(i.key)}
                        >
                            {i.label}
                        </li>
                    ))}
                </ul>
            </div>
            <div className="flex flex-col gap-2 pt-5">
                <button
                    type="button"
                    className={round}
                    disabled={!selShown}
                    onClick={() => remove()}
                    title={t('Hide')}
                >
                    <ChevronLeft className="size-4" />
                </button>
                <button
                    type="button"
                    className={round}
                    disabled={!selHidden}
                    onClick={() => add()}
                    title={t('Show')}
                >
                    <ChevronRight className="size-4" />
                </button>
            </div>
            <div>
                <div className="mb-1 text-[13px] font-semibold">
                    {t('Visible')}
                </div>
                <ul className={box}>
                    {visible.map((k) => (
                        <li
                            key={k}
                            className={item(selShown === k)}
                            onClick={() => setSelShown(k)}
                            onDoubleClick={() => remove(k)}
                        >
                            {label(k)}
                        </li>
                    ))}
                </ul>
            </div>
            <div className="flex flex-col gap-2 pt-5">
                <button
                    type="button"
                    className={round}
                    disabled={!selShown}
                    onClick={() => move(-1)}
                    title={t('Move up')}
                >
                    <ArrowUp className="size-4" />
                </button>
                <button
                    type="button"
                    className={round}
                    disabled={!selShown}
                    onClick={() => move(1)}
                    title={t('Move down')}
                >
                    <ArrowDown className="size-4" />
                </button>
            </div>
        </div>
    );
}

function LayoutDialog({
    meta,
    personal,
    defaults,
    previewLabels,
    onClose,
    onSave,
}: {
    meta: ResourceMeta;
    personal: { cols: ColPrefT[]; preview: string[] };
    defaults: { cols: ColPrefT[]; preview: string[] };
    previewLabels: string[];
    onClose: () => void;
    onSave: (
        scope: 'personal' | 'default',
        cols: ColPrefT[] | null,
        preview: string[] | null,
    ) => void;
}) {
    const [scope, setScope] = useState<'personal' | 'default'>('personal');
    const { ask, dialog } = useConfirm();
    const templates = meta.viewTemplates ?? [];
    const [templateId, setTemplateId] = useState<number | null>(null);
    const [saveAs, setSaveAs] = useState<string | null>(null);
    const chosen = templateId ? templates[templateId - 1] : null;
    const initial = (src: typeof personal) => ({
        cols: src.cols.filter((c) => c.visible !== false).map((c) => c.key),
        preview: src.preview,
    });
    const [state, setState] = useState({
        personal: initial(personal),
        default: initial(defaults),
    });
    const cur = state[scope];
    const label = (k: string) =>
        meta.columns.find((c) => c.key === k)?.label ?? k;
    const widths = new Map(personal.cols.map((c) => [c.key, c.width]));
    const toPrefs = (keys: string[]): ColPrefT[] =>
        keys.map((k) => ({
            key: k,
            visible: true,
            width: widths.get(k) ?? null,
        }));

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-2xl">
                {dialog}
                <DialogHeader>
                    <DialogTitle>
                        {t('Configure overview · :title', {
                            title: meta.title,
                        })}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            'Double-click or use the arrows to show or hide columns. Adjust the width by dragging the edge of a column header.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                {(templates.length > 0 || meta.canEditDefaults) && (
                    <section className="flex flex-wrap items-center gap-2">
                        <span className="text-sm font-bold">
                            {t('Saved view')}
                        </span>
                        <div className="w-60">
                            <OptionComplete
                                value={templateId}
                                options={templates.map((t, i) => ({
                                    value: i + 1,
                                    label: t.name,
                                }))}
                                empty={t('Choose a saved view')}
                                onChange={(v) => {
                                    setTemplateId(v);
                                    const t = v ? templates[v - 1] : null;
                                    if (t)
                                        setState({
                                            ...state,
                                            [scope]: {
                                                cols: t.columns
                                                    .filter(
                                                        (c) =>
                                                            c.visible !==
                                                                false &&
                                                            meta.columns.some(
                                                                (m) =>
                                                                    m.key ===
                                                                    c.key,
                                                            ),
                                                    )
                                                    .map((c) => c.key),
                                                preview: t.preview ?? [],
                                            },
                                        });
                                }}
                            />
                        </div>
                        {meta.canEditDefaults &&
                            (saveAs === null ? (
                                <>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            setSaveAs(chosen?.name ?? '')
                                        }
                                        disabled={!cur.cols.length}
                                    >
                                        {t('Save as view')}
                                    </Button>
                                    {chosen && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={async () => {
                                                if (
                                                    await ask({
                                                        title: t(
                                                            'Delete view ":name"?',
                                                            {
                                                                name: chosen.name,
                                                            },
                                                        ),
                                                        message: t(
                                                            'Overviews that already use it keep their layout.',
                                                        ),
                                                        confirmLabel:
                                                            t('Delete'),
                                                        destructive: true,
                                                    })
                                                ) {
                                                    router.delete(
                                                        '/settings/weergaven',
                                                        {
                                                            data: {
                                                                resource:
                                                                    meta.slug,
                                                                id: chosen.id,
                                                            },
                                                            preserveScroll: true,
                                                            preserveState: true,
                                                        },
                                                    );
                                                    setTemplateId(null);
                                                }
                                            }}
                                        >
                                            {t('Delete')}
                                        </Button>
                                    )}
                                </>
                            ) : (
                                <form
                                    className="flex items-center gap-2"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        if (!saveAs.trim()) return;
                                        router.post(
                                            '/settings/weergaven',
                                            {
                                                resource: meta.slug,
                                                name: saveAs.trim(),
                                                columns: toPrefs(cur.cols),
                                                preview: cur.preview,
                                            },
                                            {
                                                preserveScroll: true,
                                                preserveState: true,
                                                onSuccess: () =>
                                                    setSaveAs(null),
                                            },
                                        );
                                    }}
                                >
                                    <input
                                        autoFocus
                                        value={saveAs}
                                        onChange={(e) =>
                                            setSaveAs(e.target.value)
                                        }
                                        placeholder={t('View name')}
                                        maxLength={60}
                                        className="h-8 w-48 rounded border border-gray-300 bg-white px-2 text-sm dark:border-slate-700 dark:bg-slate-900"
                                    />
                                    <Button size="sm" type="submit">
                                        {t('Save view')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        type="button"
                                        onClick={() => setSaveAs(null)}
                                    >
                                        {t('Cancel')}
                                    </Button>
                                </form>
                            ))}
                    </section>
                )}

                {meta.canEditDefaults && (
                    <nav className="-mt-1 flex gap-1 border-b border-gray-300 dark:border-slate-700">
                        {(['personal', 'default'] as const).map((s) => (
                            <button
                                key={s}
                                type="button"
                                onClick={() => setScope(s)}
                                className={cn(
                                    '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold uppercase',
                                    scope === s
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-gray-600 dark:text-slate-400',
                                )}
                            >
                                {s === 'personal'
                                    ? t('Personal')
                                    : t('Default settings')}
                            </button>
                        ))}
                    </nav>
                )}
                {scope === 'default' && (
                    <p className="-mt-1 text-[12px] text-gray-500">
                        {t(
                            'Applies to everyone who has not yet set up the overview personally.',
                        )}
                    </p>
                )}

                <section className="space-y-1">
                    <h3 className="text-sm font-bold">{t('Columns')}</h3>
                    <DualList
                        items={meta.columns.map((c) => ({
                            key: c.key,
                            label: c.label,
                        }))}
                        visible={cur.cols}
                        label={label}
                        onChange={(cols) =>
                            setState({ ...state, [scope]: { ...cur, cols } })
                        }
                    />
                </section>

                {previewLabels.length > 0 && (
                    <section className="space-y-1">
                        <h3 className="text-sm font-bold">
                            {t('Preview at the bottom')}
                        </h3>
                        <DualList
                            items={previewLabels.map((l) => ({
                                key: l,
                                label: l,
                            }))}
                            visible={cur.preview}
                            label={(k) => k}
                            onChange={(preview) =>
                                setState({
                                    ...state,
                                    [scope]: { ...cur, preview },
                                })
                            }
                        />
                    </section>
                )}

                <DialogFooter className="sm:justify-between">
                    <Button
                        variant="outline"
                        onClick={() =>
                            scope === 'personal'
                                ? onSave('personal', null, null)
                                : onSave('default', null, null)
                        }
                    >
                        <RotateCcw /> {t('Restore default setting')}
                    </Button>
                    <div className="flex gap-2">
                        <Button
                            onClick={() =>
                                onSave(scope, toPrefs(cur.cols), cur.preview)
                            }
                            disabled={!cur.cols.length}
                        >
                            {t('Save')}
                        </Button>
                        <Button variant="outline" onClick={onClose}>
                            {t('Cancel')}
                        </Button>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function FilterPopover({
    meta,
    filters,
    onChange,
    trigger,
}: {
    meta: ResourceMeta;
    filters: Props['filters'];
    onChange: (p: Record<string, unknown>) => void;
    trigger: React.ReactNode;
}) {
    return (
        <Popover>
            <PopoverTrigger asChild>{trigger}</PopoverTrigger>
            <PopoverContent
                align="end"
                className="w-72 space-y-3 p-3 text-[13px]"
            >
                {(meta.filterDefs ?? []).map((f) => (
                    <label key={f.key} className="block">
                        <span className="mb-1 block font-semibold">
                            {f.label}
                        </span>
                        <select
                            value={filters.values?.[f.key] ?? f.default}
                            onChange={(e) =>
                                onChange({
                                    [f.key]: e.target.value,
                                    page: undefined,
                                })
                            }
                            className="h-8 w-full rounded border border-gray-300 bg-white px-2 dark:border-slate-700 dark:bg-slate-900"
                        >
                            {Object.entries(f.options).map(([v, l]) => (
                                <option key={v} value={v}>
                                    {l}
                                </option>
                            ))}
                        </select>
                    </label>
                ))}
                <label className="block">
                    <span className="mb-1 flex items-center gap-1.5 font-semibold">
                        <Archive className="size-3.5" /> {t('Archived cards')}
                    </span>
                    <select
                        value={filters.archief}
                        onChange={(e) =>
                            onChange({
                                archief:
                                    e.target.value !== 'actief'
                                        ? e.target.value
                                        : undefined,
                                page: undefined,
                            })
                        }
                        className="h-8 w-full rounded border border-gray-300 bg-white px-2 dark:border-slate-700 dark:bg-slate-900"
                    >
                        <option value="actief">{t('Only active')}</option>
                        <option value="gearchiveerd">
                            {t('Only archived')}
                        </option>
                        <option value="alle">{t('Active and archived')}</option>
                    </select>
                </label>
                {(filters.q ||
                    Object.keys(filters.values ?? {}).some(
                        (k) =>
                            (meta.filterDefs ?? []).find((f) => f.key === k)
                                ?.default !== filters.values?.[k],
                    )) && (
                    <button
                        type="button"
                        className="flex items-center gap-1 text-primary hover:underline"
                        onClick={() =>
                            onChange({
                                ...Object.fromEntries(
                                    (meta.filterDefs ?? []).map((f) => [
                                        f.key,
                                        f.default,
                                    ]),
                                ),
                                q: undefined,
                                archief: undefined,
                                page: undefined,
                            })
                        }
                    >
                        <X className="size-3.5" /> {t('Clear filters')}
                    </button>
                )}
            </PopoverContent>
        </Popover>
    );
}
