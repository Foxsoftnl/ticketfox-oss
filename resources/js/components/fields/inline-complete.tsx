import { ChevronDown, Loader2 } from 'lucide-react';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { createPortal } from 'react-dom';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type CompleteItem = { id: number; text: string; sub: string | null };

/** Een opengeklapte lijst toont hooguit zoveel regels; bij meer: "typ om te filteren". */
export const LIST_MAX = 50;

async function fetchMatches(
    field: string,
    prefix: string,
    list: boolean,
    extra: Record<string, string | number | null | undefined>,
    signal?: AbortSignal,
): Promise<CompleteItem[]> {
    const params = new URLSearchParams({ veld: field, begin: prefix });
    if (list) params.set('lijst', '1');
    for (const [k, v] of Object.entries(extra))
        if (v !== null && v !== undefined && v !== '') params.set(k, String(v));
    const r = await fetch(`/meldingen/aanvullen?${params}`, {
        headers: { Accept: 'application/json' },
        signal,
    });
    return r.ok ? r.json() : [];
}

/**
 * Aanvullen: elk getypt teken vult direct aan met het eerste passende resultaat
 * (het aangevulde deel is geselecteerd), tekens zonder resultaat worden geweigerd.
 * De lijst opent alleen via het pijltje (of ↓ / Alt+↓).
 */
export function InlineComplete({
    field,
    source,
    fetcher,
    placeholder,
    value,
    onPick,
    extra = {},
    disabled,
    invalid,
    id,
    autoFocus,
    allowEmpty = true,
    size = 'default',
    footer,
    refreshKey,
}: {
    /** Klikbare regel onderin de opengeklapte lijst (bv. "Andere objecten tonen") */
    footer?: ReactNode;
    /** Andere waarde = andere bron: lijst opnieuw ophalen (ook als hij open staat) */
    refreshKey?: string | number;
    /** 'portal': groter en ronder, zoals de andere velden in de selfserviceportal */
    size?: 'default' | 'portal';
    field?: 'nummer' | 'naam' | 'organisatie' | 'object';
    /** Lokale bron (keuzelijst) in plaats van de server. */
    source?: (prefix: string, list: boolean) => CompleteItem[];
    /** Eigen serverbron (bv. relatievelden): lijst = alles wat past, anders eerste treffer die met prefix begint. */
    fetcher?: (prefix: string, list: boolean) => Promise<CompleteItem[]>;
    placeholder?: string;
    allowEmpty?: boolean;
    value: string;
    onPick: (item: CompleteItem | null) => void;
    extra?: Record<string, string | number | null | undefined>;
    disabled?: boolean;
    invalid?: boolean;
    id?: string;
    autoFocus?: boolean;
}) {
    const [text, setText] = useState(value);
    const [busy, setBusy] = useState(false);
    const [open, setOpen] = useState(false);
    const [list, setList] = useState<CompleteItem[]>([]);
    // Meer dan LIST_MAX treffers: het totaal (lokale lijst) of null (server geeft alleen "meer dan")
    const [overflow, setOverflow] = useState<{ total: number | null } | null>(
        null,
    );
    const [hi, setHi] = useState(0);
    const justFocused = useRef(false);
    const input = useRef<HTMLInputElement>(null);
    const wrapper = useRef<HTMLDivElement>(null);
    // Snel typen: wat er getypt is (los van de DOM, die achterloopt), volgnummer van de laatste aanslag,
    // en de laatste invoer die wél een treffer gaf (om op terug te vallen als een teken nergens op past)
    const typed = useRef<string | null>(null);
    const seq = useRef(0);
    const applied = useRef(0);
    const good = useRef<{ prefix: string; item: CompleteItem } | null>(null);
    const pending = useRef(0);
    // Aangevuld deel blijft geselecteerd (blauw) tot de gebruiker verder typt — ook na re-renders
    const selection = useRef<[number, number] | null>(null);
    useLayoutEffect(() => {
        const el = input.current;
        if (el && selection.current && document.activeElement === el) {
            el.setSelectionRange(selection.current[0], selection.current[1]);
        }
    });

    // Extern gewijzigd (bv. naam gekozen → nummer ingevuld)
    useEffect(() => {
        if (document.activeElement !== input.current) setText(value);
    }, [value]);

    // In een venster (dialog) zou de lijst binnen het venster worden afgeknipt: dan bovenop alles, vast t.o.v. het veld
    const dropdown = useRef<HTMLDivElement>(null);
    const [float, setFloat] = useState<{
        left: number;
        width: number;
        top?: number;
        bottom?: number;
    } | null>(null);
    useLayoutEffect(() => {
        const el = wrapper.current;
        if (!open || !el?.closest('[role="dialog"]')) {
            setFloat(null);
            return;
        }
        const place = () => {
            const r = el.getBoundingClientRect();
            const below = window.innerHeight - r.bottom;
            // Te weinig ruimte onder het veld en meer erboven: naar boven openklappen
            setFloat(
                below < 260 && r.top > below
                    ? {
                          left: r.left,
                          width: r.width,
                          bottom: window.innerHeight - r.top + 4,
                      }
                    : { left: r.left, width: r.width, top: r.bottom + 4 },
            );
        };
        place();
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
        return () => {
            window.removeEventListener('resize', place);
            window.removeEventListener('scroll', place, true);
        };
    }, [open]);

    useEffect(() => {
        const onDoc = (e: MouseEvent) =>
            wrapper.current &&
            !wrapper.current.contains(e.target as Node) &&
            !dropdown.current?.contains(e.target as Node) &&
            setOpen(false);
        document.addEventListener('mousedown', onDoc);
        return () => document.removeEventListener('mousedown', onDoc);
    }, []);

    /**
     * Probeer `prefix`; bij treffer: aanvullen + selecteren + kiezen, anders weigeren.
     * Getypte tekens staan direct in het veld; alleen het antwoord op de laatste aanslag telt (snel typen loopt niet vast).
     */
    const attempt = (prefix: string) => {
        const mySeq = ++seq.current;
        typed.current = prefix;
        selection.current = [prefix.length, prefix.length];
        setText(prefix);
        // Lijst open: meefilteren op wat er getypt is
        if (open) void loadList(prefix, '');
        pending.current++;
        if (!source) setBusy(true);

        const run = source
            ? Promise.resolve(source(prefix, false))
            : fetcher
              ? fetcher(prefix, false)
              : fetchMatches(field!, prefix, false, extra);

        void run
            .catch(() => [] as CompleteItem[])
            .then((items) => {
                pending.current--;
                if (pending.current <= 0) setBusy(false);
                if (mySeq < applied.current) return; // ouder dan wat er al staat
                const [first] = items;
                if (first) good.current = { prefix, item: first };
                if (mySeq !== seq.current) return; // er is al verder getypt: wacht op dat antwoord

                applied.current = mySeq;
                // Treffer op nummer (bv. personeelsnummer): getypte tekst laten staan, kiezen bij een exact nummer;
                // na het verlaten van het veld staat de naam er
                if (
                    source &&
                    first &&
                    !first.text.toLowerCase().startsWith(prefix.toLowerCase())
                ) {
                    if (first.sub?.toLowerCase() === prefix.toLowerCase())
                        onPick(first);
                    return;
                }
                if (first) {
                    selection.current = [prefix.length, first.text.length];
                    setText(first.text);
                    onPick(first);
                    return;
                }
                // Geen treffer → teken(s) weigeren: terug naar de langste invoer die wel paste
                const g = good.current;
                if (g && prefix.startsWith(g.prefix)) {
                    typed.current = g.prefix;
                    selection.current = [g.prefix.length, g.item.text.length];
                    setText(g.item.text);
                    onPick(g.item);
                } else {
                    typed.current = null;
                    selection.current = null;
                    setText(value);
                }
            });
    };

    /** Nieuwe invoer begint: vergeet de vorige reeks. */
    const resetTyping = () => {
        typed.current = null;
        good.current = null;
    };

    const typedPart = () => {
        const el = input.current!;
        return el.value.slice(0, el.selectionStart ?? el.value.length);
    };

    /** Lijst (opnieuw) vullen met wat past bij `prefix` (leeg = alles). */
    const listSeq = useRef(0);
    const loadList = async (prefix: string, current: string) => {
        const mySeq = ++listSeq.current;
        if (!source) setBusy(true);
        const items = source
            ? source(prefix, true)
            : fetcher
              ? await fetcher(prefix, true)
              : await fetchMatches(field!, prefix, true, extra);
        if (mySeq !== listSeq.current) return; // er is al verder getypt
        const shown = items.slice(0, LIST_MAX);
        setList(shown);
        setOverflow(
            items.length > LIST_MAX
                ? { total: source ? items.length : null }
                : null,
        );
        setHi(
            Math.max(
                0,
                shown.findIndex((i) => i.text === current),
            ),
        );
        if (!source) setBusy(false);
    };

    const openList = async () => {
        setOpen(true);
        const el = input.current;
        const prefix =
            el && el.selectionStart !== el.selectionEnd && el.selectionStart
                ? typedPart()
                : '';
        await loadList(prefix, text);
    };

    /** Volgende/vorige waarde invullen zonder lijst (alle opties, vanaf de huidige waarde). */
    const allItems = useRef<CompleteItem[] | null>(null);
    const cycle = async (delta: number) => {
        // Iets getypt (bv. "de")? Dan alleen bladeren door de treffers die daarmee beginnen, anders door alles
        const el = input.current;
        const prefix =
            typed.current ??
            (el && el.selectionStart !== el.selectionEnd && el.selectionStart
                ? typedPart()
                : '');
        let items: CompleteItem[];
        if (prefix) {
            items = source
                ? source(prefix, true)
                : fetcher
                  ? await fetcher(prefix, true)
                  : await fetchMatches(field!, prefix, true, extra);
        } else {
            items = allItems.current ?? [];
            if (!allItems.current) {
                items = source
                    ? source('', true)
                    : fetcher
                      ? await fetcher('', true)
                      : await fetchMatches(field!, '', true, extra);
                allItems.current = items;
            }
        }
        if (!items.length) return;
        const at = items.findIndex(
            (i) => i.text === (input.current?.value ?? text),
        );
        const next =
            at < 0
                ? delta > 0
                    ? 0
                    : items.length - 1
                : Math.min(items.length - 1, Math.max(0, at + delta));
        const item = items[next];
        if (prefix) {
            // Getypte deel blijft staan, de rest geselecteerd (zoals bij aanvullen)
            typed.current = prefix;
            selection.current = item.text
                .toLowerCase()
                .startsWith(prefix.toLowerCase())
                ? [prefix.length, item.text.length]
                : [0, item.text.length];
        } else {
            resetTyping();
            selection.current = [0, item.text.length];
        }
        setText(item.text);
        onPick(item);
    };
    // Andere zoekcontext (bv. andere behandelaarsgroep) → opnieuw ophalen
    useEffect(() => {
        allItems.current = null;
    }, [source, field, JSON.stringify(extra ?? {}), refreshKey]);
    // Bron omgeschakeld terwijl de lijst open staat (bv. "Andere objecten tonen"): lijst direct vernieuwen
    const firstRefresh = useRef(true);
    useEffect(() => {
        if (firstRefresh.current) {
            firstRefresh.current = false;
            return;
        }
        if (open) void loadList('', text);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [refreshKey]);

    const choose = (item: CompleteItem) => {
        selection.current = null;
        resetTyping();
        setText(item.text);
        setOpen(false);
        onPick(item);
        input.current?.focus();
    };

    const portal = (node: ReactNode) =>
        float ? createPortal(node, document.body) : node;

    return (
        <div ref={wrapper} className="relative">
            <div
                className={cn(
                    'tf-field flex items-center border bg-white transition-colors focus-within:ring-[3px] dark:bg-slate-900',
                    size === 'portal'
                        ? 'h-10 rounded-lg focus-within:border-primary focus-within:ring-primary/20 dark:bg-slate-950'
                        : 'h-7 rounded-md focus-within:ring-ring/40',
                    invalid
                        ? 'border-red-400 bg-red-50 dark:bg-red-950/30'
                        : 'border-gray-300 dark:border-slate-700',
                    disabled && 'opacity-60',
                )}
            >
                <input
                    ref={input}
                    id={id}
                    autoFocus={autoFocus}
                    disabled={disabled}
                    value={text}
                    autoComplete="off"
                    spellCheck={false}
                    placeholder={placeholder}
                    onChange={() => {}}
                    // Bij focus (ook met de muis) alles selecteren, zodat je direct kunt overtypen ("a" → Afgemeld)
                    onFocus={(e) => {
                        const el = e.currentTarget;
                        justFocused.current = true;
                        selection.current = null;
                        resetTyping();
                        // Alleen als het veld de focus nog heeft: in Safari trekt select() anders de focus terug (je kon het veld niet meer uit)
                        requestAnimationFrame(() => {
                            if (document.activeElement === el) el.select();
                        });
                    }}
                    onMouseUp={(e) => {
                        if (
                            justFocused.current &&
                            document.activeElement === e.currentTarget
                        ) {
                            e.preventDefault();
                            e.currentTarget.select();
                        }
                        justFocused.current = false;
                    }}
                    onKeyDown={(e) => {
                        if (open) {
                            if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                setHi((h) => Math.min(h + 1, list.length - 1));
                                return;
                            }
                            if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                setHi((h) => Math.max(h - 1, 0));
                                return;
                            }
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                if (list[hi]) choose(list[hi]);
                                return;
                            }
                            if (e.key === 'Escape') {
                                e.preventDefault();
                                setOpen(false);
                                return;
                            }
                            if (e.key === 'Tab') setOpen(false);
                        }
                        // Alt+↓ opent de lijst; ↑/↓ bladert door de waarden in het veld zelf (ook als het leeg is), zoals een keuzeveld
                        if (e.key === 'ArrowDown' && e.altKey && !open) {
                            e.preventDefault();
                            void openList();
                            return;
                        }
                        if (
                            (e.key === 'ArrowDown' || e.key === 'ArrowUp') &&
                            !open
                        ) {
                            e.preventDefault();
                            void cycle(e.key === 'ArrowDown' ? 1 : -1);
                            return;
                        }
                        // Cmd/Ctrl+A: alles selecteren → wat je daarna typt vervangt de waarde
                        if (
                            (e.metaKey || e.ctrlKey) &&
                            e.key.toLowerCase() === 'a'
                        ) {
                            selection.current = null;
                            resetTyping();
                            return;
                        }
                        if (
                            [
                                'ArrowLeft',
                                'ArrowRight',
                                'Home',
                                'End',
                                'Tab',
                            ].includes(e.key)
                        ) {
                            selection.current = null;
                            resetTyping();
                            return;
                        }
                        if (e.key === 'Backspace' || e.key === 'Delete') {
                            e.preventDefault();
                            selection.current = null;
                            const el = e.currentTarget;
                            // Tijdens snel typen: uitgaan van wat er getypt is, niet van de (achterlopende) DOM
                            if (typed.current !== null) {
                                const next = typed.current.slice(0, -1);
                                good.current = null;
                                if (next === '') {
                                    typed.current = null;
                                    seq.current++;
                                    setText('');
                                    if (open) void loadList('', '');
                                    if (allowEmpty) onPick(null);
                                    return;
                                }
                                attempt(next);
                                return;
                            }
                            const start = el.selectionStart ?? 0;
                            const end = el.selectionEnd ?? 0;
                            // Voorgestelde aanvulling (geselecteerd staartstuk) telt niet als getypt:
                            // "Afg|emeld" + Backspace → "Af" → direct weer een voorstel ("Af|spraak")
                            const isSuggestion =
                                start !== end &&
                                end === el.value.length &&
                                start > 0;
                            const next =
                                isSuggestion || start === end
                                    ? el.value.slice(0, Math.max(0, start - 1))
                                    : el.value.slice(0, start);
                            if (next === '') {
                                seq.current++;
                                setText('');
                                if (open) void loadList('', '');
                                if (allowEmpty) onPick(null);
                                return;
                            }
                            good.current = null;
                            attempt(next);
                            return;
                        }
                        if (
                            e.key.length === 1 &&
                            !e.ctrlKey &&
                            !e.metaKey &&
                            !e.altKey
                        ) {
                            e.preventDefault();
                            // Alles geselecteerd (overtypen) → nieuwe reeks; anders verder op wat er al getypt is
                            const el = e.currentTarget;
                            const overwrite =
                                el.selectionStart === 0 &&
                                el.selectionEnd === el.value.length &&
                                el.value.length > 0;
                            if (overwrite) resetTyping();
                            attempt((typed.current ?? typedPart()) + e.key);
                        }
                    }}
                    onPaste={(e) => {
                        e.preventDefault();
                        attempt(
                            (typed.current ?? typedPart()) +
                                e.clipboardData.getData('text').trim(),
                        );
                    }}
                    onMouseDown={() => {
                        selection.current = null;
                        resetTyping();
                    }}
                    onBlur={() => {
                        selection.current = null;
                        resetTyping();
                        // Halve invoer zonder keuze → terug naar de gekozen waarde (geen ongeldige waarde laten staan)
                        if (text !== value) setText(value);
                    }}
                    className={cn(
                        'h-full min-w-0 flex-1 bg-transparent outline-none',
                        size === 'portal'
                            ? 'px-3 text-[14px]'
                            : 'px-2 text-[13px]',
                    )}
                />
                {busy && (
                    <Loader2 className="mr-1 size-3.5 animate-spin text-gray-400" />
                )}
                <button
                    type="button"
                    tabIndex={-1}
                    disabled={disabled}
                    // Focus blijft in het veld: daarna kun je direct typen om te filteren
                    onMouseDown={(e) => e.preventDefault()}
                    onClick={() => {
                        input.current?.focus({ preventScroll: true });
                        if (open) setOpen(false);
                        else void openList();
                    }}
                    className="flex h-full items-center px-1.5 text-gray-500 hover:text-gray-800 dark:hover:text-slate-200"
                    title={t('Open list (Alt+↓)')}
                >
                    <ChevronDown className="size-4" />
                </button>
            </div>

            {open &&
                portal(
                    <div
                        ref={dropdown}
                        // Na scrollen (scrollbalk) de focus terug naar het veld, zodat typen weer filtert
                        onMouseUp={() =>
                            input.current?.focus({ preventScroll: true })
                        }
                        style={float ?? undefined}
                        className={cn(
                            'min-w-64 overflow-hidden rounded-md border border-gray-300 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900',
                            float
                                ? 'pointer-events-auto fixed z-[60]'
                                : 'absolute z-40 mt-1 w-full',
                        )}
                    >
                        <ul className="max-h-72 overflow-auto p-1">
                            {!busy && list.length === 0 && (
                                <li className="px-2.5 py-1.5 text-[13px] text-gray-500">
                                    {t('No results')}
                                </li>
                            )}
                            {list.map((item, i) => (
                                <li
                                    key={item.id}
                                    onMouseDown={(e) => {
                                        e.preventDefault();
                                        choose(item);
                                    }}
                                    onMouseEnter={() => setHi(i)}
                                    className={cn(
                                        'cursor-pointer rounded',
                                        size === 'portal'
                                            ? 'px-3 py-2 text-[14px]'
                                            : 'px-2 py-1 text-[13px]',
                                        i === hi && 'bg-brand-soft',
                                    )}
                                >
                                    <div className="truncate font-medium">
                                        {item.text}
                                    </div>
                                    {item.sub && (
                                        <div className="truncate text-[11px] text-gray-500">
                                            {item.sub}
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                        {overflow && (
                            <div className="border-t border-gray-200 bg-gray-50 px-2.5 py-1.5 text-[11px] text-gray-500 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400">
                                {overflow.total
                                    ? t(':shown of :total shown', { shown: LIST_MAX, total: overflow.total })
                                    : t('First :shown shown', { shown: LIST_MAX })}{' '}
                                · {t('type to filter further')}
                            </div>
                        )}
                        {footer && (
                            <div
                                // Focus blijft in het veld
                                onMouseDown={(e) => e.preventDefault()}
                                className="border-t border-gray-200 px-2.5 py-1.5 text-[12px] dark:border-slate-700"
                            >
                                {footer}
                            </div>
                        )}
                    </div>,
                )}
        </div>
    );
}

/** Keuzelijst (opties in het geheugen) met aanvullen per teken. */
export function OptionComplete({
    value,
    options,
    onChange,
    disabled,
    invalid,
    empty,
}: {
    value: number | null;
    /** code: bv. personeelsnummer — aanvullen werkt ook daarop */
    options: { value: number; label: string; code?: string | null }[];
    onChange: (v: number | null) => void;
    disabled?: boolean;
    invalid?: boolean;
    empty?: string;
}) {
    const current = options.find((o) => o.value === value);
    const source = (prefix: string, list: boolean): CompleteItem[] => {
        const p = prefix.toLowerCase();
        const byName = options.filter((o) =>
            o.label.toLowerCase().startsWith(p),
        );
        // Geen naam gevonden: op nummer (exacte treffer eerst)
        const byCode = p
            ? options
                  .filter((o) => o.code?.toLowerCase().startsWith(p))
                  .sort(
                      (a, b) =>
                          Number(b.code?.toLowerCase() === p) -
                          Number(a.code?.toLowerCase() === p),
                  )
            : [];
        const hits = (byName.length ? byName : byCode).map((o) => ({
            id: o.value,
            text: o.label,
            sub: o.code ?? null,
        }));
        return list
            ? p
                ? hits
                : options.map((o) => ({
                      id: o.value,
                      text: o.label,
                      sub: null,
                  }))
            : hits.slice(0, 1);
    };
    return (
        <div
            className="min-w-0 flex-1"
            title={!current && empty ? empty : undefined}
        >
            <InlineComplete
                source={source}
                value={current?.label ?? ''}
                disabled={disabled}
                invalid={invalid}
                onPick={(item) => onChange(item?.id ?? null)}
            />
        </div>
    );
}

/** Keuzelijst met tekstwaarden (bv. opzoeklijst van een assetveld) met aanvullen per teken. */
export function TextOptionComplete({
    value,
    options,
    onChange,
    disabled,
    invalid,
    id,
}: {
    value: string | null;
    options: string[];
    onChange: (v: string | null) => void;
    disabled?: boolean;
    invalid?: boolean;
    id?: string;
}) {
    const items = options.map((o, i) => ({ id: i + 1, text: o, sub: null }));
    const source = (prefix: string, list: boolean): CompleteItem[] => {
        const p = prefix.toLowerCase();
        const hits = items.filter((o) => o.text.toLowerCase().startsWith(p));
        return list ? (p ? hits : items) : hits.slice(0, 1);
    };
    return (
        <InlineComplete
            id={id}
            source={source}
            value={value ?? ''}
            disabled={disabled}
            invalid={invalid}
            onPick={(item) => onChange(item?.text ?? null)}
        />
    );
}

/** Keuzelijst met {value, label}-opties (bv. Soort, Taal) met aanvullen per teken; de waarde blijft `value`. */
export function ValueOptionComplete({
    value,
    options,
    onChange,
    disabled,
    invalid,
    id,
}: {
    value: string;
    options: { value: string; label: string }[];
    onChange: (v: string) => void;
    disabled?: boolean;
    invalid?: boolean;
    id?: string;
}) {
    const current = options.find((o) => o.value === value);
    const items = options
        .filter((o) => o.label.trim() !== '' && o.label !== '—')
        .map((o, i) => ({
            id: i + 1,
            text: o.label,
            sub: null,
            value: o.value,
        }));
    const source = (prefix: string, list: boolean): CompleteItem[] => {
        const p = prefix.toLowerCase();
        const hits = items.filter((o) => o.text.toLowerCase().startsWith(p));
        return list ? (p ? hits : items) : hits.slice(0, 1);
    };
    const empty = options.find((o) => o.label.trim() === '' || o.label === '—');
    return (
        <InlineComplete
            id={id}
            source={source}
            value={current && current !== empty ? current.label : ''}
            disabled={disabled}
            invalid={invalid}
            allowEmpty={!!empty}
            onPick={(item) =>
                onChange(
                    item
                        ? (items.find((i) => i.id === item.id)?.value ?? '')
                        : (empty?.value ?? ''),
                )
            }
        />
    );
}
