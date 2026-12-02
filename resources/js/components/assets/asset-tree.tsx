import { router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowUpRight,
    ChevronDown,
    ChevronRight,
    CircleAlert,
    Link2,
    ListTree,
    MapPin,
    UserRound,
    Network,
    Orbit,
    Zap,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { AssetIcon } from '@/components/asset-icon';
import { UniverseView } from '@/components/assets/asset-universe';
import { cn } from '@/lib/utils';

import { t, tc } from '@/lib/i18n';
export type Node = {
    id: number;
    number: string;
    type: string | null;
    icon: string | null;
    summary: string | null;
    name: string | null;
    archived: boolean;
    /** zelf niet operationeel */
    down: boolean;
    /** nummers van niet-operationele middelen erboven (dichtstbijzijnde eerst) */
    affected_by: string[];
    /** aantal niet-operationele middelen eronder */
    down_below: number;
    parents: number;
    children: number;
    /** aantal gelijkwaardig gekoppelde middelen */
    related_count?: number;
};
type Graph = {
    root: number;
    nodes: Node[];
    edges: [number, number][];
    related: number[];
};
type View = 'lijst' | 'organogram' | 'universum' | 'impact';
type Info = {
    number: string;
    type: string | null;
    icon: string | null;
    summary: string | null;
    archived: boolean;
    notes: string | null;
    created_at: string | null;
    updated_at: string | null;
    blocks: { title: string; rows: [string, string][] }[];
    assignments: {
        id: number;
        kind: string;
        label: string;
        sub: string | null;
    }[];
    related: { id: number; relation: 'parent' | 'child' | 'related' }[];
    open_tickets: { id: number; number: string; subject: string }[];
};

export const openCard = (id: number) =>
    window.dispatchEvent(
        new CustomEvent('tf:open', { detail: `/assets/${id}` }),
    );
const label = (n: Node) =>
    [n.type, n.name ?? n.summary].filter(Boolean).join(' · ');

/** Kleur per status: rood = niet operationeel, oranje = geraakt door een storing erboven. */
export const tone = (n: Node) =>
    n.down ? 'down' : n.affected_by.length ? 'affected' : 'ok';

function useGraph(assetId: number) {
    const [g, setG] = useState<Graph | null>(null);
    useEffect(() => {
        setG(null);
        fetch(`/assets/${assetId}/boom`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : null))
            .then(setG)
            .catch(() => undefined);
    }, [assetId]);
    return useMemo(() => {
        if (!g) return null;
        const byId = new Map(g.nodes.map((n) => [n.id, n]));
        const kids = new Map<number, number[]>();
        const ups = new Map<number, number[]>();
        for (const [p, c] of g.edges) {
            kids.set(p, [...(kids.get(p) ?? []), c]);
            ups.set(c, [...(ups.get(c) ?? []), p]);
        }
        const sortIds = (ids: number[]) =>
            ids
                .filter((i) => byId.has(i))
                .sort((a, b) =>
                    byId.get(a)!.number.localeCompare(byId.get(b)!.number),
                );
        return {
            ...g,
            byId,
            root: byId.get(g.root)!,
            childrenOf: (id: number) => sortIds(kids.get(id) ?? []),
            parentsOf: (id: number) => sortIds(ups.get(id) ?? []),
        };
    }, [g]);
}
export type G = NonNullable<ReturnType<typeof useGraph>>;

/**
 * Boomweergaven van een middel, naar keuze (onthouden per behandelaar): Lijst (verkenner), Organogram (van boven naar
 * beneden) en Impact (wat raakt een storing?). Niet-operationele middelen zijn rood, middelen die daardoor geraakt worden
 * oranje; een ingeklapte tak met een storing eronder krijgt een rode stip.
 */
export function AssetTree({ assetId }: { assetId: number }) {
    const pref =
        usePage<{ preferences?: { asset_view?: View } | null }>().props
            .preferences?.asset_view ?? 'lijst';
    const [view, setView] = useState<View>(pref);
    const [selected, setSelected] = useState<number>(assetId);
    const g = useGraph(assetId);
    useEffect(() => setSelected(assetId), [assetId]);

    const choose = (v: View) => {
        setView(v);
        router.patch(
            '/settings/preferences',
            { asset_view: v },
            { preserveScroll: true, preserveState: true },
        );
    };

    if (!g) return <p className="px-6 py-4 text-sm text-gray-400">{t('Loading…')}</p>;
    const row = { g, selected, onSelect: setSelected };
    return (
        <div className="px-6 pb-6">
            <div className="mb-3 flex flex-wrap items-center gap-3">
                <div className="tf-button-group">
                    {(
                        [
                            ['lijst', t('List'), ListTree],
                            ['organogram', t('Organisation chart'), Network],
                            ['universum', t('Universe'), Orbit],
                            ['impact', t('Impact'), Zap],
                        ] as const
                    ).map(([v, l, Icon]) => (
                        <button
                            key={v}
                            type="button"
                            onClick={() => choose(v)}
                            className={cn(
                                'inline-flex h-8 items-center gap-1.5 border border-gray-300 bg-white px-3 text-[13px] dark:border-slate-600 dark:bg-slate-900',
                                view === v
                                    ? 'bg-brand-soft! font-semibold text-primary'
                                    : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                            )}
                        >
                            <Icon className="size-4" /> {l}
                        </button>
                    ))}
                </div>
                <Legend />
            </div>
            <StatusBanner g={g} />
            {view === 'impact' ? (
                <ImpactView g={g} />
            ) : (
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                    {view === 'lijst' ? (
                        <ListView {...row} />
                    ) : view === 'universum' ? (
                        <UniverseView {...row} />
                    ) : (
                        <OrgChart {...row} />
                    )}
                    <Preview
                        id={selected}
                        current={assetId}
                        node={g.byId.get(selected)}
                        allFields={view === 'universum'}
                    />
                </div>
            )}
        </div>
    );
}

function Legend() {
    return (
        <div className="flex items-center gap-3 text-[12px] text-gray-500">
            <span className="flex items-center gap-1">
                <span className="size-2.5 rounded-full bg-red-600" />{' '}
                {t('Not operational')}
            </span>
            <span className="flex items-center gap-1">
                <span className="size-2.5 rounded-full bg-amber-500" />{' '}
                {t('Affected (outage above)')}
            </span>
        </div>
    );
}

/** Alle middelen die (via kinderen van kinderen) onder dit middel hangen. */
function descendants(g: G, id: number): number[] {
    const seen = new Set<number>([id]);
    let frontier = [id];
    while (frontier.length) {
        const next: number[] = [];
        for (const f of frontier)
            for (const c of g.childrenOf(f))
                if (!seen.has(c)) {
                    seen.add(c);
                    next.push(c);
                }
        frontier = next;
    }
    seen.delete(id);
    return [...seen];
}

/** Melding bovenaan als dit middel zelf stuk is, geraakt wordt of er onder een storing zit. */
function StatusBanner({ g }: { g: G }) {
    const r = g.root;
    // Alleen wat ónder dit middel hangt en door dít middel geraakt wordt (niet wat erboven of ernaast zit)
    const below = descendants(g, r.id).filter((id) =>
        g.byId.get(id)!.affected_by.includes(r.number),
    );
    if (r.down)
        return (
            <Banner tone="down">
                <strong>{t(':number is not operational.', { number: r.number })}</strong>{' '}
                {below.length > 0
                    ? tc('As a result, 1 asset below it is affected.|As a result, :count assets below it are affected.', below.length)
                    : t('There are no assets below it.')}
            </Banner>
        );
    if (r.affected_by.length)
        return (
            <Banner tone="affected">
                <strong>{t(':number is affected:', { number: r.number })}</strong>{' '}
                {tc(':list above it is not operational.|:list above it are not operational.', r.affected_by.length, { list: r.affected_by.join(', ') })}
            </Banner>
        );
    if (r.down_below)
        // Alleen ter info: dit middel zelf werkt nog gewoon
        return (
            <Banner tone="info">
                {tc('Below :number, 1 asset is not operational.|Below :number, :count assets are not operational.', r.down_below, { number: r.number })}
            </Banner>
        );
    return null;
}

function Banner({
    tone: st,
    children,
}: {
    tone: 'down' | 'affected' | 'info';
    children: ReactNode;
}) {
    return (
        <div
            className={cn(
                'mb-3 flex items-center gap-2 rounded-md border px-3 py-2 text-[13px]',
                st === 'down'
                    ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200'
                    : st === 'affected'
                      ? 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200'
                      : 'border-gray-200 bg-white text-gray-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
            )}
        >
            {st === 'down' ? (
                <CircleAlert className="size-4 shrink-0" />
            ) : st === 'info' ? (
                <span className="size-2.5 shrink-0 rounded-full bg-red-600" />
            ) : (
                <AlertTriangle className="size-4 shrink-0" />
            )}
            <span>{children}</span>
        </div>
    );
}

function StatusPill({ n }: { n: Node }) {
    if (n.down)
        return (
            <span className="shrink-0 rounded bg-red-600 px-1.5 text-[11px] font-semibold text-white">
                {t('Not operational')}
            </span>
        );
    if (n.affected_by.length)
        return (
            <span
                className="shrink-0 rounded bg-amber-100 px-1.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-900/40 dark:text-amber-200"
                title={t('Not operational above: :list', { list: n.affected_by.join(', ') })}
            >
                {t('Affected by :number', { number: n.affected_by[0] })}
            </span>
        );
    return null;
}

/* ---------------------------------- Lijst ---------------------------------- */

type RowProps = { g: G; selected: number; onSelect: (id: number) => void };

function ListView({ g, selected, onSelect }: RowProps) {
    const root = g.root;
    const kids = g.childrenOf(root.id);
    const parents = g.parentsOf(root.id);
    const related = g.related.map((id) => g.byId.get(id)!).filter(Boolean);
    return (
        <div className="rounded-md border border-gray-200 bg-white p-4 text-[13px] dark:border-slate-700 dark:bg-slate-900">
            {parents.length > 0 && (
                <section className="mb-2">
                    <Heading>Ouders ({parents.length})</Heading>
                    <ul>
                        {parents.map((p) => (
                            <ParentBranch
                                key={p}
                                id={p}
                                via={root.id}
                                g={g}
                                selected={selected}
                                onSelect={onSelect}
                            />
                        ))}
                    </ul>
                    <div className="ml-3 h-3 border-l-2 border-dashed border-gray-300 dark:border-slate-600" />
                </section>
            )}
            <NodeRow n={root} selected={selected} onSelect={onSelect} current />
            <section className="mt-2">
                <Heading>Kinderen ({kids.length})</Heading>
                {kids.length === 0 ? (
                    <p className="ml-1 text-gray-500 italic">
                        Er hangen geen middelen onder {root.number}.
                    </p>
                ) : (
                    <ul className="ml-3 border-l border-gray-200 pl-2 dark:border-slate-700">
                        {kids.map((c) => (
                            <ChildBranch
                                key={c}
                                id={c}
                                g={g}
                                selected={selected}
                                onSelect={onSelect}
                                seen={[root.id]}
                            />
                        ))}
                    </ul>
                )}
            </section>
            {related.length > 0 && (
                <section className="mt-4 border-t border-gray-200 pt-3 dark:border-slate-700">
                    <Heading>
                        <Link2 className="size-3.5" />{' '}
                        {t('Linked (:count)', { count: related.length })}
                    </Heading>
                    <ul>
                        {related.map((r) => (
                            <li key={r.id}>
                                <NodeRow
                                    n={r}
                                    selected={selected}
                                    onSelect={onSelect}
                                />
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}

function Heading({ children }: { children: ReactNode }) {
    return (
        <div className="mb-1 flex items-center gap-1 text-[11px] font-semibold tracking-wide text-gray-500 uppercase">
            {children}
        </div>
    );
}

function ChildBranch({
    id,
    g,
    selected,
    onSelect,
    seen,
}: RowProps & { id: number; seen: number[] }) {
    const n = g.byId.get(id)!;
    const kids = g.childrenOf(id).filter((k) => !seen.includes(k));
    // Standaard open; een tak met een storing eronder springt open zodat je hem ziet
    const [open, setOpen] = useState(seen.length < 3 || n.down_below > 0);
    return (
        <li>
            <NodeRow
                n={n}
                selected={selected}
                onSelect={onSelect}
                expander={
                    kids.length
                        ? { open, onToggle: () => setOpen(!open) }
                        : undefined
                }
            />
            {open && kids.length > 0 && (
                <ul className="ml-3 border-l border-gray-200 pl-2 dark:border-slate-700">
                    {kids.map((k) => (
                        <ChildBranch
                            key={k}
                            id={k}
                            g={g}
                            selected={selected}
                            onSelect={onSelect}
                            seen={[...seen, id]}
                        />
                    ))}
                </ul>
            )}
        </li>
    );
}

function ParentBranch({
    id,
    via,
    g,
    selected,
    onSelect,
}: RowProps & {
    id: number;
    /** het kind waarlangs we hier kwamen */ via: number;
}) {
    const n = g.byId.get(id)!;
    const ups = g.parentsOf(id);
    const [open, setOpen] = useState(
        n.affected_by.length > 0 && !n.down ? true : false,
    );
    // Andere kinderen van deze ouder (broers en zussen van het pad), om snel de hele tak te zien
    const others = g.childrenOf(id).filter((k) => k !== via && k !== g.root.id);
    const [othersOpen, setOthersOpen] = useState(false);
    return (
        <li>
            {open && ups.length > 0 && (
                <ul className="mb-0.5 border-l border-dashed border-gray-300 pl-2 dark:border-slate-600">
                    {ups.map((u) => (
                        <ParentBranch
                            key={u}
                            id={u}
                            via={id}
                            g={g}
                            selected={selected}
                            onSelect={onSelect}
                        />
                    ))}
                </ul>
            )}
            <NodeRow
                n={n}
                selected={selected}
                onSelect={onSelect}
                expander={
                    ups.length
                        ? { open, onToggle: () => setOpen(!open), up: true }
                        : undefined
                }
                others={
                    others.length
                        ? {
                              count: others.length,
                              open: othersOpen,
                              onToggle: () => setOthersOpen(!othersOpen),
                          }
                        : undefined
                }
            />
            {othersOpen && others.length > 0 && (
                <ul className="mb-0.5 ml-3 border-l border-gray-200 pl-2 dark:border-slate-700">
                    {others.map((k) => (
                        <ChildBranch
                            key={k}
                            id={k}
                            g={g}
                            selected={selected}
                            onSelect={onSelect}
                            seen={[g.root.id, via, id]}
                        />
                    ))}
                </ul>
            )}
        </li>
    );
}

function NodeRow({
    n,
    selected,
    onSelect,
    expander,
    others,
    current,
}: {
    n: Node;
    selected: number;
    onSelect: (id: number) => void;
    expander?: { open: boolean; onToggle: () => void; up?: boolean };
    /** Ouder in de boom: zijn andere kinderen uitklappen */
    others?: { count: number; open: boolean; onToggle: () => void };
    current?: boolean;
}) {
    const st = tone(n);
    return (
        <div
            onClick={() => onSelect(n.id)}
            className={cn(
                'group flex cursor-pointer items-center gap-2 rounded px-1 py-1',
                current &&
                    'border-2 border-primary bg-brand-soft/60 dark:bg-slate-800',
                current && st === 'down' && 'border-red-600',
                !current && st === 'down' && 'bg-red-50 dark:bg-red-950/30',
                !current &&
                    st === 'affected' &&
                    'bg-amber-50 dark:bg-amber-950/20',
                !current &&
                    selected === n.id &&
                    'ring-1 ring-primary ring-inset',
                !current &&
                    st === 'ok' &&
                    'hover:bg-gray-50 dark:hover:bg-slate-800/60',
            )}
        >
            <span className="flex size-5 shrink-0 items-center justify-center">
                {expander && (
                    <button
                        type="button"
                        title={
                            expander.up
                                ? expander.open
                                    ? t('Hide parents')
                                    : t('Show parents')
                                : expander.open
                                  ? t('Collapse')
                                  : t('Expand')
                        }
                        onClick={(e) => {
                            e.stopPropagation();
                            expander.onToggle();
                        }}
                        className="rounded p-0.5 text-gray-500 hover:bg-gray-200 hover:text-gray-900 dark:hover:bg-slate-700"
                    >
                        {expander.open ? (
                            <ChevronDown
                                className={cn(
                                    'size-3.5',
                                    expander.up && 'rotate-180',
                                )}
                            />
                        ) : (
                            <ChevronRight
                                className={cn(
                                    'size-3.5',
                                    expander.up && '-rotate-90',
                                )}
                            />
                        )}
                    </button>
                )}
            </span>
            <AssetIcon
                name={n.icon}
                className={cn(
                    'shrink-0',
                    current ? 'size-6' : 'size-4',
                    st === 'down'
                        ? 'text-red-600'
                        : st === 'affected'
                          ? 'text-amber-600'
                          : current
                            ? 'text-primary'
                            : 'text-gray-500',
                )}
            />
            <span
                className={cn(
                    'font-semibold',
                    current ? 'text-[15px]' : 'text-primary',
                )}
            >
                {n.number}
            </span>
            <span className="min-w-0 flex-1 truncate text-gray-600 dark:text-slate-400">
                {label(n)}
            </span>
            {others && (
                <button
                    type="button"
                    title={
                        others.open
                            ? t('Hide other children')
                            : t('Show other children')
                    }
                    onClick={(e) => {
                        e.stopPropagation();
                        others.onToggle();
                    }}
                    className="flex shrink-0 items-center gap-0.5 rounded px-1 text-[11px] text-gray-500 hover:bg-gray-200 hover:text-gray-900 dark:hover:bg-slate-700"
                >
                    {others.open ? (
                        <ChevronDown className="size-3" />
                    ) : (
                        <ChevronRight className="size-3" />
                    )}
                    {tc(':count other child|:count other children', others.count)}
                </button>
            )}
            <StatusPill n={n} />
            {!expander?.open && n.down_below > 0 && !current && (
                <span
                    className="flex shrink-0 items-center gap-1 text-[11px] font-semibold text-red-700"
                    title={t('Something below is not operational')}
                >
                    <span className="size-2 rounded-full bg-red-600" />
                    {t('outage below')}
                </span>
            )}
            {!current && (
                <button
                    type="button"
                    title={t('Open card')}
                    onClick={(e) => {
                        e.stopPropagation();
                        openCard(n.id);
                    }}
                    className="shrink-0 rounded p-0.5 text-gray-400 opacity-0 group-hover:opacity-100 hover:bg-gray-200 hover:text-gray-900 dark:hover:bg-slate-700"
                >
                    <ArrowUpRight className="size-4" />
                </button>
            )}
        </div>
    );
}

/* -------------------------------- Organogram ------------------------------- */

const W = 210;
const H = 66;
const GX = 24;
const GY = 54;

/** Van boven naar beneden: voorouders boven, het middel in het midden, nakomelingen eronder; per kaartje inklappen. */
function OrgChart({ g, selected, onSelect }: RowProps) {
    const [collapsed, setCollapsed] = useState<Set<number>>(new Set());
    const toggle = (id: number) =>
        setCollapsed((s) => {
            const n = new Set(s);
            if (n.has(id)) n.delete(id);
            else n.add(id);
            return n;
        });

    const layout = useMemo(() => {
        const pos = new Map<number, { x: number; y: number }>();
        // [ouder, kind, 'zij' = onder elkaar (lijn links langs, streepje naar het kind)]
        const lines: [number, number, 'zij'?][] = [];
        // Nakomelingen: nette boom (ouder gecentreerd boven zijn kinderen)
        const placed = new Set<number>([g.root.id]);
        let cursor = 0;
        const INDENT = 28;
        const place = (id: number, depth: number): number => {
            const kids = collapsed.has(id)
                ? []
                : g.childrenOf(id).filter((k) => !placed.has(k));
            kids.forEach((k) => placed.add(k));
            let x: number;
            // Kinderen zonder eigen kinderen: onder elkaar (zoals een verkenner), dan blijft elke tak één kolom breed
            const leaves = kids.every(
                (k) =>
                    collapsed.has(k) ||
                    !g.childrenOf(k).some((c) => !placed.has(c)),
            );
            if (kids.length >= 2 && leaves) {
                x = cursor;
                kids.forEach((k, i) => {
                    pos.set(k, {
                        x: x + INDENT,
                        y: (depth + 1) * (H + GY) - GY / 2 + i * (H + 14),
                    });
                    lines.push([id, k, 'zij']);
                });
                cursor += W + INDENT + GX;
                pos.set(id, { x, y: depth * (H + GY) });
                return x;
            }
            if (!kids.length) {
                x = cursor;
                cursor += W + GX;
            } else {
                const xs = kids.map((k) => {
                    lines.push([id, k]);
                    return place(k, depth + 1);
                });
                x = (xs[0] + xs[xs.length - 1]) / 2;
            }
            pos.set(id, { x, y: depth * (H + GY) });
            return x;
        };
        // Voorouders: per niveau een rij boven het middel
        const levels: number[][] = [];
        let frontier = [g.root.id];
        const upSeen = new Set<number>([g.root.id]);
        while (frontier.length && levels.length < 8) {
            const next: number[] = [];
            for (const f of frontier)
                for (const p of g.parentsOf(f)) {
                    lines.push([p, f]);
                    if (!upSeen.has(p)) {
                        upSeen.add(p);
                        next.push(p);
                    }
                }
            if (next.length) levels.push(next);
            frontier = next;
        }
        const offset = levels.length * (H + GY);
        const rootX = place(g.root.id, 0);
        for (const [id, p] of pos) pos.set(id, { x: p.x, y: p.y + offset });
        levels.forEach((row, i) => {
            const width = row.length * (W + GX) - GX;
            row.forEach((id, j) =>
                pos.set(id, {
                    x: rootX + W / 2 - width / 2 + j * (W + GX),
                    y: offset - (i + 1) * (H + GY),
                }),
            );
        });
        // Gekoppelde middelen (gelijkwaardig, geen ouder/kind): kolom rechts naast alles, vanaf de rij van het middel
        const related = g.related.filter(
            (id) => g.byId.has(id) && !pos.has(id),
        );
        const right =
            Math.max(...[...pos.values()].map((p) => p.x)) + W + GX * 3;
        related.forEach((id, i) =>
            pos.set(id, { x: right, y: offset + i * (H + GX) }),
        );
        const minX = Math.min(...[...pos.values()].map((p) => p.x));
        for (const [id, p] of pos) pos.set(id, { x: p.x - minX, y: p.y });
        const maxX = Math.max(...[...pos.values()].map((p) => p.x)) + W;
        const maxY = Math.max(...[...pos.values()].map((p) => p.y)) + H;
        return {
            pos,
            lines,
            related,
            width: maxX,
            height: maxY,
            up: upSeen,
        };
    }, [g, collapsed]);

    // Passend: een brede boom zover verkleinen dat alles in beeld past (min. 45%); zelf in-/uitzoomen kan ook
    const scroller = useRef<HTMLDivElement>(null);
    const [zoom, setZoom] = useState<number | null>(null);
    const [fitScale, setFitScale] = useState(1);
    useEffect(() => {
        const el = scroller.current;
        if (!el) return;
        const measure = () =>
            setFitScale(
                Math.max(
                    0.45,
                    Math.min(
                        1,
                        (el.clientWidth - 48) / Math.max(1, layout.width),
                    ),
                ),
            );
        measure();
        const ro = new ResizeObserver(measure);
        ro.observe(el);
        return () => ro.disconnect();
    }, [layout.width]);
    const scale = zoom ?? fitScale;
    // Bij openen het middel zelf in het midden van het beeld (niet links bovenaan een brede boom)
    const centered = useRef(false);
    useEffect(() => {
        const el = scroller.current;
        const p = layout.pos.get(g.root.id);
        if (!el || !p || centered.current) return;
        centered.current = true;
        el.scrollLeft = Math.max(
            0,
            (p.x + W / 2) * scale + 24 - el.clientWidth / 2,
        );
    }, [layout, g.root.id, scale]);

    return (
        <div className="space-y-2">
            <div className="flex justify-end gap-1 text-[12px]">
                <button
                    type="button"
                    title={t('Zoom out')}
                    onClick={() =>
                        setZoom(Math.max(0.3, +(scale - 0.1).toFixed(2)))
                    }
                    className="rounded border border-gray-300 px-2 py-0.5 hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    −
                </button>
                <span className="w-12 py-0.5 text-center text-gray-500 tabular-nums">
                    {Math.round(scale * 100)}%
                </span>
                <button
                    type="button"
                    title={t('Zoom in')}
                    onClick={() =>
                        setZoom(Math.min(1.5, +(scale + 0.1).toFixed(2)))
                    }
                    className="rounded border border-gray-300 px-2 py-0.5 hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    +
                </button>
                <button
                    type="button"
                    onClick={() => setZoom(null)}
                    className="ml-1 rounded border border-gray-300 px-2 py-0.5 whitespace-nowrap hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    Passend
                </button>
            </div>
            <div
                ref={scroller}
                className="overflow-auto rounded-md border border-gray-200 bg-gray-50 p-6 dark:border-slate-700 dark:bg-slate-950"
            >
                <div
                    className="mx-auto"
                    style={{
                        width: layout.width * scale,
                        height: layout.height * scale,
                    }}
                >
                    <div
                        className="relative origin-top-left"
                        style={{
                            width: layout.width,
                            height: layout.height,
                            transform: `scale(${scale})`,
                        }}
                    >
                        <svg
                            className="absolute inset-0 overflow-visible"
                            width={layout.width}
                            height={layout.height}
                        >
                            {layout.lines.map(([p, c, side]) => {
                                const a = layout.pos.get(p);
                                const b = layout.pos.get(c);
                                if (!a || !b) return null;
                                const zij = side === 'zij';
                                // Onder elkaar: links langs de ouder naar beneden, dan een streepje naar het kind
                                const x1 = zij ? a.x + 14 : a.x + W / 2;
                                const y1 = a.y + H;
                                const x2 = zij ? b.x : b.x + W / 2;
                                const y2 = zij ? b.y + H / 2 : b.y;
                                const mid = (y1 + y2) / 2;
                                // Rood alleen waar de storing doorloopt: van een kapot (of zelf geraakt) middel naar zijn kinderen
                                const parent = g.byId.get(p)!;
                                const broken =
                                    parent.down ||
                                    parent.affected_by.length > 0;
                                return (
                                    <path
                                        key={`${p}-${c}`}
                                        d={
                                            zij
                                                ? `M${x1},${y1} V${y2} H${x2}`
                                                : `M${x1},${y1} V${mid} H${x2} V${y2}`
                                        }
                                        fill="none"
                                        strokeWidth={broken ? 2 : 1.5}
                                        strokeDasharray={
                                            broken ? '5 4' : undefined
                                        }
                                        className={
                                            broken
                                                ? 'stroke-red-500'
                                                : 'stroke-gray-400 dark:stroke-slate-500'
                                        }
                                    />
                                );
                            })}
                            {/* Gekoppeld: stippellijn van de zijkant van het middel naar elk gekoppeld middel */}
                            {layout.related.map((id) => {
                                const a = layout.pos.get(g.root.id);
                                const b = layout.pos.get(id);
                                if (!a || !b) return null;
                                const x1 = a.x + W;
                                const y1 = a.y + H / 2;
                                const x2 = b.x;
                                const y2 = b.y + H / 2;
                                const mid = x2 - GX * 1.5;
                                return (
                                    <path
                                        key={`rel-${id}`}
                                        d={`M${x1},${y1} H${mid} V${y2} H${x2}`}
                                        fill="none"
                                        strokeWidth={1.5}
                                        strokeDasharray="2 4"
                                        className="stroke-gray-400 dark:stroke-slate-500"
                                    />
                                );
                            })}
                        </svg>
                        {[...layout.pos.entries()].map(([id, p]) => {
                            const n = g.byId.get(id)!;
                            const st = tone(n);
                            const hidden = collapsed.has(id);
                            const kidCount = g.childrenOf(id).length;
                            const current = id === g.root.id;
                            const isRelated = layout.related.includes(id);
                            return (
                                <div
                                    key={id}
                                    title={
                                        isRelated
                                            ? t('Linked asset')
                                            : undefined
                                    }
                                    onClick={() => onSelect(id)}
                                    style={{
                                        left: p.x,
                                        top: p.y,
                                        width: W,
                                        height: H,
                                    }}
                                    className={cn(
                                        'group absolute flex cursor-pointer items-center gap-2 rounded-lg border bg-white px-2.5 shadow-sm dark:bg-slate-900',
                                        st === 'down'
                                            ? 'border-red-500 bg-red-50 dark:bg-red-950/50'
                                            : st === 'affected'
                                              ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/40'
                                              : 'border-gray-300 dark:border-slate-600',
                                        current &&
                                            'border-2 ring-4 ring-brand-soft',
                                        current &&
                                            st === 'ok' &&
                                            'border-primary',
                                        selected === id &&
                                            !current &&
                                            'ring-2 ring-primary',
                                    )}
                                >
                                    <AssetIcon
                                        name={n.icon}
                                        className={cn(
                                            'size-7 shrink-0',
                                            st === 'down'
                                                ? 'text-red-600'
                                                : st === 'affected'
                                                  ? 'text-amber-600'
                                                  : 'text-primary',
                                        )}
                                    />
                                    <div className="min-w-0 flex-1 leading-tight">
                                        <div className="truncate text-[13px] font-semibold">
                                            {n.number}
                                        </div>
                                        <div className="truncate text-[11px] text-gray-600 dark:text-slate-400">
                                            {n.name ?? n.summary ?? n.type}
                                        </div>
                                        <div className="truncate text-[10px] text-gray-400">
                                            {st === 'down'
                                                ? t('Not operational')
                                                : st === 'affected'
                                                  ? t('Affected by :number', { number: n.affected_by[0] })
                                                  : isRelated
                                                    ? `${t('Linked')} · ${n.type ?? ''}`
                                                    : n.type}
                                        </div>
                                    </div>
                                    {!current && (
                                        <button
                                            type="button"
                                            title={t('Open card')}
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                openCard(id);
                                            }}
                                            className="absolute -top-2 -right-2 hidden size-6 items-center justify-center rounded-full border border-gray-300 bg-white text-gray-600 shadow-sm group-hover:flex hover:text-gray-900 dark:border-slate-600 dark:bg-slate-800"
                                        >
                                            <ArrowUpRight className="size-3.5" />
                                        </button>
                                    )}
                                    {kidCount > 0 &&
                                        !isRelated &&
                                        (current || !layout.up.has(id)) && (
                                            <button
                                                type="button"
                                                title={
                                                    hidden
                                                        ? t('Expand (:count)', { count: kidCount })
                                                        : t('Collapse')
                                                }
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    toggle(id);
                                                }}
                                                className={cn(
                                                    'absolute -bottom-2.5 left-1/2 flex h-5 min-w-5 -translate-x-1/2 items-center justify-center rounded-full border bg-white px-1 text-[10px] font-semibold shadow-sm dark:bg-slate-800',
                                                    hidden && n.down_below > 0
                                                        ? 'border-red-500 text-red-700'
                                                        : 'border-gray-300 text-gray-600 dark:border-slate-600',
                                                )}
                                            >
                                                {hidden ? `+${kidCount}` : '−'}
                                            </button>
                                        )}
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </div>
    );
}

/* ---------------------------------- Impact --------------------------------- */

/** Wat raakt een storing van dit middel? Alles eronder in één lijst per soort, met de weg ernaartoe. */
function ImpactView({ g }: { g: G }) {
    const r = g.root;
    // Nakomelingen met het pad ernaartoe (breedte eerst = kortste weg)
    const rows = useMemo(() => {
        const out: { n: Node; path: Node[] }[] = [];
        const seen = new Set<number>([r.id]);
        let frontier: { id: number; path: Node[] }[] = [{ id: r.id, path: [] }];
        while (frontier.length) {
            const next: typeof frontier = [];
            for (const f of frontier)
                for (const c of g.childrenOf(f.id)) {
                    if (seen.has(c)) continue;
                    seen.add(c);
                    const n = g.byId.get(c)!;
                    const via =
                        f.id === r.id ? [] : [...f.path, g.byId.get(f.id)!];
                    out.push({ n, path: via });
                    next.push({ id: c, path: via });
                }
            frontier = next;
        }
        return out;
    }, [g, r.id]);
    const groups = useMemo(() => {
        const m = new Map<string, typeof rows>();
        for (const x of rows) {
            const k = x.n.type ?? t('Other');
            m.set(k, [...(m.get(k) ?? []), x]);
        }
        return [...m.entries()];
    }, [rows]);
    // Bovenliggend: waar hangt dit middel van af (dichtstbijzijnde eerst)
    const upstream = useMemo(() => {
        const out: Node[] = [];
        const seen = new Set<number>();
        let frontier = [r.id];
        while (frontier.length) {
            const next: number[] = [];
            for (const f of frontier)
                for (const p of g.parentsOf(f))
                    if (!seen.has(p)) {
                        seen.add(p);
                        out.push(g.byId.get(p)!);
                        next.push(p);
                    }
            frontier = next;
        }
        return out;
    }, [g, r.id]);

    const summary = groups
        .map(([type, list]) => `${list.length} × ${type}`)
        .join(', ');
    return (
        <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div className="rounded-md border border-gray-200 bg-white text-[13px] dark:border-slate-700 dark:bg-slate-900">
                <div
                    className={cn(
                        'border-b px-4 py-3',
                        r.down
                            ? 'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/40'
                            : 'border-gray-200 dark:border-slate-700',
                    )}
                >
                    <div className="flex items-center gap-2 text-[14px] font-semibold">
                        <Zap
                            className={cn(
                                'size-4',
                                r.down ? 'text-red-600' : 'text-primary',
                            )}
                        />
                        {rows.length === 0
                            ? t('Nothing hangs below :number.', { number: r.number })
                            : r.down
                              ? tc(':number is down: :count asset affected|:number is down: :count assets affected', rows.length, { number: r.number })
                              : tc('If :number fails, that affects :count asset|If :number fails, that affects :count assets', rows.length, { number: r.number })}
                    </div>
                    {summary && (
                        <div className="mt-0.5 text-gray-600 dark:text-slate-400">
                            {summary}
                        </div>
                    )}
                </div>
                {groups.map(([type, list]) => (
                    <section
                        key={type}
                        className="border-b border-gray-100 px-4 py-2 last:border-0 dark:border-slate-800"
                    >
                        <Heading>
                            {type} ({list.length})
                        </Heading>
                        <ul className="space-y-0.5">
                            {list.map(({ n, path }) => (
                                <li
                                    key={n.id}
                                    className={cn(
                                        'flex items-center gap-2 rounded px-1.5 py-1',
                                        tone(n) === 'down' &&
                                            'bg-red-50 dark:bg-red-950/30',
                                        tone(n) === 'affected' &&
                                            !r.down &&
                                            'bg-amber-50 dark:bg-amber-950/20',
                                    )}
                                >
                                    <AssetIcon
                                        name={n.icon}
                                        className="size-4 shrink-0 text-gray-500"
                                    />
                                    <button
                                        type="button"
                                        className="font-semibold text-primary hover:underline"
                                        onClick={() => openCard(n.id)}
                                    >
                                        {n.number}
                                    </button>
                                    <span className="truncate text-gray-600 dark:text-slate-400">
                                        {n.name ?? n.summary}
                                    </span>
                                    {path.length > 0 && (
                                        <span className="ml-auto shrink-0 text-[11px] text-gray-400">
                                            {t('via :path', { path: path.map((p) => p.number).join(' → ') })}
                                        </span>
                                    )}
                                    <span
                                        className={cn(
                                            path.length === 0 && 'ml-auto',
                                        )}
                                    >
                                        <StatusPill n={n} />
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
            <aside className="rounded-md border border-gray-200 bg-white text-[13px] dark:border-slate-700 dark:bg-slate-900">
                <div className="border-b border-gray-200 px-4 py-2 font-semibold dark:border-slate-700">
                    {r.number} is afhankelijk van
                </div>
                <ul className="space-y-1 px-4 py-3">
                    {upstream.length === 0 && (
                        <li className="text-gray-500 italic">
                            Nergens van (geen ouders).
                        </li>
                    )}
                    {upstream.map((n) => (
                        <li key={n.id} className="flex items-center gap-2">
                            <AssetIcon
                                name={n.icon}
                                className={cn(
                                    'size-4 shrink-0',
                                    n.down ? 'text-red-600' : 'text-gray-500',
                                )}
                            />
                            <button
                                type="button"
                                className="font-semibold text-primary hover:underline"
                                onClick={() => openCard(n.id)}
                            >
                                {n.number}
                            </button>
                            <span className="truncate text-gray-600">
                                {n.name ?? n.summary}
                            </span>
                            {n.down && (
                                <span className="ml-auto">
                                    <StatusPill n={n} />
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            </aside>
        </div>
    );
}

/* --------------------------------- Minikaart -------------------------------- */

function Preview({
    id,
    current,
    node,
    allFields = false,
}: {
    id: number;
    current: number;
    node?: Node;
    /** Alle velden van de kaart, ook lege (zijbalk van het universum) */
    allFields?: boolean;
}) {
    const [info, setInfo] = useState<Info | null>(null);
    const [closed, setClosed] = useState(false);
    useEffect(() => {
        setInfo(null);
        setClosed(false);
        fetch(`/assets/${id}/info${allFields ? '?alle=1' : ''}`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : null))
            .then(setInfo)
            .catch(() => undefined);
    }, [id, allFields]);
    if (closed) return <div />;
    const st = node ? tone(node) : 'ok';
    const rel = info
        ? (['parent', 'child', 'related'] as const).map(
              (k) => info.related.filter((r) => r.relation === k).length,
          )
        : [0, 0, 0];
    const section = (title: string, children: ReactNode) => (
        <div key={title}>
            <div className="mb-1 text-[11px] font-semibold tracking-wide text-gray-500 uppercase">
                {title}
            </div>
            {children}
        </div>
    );
    return (
        <aside className="sticky top-2 max-h-[calc(100vh-180px)] overflow-auto rounded-md border border-gray-200 bg-white text-[13px] dark:border-slate-700 dark:bg-slate-900">
            <div className="flex items-start gap-3 border-b border-gray-200 px-4 py-3 dark:border-slate-700">
                <AssetIcon
                    name={info?.icon ?? node?.icon ?? null}
                    className={cn(
                        'mt-0.5 size-8 shrink-0',
                        st === 'down'
                            ? 'text-red-600'
                            : st === 'affected'
                              ? 'text-amber-600'
                              : 'text-primary',
                    )}
                />
                <div className="min-w-0 flex-1">
                    <div className="truncate text-[15px] font-bold">
                        {info?.number ?? node?.number ?? '…'}
                    </div>
                    <div className="truncate text-gray-500">
                        {[info?.type, info?.summary]
                            .filter(Boolean)
                            .join(' · ')}
                    </div>
                    <div className="mt-1 flex flex-wrap gap-1">
                        {node && st !== 'ok' ? (
                            <StatusPill n={node} />
                        ) : (
                            <span className="rounded bg-green-100 px-1.5 text-[11px] font-semibold text-green-800 dark:bg-green-950 dark:text-green-300">
                                {t('Operational')}
                            </span>
                        )}
                        {info?.archived && (
                            <span className="rounded bg-gray-200 px-1.5 text-[11px] dark:bg-slate-700">
                                {t('Archived')}
                            </span>
                        )}
                    </div>
                </div>
                <div className="flex shrink-0 gap-0.5">
                    {id !== current && (
                        <button
                            type="button"
                            title={t('Open card')}
                            onClick={() => openCard(id)}
                            className="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-slate-800"
                        >
                            <ArrowUpRight className="size-4" />
                        </button>
                    )}
                    <button
                        type="button"
                        title={t('Close')}
                        onClick={() => setClosed(true)}
                        className="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-slate-800"
                    >
                        <X className="size-4" />
                    </button>
                </div>
            </div>
            {!info ? (
                <p className="px-4 py-3 text-gray-400">{t('Loading…')}</p>
            ) : (
                <div className="space-y-4 px-4 py-3">
                    {node && node.affected_by.length > 0 && !node.down && (
                        <p className="rounded bg-amber-50 px-2 py-1.5 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            Werkt mogelijk niet: {node.affected_by.join(', ')}{' '}
                            erboven{' '}
                            {node.affected_by.length === 1 ? 'is' : 'zijn'} niet
                            operationeel.
                        </p>
                    )}
                    {info.blocks.map((b) =>
                        section(
                            b.title,
                            <dl className="grid grid-cols-[45%_minmax(0,1fr)] gap-x-2 gap-y-1">
                                {b.rows.map(([l, v]) => (
                                    <div key={l} className="contents">
                                        <dt className="text-gray-500">{l}</dt>
                                        <dd className="break-words">{v}</dd>
                                    </div>
                                ))}
                            </dl>,
                        ),
                    )}
                    {section(
                        t('Assigned to'),
                        info.assignments.length === 0 ? (
                            <p className="text-gray-500 italic">
                                {t('Not assigned.')}
                            </p>
                        ) : (
                            <ul className="space-y-1">
                                {info.assignments.map((a) => (
                                    <li key={a.id} className="flex gap-1.5">
                                        {a.kind === 'person' ? (
                                            <UserRound className="mt-0.5 size-3.5 shrink-0 text-gray-400" />
                                        ) : (
                                            <MapPin className="mt-0.5 size-3.5 shrink-0 text-gray-400" />
                                        )}
                                        <span>
                                            {a.label}
                                            {a.sub && (
                                                <span className="block text-[12px] text-gray-500">
                                                    {a.sub}
                                                </span>
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ),
                    )}
                    {section(
                        t('Relations'),
                        <p className="text-gray-700 dark:text-slate-300">
                            {tc(':count parent|:count parents', rel[0])} ·{' '}
                            {tc(':count child|:count children', rel[1])} ·{' '}
                            {t(':count linked', { count: rel[2] })}
                        </p>,
                    )}
                    {section(
                        t('Open tickets (:count)', { count: info.open_tickets.length }),
                        info.open_tickets.length === 0 ? (
                            <p className="text-gray-500 italic">{t('None.')}</p>
                        ) : (
                            <ul className="space-y-0.5">
                                {info.open_tickets.map((tk) => (
                                    <li key={tk.id} className="flex gap-1.5">
                                        <button
                                            type="button"
                                            className="shrink-0 text-primary hover:underline"
                                            onClick={() =>
                                                window.dispatchEvent(
                                                    new CustomEvent('tf:open', {
                                                        detail: `/meldingen/${tk.id}`,
                                                    }),
                                                )
                                            }
                                        >
                                            {tk.number}
                                        </button>
                                        <span className="truncate">
                                            {tk.subject}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ),
                    )}
                    {info.notes &&
                        section(
                            t('Asset notes'),
                            <p className="whitespace-pre-line">{info.notes}</p>,
                        )}
                    <p className="border-t border-gray-100 pt-2 text-[11px] text-gray-400 dark:border-slate-800">
                        {t('Created :created · changed :updated', { created: info.created_at, updated: info.updated_at })}
                    </p>
                </div>
            )}
        </aside>
    );
}
