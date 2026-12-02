import { usePage } from '@inertiajs/react';
import { AlertTriangle, Wrench, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';

import { intlLocale, t } from '@/lib/i18n';
import { tn } from '@/lib/trans';
export type Maintenance = {
    id: number;
    title: string;
    description: string | null;
    version: string | null;
    notes: string | null;
    starts_at: string;
    ends_at: string;
    duration_minutes: number;
    /** Update van TicketFox of ander onderhoud (servers, netwerk, …) */
    kind?: 'update' | 'maintenance';
    /** Omgeving afgesloten tijdens het onderhoud (wie dit ziet, heeft toegang via zijn IP-adres) */
    lock?: boolean;
};

/**
 * Onderhoud volgens de server. Begint met wat de pagina meekreeg; zolang er onderhoud staat, wordt elke minuut
 * nagevraagd (zonder de pagina te verversen, dus halfingevulde kaarten blijven staan). Klaar of afgelast → weg.
 */
const store = {
    value: undefined as Maintenance | null | undefined,
    listeners: new Set<() => void>(),
    timer: 0,
    set(v: Maintenance | null) {
        if (JSON.stringify(v) === JSON.stringify(this.value)) return;
        this.value = v;
        this.listeners.forEach((l) => l());
        this.schedule();
    },
    schedule() {
        window.clearInterval(this.timer);
        this.timer = 0;
        if (!this.value) return;
        this.timer = window.setInterval(async () => {
            try {
                const r = await fetch('/onderhoud/status', {
                    headers: { Accept: 'application/json' },
                });
                // Omgeving afgesloten voor dit IP-adres: pagina opnieuw laden, dan verschijnt de onderhoudspagina
                if (r.headers.get('X-TicketFox-Maintenance') === 'locked') {
                    window.location.reload();
                    return;
                }
                // Tijdens de update zelf (onderhoudsmodus) geen antwoord: gewoon blijven tonen
                if (r.ok)
                    this.set(
                        (
                            (await r.json()) as {
                                maintenance: Maintenance | null;
                            }
                        ).maintenance,
                    );
            } catch {
                // offline/onderhoud: volgende keer opnieuw
            }
        }, 60_000);
    },
};

export function useMaintenance(): Maintenance | null {
    const fromPage =
        (usePage().props as { maintenance?: Maintenance | null }).maintenance ??
        null;
    const [, rerender] = useState(0);
    // Nieuwe pagina-gegevens (navigeren) gaan voor
    const pageKey = JSON.stringify(fromPage);
    useEffect(() => {
        store.set(fromPage);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [pageKey]);
    useEffect(() => {
        const l = () => rerender((n) => n + 1);
        store.listeners.add(l);
        return () => {
            store.listeners.delete(l);
        };
    }, []);
    return store.value === undefined ? fromPage : store.value;
}

/** Huidige tijd, elke 30 seconden bijgewerkt (banner verschijnt/verdwijnt vanzelf). */
function useNow(): number {
    const [now, setNow] = useState(() => Date.now());
    useEffect(() => {
        const t = window.setInterval(() => setNow(Date.now()), 30_000);
        return () => window.clearInterval(t);
    }, []);
    return now;
}

const time = (iso: string) =>
    new Date(iso).toLocaleTimeString(intlLocale(), {
        hour: '2-digit',
        minute: '2-digit',
    });
const day = (iso: string) =>
    new Date(iso).toLocaleDateString(intlLocale(), {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
const duration = (m: number) =>
    m < 60
        ? t(':count minutes', { count: m })
        : m % 60
          ? t(':hours hours and :minutes minutes', { hours: Math.floor(m / 60), minutes: m % 60 })
          : t(':hours hours', { hours: Math.floor(m / 60) });

/**
 * Verplichte widget bovenaan het dashboard zodra onderhoud is aangekondigd (niet weg te klikken):
 * wat er komt, wanneer en hoe lang TicketFox niet beschikbaar is.
 */
export function MaintenanceWidget() {
    const m = useMaintenance();
    const now = useNow();
    if (!m || now >= Date.parse(m.ends_at)) return null;
    const running = now >= Date.parse(m.starts_at);

    return (
        <section className="mb-5 overflow-hidden rounded-md border border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/30">
            <div className="flex items-start gap-3 px-4 py-3">
                <Wrench className="mt-0.5 size-5 shrink-0 text-amber-600" />
                <div className="min-w-0 flex-1 text-sm">
                    <div className="font-semibold text-slate-900 dark:text-slate-100">
                        {running ? t('Maintenance in progress') : t('Scheduled maintenance')}:{' '}
                        {m.title}
                        {m.version && (
                            <span className="ml-2 rounded bg-white px-1.5 py-0.5 font-mono text-xs text-slate-600 ring-1 ring-amber-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-amber-900">
                                {m.version}
                            </span>
                        )}
                    </div>
                    <p className="mt-1 text-slate-700 dark:text-slate-300">
                        {tn(
                            t(':when is TicketFox unavailable for about :duration (until ± :end). Save your work before then.', { end: time(m.ends_at) }),
                            {
                                when: (
                                    <b>
                                        {t(':day at :time', { day: day(m.starts_at), time: time(m.starts_at) })}
                                    </b>
                                ),
                                duration: <b>{duration(m.duration_minutes)}</b>,
                            },
                        )}
                        {running &&
                            m.lock &&
                            ` ${t('The environment is closed; you have access from this network.')}`}
                    </p>
                    {m.description && (
                        <p className="mt-1 whitespace-pre-line text-slate-600 dark:text-slate-400">
                            {m.description}
                        </p>
                    )}
                    {m.kind !== 'maintenance' && (
                        <p className="mt-1.5 text-slate-600 dark:text-slate-400">
                            {tn(t('Curious what is new? Have a look at :link.'), {
                                link: (
                                    <a
                                        href="https://ticketfox.cloud/updates"
                                        target="_blank"
                                        rel="noreferrer"
                                        className="font-medium text-amber-800 underline-offset-2 hover:underline dark:text-amber-300"
                                    >
                                        ticketfox.cloud/updates
                                    </a>
                                ),
                            })}
                        </p>
                    )}
                </div>
            </div>
        </section>
    );
}

/** Kleine banner bovenin, vanaf 30 minuten vóór het onderhoud tot het klaar is. */
/** Weggeklikt per onderhoud en fase: bij een nieuw tijdstip of zodra het onderhoud begint, komt hij terug. */
const DISMISS_KEY = 'ticketfox.maintenance-banner';

export function MaintenanceBanner() {
    const m = useMaintenance();
    const now = useNow();
    const [dismissed, setDismissed] = useState<string | null>(() => {
        try {
            return localStorage.getItem(DISMISS_KEY);
        } catch {
            return null;
        }
    });
    if (!m) return null;
    const start = Date.parse(m.starts_at);
    const end = Date.parse(m.ends_at);
    if (now < start - 30 * 60_000 || now >= end) return null;
    const running = now >= start;
    const key = `${m.id}|${m.starts_at}|${running ? 'bezig' : 'vooraf'}`;
    if (dismissed === key) return null;
    const dismiss = () => {
        setDismissed(key);
        try {
            localStorage.setItem(DISMISS_KEY, key);
        } catch {
            // geen opslag: alleen voor deze pagina weg
        }
    };

    return (
        <div className="relative flex min-h-7 shrink-0 items-center justify-center gap-2 bg-amber-400 py-1 pr-9 pl-4 text-center text-[12px] font-medium text-amber-950">
            <AlertTriangle className="size-3.5 shrink-0" />
            {running ? (
                m.lock ? (
                    <span>
                        {t('Maintenance in progress: :title. The environment is closed to others until ± :end; you have access from this network.', { title: m.title, end: time(m.ends_at) })}
                    </span>
                ) : (
                    <span>
                        {m.kind === 'maintenance'
                            ? t('Maintenance in progress: :title. TicketFox may be unavailable until ± :end.', { title: m.title, end: time(m.ends_at) })
                            : t('Maintenance in progress: TicketFox is being updated and may be unavailable until ± :end.', { end: time(m.ends_at) })}
                    </span>
                )
            ) : (
                <span>
                    {tn(
                        m.kind === 'maintenance'
                            ? t(':note at :time maintenance starts (:title) and TicketFox is unavailable for about :duration. Save your work before :time.', { time: time(m.starts_at), title: m.title, duration: duration(m.duration_minutes) })
                            : t(':note at :time TicketFox is being updated and will be unavailable for about :duration. Save your work before :time.', { time: time(m.starts_at), duration: duration(m.duration_minutes) }),
                        { note: <b>{t('Note:')}</b> },
                    )}
                </span>
            )}
            <button
                type="button"
                onClick={dismiss}
                title={t('Close notice')}
                aria-label={t('Close notice')}
                className="absolute top-1/2 right-2 grid size-5 -translate-y-1/2 place-items-center rounded hover:bg-amber-500/60"
            >
                <X className="size-3.5" />
            </button>
        </div>
    );
}
