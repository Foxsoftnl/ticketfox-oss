import { ArrowUpRight, Crosshair, Minus, Plus, RotateCcw } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { PointerEvent as ReactPointerEvent } from 'react';
import { AssetIcon } from '@/components/asset-icon';
import { openCard, tone } from '@/components/assets/asset-tree';
import type { G, Node } from '@/components/assets/asset-tree';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
type Raw = {
    root: number;
    nodes: Node[];
    edges: [number, number][];
    related: number[];
};
type Pos = { x: number; y: number };

const R_NODE = 32;
const R_ROOT = 44;
const MIN_HEIGHT = 420;

/**
 * Universum: het middel in het midden, wat eraan gekoppeld is in een kring eromheen (pijl = ouder → kind, stippellijn =
 * gelijkwaardig gekoppeld). Met + haal je de koppelingen van een bolletje erbij (als manen eromheen), met − klap je ze
 * weer in. Bolletjes zijn te verslepen; slepen op de achtergrond verschuift, scrollen zoomt.
 */
export function UniverseView({
    g,
    selected,
    onSelect,
}: {
    g: G;
    selected: number;
    onSelect: (id: number) => void;
}) {
    // Samengevoegde gegevens: het begin (rond het middel) + wat er met + is bijgehaald
    const [nodes, setNodes] = useState(() => new Map(g.byId));
    const [edges, setEdges] = useState(() => {
        const set = new Set<string>();
        for (const id of g.byId.keys())
            for (const c of g.childrenOf(id)) set.add(`${id}>${c}`);
        return set;
    });
    const [related, setRelated] = useState(
        () => new Map<number, number[]>([[g.root.id, g.related]]),
    );
    const [loaded, setLoaded] = useState(() => new Set([g.root.id]));
    const [expanded, setExpanded] = useState<number[]>([g.root.id]);
    const [busy, setBusy] = useState<number | null>(null);

    const neighbours = (id: number): number[] => {
        const out = new Set<number>();
        for (const e of edges) {
            const [p, c] = e.split('>').map(Number);
            if (p === id) out.add(c);
            if (c === id) out.add(p);
        }
        for (const [a, list] of related) {
            if (a === id) list.forEach((r) => out.add(r));
            else if (list.includes(id)) out.add(a);
        }
        out.delete(id);
        return [...out]
            .filter((n) => nodes.has(n))
            .sort((a, b) =>
                nodes.get(a)!.number.localeCompare(nodes.get(b)!.number),
            );
    };

    // Zichtbare bolletjes: vanaf het middel, alleen via uitgeklapte bolletjes; elk bolletje hangt aan wie hem toonde
    const tree = useMemo(() => {
        const anchor = new Map<number, number | null>([[g.root.id, null]]);
        const order: number[] = [g.root.id];
        const queue = [g.root.id];
        while (queue.length) {
            const id = queue.shift()!;
            if (!expanded.includes(id)) continue;
            for (const n of neighbours(id)) {
                if (anchor.has(n)) continue;
                anchor.set(n, id);
                order.push(n);
                queue.push(n);
            }
        }
        return { anchor, order };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [expanded, nodes, edges, related, g.root.id]);

    // Startplek: kring om het middel; manen in een boog aan de buitenkant van hun planeet (daarna doet het veermodel de rest)
    const seed = useMemo(() => {
        const out = new Map<number, Pos>();
        const place = (id: number, at: Pos, dir: number, isRoot: boolean) => {
            out.set(id, at);
            const here = out.get(id)!;
            const kids = tree.order.filter((k) => tree.anchor.get(k) === id);
            if (!kids.length) return;
            const k = kids.length;
            const span = isRoot
                ? Math.PI * 2
                : Math.min(Math.PI * 1.4, Math.max(Math.PI / 2, k * 0.5));
            const r = isRoot
                ? Math.max(190, (k * 120) / (Math.PI * 2))
                : Math.max(130, (k * 105) / span);
            kids.forEach((kid, j) => {
                const a = isRoot
                    ? -Math.PI / 2 + (j * Math.PI * 2) / k
                    : dir - span / 2 + ((j + 0.5) * span) / k;
                place(
                    kid,
                    {
                        x: here.x + r * Math.cos(a),
                        y: here.y + r * Math.sin(a),
                    },
                    a,
                    false,
                );
            });
        };
        place(g.root.id, { x: 0, y: 0 }, -Math.PI / 2, true);
        return out;
    }, [tree, g.root.id]);

    // Veermodel: bolletjes duwen elkaar weg, lijnen trekken als veren. Slepen of uitklappen = even
    // "opwarmen", daarna komt alles tot rust.
    const sim = useRef(
        new Map<
            number,
            { x: number; y: number; vx: number; vy: number; fixed: boolean }
        >(),
    );
    const alpha = useRef(1);
    const raf = useRef<number | null>(null);
    const [, setFrame] = useState(0);
    const linksRef = useRef<[number, number][]>([]);
    const childLinksRef = useRef<[number, number][]>([]);
    /** Het bolletje dat je nu vasthoudt: dat wijkt nooit; neergezette bolletjes (vast) wel bij een botsing */
    const held = useRef<number | null>(null);
    // Botsen: nooit over elkaar (ruimte voor bolletje + label). Wat je vasthoudt blijft staan, wat het raakt gaat opzij.
    const collide = (list = [...sim.current.entries()]) => {
        const MIN = 125;
        for (let k = 0; k < 3; k++)
            for (let i = 0; i < list.length; i++)
                for (let j = i + 1; j < list.length; j++) {
                    const p = list[i][1];
                    const q = list[j][1];
                    const pHeld = list[i][0] === held.current;
                    const qHeld = list[j][0] === held.current;
                    const dx = q.x - p.x;
                    const dy = q.y - p.y;
                    const d = Math.hypot(dx, dy) || 0.01;
                    if (d >= MIN) continue;
                    const push = MIN - d;
                    const ux = dx / d;
                    const uy = dy / d;

                    if (pHeld) {
                        q.x += ux * push;
                        q.y += uy * push;
                    } else if (qHeld) {
                        p.x -= ux * push;
                        p.y -= uy * push;
                    } else {
                        p.x -= (ux * push) / 2;
                        p.y -= (uy * push) / 2;
                        q.x += (ux * push) / 2;
                        q.y += (uy * push) / 2;
                    }
                }
    };
    const tick = () => {
        const list = [...sim.current.entries()];
        const a = alpha.current;
        for (let i = 0; i < list.length; i++)
            for (let j = i + 1; j < list.length; j++) {
                const p = list[i][1];
                const q = list[j][1];
                let dx = q.x - p.x;
                let dy = q.y - p.y;
                if (!dx && !dy) {
                    dx = Math.random() - 0.5;
                    dy = Math.random() - 0.5;
                }
                const d2 = Math.max(dx * dx + dy * dy, 400);
                const d = Math.sqrt(d2);
                // Afstoten, extra sterk dichtbij (ruimte voor het label)
                const f = (14000 / d2 + (d < 150 ? (150 - d) * 0.08 : 0)) * a;
                p.vx -= (dx / d) * f;
                p.vy -= (dy / d) * f;
                q.vx += (dx / d) * f;
                q.vy += (dy / d) * f;
            }
        // Ouder boven, kind eronder: een kind wordt onder zijn ouder geduwd (zo zie je meteen wie boven wie staat)
        for (const [ia, ib] of childLinksRef.current) {
            const p = sim.current.get(ia);
            const q = sim.current.get(ib);
            if (!p || !q) continue;
            const gap = q.y - p.y;
            if (gap < 110) {
                const f = (110 - gap) * 0.06 * a;
                q.vy += f;
                p.vy -= f;
            }
        }
        for (const [ia, ib] of linksRef.current) {
            const p = sim.current.get(ia);
            const q = sim.current.get(ib);
            if (!p || !q) continue;
            const dx = q.x - p.x;
            const dy = q.y - p.y;
            const d = Math.hypot(dx, dy) || 1;
            const L = ia === g.root.id || ib === g.root.id ? 190 : 150;
            const f = (d - L) * 0.05 * a;
            p.vx += (dx / d) * f;
            p.vy += (dy / d) * f;
            q.vx -= (dx / d) * f;
            q.vy -= (dy / d) * f;
        }
        for (const [, p] of list) {
            // Zwak naar het midden, zodat niets wegdrijft
            p.vx -= p.x * 0.008 * a;
            p.vy -= p.y * 0.008 * a;
            p.vx *= 0.6;
            p.vy *= 0.6;
            if (!p.fixed) {
                p.x += p.vx;
                p.y += p.vy;
            }
        }
        collide(list);
        alpha.current = Math.max(0, a * 0.985);
    };
    const loop = () => {
        tick();
        setFrame((f) => f + 1);
        raf.current = alpha.current > 0.02 ? requestAnimationFrame(loop) : null;
        // Na uitklappen/openen: als het rustig wordt alles in beeld
        if (fitAfter.current && alpha.current < 0.15) {
            fitAfter.current = false;
            fit();
        }
    };
    const heat = (to = 1) => {
        alpha.current = Math.max(alpha.current, to);
        if (raf.current === null) raf.current = requestAnimationFrame(loop);
    };
    useEffect(
        () => () => {
            if (raf.current !== null) cancelAnimationFrame(raf.current);
            // Losgekoppeld (ook even in de ontwikkelmodus): lus is gestopt, dus bij terugkomst opnieuw kunnen starten
            raf.current = null;
        },
        [],
    );
    // Nieuwe bolletjes op hun startplek (vanaf hun planeet), verdwenen bolletjes eruit
    useEffect(() => {
        for (const id of [...sim.current.keys()])
            if (!seed.has(id)) sim.current.delete(id);
        for (const [id, at] of seed) {
            if (sim.current.has(id)) continue;
            const anchor = tree.anchor.get(id);
            const base = anchor != null ? sim.current.get(anchor) : null;
            const from = anchor != null ? seed.get(anchor) : null;
            const x = base && from ? base.x + (at.x - from.x) : at.x;
            const y = base && from ? base.y + (at.y - from.y) : at.y;
            sim.current.set(id, { x, y, vx: 0, vy: 0, fixed: false });
        }
        fitAfter.current = true;
        heat(0.8);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [seed]);
    const pos = new Map<number, Pos>(
        [...sim.current].map(([id, p]) => [id, { x: p.x, y: p.y }]),
    );

    // Weergave (verschuiven/zoomen)
    const box = useRef<HTMLDivElement>(null);
    // Zo hoog als er ruimte is tot onderaan het scherm, niet in een klein vast vlak
    const [height, setHeight] = useState(560);
    const heightRef = useRef(560);
    heightRef.current = height;
    useEffect(() => {
        const measure = () => {
            const top = box.current?.getBoundingClientRect().top ?? 300;
            setHeight(
                Math.max(MIN_HEIGHT, Math.round(window.innerHeight - top - 24)),
            );
        };
        measure();
        window.addEventListener('resize', measure);
        return () => window.removeEventListener('resize', measure);
    }, []);
    const [view, setView] = useState({ x: 0, y: 280, s: 1 });
    const center = () => {
        const w = box.current?.clientWidth ?? 800;
        setView({ x: w / 2, y: heightRef.current / 2, s: 1 });
    };
    // Alles in beeld: inzoomen/uitzoomen en centreren zodat alle bolletjes (met label) passen
    const fit = () => {
        const w = box.current?.clientWidth ?? 800;
        const pts = [...sim.current.values()];
        if (!pts.length) return center();
        const minX = Math.min(...pts.map((p) => p.x)) - 90;
        const maxX = Math.max(...pts.map((p) => p.x)) + 90;
        const minY = Math.min(...pts.map((p) => p.y)) - 60;
        const maxY = Math.max(...pts.map((p) => p.y)) + 90;
        const sc = Math.min(
            1.2,
            Math.max(
                0.3,
                Math.min(w / (maxX - minX), heightRef.current / (maxY - minY)),
            ),
        );
        setView({
            s: sc,
            x: w / 2 - ((minX + maxX) / 2) * sc,
            y: heightRef.current / 2 - ((minY + maxY) / 2) * sc,
        });
    };
    const fitAfter = useRef(false);
    useEffect(center, []);
    useEffect(() => {
        const el = box.current;
        if (!el) return;
        // Scrollen = zoomen rond de muis (niet de pagina laten scrollen)
        const onWheel = (e: WheelEvent) => {
            e.preventDefault();
            const rect = el.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            const my = e.clientY - rect.top;
            setView((v) => {
                const s = Math.min(
                    2.5,
                    Math.max(0.3, v.s * (e.deltaY < 0 ? 1.1 : 0.9)),
                );
                return {
                    s,
                    x: mx - ((mx - v.x) * s) / v.s,
                    y: my - ((my - v.y) * s) / v.s,
                };
            });
        };
        el.addEventListener('wheel', onWheel, { passive: false });
        return () => el.removeEventListener('wheel', onWheel);
    }, []);

    // Slepen: achtergrond = verschuiven, bolletje = meeslepen (de rest reageert); zonder te bewegen = selecteren
    const drag = useRef<{
        id: number | null;
        sx: number;
        sy: number;
        ox: number;
        oy: number;
        moved: boolean;
    } | null>(null);
    const down = (e: ReactPointerEvent, id: number | null) => {
        e.stopPropagation();
        (e.currentTarget as Element).setPointerCapture?.(e.pointerId);
        const start = id === null ? { x: view.x, y: view.y } : pos.get(id)!;
        drag.current = {
            id,
            sx: e.clientX,
            sy: e.clientY,
            ox: start.x,
            oy: start.y,
            moved: false,
        };
    };
    const move = (e: ReactPointerEvent) => {
        const d = drag.current;
        if (!d) return;
        const dx = e.clientX - d.sx;
        const dy = e.clientY - d.sy;
        if (Math.abs(dx) + Math.abs(dy) > 4) d.moved = true;
        if (!d.moved) return;
        if (d.id === null) {
            setView((v) => ({ ...v, x: d.ox + dx, y: d.oy + dy }));
            return;
        }
        const p = sim.current.get(d.id);
        if (!p) return;
        held.current = d.id;
        p.fixed = true;
        p.x = d.ox + dx / view.s;
        p.y = d.oy + dy / view.s;
        p.vx = 0;
        p.vy = 0;
        // Alleen wat je raakt schuift opzij; de rest blijft staan (geen veermodel tijdens slepen)
        alpha.current = 0;
        collide();
        setFrame((f) => f + 1);
    };
    const up = () => {
        const d = drag.current;
        drag.current = null;
        held.current = null;
        if (!d || d.id === null) return;
        if (!d.moved) {
            onSelect(d.id);
            return;
        }
        // Loslaten = neerzetten: het bolletje blijft precies hier staan en alles staat meteen stil (niet naveren)
        const p = sim.current.get(d.id);
        if (p) p.fixed = true;
        for (const q of sim.current.values()) {
            q.vx = 0;
            q.vy = 0;
        }
        alpha.current = 0;
        setFrame((f) => f + 1);
    };

    // + : koppelingen van dit bolletje erbij halen (zo nodig eerst ophalen); − : weer inklappen (ook wat eronder hing)
    const expand = async (id: number) => {
        if (!loaded.has(id)) {
            setBusy(id);
            const raw = (await fetch(`/assets/${id}/boom`, {
                headers: { Accept: 'application/json' },
            })
                .then((r) => (r.ok ? r.json() : null))
                .catch(() => null)) as Raw | null;
            setBusy(null);
            if (raw) {
                setNodes((m) => {
                    const n = new Map(m);
                    raw.nodes.forEach((x) => n.set(x.id, x));
                    return n;
                });
                setEdges((s) => {
                    const n = new Set(s);
                    raw.edges.forEach(([p, c]) => n.add(`${p}>${c}`));
                    return n;
                });
                setRelated((m) => new Map(m).set(id, raw.related));
            }
            setLoaded((s) => new Set(s).add(id));
        }
        setExpanded((e) => [...e, id]);
    };
    const collapse = (id: number) => {
        const drop = new Set([id]);
        let grew = true;
        while (grew) {
            grew = false;
            for (const [k, a] of tree.anchor)
                if (a !== null && drop.has(a) && !drop.has(k)) {
                    drop.add(k);
                    grew = true;
                }
        }
        setExpanded((e) =>
            e
                .filter((x) => !drop.has(x) || x === g.root.id)
                .filter((x) => x !== id),
        );
    };

    const visible = tree.order.filter((id) => pos.has(id));
    const lines: { a: number; b: number; kind: 'child' | 'related' }[] = [];
    for (const e of edges) {
        const [p, c] = e.split('>').map(Number);
        if (pos.has(p) && pos.has(c)) lines.push({ a: p, b: c, kind: 'child' });
    }
    for (const [a, list] of related)
        for (const b of list)
            if (pos.has(a) && pos.has(b) && a < b + Number.MAX_SAFE_INTEGER)
                lines.push({ a, b, kind: 'related' });
    linksRef.current = lines.map((l) => [l.a, l.b]);
    childLinksRef.current = lines
        .filter((l) => l.kind === 'child')
        .map((l) => [l.a, l.b]);

    return (
        <div className="space-y-2">
            <div className="flex items-center justify-end gap-2 text-[12px]">
                <span className="mr-auto text-gray-500 dark:text-slate-400">
                    Pijl = ouder → kind · lijn zonder pijl = gekoppeld · rode
                    stippellijn = storing loopt door
                </span>
                <button
                    type="button"
                    onClick={fit}
                    className="inline-flex items-center gap-1 rounded border border-gray-300 px-2 py-0.5 whitespace-nowrap hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    <Crosshair className="size-3.5" /> {t('Fit everything')}
                </button>
                <button
                    type="button"
                    onClick={() => {
                        for (const [id, at] of seed)
                            sim.current.set(id, {
                                ...at,
                                vx: 0,
                                vy: 0,
                                fixed: false,
                            });
                        fitAfter.current = true;
                        heat(1);
                    }}
                    className="inline-flex items-center gap-1 rounded border border-gray-300 px-2 py-0.5 whitespace-nowrap hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    <RotateCcw className="size-3.5" /> Opnieuw schikken
                </button>
            </div>
            <div
                ref={box}
                onPointerDown={(e) => down(e, null)}
                onPointerMove={move}
                onPointerUp={up}
                className="relative cursor-grab touch-none overflow-hidden rounded-md bg-gray-50 select-none active:cursor-grabbing dark:bg-slate-950"
                style={{ height }}
            >
                <div
                    className="absolute top-0 left-0 origin-top-left"
                    style={{
                        transform: `translate(${view.x}px, ${view.y}px) scale(${view.s})`,
                    }}
                >
                    <svg
                        className="absolute overflow-visible"
                        style={{ left: 0, top: 0 }}
                        width={1}
                        height={1}
                    >
                        <defs>
                            <marker
                                id="tf-uni-arrow"
                                viewBox="0 0 10 10"
                                refX="9"
                                refY="5"
                                markerWidth={13 / Math.min(1, view.s)}
                                markerHeight={13 / Math.min(1, view.s)}
                                markerUnits="userSpaceOnUse"
                                orient="auto"
                            >
                                <path d="M0,0 L10,5 L0,10 z" fill="#64748b" />
                            </marker>
                            <marker
                                id="tf-uni-arrow-red"
                                viewBox="0 0 10 10"
                                refX="9"
                                refY="5"
                                markerWidth={13 / Math.min(1, view.s)}
                                markerHeight={13 / Math.min(1, view.s)}
                                markerUnits="userSpaceOnUse"
                                orient="auto"
                            >
                                <path d="M0,0 L10,5 L0,10 z" fill="#ef4444" />
                            </marker>
                        </defs>
                        {lines.map(({ a, b, kind }) => {
                            const p = pos.get(a)!;
                            const q = pos.get(b)!;
                            const len = Math.hypot(q.x - p.x, q.y - p.y) || 1;
                            const ra = a === g.root.id ? R_ROOT : R_NODE;
                            const rb = (b === g.root.id ? R_ROOT : R_NODE) + 3;
                            const x1 = p.x + ((q.x - p.x) / len) * ra;
                            const y1 = p.y + ((q.y - p.y) / len) * ra;
                            const x2 = q.x - ((q.x - p.x) / len) * rb;
                            const y2 = q.y - ((q.y - p.y) / len) * rb;
                            const parent = nodes.get(a)!;
                            const broken =
                                kind === 'child' &&
                                (parent.down || parent.affected_by.length > 0);
                            return (
                                <line
                                    key={`${kind}-${a}-${b}`}
                                    x1={x1}
                                    y1={y1}
                                    x2={x2}
                                    y2={y2}
                                    strokeWidth={
                                        (broken ? 2 : 1.6) / Math.min(1, view.s)
                                    }
                                    strokeDasharray={broken ? '5 4' : undefined}
                                    markerEnd={
                                        kind === 'child'
                                            ? `url(#${broken ? 'tf-uni-arrow-red' : 'tf-uni-arrow'})`
                                            : undefined
                                    }
                                    className={
                                        broken
                                            ? 'stroke-red-500'
                                            : 'stroke-gray-400 dark:stroke-slate-500'
                                    }
                                />
                            );
                        })}
                    </svg>
                    {visible.map((id) => {
                        const n = nodes.get(id)!;
                        const p = pos.get(id)!;
                        const isRoot = id === g.root.id;
                        const r = isRoot ? R_ROOT : R_NODE;
                        const st = tone(n);
                        const open = expanded.includes(id);
                        // + alleen als er nog iets te tonen is: koppelingen van dit middel die nog niet in beeld zijn
                        const shown = neighbours(id).filter((x) =>
                            tree.anchor.has(x),
                        ).length;
                        const total = loaded.has(id)
                            ? neighbours(id).length
                            : Math.max(
                                  neighbours(id).length,
                                  n.parents +
                                      n.children +
                                      (n.related_count ?? 0),
                              );
                        const more = !isRoot && !open && total > shown;

                        return (
                            <div
                                key={id}
                                className="group absolute"
                                style={{
                                    left: p.x - r,
                                    top: p.y - r,
                                    width: r * 2,
                                }}
                            >
                                <div
                                    onPointerDown={(e) => down(e, id)}
                                    onDoubleClick={() =>
                                        !isRoot && openCard(id)
                                    }
                                    title={[
                                        n.number,
                                        n.name ?? n.summary,
                                        n.type,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                    className={cn(
                                        'relative flex cursor-pointer items-center justify-center rounded-full border bg-white shadow-sm dark:bg-slate-900',
                                        st === 'down'
                                            ? 'border-red-500 bg-red-50 dark:bg-red-950/50'
                                            : st === 'affected'
                                              ? 'border-amber-400 bg-amber-50 dark:bg-amber-950/40'
                                              : 'border-gray-300 dark:border-slate-600',
                                        isRoot &&
                                            'border-4 ring-4 ring-brand-soft',
                                        isRoot &&
                                            st === 'ok' &&
                                            'border-primary',
                                        selected === id &&
                                            !isRoot &&
                                            'ring-2 ring-primary',
                                    )}
                                    style={{ width: r * 2, height: r * 2 }}
                                >
                                    <AssetIcon
                                        name={n.icon}
                                        className={cn(
                                            isRoot ? 'size-10' : 'size-7',
                                            st === 'down'
                                                ? 'text-red-600'
                                                : st === 'affected'
                                                  ? 'text-amber-600'
                                                  : 'text-primary',
                                        )}
                                    />
                                    {!isRoot && (
                                        <button
                                            type="button"
                                            title={t('Open in a new tab')}
                                            onPointerDown={(e) =>
                                                e.stopPropagation()
                                            }
                                            onClick={() => openCard(id)}
                                            // Vast op de rand (rechtsboven), niet over het icoon
                                            style={{
                                                top: -6,
                                                right: -6,
                                                left: 'auto',
                                                bottom: 'auto',
                                            }}
                                            className="absolute flex size-6 items-center justify-center rounded-full border border-gray-300 bg-white text-gray-600 shadow-sm hover:text-primary dark:border-slate-600 dark:bg-slate-800"
                                        >
                                            <ArrowUpRight className="size-3.5" />
                                        </button>
                                    )}
                                    {(more ||
                                        (open &&
                                            !isRoot &&
                                            tree.order.some(
                                                (k) =>
                                                    tree.anchor.get(k) === id,
                                            ))) && (
                                        <button
                                            type="button"
                                            title={
                                                open
                                                    ? t('Collapse')
                                                    : t('Show links of this item')
                                            }
                                            onPointerDown={(e) =>
                                                e.stopPropagation()
                                            }
                                            onClick={() =>
                                                open
                                                    ? collapse(id)
                                                    : void expand(id)
                                            }
                                            // Vast op de rand (rechtsonder), niet over het icoon
                                            style={{
                                                bottom: -6,
                                                right: -6,
                                                top: 'auto',
                                                left: 'auto',
                                            }}
                                            className={cn(
                                                'absolute flex size-6 items-center justify-center rounded-full border bg-white shadow-sm dark:bg-slate-800',
                                                n.down_below > 0 && !open
                                                    ? 'border-red-500 text-red-600'
                                                    : 'border-gray-300 text-gray-600 hover:text-primary dark:border-slate-600',
                                            )}
                                        >
                                            {busy === id ? (
                                                '…'
                                            ) : open ? (
                                                <Minus className="size-3.5" />
                                            ) : (
                                                <Plus className="size-3.5" />
                                            )}
                                        </button>
                                    )}
                                </div>
                                {/* Licht label onder het bolletje: nummer en naam (volledig bij aanwijzen en in het voorbeeld) */}
                                <div className="pointer-events-none absolute left-1/2 mt-1 w-40 -translate-x-1/2 text-center leading-tight">
                                    <div
                                        className={cn(
                                            'truncate text-[12px] font-semibold',
                                            isRoot && 'text-[13px]',
                                        )}
                                    >
                                        <span className="rounded bg-gray-50 box-decoration-clone px-1.5 py-px dark:bg-slate-950">
                                            {n.number}
                                        </span>
                                    </div>
                                    <div className="truncate text-[11px] text-gray-500 dark:text-slate-400">
                                        <span className="rounded bg-gray-50 box-decoration-clone px-1.5 py-px dark:bg-slate-950">
                                            {n.name ?? n.summary ?? n.type}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}
