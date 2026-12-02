import { useIsActiveTab } from '@/components/operator/tabs';
import { useShortcut } from '@/hooks/use-shortcut';
import { router } from '@inertiajs/react';
import {
    ArrowLeft,
    ChevronDown,
    ExternalLink,
    Folder,
    Lightbulb,
    Search,
    ThumbsDown,
    ThumbsUp,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { CopyText } from '@/components/copy-text';
import { RichText } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
type Hit = {
    id: number;
    number: string;
    title: string;
    folder: string | null;
    snippet: string;
};
type Detail = {
    id: number;
    number: string;
    title: string;
    folder: string | null;
    description: string | null;
    content: string | null;
    operator_note: string | null;
    /** In het portaal alleen voor deze doelgroep */
    audience?: string | null;
};

const SESSION_KEY = 'tf:ki-panel';
const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/**
 * Kennisitems in de melding: een klein balkje rechtsonder met "Kennisitems" en een zoekveld.
 * Aanklikken of in het zoekveld tikken schuift de lijst omhoog uit (met animatie) en zet de cursor in het zoekveld.
 * Zonder zoektekst: suggesties bij de tekst van de melding. Maximaal 5 regels in beeld, daarna scrollen.
 * "Toepassen" zet de oplossing in het actieveld en koppelt het kennisitem aan de melding.
 */
/** Aantal suggesties dat het zichtbare balkje als laatste toonde (voor vloeiend wisselen tussen meldingen) */
let lastShown = 0;

export function KnowledgePanel({
    text,
    ticketId,
    onApply,
}: {
    text: string;
    ticketId: number | null;
    onApply: (html: string) => void;
}) {
    // Uitgeklapt blijft uitgeklapt (ook bij een andere of nieuwe melding); elke nieuwe sessie begint ingeklapt
    const [expanded, setExpandedState] = useState(
        () => sessionStorage.getItem(SESSION_KEY) === '1',
    );
    const setExpanded = (v: boolean) => {
        setExpandedState(v);
        sessionStorage.setItem(SESSION_KEY, v ? '1' : '0');
    };
    const [q, setQ] = useState('');
    const [hits, setHits] = useState<Hit[]>([]);
    const [suggestions, setSuggestions] = useState(0);
    // Elke melding heeft een eigen balkje. Verborgen tabbladen nemen de stand van het zichtbare balkje over,
    // zodat wisselen van melding vloeiend van oranje naar wit (of andersom) overloopt i.p.v. ineens.
    const isActive = useIsActiveTab();
    const [shown, setShown] = useState(() => lastShown);
    useEffect(() => {
        if (!isActive) return;
        setShown(suggestions);
        lastShown = suggestions;
        window.dispatchEvent(
            new CustomEvent('tf:ki-shown', { detail: suggestions }),
        );
    }, [isActive, suggestions]);
    useEffect(() => {
        if (isActive) return;
        const follow = (e: Event) =>
            setShown((e as CustomEvent<number>).detail);
        window.addEventListener('tf:ki-shown', follow);
        return () => window.removeEventListener('tf:ki-shown', follow);
    }, [isActive]);
    const [loading, setLoading] = useState(false);
    const [detail, setDetail] = useState<Detail | null>(null);
    const [active, setActive] = useState(0);
    const [voted, setVoted] = useState<Record<number, boolean>>({});
    const last = useRef('');
    const input = useRef<HTMLInputElement>(null);
    const list = useRef<HTMLUListElement>(null);
    const searching = q.trim() !== '';

    const expand = () => {
        setExpanded(true);
        window.setTimeout(() => input.current?.focus(), 30);
    };
    // Ctrl+K / Alt+K: kennisitems in- of uitklappen (alleen op het zichtbare tabblad)
    useShortcut('ctrl+k', () => (expanded ? setExpanded(false) : expand()), {
        enabled: isActive,
    });

    // Automatisch (vertraagd) zoeken op de tekst van de melding, of op het zoekveld
    useEffect(() => {
        const key = searching ? `q:${q.trim()}` : `t:${text.slice(0, 4000)}`;
        if (key === last.current) return;
        const t = window.setTimeout(
            () => {
                last.current = key;
                setLoading(true);
                const qs = searching
                    ? `q=${encodeURIComponent(q.trim())}`
                    : `tekst=${encodeURIComponent(text.slice(0, 4000))}`;
                fetch(`/kennis/suggesties?${qs}`, {
                    headers: { Accept: 'application/json' },
                })
                    .then((r) => (r.ok ? r.json() : []))
                    .then((d: Hit[]) => {
                        setHits(d);
                        setActive(0);
                        if (!searching) setSuggestions(d.length);
                    })
                    .catch(() => setHits([]))
                    .finally(() => setLoading(false));
            },
            searching ? 200 : 900,
        );
        return () => window.clearTimeout(t);
    }, [q, text, searching]);

    // Gekozen regel in beeld houden bij pijltjes
    useEffect(() => {
        list.current
            ?.querySelector<HTMLElement>(`[data-i="${active}"]`)
            ?.scrollIntoView({ block: 'nearest' });
    }, [active]);

    const show = async (id: number) => {
        const r = await fetch(`/kennis/${id}/voorbeeld`, {
            headers: { Accept: 'application/json' },
        });
        if (r.ok) setDetail(await r.json());
    };
    const vote = (id: number, helpful: boolean) => {
        setVoted({ ...voted, [id]: helpful });
        void fetch(`/kennis/${id}/feedback`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(
                    document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
                ),
            },
            body: JSON.stringify({ helpful }),
        });
    };
    const apply = (d: Detail) => {
        onApply(
            `<p><strong>${d.number} – ${d.title.replace(/[<>&]/g, '')}</strong></p>${d.content ?? ''}`,
        );
        if (ticketId)
            router.post(
                `/meldingen/${ticketId}/koppelingen/kennisitems`,
                { ids: [d.id] },
                { preserveScroll: true, preserveState: true },
            );
        setDetail(null);
        setExpanded(false);
    };
    const onKey = (e: React.KeyboardEvent) => {
        if (!expanded) setExpanded(true);
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActive((i) => Math.min(i + 1, hits.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive((i) => Math.max(i - 1, 0));
        } else if (e.key === 'Enter' && hits[active]) {
            e.preventDefault();
            void show(hits[active].id);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            if (detail) setDetail(null);
            else if (q) setQ('');
            else {
                setExpanded(false);
                input.current?.blur();
            }
        }
    };

    return (
        <div
            className={cn(
                // Binnen een sticky houder op de kaart (zonder hoogte): groeit vanaf de onderkant omhoog
                'pointer-events-auto absolute right-4 bottom-0 z-30 flex flex-col items-stretch',
                'w-[420px]',
            )}
        >
            {/* Lijst en kennisitem: schuift omhoog uit boven het balkje */}
            <div
                aria-hidden={!expanded}
                className={cn(
                    'mb-1.5 flex origin-bottom flex-col overflow-hidden rounded-md border border-gray-300 bg-white shadow-xl transition-all duration-200 ease-out dark:border-slate-600 dark:bg-slate-900',
                    expanded
                        ? 'pointer-events-auto max-h-[70vh] translate-y-0 opacity-100'
                        : 'pointer-events-none max-h-0 translate-y-3 border-transparent opacity-0',
                )}
            >
                {detail ? (
                    <div className="min-h-0 flex-1 overflow-y-auto">
                        <div className="sticky top-0 border-b border-gray-200 bg-white px-3 py-1.5 dark:border-slate-700 dark:bg-slate-900">
                            <button
                                type="button"
                                onClick={() => setDetail(null)}
                                className="inline-flex items-center gap-1 text-[13px] font-semibold text-primary hover:underline"
                            >
                                <ArrowLeft className="size-4" />{' '}
                                {searching
                                    ? t('Back to search results')
                                    : t('Back to suggestions')}
                            </button>
                        </div>
                        <div className="space-y-3 p-3 text-[13px]">
                            <div>
                                <div className="text-xs text-gray-500">
                                    <CopyText
                                        text={detail.number}
                                        title={t('Click to copy the number')}
                                        className="-ml-1"
                                    />
                                    {detail.folder && ` · ${detail.folder}`}
                                </div>
                                <h3 className="text-[15px] font-bold">
                                    {detail.title}
                                </h3>
                            </div>
                            {detail.audience && (
                                <p className="text-[12px] text-gray-500">
                                    {t('Self-service portal: only :audience', { audience: detail.audience })}
                                </p>
                            )}
                            {detail.description && (
                                <RichText
                                    html={detail.description}
                                    className="tf-article text-gray-700"
                                />
                            )}
                            {detail.content && (
                                <div className="rounded border border-gray-200 p-2 dark:border-slate-700">
                                    <div className="mb-1 text-xs font-semibold text-gray-500 uppercase">
                                        {t('Solution')}
                                    </div>
                                    <RichText
                                        className="tf-article"
                                        html={detail.content}
                                    />
                                </div>
                            )}
                            {detail.operator_note && (
                                <div className="rounded border border-amber-200 bg-amber-50 p-2 dark:border-amber-800 dark:bg-amber-950/30">
                                    <div className="mb-1 text-xs font-semibold text-amber-800 uppercase">
                                        {t('Explanation for operators')}
                                    </div>
                                    <RichText
                                        className="tf-article"
                                        html={detail.operator_note}
                                    />
                                </div>
                            )}
                            <div className="flex flex-wrap items-center gap-2">
                                <Button size="sm" onClick={() => apply(detail)}>
                                    {t('Apply')}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => open(`/kennis/${detail.id}`)}
                                >
                                    <ExternalLink /> {t('Open')}
                                </Button>
                                <span className="ml-auto flex items-center gap-1 text-xs text-gray-500">
                                    {t('Useful?')}
                                    <button
                                        type="button"
                                        title={t('Useful')}
                                        disabled={detail.id in voted}
                                        onClick={() => vote(detail.id, true)}
                                        className={cn(
                                            'rounded p-1 hover:bg-gray-100',
                                            voted[detail.id] === true &&
                                                'text-green-600',
                                        )}
                                    >
                                        <ThumbsUp className="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        title={t('Not useful')}
                                        disabled={detail.id in voted}
                                        onClick={() => vote(detail.id, false)}
                                        className={cn(
                                            'rounded p-1 hover:bg-gray-100',
                                            voted[detail.id] === false &&
                                                'text-red-600',
                                        )}
                                    >
                                        <ThumbsDown className="size-4" />
                                    </button>
                                </span>
                            </div>
                        </div>
                    </div>
                ) : (
                    <>
                        <div className="flex items-center justify-between border-b border-gray-200 px-3 py-1.5 text-[11px] font-semibold tracking-wide text-gray-500 uppercase dark:border-slate-700">
                            <span>
                                {searching
                                    ? t('Search results')
                                    : t('Suggestions for this ticket')}
                            </span>
                            <span className="flex items-center gap-2 font-normal normal-case">
                                {loading
                                    ? t('Searching…')
                                    : hits.length
                                      ? hits.length
                                      : ''}
                                <button
                                    type="button"
                                    title={t('Collapse')}
                                    onClick={() => setExpanded(false)}
                                    className="rounded p-0.5 hover:bg-gray-100 dark:hover:bg-slate-800"
                                >
                                    <ChevronDown className="size-4" />
                                </button>
                            </span>
                        </div>
                        {hits.length ? (
                            // Maximaal 5 regels in beeld, daarna scrollen
                            <ul
                                ref={list}
                                className="max-h-[290px] overflow-y-auto"
                            >
                                {hits.map((h, i) => (
                                    <li
                                        key={h.id}
                                        data-i={i}
                                        className="border-b border-gray-100 last:border-b-0 dark:border-slate-800"
                                    >
                                        <button
                                            type="button"
                                            onMouseEnter={() => setActive(i)}
                                            onClick={() => void show(h.id)}
                                            className={cn(
                                                'block h-[58px] w-full px-3 py-1.5 text-left',
                                                i === active
                                                    ? 'bg-brand-soft'
                                                    : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                                            )}
                                        >
                                            <div className="flex items-baseline gap-2">
                                                <span className="shrink-0 rounded bg-gray-100 px-1 text-[11px] font-semibold text-gray-600 tabular-nums dark:bg-slate-800">
                                                    {h.number}
                                                </span>
                                                <span className="truncate text-[13px] font-semibold">
                                                    {h.title}
                                                </span>
                                            </div>
                                            <div className="mt-0.5 flex items-center gap-1.5 text-[12px] text-gray-500">
                                                {h.folder && (
                                                    <span className="flex shrink-0 items-center gap-1">
                                                        <Folder className="size-3" />
                                                        {h.folder}
                                                    </span>
                                                )}
                                                {h.snippet && (
                                                    <span className="truncate">
                                                        {h.folder ? '· ' : ''}
                                                        {h.snippet}
                                                    </span>
                                                )}
                                            </div>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="px-4 py-6 text-center text-[13px] text-gray-500">
                                {loading
                                    ? t('Searching…')
                                    : searching
                                      ? t('Nothing found for ":query".', { query: q.trim() })
                                      : t('No suggestions yet.')}
                            </p>
                        )}
                    </>
                )}
            </div>

            {/* Balkje: "Kennisitems" met zoekveld ernaast; aanklikken opent en zet de cursor in het zoekveld */}
            <div
                className={cn(
                    'flex h-9 items-center overflow-hidden rounded-md border bg-white shadow-md dark:bg-slate-900',
                    expanded
                        ? 'border-primary/60'
                        : 'border-gray-300 dark:border-slate-600',
                )}
            >
                <button
                    type="button"
                    onClick={() => (expanded ? setExpanded(false) : expand())}
                    className="flex h-full shrink-0 items-center gap-1.5 border-r border-gray-200 px-3 text-[13px] font-semibold text-gray-700 hover:text-primary dark:border-slate-700 dark:text-slate-200"
                >
                    {/* Suggesties: alleen het lampje en het aantal in de kleur van de omgeving */}
                    <Lightbulb
                        className={cn(
                            'size-4 transition-colors duration-300',
                            shown > 0 && 'fill-primary/20 text-primary',
                        )}
                    />
                    {/* Dubbele punt alleen als er iets gevonden is ("Kennisitems: 3"); vaste plek zodat het balkje niet verspringt */}
                    <span>
                        {t('Knowledge articles')}
                        <span
                            className={cn(
                                'transition-opacity duration-300',
                                shown > 0 ? 'opacity-100' : 'opacity-0',
                            )}
                        >
                            :
                        </span>
                    </span>
                    {/* Vaste plek voor het aantal: het balkje verspringt niet als er suggesties komen */}
                    <span
                        className={cn(
                            '-ml-0.5 w-[3ch] shrink-0 text-left text-[13px] font-semibold text-primary tabular-nums transition-opacity duration-300',
                            shown > 0 ? 'opacity-100' : 'opacity-0',
                        )}
                    >
                        {shown || 0}
                    </span>
                </button>
                <Search className="ml-2.5 size-4 shrink-0 text-gray-400" />
                <input
                    ref={input}
                    value={q}
                    onChange={(e) => {
                        setQ(e.target.value);
                        if (!expanded) setExpanded(true);
                    }}
                    onFocus={() => !expanded && setExpanded(true)}
                    onKeyDown={onKey}
                    placeholder={t('Search knowledge article')}
                    className="h-full min-w-0 flex-1 bg-transparent px-2 text-[13px] outline-none"
                />
                {q && (
                    <button
                        type="button"
                        aria-label={t('Erase')}
                        onClick={() => (setQ(''), input.current?.focus())}
                        className="mr-1.5 rounded p-1 text-gray-400 hover:text-gray-700"
                    >
                        <X className="size-3.5" />
                    </button>
                )}
            </div>
        </div>
    );
}
