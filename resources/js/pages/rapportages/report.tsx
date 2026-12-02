import { router } from '@inertiajs/react';
import { Download, Filter, Printer, Save, Trash2, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import { DateInput } from '@/components/fields/time-input';
import { useTab } from '@/components/operator/tabs';
import {
    BarChart,
    formatValue,
    Legend,
    LineChart,
    PieChart,
    ResultTable,
    useSeriesColors,
} from '@/components/reports/charts';
import type { Result } from '@/components/reports/charts';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { useCurrency } from '@/hooks/use-currency';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Opt = { value: string; label: string };
type Definition = {
    source: string;
    measure: string;
    group: string;
    split: string | null;
    date: string;
    period: { preset: string; from: string | null; to: string | null };
    filters: Record<string, string[]>;
    chart: string;
    limit: number | null;
    sort: 'value' | 'label';
    hide_empty: boolean;
};
type SourceSchema = {
    key: string;
    label: string;
    dates: Opt[];
    dimensions: Opt[];
    /** false = geen doorklik naar kaarten (bv. portaalgebruik: alleen geaggregeerd) */
    details?: boolean;
    measures: (Opt & { format: string })[];
};
type Props = {
    report: {
        id: number;
        name: string;
        description: string | null;
        shared: boolean;
        owner: string | null;
        mine: boolean;
    } | null;
    meta: { name: string; description: string | null; standard?: string };
    definition: Definition;
    result: Result;
    schema: SourceSchema[];
    options: { periods: Opt[]; time: Opt[]; charts: Opt[] };
    can: { create: boolean; update: boolean; share: boolean };
};

const openTab = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

const LIMITS: Opt[] = [
    { value: '', label: t('All') },
    ...[5, 10, 15, 20, 25, 50, 100].map((n) => ({
        value: String(n),
        label: t('Top :count', { count: n }),
    })),
];

/** Rapport: links instellen (bron, meting, groeperen, splitsen, periode, filters), rechts grafiek + tabel. */
export default function ReportPage(props: Props) {
    const { report, meta, schema, options, can } = props;
    const [def, setDef] = useState<Definition>(props.definition);
    const [saved, setSaved] = useState(JSON.stringify(props.definition));
    const [result, setResult] = useState<Result>(props.result);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const { ask, askText, dialog } = useConfirm();
    const { format: money } = useCurrency();
    const title = report?.name ?? meta.name;
    useTab({ title, subtitle: t('Reports'), icon: 'report' });

    const source = schema.find((s) => s.key === def.source) ?? schema[0];
    const fmt = (v: number | null) =>
        formatValue(v, result.measure.format, money);
    const dirty = JSON.stringify(def) !== saved;

    // Opnieuw uitvoeren bij elke wijziging (kort wachten bij snel achter elkaar klikken)
    const seq = useRef(0);
    const first = useRef(true);
    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        const n = ++seq.current;
        setLoading(true);
        const timer = setTimeout(async () => {
            try {
                const r = await fetch('/rapportages/uitvoeren', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': xsrf(),
                    },
                    body: JSON.stringify({ definition: def }),
                });
                if (n !== seq.current) return;
                if (!r.ok) throw new Error();
                const data = await r.json();
                setResult(data.result);
                setError(null);
                // De server vult aan/corrigeert (bv. andere bron): overnemen zonder opnieuw te laden
                if (JSON.stringify(data.definition) !== JSON.stringify(def)) {
                    first.current = true;
                    setDef(data.definition);
                }
            } catch {
                if (n === seq.current)
                    setError(t('The report could not be run.'));
            } finally {
                if (n === seq.current) setLoading(false);
            }
        }, 250);
        return () => clearTimeout(timer);
    }, [def]);

    const set = (patch: Partial<Definition>) =>
        setDef((d) => ({ ...d, ...patch }));
    const groupOptions = [...source.dimensions, ...options.time];

    const query = (extra: Record<string, string> = {}) =>
        new URLSearchParams({
            definition: JSON.stringify(def),
            ...extra,
        }).toString();

    const pick = (g: string | null, s: string | null) => {
        if (g === '__other' || s === '__other' || source.details === false)
            return;
        openTab(
            `/rapportages/details?${query({ ...(g !== null ? { g } : {}), ...(s !== null ? { s } : {}), titel: title })}`,
        );
    };

    const saveAs = async () => {
        const name = await askText({
            title: t('Save report as'),
            confirmLabel: t('Save'),
            input: {
                label: t('Name'),
                value: report
                    ? t(':name (copy)', { name: report.name })
                    : meta.name,
            },
        });
        if (!name?.trim()) return;
        router.post('/rapportages', {
            name: name.trim(),
            description: report?.description ?? meta.description ?? '',
            shared: false,
            definition: JSON.stringify(def),
            from: window.location.pathname,
        });
    };
    const save = () => {
        if (!report) return;
        router.put(
            `/rapportages/${report.id}`,
            {
                name: report.name,
                description: report.description ?? '',
                shared: report.shared,
                definition: JSON.stringify(def),
            },
            {
                preserveState: true,
                preserveScroll: true,
                onSuccess: () => setSaved(JSON.stringify(def)),
            },
        );
    };
    const toggleShared = () => {
        if (!report) return;
        router.put(
            `/rapportages/${report.id}`,
            {
                name: report.name,
                description: report.description ?? '',
                shared: !report.shared,
                definition: JSON.stringify(def),
            },
            { preserveScroll: true },
        );
    };
    const remove = async () => {
        if (!report) return;
        if (
            await ask({
                title: t('Delete report?'),
                message: report.shared
                    ? t(
                          '":name" will be deleted, also for colleagues it is shared with.',
                          { name: report.name },
                      )
                    : t('":name" will be deleted.', { name: report.name }),
                confirmLabel: t('Delete'),
                destructive: true,
            })
        )
            router.delete(`/rapportages/${report.id}`);
    };

    const vertical = def.group.startsWith('time:');
    const chart =
        result.rows.length === 0 ? null : def.chart === 'line' ? (
            <LineChart result={result} fmt={fmt} onPick={pick} />
        ) : def.chart === 'pie' ? (
            <PieChart result={result} fmt={fmt} onPick={pick} />
        ) : def.chart === 'table' ? null : (
            <BarChart
                result={result}
                stacked={def.chart === 'stacked'}
                vertical={vertical}
                fmt={fmt}
                onPick={pick}
            />
        );
    const colors = useSeriesColors(result.splits);

    const label = 'mb-0.5 block text-[12px] text-gray-600 dark:text-slate-400';

    return (
        <div className="flex h-full min-h-0 text-[13px] print:block">
            {dialog}
            <aside className="w-72 shrink-0 space-y-3 overflow-y-auto border-r border-gray-200 bg-gray-50 p-4 dark:border-slate-700 dark:bg-slate-900/40 print:hidden">
                <h2 className="text-sm font-semibold">
                    {t('Configure report')}
                </h2>
                <div>
                    <span className={label}>{t('Source')}</span>
                    <ValueOptionComplete
                        value={def.source}
                        options={schema.map((s) => ({
                            value: s.key,
                            label: s.label,
                        }))}
                        onChange={(v) =>
                            v &&
                            v !== def.source &&
                            setDef({
                                ...def,
                                source: v,
                                measure: 'count',
                                group: '',
                                split: null,
                                date: '',
                                filters: {},
                            })
                        }
                    />
                </div>
                <div>
                    <span className={label}>{t('Measure')}</span>
                    <ValueOptionComplete
                        value={def.measure}
                        options={source.measures}
                        onChange={(v) => v && set({ measure: v })}
                    />
                </div>
                <div>
                    <span className={label}>{t('Group by')}</span>
                    <ValueOptionComplete
                        value={def.group}
                        options={groupOptions}
                        onChange={(v) =>
                            v &&
                            set({
                                group: v,
                                split: def.split === v ? null : def.split,
                                sort: v.startsWith('time:') ? 'label' : 'value',
                                chart:
                                    v.startsWith('time:') && def.chart === 'pie'
                                        ? 'bar'
                                        : def.chart,
                            })
                        }
                    />
                </div>
                <div>
                    <span className={label}>{t('Split by')}</span>
                    <ValueOptionComplete
                        value={def.split ?? ''}
                        options={[
                            { value: '', label: '—' },
                            ...groupOptions.filter(
                                (o) => o.value !== def.group,
                            ),
                        ]}
                        onChange={(v) =>
                            set({
                                split: v || null,
                                chart:
                                    v && def.chart === 'pie'
                                        ? 'stacked'
                                        : def.chart,
                            })
                        }
                    />
                </div>
                <div>
                    <span className={label}>{t('Date')}</span>
                    <ValueOptionComplete
                        value={def.date}
                        options={source.dates}
                        onChange={(v) => v && set({ date: v })}
                    />
                </div>
                <div>
                    <span className={label}>{t('Period')}</span>
                    <ValueOptionComplete
                        value={def.period.preset}
                        options={options.periods}
                        onChange={(v) =>
                            v && set({ period: { ...def.period, preset: v } })
                        }
                    />
                    {def.period.preset === 'custom' && (
                        <div className="mt-1.5 flex items-center gap-1.5">
                            <DateInput
                                value={def.period.from}
                                onChange={(v) =>
                                    set({
                                        period: {
                                            ...def.period,
                                            from: v || null,
                                        },
                                    })
                                }
                            />
                            <span className="text-gray-500">{t('to (inclusive)')}</span>
                            <DateInput
                                value={def.period.to}
                                onChange={(v) =>
                                    set({
                                        period: {
                                            ...def.period,
                                            to: v || null,
                                        },
                                    })
                                }
                            />
                        </div>
                    )}
                </div>

                <Filters
                    def={def}
                    source={source}
                    onChange={(filters) => set({ filters })}
                />

                <div className="border-t border-gray-200 pt-3 dark:border-slate-700">
                    <span className={label}>{t('Display')}</span>
                    <ValueOptionComplete
                        value={def.chart}
                        options={options.charts}
                        onChange={(v) => v && set({ chart: v })}
                    />
                    <div className="mt-1.5 grid grid-cols-2 gap-1.5">
                        <ValueOptionComplete
                            value={def.sort}
                            options={[
                                { value: 'value', label: t('By value') },
                                { value: 'label', label: t('By order') },
                            ]}
                            onChange={(v) =>
                                v && set({ sort: v as Definition['sort'] })
                            }
                        />
                        <ValueOptionComplete
                            value={def.limit ? String(def.limit) : ''}
                            options={LIMITS}
                            onChange={(v) =>
                                set({ limit: v ? Number(v) : null })
                            }
                        />
                    </div>
                    <label className="mt-2 flex items-center gap-2">
                        <Checkbox
                            checked={def.hide_empty}
                            onCheckedChange={(v) =>
                                set({ hide_empty: v === true })
                            }
                        />
                        {t('Hide empty values')}
                    </label>
                </div>
            </aside>

            <main className="min-w-0 flex-1 overflow-y-auto p-5 print:overflow-visible">
                <div className="mb-3 flex flex-wrap items-start gap-3">
                    <div className="min-w-0">
                        <h1 className="text-lg font-semibold">{title}</h1>
                        <p className="text-gray-600 dark:text-slate-400">
                            {result.splitLabel
                                ? t(':measure per :group, split by :split', {
                                      measure: result.measure.label,
                                      group: result.groupLabel.toLowerCase(),
                                      split: result.splitLabel.toLowerCase(),
                                  })
                                : t(':measure per :group', {
                                      measure: result.measure.label,
                                      group: result.groupLabel.toLowerCase(),
                                  })}
                            {' · '}
                            {options.periods.find(
                                (p) => p.value === def.period.preset,
                            )?.label ?? ''}
                            {def.period.preset === 'custom' &&
                                ` (${t(':from to :to', { from: def.period.from ?? '…', to: def.period.to ?? '…' })})`}
                            {report && !report.mine && report.owner && (
                                <> · {t('shared by :name', { name: report.owner })}</>
                            )}
                        </p>
                    </div>
                    <div className="ml-auto flex flex-wrap items-center gap-2 print:hidden">
                        {can.update && (
                            <Button size="sm" disabled={!dirty} onClick={save}>
                                <Save /> {t('Save')}
                            </Button>
                        )}
                        {can.create && (
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={saveAs}
                            >
                                <Save /> {t('Save as…')}
                            </Button>
                        )}
                        {report && can.update && can.share && report.mine && (
                            <label className="flex items-center gap-1.5 px-1">
                                <Checkbox
                                    checked={report.shared}
                                    onCheckedChange={toggleShared}
                                />
                                {t('Shared with colleagues')}
                            </label>
                        )}
                        <Button size="sm" variant="outline" asChild>
                            <a
                                href={`/rapportages/exporteren?${query({ naam: title })}`}
                            >
                                <Download /> {t('Export')}
                            </a>
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => window.print()}
                        >
                            <Printer /> {t('Print')}
                        </Button>
                        {report && can.update && (
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={remove}
                                title={t('Delete report')}
                            >
                                <Trash2 />
                            </Button>
                        )}
                    </div>
                </div>

                <div
                    className={cn(
                        'mb-4 flex flex-wrap items-baseline gap-x-6 gap-y-1',
                        loading && 'opacity-60',
                    )}
                >
                    <div>
                        <span className="text-2xl font-semibold tabular-nums">
                            {fmt(result.total)}
                        </span>{' '}
                        <span className="text-gray-600 dark:text-slate-400">
                            {result.measure.additive
                                ? t('total')
                                : t('overall')}
                        </span>
                    </div>
                    {result.note && (
                        <span className="text-gray-500">{result.note}</span>
                    )}
                    {error && <span className="text-red-600">{error}</span>}
                </div>

                {result.rows.length === 0 ? (
                    <p className="rounded border border-dashed border-gray-300 p-8 text-center text-gray-500 dark:border-slate-700">
                        {t('No data in this period with these filters.')}
                    </p>
                ) : (
                    <div className={cn('space-y-5', loading && 'opacity-60')}>
                        {chart && (
                            <div>
                                {def.chart !== 'pie' && (
                                    <Legend
                                        splits={result.splits}
                                        colors={colors}
                                    />
                                )}
                                {chart}
                            </div>
                        )}
                        <ResultTable result={result} fmt={fmt} onPick={pick} />
                        <p className="text-[12px] text-gray-500 print:hidden">
                            {t(
                                'Click a bar, point or number to see the cards behind it.',
                            )}
                        </p>
                    </div>
                )}
            </main>
        </div>
    );
}

/** Filters: per dimensie een of meer waarden. */
function Filters({
    def,
    source,
    onChange,
}: {
    def: Definition;
    source: SourceSchema;
    onChange: (f: Record<string, string[]>) => void;
}) {
    const [adding, setAdding] = useState('');
    // Net toegevoegde filters zonder waarden staan alleen hier (de server negeert lege filters)
    const [pending, setPending] = useState<string[]>([]);
    const filters = def.filters ?? {};
    const dims = [
        ...Object.keys(filters),
        ...pending.filter((d) => !(d in filters)),
    ];
    const dimLabel = (k: string) =>
        source.dimensions.find((d) => d.value === k)?.label ?? k;
    const available = source.dimensions.filter((d) => !dims.includes(d.value));

    return (
        <div className="border-t border-gray-200 pt-3 dark:border-slate-700">
            <span className="mb-1 flex items-center gap-1.5 text-[12px] text-gray-600 dark:text-slate-400">
                <Filter className="size-3.5" /> {t('Filters')}
            </span>
            <div className="space-y-2">
                {dims.map((dim) => (
                    <FilterValues
                        key={dim}
                        def={def}
                        dim={dim}
                        label={dimLabel(dim)}
                        values={filters[dim] ?? []}
                        onChange={(v) => {
                            const next = { ...filters };
                            if (v.length) next[dim] = v;
                            else delete next[dim];
                            setPending((p) =>
                                v.length ? p.filter((d) => d !== dim) : p,
                            );
                            onChange(next);
                        }}
                        onRemove={() => {
                            setPending((p) => p.filter((d) => d !== dim));
                            if (dim in filters) {
                                const next = { ...filters };
                                delete next[dim];
                                onChange(next);
                            }
                        }}
                    />
                ))}
                {available.length > 0 && (
                    <div>
                        <span className="mb-0.5 block text-[12px] text-gray-500">
                            {t('Add filter')}
                        </span>
                        <ValueOptionComplete
                            value={adding}
                            options={[{ value: '', label: '—' }, ...available]}
                            onChange={(v) => {
                                setAdding('');
                                if (v) setPending((p) => [...p, v]);
                            }}
                        />
                    </div>
                )}
            </div>
        </div>
    );
}

function FilterValues({
    def,
    dim,
    label,
    values,
    onChange,
    onRemove,
}: {
    def: Definition;
    dim: string;
    label: string;
    values: string[];
    onChange: (v: string[]) => void;
    onRemove: () => void;
}) {
    const [opts, setOpts] = useState<Opt[] | null>(null);
    const [open, setOpen] = useState(false);
    const [q, setQ] = useState('');
    const defKey = def.source;
    useEffect(() => {
        let stop = false;
        fetch(
            `/rapportages/opties?${new URLSearchParams({ definition: JSON.stringify({ source: defKey }), dimensie: dim })}`,
            { headers: { Accept: 'application/json' } },
        )
            .then((r) => r.json())
            .then((d) => !stop && setOpts(d))
            .catch(() => !stop && setOpts([]));
        return () => {
            stop = true;
        };
    }, [defKey, dim]);
    const labelOf = useMemo(
        () => (v: string) => opts?.find((o) => o.value === v)?.label ?? '…',
        [opts],
    );
    const shown = (opts ?? []).filter((o) =>
        o.label.toLowerCase().includes(q.toLowerCase()),
    );

    return (
        <div className="rounded border border-gray-200 bg-white p-2 dark:border-slate-700 dark:bg-slate-900">
            <div className="mb-1 flex items-center gap-1">
                <span className="font-medium">{label}</span>
                <button
                    type="button"
                    className="ml-auto text-gray-400 hover:text-gray-700"
                    title={t('Remove filter')}
                    onClick={onRemove}
                >
                    <X className="size-3.5" />
                </button>
            </div>
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger asChild>
                    <button
                        type="button"
                        className="w-full truncate rounded border border-gray-300 px-2 py-1 text-left hover:border-gray-400 dark:border-slate-600"
                    >
                        {values.length === 0
                            ? t('Choose values…')
                            : values.map(labelOf).join(', ')}
                    </button>
                </PopoverTrigger>
                <PopoverContent align="start" className="w-72 p-2">
                    <input
                        autoFocus
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder={t('Search…')}
                        className="mb-2 h-8 w-full rounded border border-gray-300 px-2 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                    />
                    <ul className="max-h-64 space-y-0.5 overflow-y-auto text-[13px]">
                        {opts === null && (
                            <li className="text-gray-500">{t('Loading…')}</li>
                        )}
                        {shown.map((o) => (
                            <li key={o.value}>
                                <label className="flex cursor-pointer items-center gap-2 rounded px-1 py-0.5 hover:bg-gray-100 dark:hover:bg-slate-800">
                                    <Checkbox
                                        checked={values.includes(o.value)}
                                        onCheckedChange={(c) =>
                                            onChange(
                                                c === true
                                                    ? [...values, o.value]
                                                    : values.filter(
                                                          (v) => v !== o.value,
                                                      ),
                                            )
                                        }
                                    />
                                    <span className="truncate">{o.label}</span>
                                </label>
                            </li>
                        ))}
                    </ul>
                </PopoverContent>
            </Popover>
        </div>
    );
}
