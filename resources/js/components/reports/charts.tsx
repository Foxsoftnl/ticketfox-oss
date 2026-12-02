import { useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

import { intlLocale, t } from '@/lib/i18n';
/* ------------------------------------------------------------------ */
/* Lichte SVG-grafieken voor rapportages (geen externe bibliotheek).   */
/* Kleuren: gevalideerd categorisch palet (vaste volgorde, licht/donker */
/* apart), één reeks in de huisstijlkleur.                              */
/* ------------------------------------------------------------------ */

export type Split = { key: string; label: string };
export type Row = {
    key: string;
    label: string;
    values: Record<string, number | null>;
    total: number | null;
};
export type Result = {
    measure: { key: string; label: string; format: string; additive: boolean };
    groupLabel: string;
    splitLabel: string | null;
    splits: Split[];
    rows: Row[];
    total: number | null;
    note: string | null;
};

const LIGHT = [
    '#2a78d6',
    '#eb6834',
    '#1baf7a',
    '#eda100',
    '#e87ba4',
    '#008300',
    '#6250d6',
    '#e34948',
];
const DARK = [
    '#3987e5',
    '#d95926',
    '#199e70',
    '#c98500',
    '#d55181',
    '#0ca30c',
    '#9085e9',
    '#e66767',
];
const OTHER = { light: '#9a9993', dark: '#73726c' };

function useDark() {
    const [dark, setDark] = useState(() =>
        document.documentElement.classList.contains('dark'),
    );
    useEffect(() => {
        const o = new MutationObserver(() =>
            setDark(document.documentElement.classList.contains('dark')),
        );
        o.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });
        return () => o.disconnect();
    }, []);
    return dark;
}

/** Kleur per splitsing: vaste volgorde, "Overig" altijd grijs, één reeks = huisstijl. */
export function useSeriesColors(splits: Split[]) {
    const dark = useDark();
    return useMemo(() => {
        const pal = dark ? DARK : LIGHT;
        const map: Record<string, string> = {};
        if (splits.length === 0) {
            map._ = 'var(--primary)';
            return map;
        }
        let i = 0;
        for (const s of splits)
            map[s.key] =
                s.key === '__other'
                    ? dark
                        ? OTHER.dark
                        : OTHER.light
                    : pal[i++ % pal.length];
        return map;
    }, [splits, dark]);
}

export function formatValue(
    v: number | null | undefined,
    format: string,
    money?: (n: number) => string,
): string {
    if (v === null || v === undefined) return '–';
    switch (format) {
        case 'int':
            return Math.round(v).toLocaleString(intlLocale());
        case 'pct':
            return `${v.toLocaleString(intlLocale(), { maximumFractionDigits: 1 })}%`;
        case 'stars':
            return `${v.toLocaleString(intlLocale(), { minimumFractionDigits: 1, maximumFractionDigits: 1 })} ★`;
        case 'hours':
            return t(':value h', { value: v.toLocaleString(intlLocale(), { maximumFractionDigits: 1 }) });
        case 'days':
            return t(':value d', { value: v.toLocaleString(intlLocale(), { maximumFractionDigits: 1 }) });
        case 'money':
            return money
                ? money(v)
                : v.toLocaleString(intlLocale(), { minimumFractionDigits: 2 });
        default:
            return v.toLocaleString(intlLocale());
    }
}

/** Mooie asverdeling (0 … max in 4–5 stappen). */
function niceTicks(max: number, integer = false): number[] {
    if (max <= 0) return [0, 1];
    const raw = max / 4;
    const mag = Math.pow(10, Math.floor(Math.log10(raw)));
    let step =
        [1, 2, 2.5, 5, 10].map((m) => m * mag).find((s) => s >= raw) ??
        10 * mag;
    // Aantallen: alleen hele stappen (geen "0, 0, 1, 1")
    if (integer) step = Math.max(1, Math.ceil(step));
    const out: number[] = [];
    for (let t = 0; t <= max + step * 0.001; t += step)
        out.push(Number(t.toFixed(6)));
    if (out[out.length - 1] < max)
        out.push(Number((out[out.length - 1] + step).toFixed(6)));
    return out;
}

function useWidth() {
    const ref = useRef<HTMLDivElement>(null);
    const [w, setW] = useState(800);
    useEffect(() => {
        if (!ref.current) return;
        const o = new ResizeObserver(([e]) =>
            setW(Math.max(280, Math.floor(e.contentRect.width))),
        );
        o.observe(ref.current);
        return () => o.disconnect();
    }, []);
    return [ref, w] as const;
}

type Tip = { x: number; y: number; content: ReactNode } | null;

function Tooltip({ tip }: { tip: Tip }) {
    if (!tip) return null;
    return (
        <div
            className="pointer-events-none absolute z-10 max-w-72 -translate-x-1/2 -translate-y-full rounded border border-gray-200 bg-white px-2.5 py-1.5 text-[12px] shadow-md dark:border-slate-700 dark:bg-slate-900"
            style={{ left: tip.x, top: tip.y - 8 }}
        >
            {tip.content}
        </div>
    );
}

function TipBody({
    title,
    lines,
}: {
    title: string;
    lines: { color?: string; label: string; value: string }[];
}) {
    return (
        <>
            <div className="mb-0.5 font-semibold text-gray-900 dark:text-slate-100">
                {title}
            </div>
            {lines.map((l, i) => (
                <div key={i} className="flex items-center gap-1.5">
                    {l.color && (
                        <span
                            className="inline-block size-2 shrink-0 rounded-sm"
                            style={{ background: l.color }}
                        />
                    )}
                    <span className="text-gray-600 dark:text-slate-400">
                        {l.label}
                    </span>
                    <span className="ml-auto pl-3 font-medium text-gray-900 tabular-nums dark:text-slate-100">
                        {l.value}
                    </span>
                </div>
            ))}
        </>
    );
}

export function Legend({
    splits,
    colors,
}: {
    splits: Split[];
    colors: Record<string, string>;
}) {
    if (splits.length < 2) return null;
    return (
        <div className="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-[12px] text-gray-700 dark:text-slate-300">
            {splits.map((s) => (
                <span key={s.key} className="flex items-center gap-1.5">
                    <span
                        className="inline-block size-2.5 rounded-sm"
                        style={{ background: colors[s.key] }}
                    />
                    {s.label}
                </span>
            ))}
        </div>
    );
}

type ChartProps = {
    result: Result;
    stacked: boolean;
    vertical: boolean;
    fmt: (v: number | null) => string;
    onPick: (groupKey: string, splitKey: string | null) => void;
};

const keysOf = (r: Result) =>
    r.splits.length ? r.splits.map((s) => s.key) : ['_'];
const labelOf = (r: Result, k: string) =>
    r.splits.find((s) => s.key === k)?.label ?? r.measure.label;

/** Staafdiagram: liggend (categorieën met lange namen) of staand (tijd), gestapeld of naast elkaar. */
export function BarChart({
    result,
    stacked,
    vertical,
    fmt,
    onPick,
}: ChartProps) {
    const [ref, width] = useWidth();
    const [tip, setTip] = useState<Tip>(null);
    const colors = useSeriesColors(result.splits);
    const keys = keysOf(result);
    const rows = result.rows;
    const val = (r: Row, k: string) => Math.max(0, r.values[k] ?? 0);
    const max = Math.max(
        0,
        ...rows.map((r) =>
            stacked
                ? keys.reduce((s, k) => s + val(r, k), 0)
                : Math.max(0, ...keys.map((k) => val(r, k))),
        ),
    );
    const ticks = niceTicks(max, result.measure.format === 'int');
    const top = ticks[ticks.length - 1] || 1;
    const multi = !stacked && keys.length > 1;
    const tipLines = (r: Row) =>
        keys.map((k) => ({
            color: colors[k],
            label: labelOf(result, k),
            value: fmt(r.values[k] ?? null),
        }));

    if (!vertical) {
        // Liggend: labels links
        const labelW = Math.min(260, Math.max(90, width * 0.3));
        const band = multi ? Math.max(22, keys.length * 9 + 8) : 26;
        const plotW = width - labelW - 56;
        const h = rows.length * band + 24;
        const x = (v: number) => (v / top) * plotW;
        return (
            <div ref={ref} className="relative">
                <svg width={width} height={h} className="block">
                    {ticks.map((t) => (
                        <g key={t} transform={`translate(${labelW + x(t)},0)`}>
                            <line
                                y1={0}
                                y2={h - 20}
                                className="stroke-gray-200 dark:stroke-slate-700"
                                strokeDasharray={t === 0 ? undefined : '2 3'}
                            />
                            <text
                                y={h - 6}
                                textAnchor="middle"
                                className="fill-gray-500 text-[11px] dark:fill-slate-400"
                            >
                                {fmt(t)}
                            </text>
                        </g>
                    ))}
                    {rows.map((r, i) => {
                        const y0 = i * band;
                        let acc = 0;
                        return (
                            <g
                                key={r.key}
                                onMouseMove={(e) => {
                                    const b = (
                                        e.currentTarget
                                            .ownerSVGElement as SVGSVGElement
                                    ).getBoundingClientRect();
                                    setTip({
                                        x: e.clientX - b.left,
                                        y: e.clientY - b.top,
                                        content: (
                                            <TipBody
                                                title={r.label}
                                                lines={tipLines(r)}
                                            />
                                        ),
                                    });
                                }}
                                onMouseLeave={() => setTip(null)}
                                className="cursor-pointer"
                            >
                                <rect
                                    x={0}
                                    y={y0}
                                    width={width}
                                    height={band}
                                    className="fill-transparent hover:fill-gray-100/70 dark:hover:fill-slate-800/60"
                                    onClick={() => onPick(r.key, null)}
                                />
                                <text
                                    x={labelW - 8}
                                    y={y0 + band / 2 + 4}
                                    textAnchor="end"
                                    className="pointer-events-none fill-gray-700 text-[12px] dark:fill-slate-300"
                                >
                                    {r.label.length > 34
                                        ? r.label.slice(0, 33) + '…'
                                        : r.label}
                                </text>
                                {keys.map((k, j) => {
                                    const v = val(r, k);
                                    const bh = multi
                                        ? Math.max(
                                              5,
                                              (band - 8) / keys.length - 2,
                                          )
                                        : 16;
                                    const by = multi
                                        ? y0 + 4 + j * (bh + 2)
                                        : y0 + (band - 16) / 2;
                                    const bx = labelW + (stacked ? x(acc) : 0);
                                    const bw = x(v);
                                    if (stacked) acc += v;
                                    return bw > 0 ? (
                                        <rect
                                            key={k}
                                            x={bx + (stacked && j > 0 ? 1 : 0)}
                                            y={by}
                                            width={Math.max(
                                                1,
                                                bw - (stacked && j > 0 ? 1 : 0),
                                            )}
                                            height={bh}
                                            rx={2}
                                            fill={colors[k]}
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                onPick(
                                                    r.key,
                                                    k === '_' ? null : k,
                                                );
                                            }}
                                        />
                                    ) : null;
                                })}
                                {!multi && (
                                    <text
                                        x={
                                            labelW +
                                            x(
                                                stacked
                                                    ? keys.reduce(
                                                          (s, k) =>
                                                              s + val(r, k),
                                                          0,
                                                      )
                                                    : val(r, keys[0]),
                                            ) +
                                            6
                                        }
                                        y={y0 + band / 2 + 4}
                                        className="pointer-events-none fill-gray-600 text-[11px] tabular-nums dark:fill-slate-400"
                                    >
                                        {fmt(
                                            stacked
                                                ? (r.total ?? null)
                                                : (r.values[keys[0]] ?? null),
                                        )}
                                    </text>
                                )}
                            </g>
                        );
                    })}
                </svg>
                <Tooltip tip={tip} />
            </div>
        );
    }

    // Staand: tijd of weinig categorieën
    const h = 300;
    const left = 52;
    const bottom = 46;
    const plotH = h - bottom - 10;
    const plotW = width - left - 8;
    const band = plotW / Math.max(1, rows.length);
    const y = (v: number) => (v / top) * plotH;
    const showEvery = Math.ceil(rows.length / Math.max(1, plotW / 64));
    return (
        <div ref={ref} className="relative">
            <svg width={width} height={h} className="block">
                {ticks.map((t) => (
                    <g key={t} transform={`translate(0,${10 + plotH - y(t)})`}>
                        <line
                            x1={left}
                            x2={width - 8}
                            className="stroke-gray-200 dark:stroke-slate-700"
                            strokeDasharray={t === 0 ? undefined : '2 3'}
                        />
                        <text
                            x={left - 6}
                            y={4}
                            textAnchor="end"
                            className="fill-gray-500 text-[11px] dark:fill-slate-400"
                        >
                            {fmt(t)}
                        </text>
                    </g>
                ))}
                {rows.map((r, i) => {
                    const x0 = left + i * band;
                    const inner = Math.min(
                        band * 0.7,
                        multi ? 18 * keys.length : 36,
                    );
                    const bw = multi ? inner / keys.length : inner;
                    let acc = 0;
                    return (
                        <g
                            key={r.key}
                            className="cursor-pointer"
                            onMouseMove={(e) => {
                                const b = (
                                    e.currentTarget
                                        .ownerSVGElement as SVGSVGElement
                                ).getBoundingClientRect();
                                setTip({
                                    x: x0 + band / 2,
                                    y: e.clientY - b.top,
                                    content: (
                                        <TipBody
                                            title={r.label}
                                            lines={tipLines(r)}
                                        />
                                    ),
                                });
                            }}
                            onMouseLeave={() => setTip(null)}
                        >
                            <rect
                                x={x0}
                                y={10}
                                width={band}
                                height={plotH}
                                className="fill-transparent hover:fill-gray-100/70 dark:hover:fill-slate-800/60"
                                onClick={() => onPick(r.key, null)}
                            />
                            {keys.map((k, j) => {
                                const v = val(r, k);
                                const bh = y(v);
                                const bx = multi
                                    ? x0 + (band - inner) / 2 + j * bw
                                    : x0 + (band - inner) / 2;
                                const by =
                                    10 + plotH - (stacked ? y(acc) : 0) - bh;
                                if (stacked) acc += v;
                                return bh > 0 ? (
                                    <rect
                                        key={k}
                                        x={bx + (multi ? 1 : 0)}
                                        y={by}
                                        width={Math.max(
                                            1,
                                            bw - (multi ? 2 : 0),
                                        )}
                                        height={Math.max(
                                            1,
                                            bh - (stacked && j > 0 ? 1 : 0),
                                        )}
                                        rx={2}
                                        fill={colors[k]}
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            onPick(r.key, k === '_' ? null : k);
                                        }}
                                    />
                                ) : null;
                            })}
                            {i % showEvery === 0 && (
                                <text
                                    x={x0 + band / 2}
                                    y={h - bottom + 16}
                                    textAnchor="middle"
                                    className="pointer-events-none fill-gray-600 text-[11px] dark:fill-slate-400"
                                >
                                    {r.label.length > 14
                                        ? r.label.slice(0, 13) + '…'
                                        : r.label}
                                </text>
                            )}
                        </g>
                    );
                })}
            </svg>
            <Tooltip tip={tip} />
        </div>
    );
}

/** Lijngrafiek (tijd): één lijn per splitsing, crosshair met alle waarden. */
export function LineChart({
    result,
    fmt,
    onPick,
}: Omit<ChartProps, 'stacked' | 'vertical'>) {
    const [ref, width] = useWidth();
    const [hover, setHover] = useState<number | null>(null);
    const colors = useSeriesColors(result.splits);
    const keys = keysOf(result);
    const rows = result.rows;
    const h = 300;
    const left = 52;
    const bottom = 46;
    const plotH = h - bottom - 10;
    const plotW = width - left - 16;
    const max = Math.max(
        0,
        ...rows.flatMap((r) => keys.map((k) => r.values[k] ?? 0)),
    );
    const ticks = niceTicks(max, result.measure.format === 'int');
    const top = ticks[ticks.length - 1] || 1;
    const x = (i: number) =>
        left + (rows.length <= 1 ? plotW / 2 : (i / (rows.length - 1)) * plotW);
    const y = (v: number) => 10 + plotH - (v / top) * plotH;
    const showEvery = Math.ceil(rows.length / Math.max(1, plotW / 64));
    const hovered = hover !== null ? rows[hover] : null;

    return (
        <div ref={ref} className="relative">
            <svg
                width={width}
                height={h}
                className="block cursor-pointer"
                onMouseMove={(e) => {
                    const b = e.currentTarget.getBoundingClientRect();
                    const px = e.clientX - b.left - left;
                    const i =
                        rows.length <= 1
                            ? 0
                            : Math.round((px / plotW) * (rows.length - 1));
                    setHover(Math.max(0, Math.min(rows.length - 1, i)));
                }}
                onMouseLeave={() => setHover(null)}
                onClick={() => hovered && onPick(hovered.key, null)}
            >
                {ticks.map((t) => (
                    <g key={t} transform={`translate(0,${y(t)})`}>
                        <line
                            x1={left}
                            x2={width - 16}
                            className="stroke-gray-200 dark:stroke-slate-700"
                            strokeDasharray={t === 0 ? undefined : '2 3'}
                        />
                        <text
                            x={left - 6}
                            y={4}
                            textAnchor="end"
                            className="fill-gray-500 text-[11px] dark:fill-slate-400"
                        >
                            {fmt(t)}
                        </text>
                    </g>
                ))}
                {rows.map(
                    (r, i) =>
                        i % showEvery === 0 && (
                            <text
                                key={r.key}
                                x={x(i)}
                                y={h - bottom + 16}
                                textAnchor="middle"
                                className="fill-gray-600 text-[11px] dark:fill-slate-400"
                            >
                                {r.label}
                            </text>
                        ),
                )}
                {hovered && (
                    <line
                        x1={x(hover!)}
                        x2={x(hover!)}
                        y1={10}
                        y2={10 + plotH}
                        className="stroke-gray-400 dark:stroke-slate-500"
                    />
                )}
                {keys.map((k) => {
                    // Lege (null) punten onderbreken de lijn (bv. percentage zonder gereedgemelde meldingen)
                    let d = '';
                    let pen = false;
                    rows.forEach((r, i) => {
                        const v = r.values[k];
                        if (v === null || v === undefined) {
                            pen = false;
                            return;
                        }
                        d += `${pen ? 'L' : 'M'}${x(i)},${y(v)}`;
                        pen = true;
                    });
                    return (
                        <g key={k}>
                            <path
                                d={d}
                                fill="none"
                                stroke={colors[k]}
                                strokeWidth={2}
                                strokeLinejoin="round"
                            />
                            {rows.map((r, i) => {
                                const v = r.values[k];
                                if (v === null || v === undefined) return null;
                                const lone =
                                    (rows[i - 1]?.values[k] ?? null) === null &&
                                    (rows[i + 1]?.values[k] ?? null) === null;
                                return hover === i ||
                                    lone ||
                                    rows.length <= 24 ? (
                                    <circle
                                        key={r.key}
                                        cx={x(i)}
                                        cy={y(v)}
                                        r={hover === i ? 4.5 : 3}
                                        fill={colors[k]}
                                        className="stroke-white dark:stroke-slate-900"
                                        strokeWidth={2}
                                    />
                                ) : null;
                            })}
                        </g>
                    );
                })}
            </svg>
            <Tooltip
                tip={
                    hovered
                        ? {
                              x: x(hover!),
                              y: 24,
                              content: (
                                  <TipBody
                                      title={hovered.label}
                                      lines={keys.map((k) => ({
                                          color: colors[k],
                                          label: labelOf(result, k),
                                          value: fmt(hovered.values[k] ?? null),
                                      }))}
                                  />
                              ),
                          }
                        : null
                }
            />
        </div>
    );
}

/** Cirkeldiagram (donut) over de totalen per groep; meer dan 8 groepen → "Overig". */
export function PieChart({
    result,
    fmt,
    onPick,
}: Omit<ChartProps, 'stacked' | 'vertical'>) {
    const [tip, setTip] = useState<Tip>(null);
    const rows = [...result.rows]
        .filter((r) => (r.total ?? 0) > 0)
        .sort((a, b) => (b.total ?? 0) - (a.total ?? 0));
    const slices: { key: string; label: string; value: number }[] = rows
        .slice(0, rows.length > 8 ? 7 : 8)
        .map((r) => ({ key: r.key, label: r.label, value: r.total ?? 0 }));
    if (rows.length > 8)
        slices.push({
            key: '__other',
            label: t('Other'),
            value: rows.slice(7).reduce((s, r) => s + (r.total ?? 0), 0),
        });
    const colors = useSeriesColors(
        slices.map((s) => ({ key: s.key, label: s.label })),
    );
    const sum = slices.reduce((s, x) => s + x.value, 0) || 1;
    const R = 110;
    const r0 = 64;
    let a0 = -Math.PI / 2;
    const arc = (a: number, b: number) => {
        const large = b - a > Math.PI ? 1 : 0;
        const p = (rad: number, ang: number) =>
            `${130 + rad * Math.cos(ang)},${130 + rad * Math.sin(ang)}`;
        return `M${p(R, a)}A${R},${R} 0 ${large} 1 ${p(R, b)}L${p(r0, b)}A${r0},${r0} 0 ${large} 0 ${p(r0, a)}Z`;
    };
    return (
        <div className="relative flex flex-wrap items-center gap-8">
            <svg width={260} height={260} className="shrink-0">
                {slices.map((s) => {
                    const a = a0;
                    const b = a0 + (s.value / sum) * Math.PI * 2;
                    a0 = b;
                    const full = slices.length === 1;
                    return (
                        <path
                            key={s.key}
                            d={
                                full
                                    ? `M130,${130 - R}A${R},${R} 0 1 1 129.99,${130 - R}L129.99,${130 - r0}A${r0},${r0} 0 1 0 130,${130 - r0}Z`
                                    : arc(a, b)
                            }
                            fill={colors[s.key]}
                            className="cursor-pointer stroke-white dark:stroke-slate-900"
                            strokeWidth={2}
                            onClick={() => onPick(s.key, null)}
                            onMouseMove={(e) => {
                                const box = (
                                    e.currentTarget
                                        .ownerSVGElement as SVGSVGElement
                                ).getBoundingClientRect();
                                setTip({
                                    x: e.clientX - box.left,
                                    y: e.clientY - box.top,
                                    content: (
                                        <TipBody
                                            title={s.label}
                                            lines={[
                                                {
                                                    label: result.measure.label,
                                                    value: fmt(s.value),
                                                },
                                                {
                                                    label: t('Share'),
                                                    value: `${((s.value / sum) * 100).toLocaleString(intlLocale(), { maximumFractionDigits: 1 })}%`,
                                                },
                                            ]}
                                        />
                                    ),
                                });
                            }}
                            onMouseLeave={() => setTip(null)}
                        />
                    );
                })}
                <text
                    x={130}
                    y={126}
                    textAnchor="middle"
                    className="fill-gray-900 text-[20px] font-semibold dark:fill-slate-100"
                >
                    {fmt(sum)}
                </text>
                <text
                    x={130}
                    y={146}
                    textAnchor="middle"
                    className="fill-gray-500 text-[11px] dark:fill-slate-400"
                >
                    totaal
                </text>
            </svg>
            <ul className="min-w-0 space-y-1 text-[13px]">
                {slices.map((s) => (
                    <li key={s.key}>
                        <button
                            type="button"
                            className="flex w-full items-center gap-2 text-left hover:underline"
                            onClick={() => onPick(s.key, null)}
                        >
                            <span
                                className="inline-block size-2.5 shrink-0 rounded-sm"
                                style={{ background: colors[s.key] }}
                            />
                            <span className="truncate text-gray-700 dark:text-slate-300">
                                {s.label}
                            </span>
                            <span className="ml-auto pl-4 text-gray-900 tabular-nums dark:text-slate-100">
                                {fmt(s.value)}
                            </span>
                            <span className="w-12 text-right text-gray-500 tabular-nums">
                                {((s.value / sum) * 100).toLocaleString(
                                    intlLocale(),
                                    {
                                        maximumFractionDigits: 0,
                                    },
                                )}
                                %
                            </span>
                        </button>
                    </li>
                ))}
            </ul>
            <Tooltip tip={tip} />
        </div>
    );
}

/** Tabelweergave: groepen × splitsingen + totaal; elke cel klikt door naar de kaarten. */
export function ResultTable({
    result,
    fmt,
    onPick,
}: {
    result: Result;
    fmt: (v: number | null) => string;
    onPick: (groupKey: string | null, splitKey: string | null) => void;
}) {
    const splits = result.splits;
    const colors = useSeriesColors(splits);
    const th = 'px-2 py-1.5 font-semibold';
    const cell =
        'px-2 py-1 text-right tabular-nums cursor-pointer hover:bg-gray-50 hover:underline dark:hover:bg-slate-800/60';
    return (
        <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <table className="tf-grid w-full text-[13px]">
                <thead className="bg-gray-100 dark:bg-slate-800">
                    <tr>
                        <th className={cn(th, 'text-left')}>
                            {result.groupLabel}
                        </th>
                        {splits.map((s) => (
                            <th key={s.key} className={cn(th, 'text-right')}>
                                <span className="inline-flex items-center gap-1.5">
                                    <span
                                        className="inline-block size-2 rounded-sm"
                                        style={{ background: colors[s.key] }}
                                    />
                                    {s.label}
                                </span>
                            </th>
                        ))}
                        <th className={cn(th, 'w-32 text-right')}>
                            {splits.length ? t('Total') : result.measure.label}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {result.rows.map((r) => (
                        <tr key={r.key}>
                            <td className="px-2 py-1">{r.label}</td>
                            {splits.map((s) => (
                                <td
                                    key={s.key}
                                    className={cell}
                                    onClick={() => onPick(r.key, s.key)}
                                >
                                    {fmt(r.values[s.key] ?? null)}
                                </td>
                            ))}
                            <td
                                className={cn(cell, 'font-medium')}
                                onClick={() => onPick(r.key, null)}
                            >
                                {fmt(r.total)}
                            </td>
                        </tr>
                    ))}
                </tbody>
                <tfoot>
                    <tr className="border-t-2 border-gray-300 font-semibold dark:border-slate-600">
                        <td className="px-2 py-1.5">{t('Total')}</td>
                        {splits.map((s) => (
                            <td key={s.key} className="px-2 py-1.5" />
                        ))}
                        <td
                            className={cn(cell, 'py-1.5')}
                            onClick={() => onPick(null, null)}
                        >
                            {fmt(result.total)}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    );
}
