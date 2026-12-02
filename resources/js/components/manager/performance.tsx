import { useEffect, useRef, useState } from 'react';
import { intlLocale, t } from '@/lib/i18n';

type Sample = {
    cpu: number | null;
    cores: number;
    load: string | null;
    memory: { used: number; total: number } | null;
    disk: { used: number; total: number } | null;
    network: { rx: number; tx: number } | null;
    uptime: number | null;
    at?: number;
};

const POINTS = 120; // 120 × 5 s = 10 minuten
const INTERVAL = 5000;

const gb = (b: number) =>
    `${(b / 1073741824).toLocaleString(intlLocale(), { maximumFractionDigits: 1 })} GB`;
const rate = (b: number) =>
    b > 1048576
        ? `${(b / 1048576).toLocaleString(intlLocale(), { maximumFractionDigits: 1 })} MB/s`
        : `${Math.round(b / 1024).toLocaleString(intlLocale())} KB/s`;

/** Lopende vlakgrafiek (0–max) zoals in Taakbeheer; nieuwste meting rechts. */
function Chart({
    values,
    max,
    second,
}: {
    values: number[];
    max: number;
    second?: number[];
}) {
    const w = 300;
    const h = 80;
    const path = (vals: number[]) => {
        const pts = Array.from({ length: POINTS }, (_, i) => {
            const v = vals[vals.length - POINTS + i];
            return v === undefined
                ? null
                : [
                      (i / (POINTS - 1)) * w,
                      h - (Math.min(v, max) / (max || 1)) * h,
                  ];
        }).filter((p): p is number[] => p !== null);
        if (pts.length < 2) return { line: '', area: '' };
        const line = pts
            .map(
                ([x, y], i) =>
                    `${i ? 'L' : 'M'}${x.toFixed(1)},${y.toFixed(1)}`,
            )
            .join(' ');
        return {
            line,
            area: `${line} L${pts[pts.length - 1][0]},${h} L${pts[0][0]},${h} Z`,
        };
    };
    const a = path(values);
    const b = second ? path(second) : null;

    return (
        <svg
            viewBox={`0 0 ${w} ${h}`}
            preserveAspectRatio="none"
            className="h-20 w-full rounded border bg-muted/30"
        >
            {[0.25, 0.5, 0.75].map((f) => (
                <line
                    key={f}
                    x1="0"
                    x2={w}
                    y1={h * f}
                    y2={h * f}
                    className="stroke-border"
                    strokeWidth="0.5"
                />
            ))}
            <path d={a.area} className="fill-primary/15" />
            <path
                d={a.line}
                className="fill-none stroke-primary"
                strokeWidth="1.5"
                vectorEffect="non-scaling-stroke"
            />
            {b && (
                <path
                    d={b.line}
                    className="fill-none stroke-sky-500"
                    strokeWidth="1.5"
                    strokeDasharray="3 2"
                    vectorEffect="non-scaling-stroke"
                />
            )}
        </svg>
    );
}

function Card({
    title,
    value,
    detail,
    children,
}: {
    title: string;
    value: string;
    detail: string;
    children: React.ReactNode;
}) {
    return (
        <div className="rounded-lg border bg-background p-3">
            <div className="flex items-baseline justify-between gap-2">
                <span className="text-sm font-semibold">{title}</span>
                <span className="text-lg font-bold tabular-nums">{value}</span>
            </div>
            <div className="mb-2 text-xs text-muted-foreground">{detail}</div>
            {children}
        </div>
    );
}

/**
 * Live prestaties van de server (beheerpagina → Status): processor, geheugen, schijf en netwerk, elke 2 seconden,
 * met de laatste 10 minuten als grafiek (ook direct bij het openen: de server meet zelf).
 */
export function Performance() {
    const [samples, setSamples] = useState<Sample[]>([]);
    const stopped = useRef(false);

    useEffect(() => {
        stopped.current = false;
        let timer: number | undefined;
        const tick = async () => {
            try {
                const r = await fetch('/beheer/prestaties', {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (r.ok) {
                    const s = (await r.json()) as Sample;
                    setSamples((list) => [...list.slice(-(POINTS - 1)), s]);
                }
            } catch {
                // even geen verbinding: volgende keer opnieuw
            }
            if (!stopped.current) timer = window.setTimeout(tick, INTERVAL);
        };
        // Eerst de afgelopen 10 minuten (de server meet zelf elke 5 seconden), daarna live verder
        void fetch('/beheer/prestaties/geschiedenis', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((r) => (r.ok ? r.json() : []))
            .then((history: Sample[]) =>
                setSamples((list) => [...history, ...list].slice(-POINTS)),
            )
            .catch(() => undefined)
            .finally(() => void tick());
        return () => {
            stopped.current = true;
            window.clearTimeout(timer);
        };
    }, []);

    const last = samples[samples.length - 1];
    if (!last) {
        return (
            <div className="rounded-lg border bg-background p-4 text-sm text-muted-foreground">
                {t('Measuring…')}
            </div>
        );
    }
    const mem = last.memory;
    const disk = last.disk;
    const net = last.network;
    const netMax =
        Math.max(
            64 * 1024,
            ...samples.map((s) =>
                Math.max(s.network?.rx ?? 0, s.network?.tx ?? 0),
            ),
        ) * 1.2;

    return (
        <div className="grid gap-3 sm:grid-cols-2">
            <Card
                title={t('Processor')}
                value={last.cpu !== null ? `${Math.round(last.cpu)}%` : '—'}
                detail={t(':cores cores · load :load', {
                    cores: last.cores,
                    load: last.load ?? '—',
                })}
            >
                <Chart values={samples.map((s) => s.cpu ?? 0)} max={100} />
            </Card>
            <Card
                title={t('Memory')}
                value={
                    mem ? `${Math.round((100 * mem.used) / mem.total)}%` : '—'
                }
                detail={
                    mem
                        ? t(':used of :total in use', {
                              used: gb(mem.used),
                              total: gb(mem.total),
                          })
                        : '—'
                }
            >
                <Chart
                    values={samples.map((s) =>
                        s.memory ? (100 * s.memory.used) / s.memory.total : 0,
                    )}
                    max={100}
                />
            </Card>
            <Card
                title={t('Disk')}
                value={
                    disk
                        ? `${Math.round((100 * disk.used) / disk.total)}%`
                        : '—'
                }
                detail={
                    disk
                        ? t(':used of :total in use', {
                              used: gb(disk.used),
                              total: gb(disk.total),
                          })
                        : '—'
                }
            >
                <Chart
                    values={samples.map((s) =>
                        s.disk ? (100 * s.disk.used) / s.disk.total : 0,
                    )}
                    max={100}
                />
            </Card>
            <Card
                title={t('Network (TicketFox)')}
                value={net ? rate(net.rx + net.tx) : '—'}
                detail={
                    net
                        ? t('Received :rx · sent :tx', {
                              rx: rate(net.rx),
                              tx: rate(net.tx),
                          })
                        : '—'
                }
            >
                <Chart
                    values={samples.map((s) => s.network?.rx ?? 0)}
                    second={samples.map((s) => s.network?.tx ?? 0)}
                    max={netMax}
                />
            </Card>
        </div>
    );
}
