import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, Clock, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { initials, inputCls } from '@/components/mobile/ui';
import { TicketRow, type Item } from '@/pages/mobiel/werk';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type AssetHit = {
    id: number;
    number: string;
    type: string | null;
    summary: string | null;
    operational: boolean;
};
type PersonHit = {
    id: number;
    name: string;
    number: string | null;
    place: string | null;
    email: string | null;
};
const KEY = 'tf:m:zoeken';

/**
 * Zoeken in de app: één veld bovenin, resultaten tijdens typen, meldingen en assets in eigen blokken.
 * Zonder zoektekst: je laatste zoekopdrachten.
 */
export default function Zoeken() {
    const [q, setQ] = useState('');
    const [res, setRes] = useState<{
        tickets: Item[];
        assets: AssetHit[];
        persons?: PersonHit[];
    } | null>(null);
    const [busy, setBusy] = useState(false);
    const [tab, setTab] = useState<
        'alles' | 'meldingen' | 'personen' | 'assets'
    >('alles');
    const [recent, setRecent] = useState<string[]>(() => {
        try {
            return JSON.parse(localStorage.getItem(KEY) ?? '[]');
        } catch {
            return [];
        }
    });
    const input = useRef<HTMLInputElement>(null);
    // Focus overnemen van het onzichtbare veld (toetsenbord blijft open op de iPhone)
    useEffect(() => {
        input.current?.focus();
        document.getElementById('tf-kb-prime')?.remove();
    }, []);

    useEffect(() => {
        const s = q.trim();
        if (s.length < 2) {
            setRes(null);
            return;
        }
        setBusy(true);
        const ctrl = new AbortController();
        const t = window.setTimeout(
            () =>
                fetch(`/m/zoeken/resultaten?q=${encodeURIComponent(s)}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: ctrl.signal,
                })
                    .then((r) => r.json())
                    .then((d) => setRes(d))
                    .catch(() => {})
                    .finally(() => setBusy(false)),
            200,
        );
        return () => {
            window.clearTimeout(t);
            ctrl.abort();
        };
    }, [q]);

    const remember = () => {
        const s = q.trim();
        if (s.length < 2) return;
        const next = [
            s,
            ...recent.filter((r) => r.toLowerCase() !== s.toLowerCase()),
        ].slice(0, 8);
        setRecent(next);
        localStorage.setItem(KEY, JSON.stringify(next));
    };
    const persons = res?.persons ?? [];
    const showTickets =
        (tab === 'alles' || tab === 'meldingen') &&
        (res?.tickets.length ?? 0) > 0;
    const showPersons =
        (tab === 'alles' || tab === 'personen') && persons.length > 0;
    const showAssets =
        (tab === 'alles' || tab === 'assets') && (res?.assets.length ?? 0) > 0;

    return (
        <>
            <Head title={t('Search')} />
            <header className="sticky top-0 z-30 bg-navy pt-[env(safe-area-inset-top)] text-white shadow-sm">
                <div className="flex h-14 items-center gap-1.5 px-1.5">
                    <button
                        type="button"
                        aria-label={t('Back')}
                        onClick={() =>
                            window.history.length > 1
                                ? window.history.back()
                                : router.visit('/m')
                        }
                        className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                    >
                        <ChevronLeft className="size-6" />
                    </button>
                    <div className="relative min-w-0 flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-500" />
                        <input
                            ref={input}
                            autoFocus
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            onKeyDown={(e) =>
                                e.key === 'Enter' &&
                                (remember(), input.current?.blur())
                            }
                            placeholder={t('Ticket, person or asset')}
                            className={cn(
                                inputCls,
                                'border-0 pr-9 pl-9 text-gray-900',
                            )}
                            enterKeyHint="search"
                        />
                        {q && (
                            <button
                                type="button"
                                aria-label={t('Clear (search)')}
                                onClick={() => (
                                    setQ(''),
                                    input.current?.focus()
                                )}
                                className="absolute top-1/2 right-1 flex size-8 -translate-y-1/2 items-center justify-center text-gray-500"
                            >
                                <X className="size-4" />
                            </button>
                        )}
                    </div>
                    <span className="w-1.5" />
                </div>
                {res && (
                    <div className="flex px-1">
                        {(
                            [
                                [
                                    'alles',
                                    t('Everything'),
                                    res.tickets.length +
                                        persons.length +
                                        res.assets.length,
                                ],
                                [
                                    'meldingen',
                                    t('Tickets'),
                                    res.tickets.length,
                                ],
                                ['personen', t('Persons'), persons.length],
                                ['assets', t('Assets'), res.assets.length],
                            ] as const
                        ).map(([k, label, n]) => (
                            <button
                                key={k}
                                type="button"
                                onClick={() => setTab(k)}
                                className={cn(
                                    'flex flex-1 items-center justify-center gap-1.5 border-b-2 py-2 text-[13px] font-semibold',
                                    tab === k
                                        ? 'border-primary text-white'
                                        : 'border-transparent text-white/60',
                                )}
                            >
                                {label}{' '}
                                <span className="font-normal tabular-nums">
                                    {n}
                                </span>
                            </button>
                        ))}
                    </div>
                )}
            </header>

            {!res && !busy && (
                <>
                    {recent.length > 0 ? (
                        <section className="mt-2 border-y border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                            <div className="flex items-center px-4 pt-2.5 pb-1">
                                <h2 className="flex-1 text-[13px] font-bold text-gray-600">
                                    {t('Recently searched')}
                                </h2>
                                <button
                                    type="button"
                                    className="text-[13px] text-primary"
                                    onClick={() => {
                                        setRecent([]);
                                        localStorage.removeItem(KEY);
                                    }}
                                >
                                    {t('Clear (search)')}
                                </button>
                            </div>
                            {recent.map((r) => (
                                <button
                                    key={r}
                                    type="button"
                                    onClick={() => setQ(r)}
                                    className="flex w-full items-center gap-3 border-t border-gray-100 px-4 py-2.5 text-left text-[15px] first:border-t-0 active:bg-gray-50"
                                >
                                    <Clock className="size-4 text-gray-400" />
                                    {r}
                                </button>
                            ))}
                        </section>
                    ) : (
                        <p className="px-8 py-12 text-center text-[14px] text-gray-500">
                            {t(
                                'Search by ticket number, subject, person, asset ID, name or serial number.',
                            )}
                        </p>
                    )}
                </>
            )}
            {busy && !res && (
                <p className="px-6 py-12 text-center text-[14px] text-gray-500">
                    {t('Searching…')}
                </p>
            )}

            {res && !showTickets && !showPersons && !showAssets && (
                <p className="px-6 py-12 text-center text-[14px] text-gray-500">
                    {t('Nothing found for ":query".', { query: q.trim() })}
                </p>
            )}

            {showTickets && (
                <section className="mt-2 border-y border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="px-4 pt-2.5 pb-1 text-[13px] font-bold text-gray-600">
                        {t('Tickets')}
                    </h2>
                    {res!.tickets.map((t) => (
                        <Link
                            key={t.id}
                            href={`/m/meldingen/${t.id}`}
                            onClick={remember}
                            className="block border-t border-gray-100 px-4 py-2.5 active:bg-gray-50 dark:border-slate-800"
                        >
                            <TicketRow t={t} />
                        </Link>
                    ))}
                </section>
            )}
            {showPersons && (
                <section className="mt-2 border-y border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="px-4 pt-2.5 pb-1 text-[13px] font-bold text-gray-600">
                        {t('Persons')}
                    </h2>
                    {persons.map((p) => (
                        <Link
                            key={p.id}
                            href={`/m/personen/${p.id}`}
                            onClick={remember}
                            className="flex items-center gap-3 border-t border-gray-100 px-4 py-2.5 active:bg-gray-50 dark:border-slate-800"
                        >
                            <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-gray-200 text-[13px] font-semibold text-gray-700 dark:bg-slate-700 dark:text-slate-200">
                                {initials(p.name)}
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-[15px] font-semibold">
                                    {p.name}
                                </span>
                                <span className="block truncate text-[13px] text-gray-500">
                                    {[p.number, p.place, p.email]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            </span>
                        </Link>
                    ))}
                </section>
            )}
            {showAssets && (
                <section className="mt-2 border-y border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="px-4 pt-2.5 pb-1 text-[13px] font-bold text-gray-600">
                        {t('Assets')}
                    </h2>
                    {res!.assets.map((a) => (
                        <Link
                            key={a.id}
                            href={`/m/assets/${a.id}`}
                            onClick={remember}
                            className="flex items-center gap-3 border-t border-gray-100 px-4 py-2.5 active:bg-gray-50 dark:border-slate-800"
                        >
                            <span className="min-w-0 flex-1">
                                <span className="block text-[15px] font-semibold">
                                    {a.number}
                                </span>
                                <span className="block truncate text-[13px] text-gray-500">
                                    {[a.type, a.summary]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            </span>
                            {!a.operational && (
                                <span className="rounded bg-red-100 px-1.5 py-px text-[12px] font-semibold text-red-800">
                                    {t('Not operational')}
                                </span>
                            )}
                        </Link>
                    ))}
                </section>
            )}
        </>
    );
}
