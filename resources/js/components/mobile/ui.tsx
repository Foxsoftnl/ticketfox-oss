import { Link, router } from '@inertiajs/react';
import {
    Bell,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Search,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type Opt = {
    value: number | string;
    label: string;
    sub?: string | null;
};

/** Velden in de stijl van de werkplek (dunne rand, afgerond), iets hoger voor duimen. */
export const inputCls =
    'h-10 w-full rounded border border-gray-300 bg-white px-3 text-[15px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:bg-gray-100 dark:border-slate-700 dark:bg-slate-900';

/** Aantal ongelezen notificaties, elke minuut ververst (en direct bij terugkomen in de app). */
export function useUnread(): number {
    const [n, setN] = useState(0);
    useEffect(() => {
        const load = () =>
            fetch('/notificaties?alleen_aantal=1', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            })
                .then((r) => (r.ok ? r.json() : null))
                .then((d) => d && setN(d.unread ?? 0))
                .catch(() => {});
        load();
        const t = window.setInterval(load, 60_000);
        const vis = () => document.visibilityState === 'visible' && load();
        document.addEventListener('visibilitychange', vis);
        return () => {
            window.clearInterval(t);
            document.removeEventListener('visibilitychange', vis);
        };
    }, []);
    return n;
}

/** Kop bovenaan (zoals de kaartkop op de werkplek): terug, titel, belletje. Blijft staan tijdens scrollen. */
export function MobileHeader({
    title,
    sub,
    back,
    right,
    children,
    bell = false,
}: {
    /** Belletje met notificaties: alleen op het hoofdscherm (Tickets) */
    bell?: boolean;
    title: React.ReactNode;
    sub?: React.ReactNode;
    back?: string | true;
    right?: React.ReactNode;
    children?: React.ReactNode;
}) {
    return (
        <header className="sticky top-0 z-30 bg-navy pt-[env(safe-area-inset-top)] text-white shadow-sm">
            <div className="flex h-13 items-center gap-1 px-1.5">
                {back ? (
                    <button
                        type="button"
                        aria-label={t('Back')}
                        className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                        onClick={() =>
                            back === true || window.history.length > 1
                                ? window.history.back()
                                : router.visit(back as string)
                        }
                    >
                        <ChevronLeft className="size-6" />
                    </button>
                ) : (
                    <span className="w-2.5" />
                )}
                <div className="min-w-0 flex-1">
                    <h1 className="truncate text-[16px] font-bold">{title}</h1>
                    {sub && (
                        <div className="truncate text-[12px] text-gray-500">
                            {sub}
                        </div>
                    )}
                </div>
                {right}
                {bell && <BellLink />}
            </div>
            {children}
        </header>
    );
}

function BellLink() {
    const unread = useUnread();
    return (
        <Link
            href="/m/notificaties"
            aria-label={t('Notifications')}
            className="relative flex size-10 items-center justify-center rounded active:bg-navy-light"
        >
            <Bell className="size-5" />
            {unread > 0 && (
                <span className="absolute top-1 right-0.5 min-w-4.5 rounded-full bg-red-600 px-1 text-center text-[10px] leading-4.5 font-bold text-white">
                    {unread > 99 ? '99+' : unread}
                </span>
            )}
        </Link>
    );
}

/** Sectie zoals op de meldingkaart: pijltje + vetgedrukte titel, inklapbaar, ingeklapt een samenvatting. */
export function Section({
    title,
    summary,
    children,
    defaultOpen = true,
    extra,
}: {
    title: string;
    summary?: React.ReactNode;
    children: React.ReactNode;
    defaultOpen?: boolean;
    extra?: React.ReactNode;
}) {
    const [open, setOpen] = useState(defaultOpen);
    return (
        <section className="mt-2 border-y border-gray-200 bg-white px-4 py-2.5 first:mt-0 dark:border-slate-800 dark:bg-slate-900">
            <div className="flex items-center">
                <button
                    type="button"
                    onClick={() => setOpen(!open)}
                    className="flex flex-1 items-center gap-1.5 py-1 text-left"
                >
                    {open ? (
                        <ChevronDown className="size-4 text-gray-500" />
                    ) : (
                        <ChevronRight className="size-4 text-gray-500" />
                    )}
                    <h2 className="text-[15px] font-bold">{title}</h2>
                </button>
                {extra}
            </div>
            {open ? (
                <div className="mt-1.5 space-y-2.5">{children}</div>
            ) : (
                summary && (
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="block w-full pl-5.5 text-left text-[14px] text-gray-600 dark:text-slate-400"
                    >
                        {summary}
                    </button>
                )
            )}
        </section>
    );
}

/** Label met veld eronder (label boven: past op een smal scherm). */
export function Field({
    label,
    required,
    children,
}: {
    label: string;
    required?: boolean;
    children: React.ReactNode;
}) {
    return (
        <div>
            <div className="mb-1 text-[13px] text-gray-700 dark:text-slate-300">
                {label}
                {required && <span className="text-red-600"> *</span>}
            </div>
            {children}
        </div>
    );
}

/** Keuzeveld zoals een select op de werkplek; tikken opent de keuzelijst. */
export function SelectBox({
    value,
    placeholder = '',
    onClick,
    disabled,
    trailing,
    invalid,
    compact,
}: {
    value?: React.ReactNode;
    placeholder?: string;
    onClick?: () => void;
    disabled?: boolean;
    trailing?: React.ReactNode;
    /** Verplicht en leeg: rood zoals op de werkplek */
    invalid?: boolean;
    compact?: boolean;
}) {
    return (
        <div className="flex items-center gap-1.5">
            <button
                type="button"
                disabled={disabled || !onClick}
                onClick={onClick}
                className={cn(
                    inputCls,
                    'flex min-w-0 items-center gap-2 text-left disabled:opacity-80',
                    compact && 'h-9 px-2.5 text-[14px]',
                    invalid && !value && 'border-red-400 bg-red-50',
                )}
            >
                <span
                    className={cn(
                        'min-w-0 flex-1 truncate',
                        !value && 'text-gray-400',
                    )}
                >
                    {value || placeholder}
                </span>
                {!disabled && onClick && (
                    <ChevronDown className="size-4 shrink-0 text-gray-500" />
                )}
            </button>
            {trailing}
        </div>
    );
}

/** Paneel van onderen. Sluit met de achtergrond of het kruisje. */
export function Sheet({
    open,
    onClose,
    title,
    children,
    action,
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    children: React.ReactNode;
    /** Oud: was de hoogte van het paneel; nu altijd volledig scherm */
    full?: boolean;
    /** Knop rechts in de kop (bv. Opslaan) */
    action?: React.ReactNode;
}) {
    useEffect(() => {
        if (!open) return;
        const prev = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => {
            document.body.style.overflow = prev;
        };
    }, [open]);
    if (!open) return null;
    // Volledig scherm (zoals een eigen pagina) met kop: sluiten links, titel, eventueel een knop rechts
    return (
        <div className="fixed inset-0 z-50 flex flex-col bg-slate-100 dark:bg-slate-950">
            <div className="bg-navy pt-[env(safe-area-inset-top)] text-white shadow-sm">
                <div className="flex h-13 items-center gap-1 px-1.5">
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label={t('Close')}
                        className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                    >
                        <X className="size-5.5" />
                    </button>
                    <span className="min-w-0 flex-1 truncate text-[16px] font-bold">
                        {title}
                    </span>
                    {action}
                </div>
            </div>
            <div className="min-h-0 flex-1 overflow-auto bg-white pb-[env(safe-area-inset-bottom)] dark:bg-slate-900">
                {children}
            </div>
        </div>
    );
}

/**
 * Keuzelijst als paneel: zoeken vult aan per getypt teken (zoals de werkplek). Vaste opties of zoeken op de server
 * (load). Huidige keuze met vinkje.
 */
export function Picker({
    open,
    onClose,
    title,
    options,
    load,
    value,
    onPick,
    clearable,
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    options?: Opt[];
    load?: (q: string) => Promise<Opt[]>;
    value?: number | string | null;
    onPick: (o: Opt | null) => void;
    clearable?: boolean;
}) {
    const [q, setQ] = useState('');
    const [remote, setRemote] = useState<Opt[]>([]);
    const input = useRef<HTMLInputElement>(null);
    useEffect(() => {
        if (open) {
            setQ('');
            window.setTimeout(() => input.current?.focus(), 50);
        }
    }, [open]);
    useEffect(() => {
        if (!open || !load) return;
        const t = window.setTimeout(
            () =>
                void load(q)
                    .then(setRemote)
                    .catch(() => setRemote([])),
            180,
        );
        return () => window.clearTimeout(t);
    }, [q, open, load]);
    const list = useMemo(() => {
        if (load) return remote;
        const s = q.trim().toLowerCase();
        const all = options ?? [];
        if (!s) return all;
        // Eerst wat begint met de tekst, dan wat het bevat
        return [
            ...all.filter((o) => o.label.toLowerCase().startsWith(s)),
            ...all.filter(
                (o) =>
                    !o.label.toLowerCase().startsWith(s) &&
                    `${o.label} ${o.sub ?? ''}`.toLowerCase().includes(s),
            ),
        ];
    }, [q, options, load, remote]);
    // Zoekveld vanaf een handvol keuzes (volledig scherm: altijd ruimte)
    const many = !!load || (options?.length ?? 0) > 6;

    return (
        <Sheet open={open} onClose={onClose} title={title}>
            {many && (
                <div className="sticky top-0 z-10 border-b border-gray-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                    <div className="relative">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-500" />
                        <input
                            ref={input}
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder={t('Search')}
                            className={cn(inputCls, 'pl-9')}
                            enterKeyHint="search"
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' && list[0]) {
                                    onPick(list[0]);
                                    onClose();
                                }
                            }}
                        />
                    </div>
                </div>
            )}
            {clearable && value != null && value !== '' && (
                <button
                    type="button"
                    className="block w-full border-b border-gray-200 px-4 py-3 text-left text-[15px] text-gray-500 dark:border-slate-800"
                    onClick={() => {
                        onPick(null);
                        onClose();
                    }}
                >
                    {t('Clear')}
                </button>
            )}
            {list.map((o) => (
                <button
                    key={String(o.value)}
                    type="button"
                    className="flex w-full items-center gap-3 border-b border-gray-200 px-4 py-2.5 text-left active:bg-gray-100 dark:border-slate-800"
                    onClick={() => {
                        onPick(o);
                        onClose();
                    }}
                >
                    <span className="min-w-0 flex-1">
                        <span className="block truncate text-[15px]">
                            {o.label}
                        </span>
                        {o.sub && (
                            <span className="block truncate text-[13px] text-gray-500">
                                {o.sub}
                            </span>
                        )}
                    </span>
                    {String(o.value) === String(value ?? '') && (
                        <Check className="size-4 text-primary" />
                    )}
                </button>
            ))}
            {!list.length && (
                <p className="px-4 py-6 text-center text-[14px] text-gray-500">
                    {load && !q ? t('Type to search') : t('Nothing found')}
                </p>
            )}
        </Sheet>
    );
}

/** Streefdatum in dagen, klein en rustig zoals de lijsten op de werkplek. */
export function DueBadge({
    days,
    overdue,
    completed,
    onHold,
}: {
    days: number | null;
    overdue?: boolean;
    completed?: boolean;
    onHold?: boolean;
}) {
    const base =
        'rounded px-1.5 py-px text-[12px] font-semibold whitespace-nowrap';
    if (completed)
        return (
            <span className={cn(base, 'bg-green-100 text-green-800')}>
                {t('Resolved')}
            </span>
        );
    if (onHold)
        return (
            <span className={cn(base, 'bg-gray-100 text-gray-700')}>{t('Waiting')}</span>
        );
    if (days === null) return null;
    const text = overdue
        ? days === 0
            ? t('Overdue')
            : t(':daysd overdue', { days: -days })
        : days === 0
          ? t('Today')
          : days === 1
            ? t('Tomorrow')
            : t(':daysd', { days });
    return (
        <span
            className={cn(
                base,
                overdue
                    ? 'bg-red-100 text-red-800'
                    : days <= 0
                      ? 'bg-amber-100 text-amber-900'
                      : 'bg-gray-100 text-gray-700',
            )}
        >
            {text}
        </span>
    );
}

export function initials(name?: string | null): string {
    if (!name) return '?';
    const p = name.replace(/[(),]/g, ' ').trim().split(/\s+/).filter(Boolean);
    return (
        (p[0]?.[0] ?? '') + (p.length > 1 ? p[p.length - 1][0] : '')
    ).toUpperCase();
}

export async function searchResource(
    resource: string,
    q: string,
): Promise<Opt[]> {
    const r = await fetch(
        `/zoek/${resource}?q=${encodeURIComponent(q)}&limit=30`,
        { headers: { Accept: 'application/json' }, credentials: 'same-origin' },
    );
    if (!r.ok) return [];
    const d = (await r.json()) as {
        id: number;
        label: string;
        sub?: string | null;
    }[];
    return d.map((o) => ({ value: o.id, label: o.label, sub: o.sub ?? null }));
}

export async function searchAssets(q: string): Promise<Opt[]> {
    const r = await fetch(`/assets/zoeken?q=${encodeURIComponent(q)}`, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (!r.ok) return [];
    return (
        (await r.json()) as { id: number; label: string; sub: string }[]
    ).map((a) => ({ value: a.id, label: a.label, sub: a.sub }));
}

/** Objectveld van een melding: objecten zonder assetkaart (negatieve waarde) en daarna assets. */
export async function searchObjects(q: string): Promise<Opt[]> {
    const r = await fetch(
        `/meldingen/aanvullen?veld=object&vrij=1&lijst=1&begin=${encodeURIComponent(q)}`,
        { headers: { Accept: 'application/json' }, credentials: 'same-origin' },
    );
    const free = r.ok
        ? ((await r.json()) as { id: number; text: string; sub: string }[])
              .filter((o) => o.id < 0)
              .map((o) => ({ value: o.id, label: o.text, sub: o.sub }))
        : [];
    return [...free, ...(await searchAssets(q))];
}

/** Platte tekst van de telefoon → nette alinea's (zoals de editor op de werkplek). */
export function toHtml(s: string): string {
    const esc = (x: string) =>
        x.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    return s
        .trim()
        .split(/\n{2,}/)
        .map((p) => `<p>${esc(p).replace(/\n/g, '<br>')}</p>`)
        .join('');
}

/** Behandelaarsgroep- en behandelaarkeuzes voor een lijn. */
export type Group = {
    value: number;
    label: string;
    first_line: boolean;
    second_line: boolean;
    operators: { value: number; label: string }[];
};
export function groupsFor(groups: Group[], line: number): Group[] {
    return groups.filter((g) => (line === 2 ? g.second_line : g.first_line));
}

/** Kaart zoals op de werkplek: wit, afgerond, vetgedrukte kop met lijn eronder en acties als oranje tekst. */
export function Card({
    title,
    actions,
    children,
    className,
}: {
    title?: React.ReactNode;
    actions?: React.ReactNode;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <section
            className={cn(
                'mx-3 mt-3 overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900',
                className,
            )}
        >
            {title && (
                <div className="flex items-center gap-3 border-b border-gray-200 px-4 py-2.5 dark:border-slate-800">
                    <h2 className="min-w-0 flex-1 truncate text-[15px] font-bold">
                        {title}
                    </h2>
                    {actions}
                </div>
            )}
            {children}
        </section>
    );
}

/** Actie in een kaartkop (oranje tekst, zoals "Persoon toewijzen" op de werkplek). */
export function CardAction({
    onClick,
    href,
    children,
}: {
    onClick?: () => void;
    href?: string;
    children: React.ReactNode;
}) {
    const cls =
        'shrink-0 text-[14px] font-medium text-primary active:opacity-70';
    return href ? (
        <Link href={href} className={cls}>
            {children}
        </Link>
    ) : (
        <button type="button" onClick={onClick} className={cls}>
            {children}
        </button>
    );
}

/** Regel in een kaart: label links, veld of waarde rechts (zoals de kaarten op de werkplek). */
export function Row({
    label,
    required,
    invalid,
    children,
}: {
    label: string;
    required?: boolean;
    /** Verplicht en nog leeg: label rood */
    invalid?: boolean;
    children: React.ReactNode;
}) {
    return (
        <div className="grid grid-cols-[38%_minmax(0,1fr)] items-center gap-2 px-4 py-1.5">
            <span
                className={cn(
                    'text-[14px]',
                    invalid
                        ? 'text-red-600'
                        : 'text-gray-800 dark:text-slate-300',
                )}
            >
                {label}
                {required && <span className="text-red-600"> *</span>}
            </span>
            <div className="min-w-0">{children}</div>
        </div>
    );
}

/** Kleiner invoerveld voor in een Row. */
export const inputSm =
    'h-9 w-full rounded border border-gray-300 bg-white px-2.5 text-[14px] outline-none focus:ring-[3px] focus:ring-ring/40 dark:border-slate-700 dark:bg-slate-900';

/**
 * iPhone opent het toetsenbord alleen als het focussen tijdens de tik zelf gebeurt, niet na het wisselen van pagina.
 * Daarom bij de tik eerst een onzichtbaar veld focussen (toetsenbord komt op); het zoekscherm neemt de focus over.
 */
export function primeKeyboard() {
    const el = document.createElement('input');
    el.id = 'tf-kb-prime';
    el.setAttribute('aria-hidden', 'true');
    el.style.cssText =
        'position:fixed;top:0;left:0;opacity:0;height:0;font-size:16px;pointer-events:none';
    document.body.appendChild(el);
    el.focus();
    window.setTimeout(() => el.remove(), 2000);
}
