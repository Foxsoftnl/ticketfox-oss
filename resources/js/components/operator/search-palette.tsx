import { usePage } from '@inertiajs/react';
import { Loader2, Search } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { OperatorIcon, IconBadge } from '@/components/operator/icons';
import type { OperatorIconName } from '@/components/operator/icons';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { useModules } from '@/lib/modules';
import { cn } from '@/lib/utils';

import { t, tc } from '@/lib/i18n';
type TicketHit = {
    id: number;
    url: string;
    number: string;
    /** HTML met <mark> rond de zoekwoorden (server escapet de rest) */
    subject: string;
    snippet: string | null;
    action_hits?: number;
    line?: number;
    caller?: string | null;
    group?: string | null;
    date: string;
    state: string;
};
type Mode = 'all' | 'tickets' | 'changes' | 'problems';
/** Stand → zoekadres, icoon en naam voor Uitgebreid zoeken */
const CARD_MODES = (): Record<
    Exclude<Mode, 'all'>,
    {
        url: string;
        icon: OperatorIconName;
        label: string;
        soort: string;
        placeholder: string;
    }
> => ({
    tickets: {
        url: '/zoeken/meldingen',
        icon: 'ticket1',
        label: t('Tickets'),
        soort: 'meldingen',
        placeholder:
            t('Ticket number, requester or words from description, request and actions…'),
    },
    changes: {
        url: '/zoeken/kaarten/wijzigingen',
        icon: 'change',
        label: t('Changes'),
        soort: 'wijzigingen',
        placeholder:
            t('Change number or words from description, request and actions…'),
    },
    problems: {
        url: '/zoeken/kaarten/problemen',
        icon: 'problem',
        label: t('Problems'),
        soort: 'problemen',
        placeholder:
            t('Problem number or words from description, cause, solution and actions…'),
    },
});
const MODE_KEY = 'tf:search-mode';

type Group = {
    resource: string;
    label: string;
    icon: OperatorIconName;
    items: { id: number; label: string; sub: string | null; url: string }[];
};

/**
 * Zoeken (Ctrl+Spatie): "Algemeen" (snel naar een kaart: personen, behandelaars, organisaties, assets, kennisitems, …)
 * en "Melding zoeken" (volledige tekst in meldingen: omschrijving, verzoek en acties, ook gereedgemelde).
 * Tab wisselt van stand; pijltjes + Enter openen de kaart in een tabblad.
 */
export function SearchPalette({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
}) {
    const [q, setQ] = useState('');
    const [groups, setGroups] = useState<Group[]>([]);
    const [loading, setLoading] = useState(false);
    const [index, setIndex] = useState(0);
    const listRef = useRef<HTMLDivElement>(null);
    const inputRef = useRef<HTMLInputElement>(null);
    const features = useModules();
    const perms =
        usePage<{ permissions?: Record<string, string[]> }>().props
            .permissions ?? {};
    const can = (p: string) => (perms[p] ?? []).includes('read');
    // Standen waar deze behandelaar in mag zoeken
    const modes = [
        ['all', t('General'), null],
        ['tickets', t('Tickets'), 'ticket1'],
        ...(features.changes !== false && can('changes.changes')
            ? [['changes', t('Changes'), 'change']]
            : []),
        ...(features.problems !== false && can('problems.problems')
            ? [['problems', t('Problems'), 'problem']]
            : []),
    ] as [Mode, string, OperatorIconName | null][];
    const [mode, setModeState] = useState<Mode>(() => {
        const saved = localStorage.getItem(MODE_KEY) as Mode | null;
        return saved &&
            ['all', 'tickets', 'changes', 'problems'].includes(saved)
            ? saved
            : 'all';
    });
    const card = mode === 'all' ? null : CARD_MODES()[mode];
    const [status, setStatus] = useState<
        'alle' | 'open' | 'gereed' | 'gearchiveerd'
    >('alle');
    const [tickets, setTickets] = useState<{
        total: number;
        items: TicketHit[];
    } | null>(null);
    const setMode = (m: Mode) => {
        setModeState(m);
        localStorage.setItem(MODE_KEY, m);
        setIndex(0);
        inputRef.current?.focus();
    };

    const flat = useMemo(
        () =>
            card
                ? (tickets?.items ?? []).map((t) => ({ url: t.url }))
                : groups.flatMap((g) =>
                      g.items.map((i) => ({ ...i, icon: g.icon })),
                  ),
        [groups, tickets, mode],
    );

    useEffect(() => {
        if (!open) return;
        if (q.trim().length < 2) {
            setGroups([]);
            setTickets(null);
            return;
        }
        const controller = new AbortController();
        setLoading(true);
        const t = setTimeout(
            () => {
                const url = card
                    ? `${card.url}?q=${encodeURIComponent(q)}&status=${status}`
                    : `/zoeken?q=${encodeURIComponent(q)}`;
                fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                })
                    .then((r) => r.json())
                    .then((data) => {
                        if (card) setTickets(data);
                        else setGroups(data as Group[]);
                        setIndex(0);
                    })
                    .catch(() => {})
                    .finally(() => setLoading(false));
            },
            card ? 250 : 150,
        );
        return () => {
            clearTimeout(t);
            controller.abort();
        };
    }, [q, open, mode, status]);

    useEffect(() => {
        if (!open) setQ('');
    }, [open]);

    const go = (url?: string) => {
        if (!url) return;
        onOpenChange(false);
        window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
    };

    useEffect(() => {
        listRef.current
            ?.querySelector('[data-active=true]')
            ?.scrollIntoView({ block: 'nearest' });
    }, [index]);

    let n = -1;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                // Zijbalk en bovenbalk blijven zichtbaar; alleen het werkgebied licht gedimd, paneel met duidelijke schaduw
                overlayClassName="top-12 left-[var(--rail-w,56px)] bg-black/15 dark:bg-black/40"
                className={cn(
                    'top-14 left-[calc(var(--rail-w,56px)+12px)] translate-x-0 translate-y-0 gap-0 overflow-hidden p-0 shadow-2xl ring-1 ring-black/5 data-[state=closed]:zoom-out-100 data-[state=closed]:slide-out-to-left-2 data-[state=open]:zoom-in-100 data-[state=open]:slide-in-from-left-2',
                    card ? 'sm:max-w-3xl' : 'sm:max-w-xl',
                )}
                showCloseButton={false}
            >
                <DialogTitle className="sr-only">{t('Search')}</DialogTitle>
                <div className="flex items-center gap-2 border-b border-gray-200 px-3 pt-2.5 pb-2 dark:border-slate-700">
                    <div className="inline-flex rounded-md border border-gray-300 p-0.5 text-[12px] dark:border-slate-600">
                        {modes.map(([m, label, icon]) => (
                            <button
                                key={m}
                                type="button"
                                onClick={() => setMode(m)}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded px-2.5 py-1',
                                    mode === m
                                        ? 'bg-gray-900 font-medium text-white dark:bg-slate-200 dark:text-slate-900'
                                        : 'text-gray-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-slate-800',
                                )}
                            >
                                {icon ? (
                                    <OperatorIcon
                                        name={icon}
                                        className="size-3.5"
                                    />
                                ) : (
                                    <Search className="size-3.5" />
                                )}
                                {label}
                            </button>
                        ))}
                    </div>
                    {card && (
                        <div className="ml-2 inline-flex gap-1 text-[12px]">
                            {(
                                [
                                    ['alle', t('All')],
                                    ['open', t('Open (status)')],
                                    ['gereed', t('Resolved')],
                                    ['gearchiveerd', t('Archived')],
                                ] as const
                            ).map(([v, label]) => (
                                <button
                                    key={v}
                                    type="button"
                                    onClick={() => {
                                        setStatus(v);
                                        inputRef.current?.focus();
                                    }}
                                    className={cn(
                                        'rounded px-2 py-1',
                                        status === v
                                            ? 'bg-gray-200 font-medium dark:bg-slate-700'
                                            : 'text-gray-600 hover:bg-gray-100 dark:text-slate-400 dark:hover:bg-slate-800',
                                    )}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>
                    )}
                </div>
                <div className="flex items-center gap-2 border-b border-gray-200 px-4 dark:border-slate-700">
                    {loading ? (
                        <Loader2 className="size-5 animate-spin text-gray-400" />
                    ) : (
                        <Search className="size-5 text-gray-400" />
                    )}
                    <input
                        ref={inputRef}
                        autoFocus
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                setIndex((i) =>
                                    Math.min(i + 1, flat.length - 1),
                                );
                            } else if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                setIndex((i) => Math.max(i - 1, 0));
                            } else if (e.key === 'Enter') {
                                e.preventDefault();
                                go(flat[index]?.url);
                            } else if (
                                (e.key === 'ArrowLeft' ||
                                    e.key === 'ArrowRight') &&
                                !e.shiftKey &&
                                !e.altKey &&
                                !e.ctrlKey &&
                                !e.metaKey
                            ) {
                                // ← / →: vorige / volgende stand (Algemeen, Meldingen, Wijzigingen, …)
                                e.preventDefault();
                                const at = modes.findIndex(([m]) => m === mode);
                                const step = e.key === 'ArrowLeft' ? -1 : 1;
                                setMode(
                                    modes[
                                        (at + step + modes.length) %
                                            modes.length
                                    ][0],
                                );
                            } else if (e.key === 'Tab' && !e.shiftKey) {
                                e.preventDefault();
                                // Tab: volgende stand (Algemeen → Meldingen → Wijzigingen → Problemen)
                                const at = modes.findIndex(([m]) => m === mode);
                                setMode(modes[(at + 1) % modes.length][0]);
                            }
                        }}
                        placeholder={
                            card
                                ? card.placeholder
                                : t('Persons, operators, ticket numbers, assets…')
                        }
                        className="h-12 flex-1 bg-transparent text-[15px] outline-none"
                    />
                    <kbd className="rounded border border-gray-300 px-1.5 text-[11px] text-gray-500 dark:border-slate-600">
                        Esc
                    </kbd>
                </div>
                <div ref={listRef} className="max-h-[55vh] overflow-auto py-2">
                    {q.trim().length < 2 && (
                        <p className="px-4 py-6 text-center text-sm text-gray-500">
                            {t('Type at least 2 characters.')}
                        </p>
                    )}
                    {q.trim().length >= 2 &&
                        !loading &&
                        mode === 'all' &&
                        groups.length === 0 && (
                            <p className="px-4 py-6 text-center text-sm text-gray-500">
                                {t('Nothing found for ":query".', { query: q })}
                            </p>
                        )}
                    {card && tickets && q.trim().length >= 2 && (
                        <>
                            <div className="px-4 py-1 text-[11px] font-semibold tracking-wide text-gray-500 uppercase">
                                {tickets.total === 0
                                    ? t('No :items found for ":query"', { items: card.label.toLowerCase(), query: q })
                                    : `${card.soort === 'meldingen' ? tc(':count ticket|:count tickets', tickets.total) : card.soort === 'wijzigingen' ? tc(':count change|:count changes', tickets.total) : tc(':count problem|:count problems', tickets.total)}${tickets.total > tickets.items.length ? ` (${t('first :count', { count: tickets.items.length })})` : ''}`}
                            </div>
                            {tickets.items.map((hit, i) => (
                                <button
                                    key={hit.id}
                                    type="button"
                                    data-active={i === index}
                                    onMouseEnter={() => setIndex(i)}
                                    onClick={() => go(hit.url)}
                                    className={cn(
                                        'flex w-full items-start gap-3 px-4 py-2 text-left [&_mark]:rounded-sm [&_mark]:bg-amber-200/70 [&_mark]:px-0.5 [&_mark]:text-inherit dark:[&_mark]:bg-amber-500/30',
                                        i === index && 'bg-brand-soft',
                                    )}
                                >
                                    <span className="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded bg-primary/10 text-primary">
                                        <OperatorIcon
                                            name={
                                                mode === 'tickets'
                                                    ? hit.line === 2
                                                        ? 'ticket2'
                                                        : 'ticket1'
                                                    : card.icon
                                            }
                                            className="size-4"
                                        />
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-baseline gap-2 text-[13px]">
                                            <span className="shrink-0 font-medium tabular-nums">
                                                {hit.number}
                                            </span>
                                            <span
                                                className="truncate"
                                                dangerouslySetInnerHTML={{
                                                    __html: hit.subject,
                                                }}
                                            />
                                        </span>
                                        {hit.snippet && (
                                            <span
                                                className="mt-0.5 line-clamp-2 block text-[12px] text-gray-600 dark:text-slate-400"
                                                dangerouslySetInnerHTML={{
                                                    __html: `…${hit.snippet}…`,
                                                }}
                                            />
                                        )}
                                        <span className="mt-0.5 block truncate text-[11px] text-gray-500">
                                            {[
                                                hit.state,
                                                hit.date,
                                                hit.caller,
                                                hit.group,
                                                (hit.action_hits ?? 0) > 1
                                                    ? t(':count actions with a hit', { count: hit.action_hits })
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </span>
                                    {i === index && (
                                        <span className="mt-1 text-[11px] text-gray-400">
                                            Enter ↵
                                        </span>
                                    )}
                                </button>
                            ))}
                        </>
                    )}
                    {mode === 'all' &&
                        groups.map((g) => (
                            <div key={g.resource} className="mb-1">
                                <div className="px-4 py-1 text-[11px] font-semibold tracking-wide text-gray-500 uppercase">
                                    {g.label}
                                </div>
                                {g.items.map((item) => {
                                    n++;
                                    const i = n;
                                    return (
                                        <button
                                            key={item.url}
                                            type="button"
                                            data-active={i === index}
                                            onMouseEnter={() => setIndex(i)}
                                            onClick={() => go(item.url)}
                                            className={cn(
                                                'flex w-full items-center gap-3 px-4 py-1.5 text-left',
                                                i === index && 'bg-brand-soft',
                                            )}
                                        >
                                            <IconBadge
                                                name={g.icon}
                                                size="sm"
                                            />
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-[13px] font-medium">
                                                    {item.label}
                                                </span>
                                                {item.sub && (
                                                    <span className="block truncate text-[11px] text-gray-500">
                                                        {item.sub}
                                                    </span>
                                                )}
                                            </span>
                                            {i === index && (
                                                <span className="text-[11px] text-gray-400">
                                                    Enter ↵
                                                </span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        ))}
                </div>
                {
                    // Alle treffers als overzicht, of verder met Uitgebreid zoeken (alle kaartsoorten)
                    <div className="flex items-center gap-4 border-t border-gray-200 px-4 py-2 text-[13px] dark:border-slate-700">
                        {mode === 'tickets' && q.trim().length >= 2 && (
                            <button
                                type="button"
                                className="font-medium text-primary hover:underline"
                                onClick={() =>
                                    go(
                                        `/meldingen/zoekresultaten?q=${encodeURIComponent(q.trim())}${status !== 'alle' ? `&status=${status}` : ''}`,
                                    )
                                }
                            >
                                {t('All results in a list')}
                            </button>
                        )}
                        <button
                            type="button"
                            className="ml-auto font-medium text-primary hover:underline"
                            onClick={() =>
                                go(
                                    `/zoeken/uitgebreid?${new URLSearchParams({ ...(card ? { soort: card.soort } : {}), q: q.trim() })}`,
                                )
                            }
                        >
                            {t('Advanced search')}
                        </button>
                    </div>
                }
            </DialogContent>
        </Dialog>
    );
}
