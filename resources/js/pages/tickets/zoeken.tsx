import { Head } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useTab } from '@/components/operator/tabs';
import {
    OperatorIcon,
    type OperatorIconName,
} from '@/components/operator/icons';
import { intlLocale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Field = { key: string; label: string };
type Op = 'bevat' | 'begint' | 'gelijk';

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 dark:border-slate-700 dark:bg-slate-900';
// Maandnamen in de taal van de gebruiker (januari … december)
const months = () =>
    Array.from({ length: 12 }, (_, i) =>
        new Date(2000, i, 1).toLocaleString(intlLocale(), { month: 'long' }),
    );

const isoWeek = (d: Date) => {
    const x = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
    x.setUTCDate(x.getUTCDate() + 4 - (x.getUTCDay() || 7));
    return Math.ceil(
        ((x.getTime() - Date.UTC(x.getUTCFullYear(), 0, 1)) / 86_400_000 + 1) /
            7,
    );
};

/**
 * Uitgebreid zoeken in meldingen: algemene zoektekst (fuzzy of letterlijk), zoekvelden met bevat /
 * begint met / is gelijk aan, en een filter op registratiedatum. Zoeken opent de Zoekresultaten als overzicht.
 */
type Kind = {
    key: string;
    label: string;
    icon: OperatorIconName;
    url: string | null;
};

export default function UitgebreidZoeken({
    q: initial,
    fields,
    kind: initialKind,
    kinds,
    kindFields,
}: {
    q: string;
    fields: Field[];
    kind: string;
    kinds: Kind[];
    kindFields: Record<
        string,
        (Field & { options?: { value: string; label: string }[] })[]
    >;
}) {
    const [kind, setKindState] = useState(initialKind);
    const [archive, setArchive] = useState(false);
    const current = kinds.find((k) => k.key === kind) ?? kinds[0];
    const isTickets = kind === 'meldingen';
    useTab({
        title: t('Advanced search'),
        subtitle: current?.label ?? t('Search'),
        icon: 'search',
    });
    const now = new Date();
    const today = now.toISOString().slice(0, 10);
    const [q, setQ] = useState(initial);
    const [fuzzy, setFuzzy] = useState(true);
    const [vals, setVals] = useState<
        Record<string, { op: Op; waarde: string }>
    >({});
    // Andere kaartsoort: eigen zoekvelden, dus de ingevulde velden leeg
    const setKind = (k: string) => {
        setKindState(k);
        setVals({});
    };
    const [status, setStatus] = useState<'alle' | 'open' | 'gereed'>('alle');
    const [lijn, setLijn] = useState('');
    const [datum, setDatum] = useState<
        '' | 'periode' | 'jaar' | 'kwartaal' | 'maand' | 'week'
    >('');
    const [d, setD] = useState({
        van: today,
        tot: today,
        jaar: now.getFullYear(),
        kwartaal: Math.floor(now.getMonth() / 3) + 1,
        maand: now.getMonth() + 1,
        week: isoWeek(now),
    });
    const years = Array.from({ length: 8 }, (_, i) => now.getFullYear() - i);
    const set = (key: string, patch: Partial<{ op: Op; waarde: string }>) =>
        setVals({
            ...vals,
            [key]: {
                ...{ op: 'bevat' as Op, waarde: '' },
                ...vals[key],
                ...patch,
            },
        });

    const run = () => {
        // Andere kaartsoorten: het overzicht van die soort met de zoektekst (kolommen, filters en sorteren zoals altijd)
        const p = new URLSearchParams();
        if (q.trim()) p.set('q', q.trim());
        if (!fuzzy) p.set('fuzzy', '0');
        if (status !== 'alle') p.set('status', status);
        if (lijn) p.set('lijn', lijn);
        Object.entries(vals).forEach(([k, v]) => {
            if (!v.waarde.trim()) return;
            p.set(`velden[${k}][op]`, v.op);
            p.set(`velden[${k}][waarde]`, v.waarde.trim());
        });
        if (datum) {
            p.set('datum', datum);
            if (datum === 'periode') {
                p.set('van', d.van);
                p.set('tot', d.tot);
            } else {
                p.set('jaar', String(d.jaar));
                if (datum === 'kwartaal') p.set('kwartaal', String(d.kwartaal));
                if (datum === 'maand') p.set('maand', String(d.maand));
                if (datum === 'week') p.set('week', String(d.week));
            }
        }
        if (!isTickets && archive) p.set('archief', '1');
        window.dispatchEvent(
            new CustomEvent('tf:open', {
                detail: isTickets
                    ? `/meldingen/zoekresultaten?${p}`
                    : `/zoeken/uitgebreid/${kind}/resultaten?${p}`,
            }),
        );
    };
    const onEnter = (e: React.KeyboardEvent) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            run();
        }
    };
    const radio = (
        v: typeof datum,
        label: string,
        control?: React.ReactNode,
    ) => (
        <div className="grid grid-cols-[160px_minmax(0,1fr)] items-center gap-3 py-1">
            <label className="flex items-center gap-2">
                <input
                    type="radio"
                    name="datum"
                    checked={datum === v}
                    onChange={() => setDatum(v)}
                    className="accent-[var(--brand)]"
                />
                {label}
            </label>
            <div
                className={datum === v ? '' : 'pointer-events-none opacity-50'}
                onClick={() => setDatum(v)}
            >
                {control}
            </div>
        </div>
    );
    const yearSelect = (
        <select
            className={input}
            value={d.jaar}
            onChange={(e) => setD({ ...d, jaar: Number(e.target.value) })}
        >
            {years.map((y) => (
                <option key={y}>{y}</option>
            ))}
        </select>
    );

    return (
        <div className="min-h-full bg-white text-[13px] dark:bg-slate-950">
            <Head title={t('Advanced search')} />
            <div className="flex flex-wrap items-center gap-4 border-b border-gray-200 px-6 py-5 dark:border-slate-800">
                <h1 className="text-2xl font-semibold">
                    {t('Advanced search')}
                </h1>
                <div className="flex min-w-80 flex-1 items-center gap-2">
                    <input
                        autoFocus
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        onKeyDown={onEnter}
                        placeholder={
                            isTickets
                                ? t(
                                      'Search in ticket number, description, requester and actions',
                                  )
                                : t('Search in :kind', {
                                      kind: current?.label.toLowerCase() ?? '',
                                  })
                        }
                        className={`${input} h-9 text-[14px]`}
                    />
                    <Button onClick={run} aria-label={t('Search')}>
                        <Search /> {t('Search')}
                    </Button>
                </div>
                <label
                    className={cn(
                        'flex items-center gap-2',
                        !isTickets && 'invisible',
                    )}
                    title={t('Off: search the text literally (no word forms)')}
                >
                    <Checkbox
                        checked={fuzzy}
                        onCheckedChange={(v) => setFuzzy(v === true)}
                    />{' '}
                    {t('Fuzzy search')}
                </label>
            </div>

            {/* Zoeken in: elke kaartsoort met zijn eigen icoon */}
            <div className="flex flex-wrap gap-1.5 border-b border-gray-200 px-6 py-3 dark:border-slate-800">
                {kinds.map((k) => (
                    <button
                        key={k.key}
                        type="button"
                        onClick={() => setKind(k.key)}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-[13px]',
                            k.key === kind
                                ? 'border-primary bg-brand-soft font-semibold text-primary'
                                : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-slate-700 dark:text-slate-300',
                        )}
                    >
                        <OperatorIcon name={k.icon} className="size-4" />
                        {k.label}
                    </button>
                ))}
            </div>

            {
                <div className="max-w-4xl space-y-6 px-6 py-5">
                    <section>
                        <h2 className="mb-2 text-sm font-bold">
                            {t('Search fields')}
                        </h2>
                        {(isTickets ? fields : (kindFields[kind] ?? [])).map(
                            (
                                f: Field & {
                                    options?: {
                                        value: string;
                                        label: string;
                                    }[];
                                },
                            ) => (
                                <div
                                    key={f.key}
                                    className="grid grid-cols-[200px_140px_minmax(0,1fr)] items-center gap-3 py-0.5"
                                >
                                    <span>{f.label}</span>
                                    {f.options ? (
                                        <>
                                            <span className="px-1 text-gray-500">
                                                {t('is equal to')}
                                            </span>
                                            <select
                                                className={input}
                                                value={
                                                    vals[f.key]?.waarde ?? ''
                                                }
                                                onChange={(e) =>
                                                    set(f.key, {
                                                        op: 'gelijk',
                                                        waarde: e.target.value,
                                                    })
                                                }
                                            >
                                                <option value="">
                                                    {t('All')}
                                                </option>
                                                {f.options.map((o) => (
                                                    <option
                                                        key={o.value}
                                                        value={o.value}
                                                    >
                                                        {o.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </>
                                    ) : (
                                        <>
                                            <select
                                                className={input}
                                                value={
                                                    vals[f.key]?.op ?? 'bevat'
                                                }
                                                onChange={(e) =>
                                                    set(f.key, {
                                                        op: e.target
                                                            .value as Op,
                                                    })
                                                }
                                            >
                                                <option value="bevat">
                                                    {t('contains')}
                                                </option>
                                                <option value="begint">
                                                    {t('starts with')}
                                                </option>
                                                <option value="gelijk">
                                                    {t('is equal to')}
                                                </option>
                                            </select>
                                            <input
                                                className={input}
                                                value={
                                                    vals[f.key]?.waarde ?? ''
                                                }
                                                onChange={(e) =>
                                                    set(f.key, {
                                                        waarde: e.target.value,
                                                    })
                                                }
                                                onKeyDown={onEnter}
                                            />
                                        </>
                                    )}
                                </div>
                            ),
                        )}
                    </section>

                    {!isTickets && (
                        <section className="border-t border-gray-200 pt-4 dark:border-slate-800">
                            <h2 className="mb-2 text-sm font-bold">
                                {t('Other')}
                            </h2>
                            <label className="flex items-center gap-2">
                                <Checkbox
                                    checked={archive}
                                    onCheckedChange={(v) =>
                                        setArchive(v === true)
                                    }
                                />{' '}
                                {t('Also archived :kind', {
                                    kind: current?.label.toLowerCase(),
                                })}
                            </label>
                        </section>
                    )}
                    {isTickets && (
                        <section className="border-t border-gray-200 pt-4 dark:border-slate-800">
                            <h2 className="mb-2 text-sm font-bold">
                                {t('Other')}
                            </h2>
                            <div className="grid grid-cols-[200px_minmax(0,1fr)] items-center gap-3 py-0.5">
                                <span>{t('Status')}</span>
                                <select
                                    className={`${input} max-w-60`}
                                    value={status}
                                    onChange={(e) =>
                                        setStatus(
                                            e.target.value as typeof status,
                                        )
                                    }
                                >
                                    <option value="alle">
                                        {t('All tickets')}
                                    </option>
                                    <option value="open">
                                        {t('Open only')}
                                    </option>
                                    <option value="gereed">
                                        {t('Resolved / closed only')}
                                    </option>
                                </select>
                            </div>
                            <div className="grid grid-cols-[200px_minmax(0,1fr)] items-center gap-3 py-0.5">
                                <span>{t('Line')}</span>
                                <select
                                    className={`${input} max-w-60`}
                                    value={lijn}
                                    onChange={(e) => setLijn(e.target.value)}
                                >
                                    <option value="">
                                        {t('First and second line')}
                                    </option>
                                    <option value="1">{t('First-line')}</option>
                                    <option value="2">
                                        {t('Second-line')}
                                    </option>
                                </select>
                            </div>
                        </section>
                    )}

                    <section className="border-t border-gray-200 pt-4 dark:border-slate-800">
                        <h2 className="mb-2 text-sm font-bold">
                            {t('Filter registration date')}
                        </h2>
                        {radio('', t('No'))}
                        {radio(
                            'periode',
                            t('Period'),
                            <div className="flex max-w-md items-center gap-2">
                                <input
                                    type="date"
                                    className={input}
                                    value={d.van}
                                    onChange={(e) =>
                                        setD({ ...d, van: e.target.value })
                                    }
                                />
                                <span>{t('to')}</span>
                                <input
                                    type="date"
                                    className={input}
                                    value={d.tot}
                                    onChange={(e) =>
                                        setD({ ...d, tot: e.target.value })
                                    }
                                />
                            </div>,
                        )}
                        {radio(
                            'jaar',
                            t('Year'),
                            <div className="max-w-52">{yearSelect}</div>,
                        )}
                        {radio(
                            'kwartaal',
                            t('Quarter'),
                            <div className="grid max-w-md grid-cols-2 gap-2">
                                <select
                                    className={input}
                                    value={d.kwartaal}
                                    onChange={(e) =>
                                        setD({
                                            ...d,
                                            kwartaal: Number(e.target.value),
                                        })
                                    }
                                >
                                    {[1, 2, 3, 4].map((k) => (
                                        <option key={k}>{k}</option>
                                    ))}
                                </select>
                                {yearSelect}
                            </div>,
                        )}
                        {radio(
                            'maand',
                            t('Month'),
                            <div className="grid max-w-md grid-cols-2 gap-2">
                                <select
                                    className={input}
                                    value={d.maand}
                                    onChange={(e) =>
                                        setD({
                                            ...d,
                                            maand: Number(e.target.value),
                                        })
                                    }
                                >
                                    {months().map((m, i) => (
                                        <option key={m} value={i + 1}>
                                            {m}
                                        </option>
                                    ))}
                                </select>
                                {yearSelect}
                            </div>,
                        )}
                        {radio(
                            'week',
                            t('Week'),
                            <div className="grid max-w-md grid-cols-2 gap-2">
                                <select
                                    className={input}
                                    value={d.week}
                                    onChange={(e) =>
                                        setD({
                                            ...d,
                                            week: Number(e.target.value),
                                        })
                                    }
                                >
                                    {Array.from(
                                        { length: 53 },
                                        (_, i) => i + 1,
                                    ).map((w) => (
                                        <option key={w}>{w}</option>
                                    ))}
                                </select>
                                {yearSelect}
                            </div>,
                        )}
                    </section>

                    <div className="border-t border-gray-200 pt-4 dark:border-slate-800">
                        <Button onClick={run}>
                            <Search /> {t('Search')}
                        </Button>
                    </div>
                </div>
            }
        </div>
    );
}
