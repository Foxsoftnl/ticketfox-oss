import {
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Filter,
    X,
} from 'lucide-react';
import { Fragment, useEffect, useRef, useState } from 'react';
import type { CompleteItem } from '@/components/fields/inline-complete';
import { InlineComplete } from '@/components/fields/inline-complete';
import { DateInput } from '@/components/fields/time-input';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type Change = { f: string; o: string | null; n: string | null };
export type Link = { key: string; label: string | null; url: string | null };
export type AuditRow = {
    id: number;
    at: string;
    iso: string;
    actor: { type: string; name: string; url: string | null };
    event: string;
    event_label: string;
    type: string;
    subject: Link | null;
    parent: (Link & { type: string | null }) | null;
    changes: Change[];
    description: string | null;
    source: string;
    ip: string | null;
    url: string | null;
};
export type AuditOption = { value: string; label: string };
export type AuditFilters = {
    q: string | null;
    wie: string | null;
    actie: string | null;
    soort: string | null;
    van: string | null;
    tot: string | null;
    kaart: string | null;
    kaart_label: string | null;
};

export type AuditPage = { current: number; hasMore: boolean; perPage: number };

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Gebeurtenissen die opvallen (rood): iets is weg of er probeerde iemand binnen te komen. */
const ALERT = ['deleted', 'login_failed', 'lockout', '2fa_disabled'];

const SOURCES = (): Record<string, string> => ({
    web: 'TicketFox',
    portaal: t('Self-service portal'),
    systeem: t('System (scheduled task / mail import)'),
    wachtrij: t('System (queue)'),
    import: t('Data import'),
});

/**
 * Auditlog als tabel (zoals Hoofdmenu → Auditlog): zoeken, filters (wie, actie, soort, periode, één kaart),
 * uitklapbare regels met oud/nieuw en bladeren. Ook gebruikt in het beheerportaal (Logboek klant).
 * `apply` vraagt een nieuwe stand op (filters + pagina); `actions` = knoppen rechts naast het zoekveld.
 */
export function AuditLogView({
    rows,
    page,
    filters,
    options,
    apply,
    title,
    actions,
}: {
    rows: AuditRow[];
    page: AuditPage;
    filters: AuditFilters;
    options: {
        actors: AuditOption[];
        events: AuditOption[];
        types: AuditOption[];
    };
    apply: (patch: Partial<AuditFilters> | null, toPage?: number) => void;
    title?: React.ReactNode;
    actions?: React.ReactNode;
}) {
    const [q, setQ] = useState(filters.q ?? '');
    const [openRows, setOpenRows] = useState<Set<number>>(new Set());
    const th = 'px-2 py-1.5 text-left font-semibold';
    // Nieuwe regels: uitgeklapte regels dicht
    useEffect(() => setOpenRows(new Set()), [rows]);

    // Zoeken terwijl je typt (kort wachten zodat niet elke toets een verzoek is)
    const first = useRef(true);
    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        const t = setTimeout(() => apply({ q: q.trim() || null }), 350);
        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const toggle = (id: number) =>
        setOpenRows((s) => {
            const n = new Set(s);
            if (n.has(id)) n.delete(id);
            else n.add(id);
            return n;
        });

    const active =
        filters.q ||
        filters.wie ||
        filters.actie ||
        filters.soort ||
        filters.van ||
        filters.tot ||
        filters.kaart;

    return (
        <>
            <div className="mb-3 flex items-center gap-3">
                {title}
                <input
                    className={cn(
                        'h-8 w-80 rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900',
                        title && 'ml-6',
                    )}
                    placeholder={t('Search by card, name, value or IP address')}
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                />
                <div className="ml-auto flex items-center gap-2">{actions}</div>
            </div>

            <div className="mb-3 flex flex-wrap items-end gap-3 text-[13px]">
                <FilterField label={t('Who')}>
                    <OptionFilter
                        options={options.actors}
                        value={filters.wie}
                        onChange={(v) => apply({ wie: v })}
                    />
                </FilterField>
                <FilterField label={t('Action')}>
                    <OptionFilter
                        options={options.events}
                        value={filters.actie}
                        onChange={(v) => apply({ actie: v })}
                    />
                </FilterField>
                <FilterField label={t('Type')}>
                    <OptionFilter
                        options={options.types}
                        value={filters.soort}
                        onChange={(v) => apply({ soort: v })}
                    />
                </FilterField>
                <FilterField label={t('From')} narrow>
                    <DateInput
                        value={filters.van}
                        onChange={(v) => apply({ van: v || null })}
                    />
                </FilterField>
                <FilterField label={t('Up to and including')} narrow>
                    <DateInput
                        value={filters.tot}
                        onChange={(v) => apply({ tot: v || null })}
                    />
                </FilterField>
                {filters.kaart && (
                    <span className="mb-0.5 inline-flex h-7 items-center gap-1.5 rounded border border-gray-300 bg-gray-100 px-2 dark:border-slate-600 dark:bg-slate-800">
                        <Filter className="size-3.5 text-gray-500" />
                        Alleen: {filters.kaart_label ?? filters.kaart}
                        <button
                            type="button"
                            title={t('Remove filter')}
                            className="text-gray-500 hover:text-gray-900 dark:hover:text-white"
                            onClick={() => apply({ kaart: null })}
                        >
                            <X className="size-3.5" />
                        </button>
                    </span>
                )}
                {active && (
                    <button
                        type="button"
                        className="mb-1.5 text-primary hover:underline"
                        onClick={() => {
                            setQ('');
                            apply(null);
                        }}
                    >
                        {t('Clear filters')}
                    </button>
                )}
            </div>

            <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                <table className="tf-grid w-full table-fixed text-[13px]">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <th className={cn(th, 'w-7')} />
                            <th className={cn(th, 'w-40')}>{t('Timestamp')}</th>
                            <th className={cn(th, 'w-52')}>{t('Who')}</th>
                            <th className={cn(th, 'w-44')}>{t('Action')}</th>
                            <th className={cn(th, 'w-44')}>{t('Type')}</th>
                            <th className={th}>{t('Card')}</th>
                            <th className={th}>{t('Change (audit)')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length === 0 && (
                            <tr>
                                <td
                                    colSpan={7}
                                    className="px-2 py-3 text-gray-500"
                                >
                                    {active
                                        ? t('Nothing found with these filters.')
                                        : t('Nothing recorded yet.')}
                                </td>
                            </tr>
                        )}
                        {rows.map((r) => {
                            const isOpen = openRows.has(r.id);
                            return (
                                <Fragment key={r.id}>
                                    <tr
                                        className={cn(
                                            'cursor-pointer align-top hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                            isOpen &&
                                                'bg-gray-50 dark:bg-slate-800/60',
                                        )}
                                        onClick={() => toggle(r.id)}
                                    >
                                        <td className="px-2 py-1 text-gray-400">
                                            {isOpen ? (
                                                <ChevronDown className="size-4" />
                                            ) : (
                                                <ChevronRight className="size-4" />
                                            )}
                                        </td>
                                        <td
                                            className="px-2 py-1 tabular-nums"
                                            title={r.iso}
                                        >
                                            {r.at}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            <LinkText
                                                url={r.actor.url}
                                                className={cn(
                                                    r.actor.type !==
                                                        'operator' &&
                                                        'text-gray-600 dark:text-slate-400',
                                                )}
                                            >
                                                {r.actor.name}
                                            </LinkText>
                                        </td>
                                        <td
                                            className={cn(
                                                'truncate px-2 py-1',
                                                ALERT.includes(r.event) &&
                                                    'font-semibold text-red-600',
                                            )}
                                        >
                                            {r.event_label}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {r.type}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {r.subject && (
                                                <LinkText url={r.subject.url}>
                                                    {r.subject.label}
                                                </LinkText>
                                            )}
                                            {r.parent && (
                                                <span className="text-gray-500">
                                                    {r.subject ? ` · ${t('at (card)')} ` : ''}
                                                    <LinkText
                                                        url={r.parent.url}
                                                    >
                                                        {r.parent.label}
                                                    </LinkText>
                                                </span>
                                            )}
                                        </td>
                                        <td className="truncate px-2 py-1 text-gray-700 dark:text-slate-300">
                                            {summary(r)}
                                        </td>
                                    </tr>
                                    {isOpen && (
                                        <tr className="bg-gray-50 dark:bg-slate-800/60">
                                            <td />
                                            <td
                                                colSpan={6}
                                                className="px-2 pb-3"
                                            >
                                                <Details
                                                    row={r}
                                                    onOnlyCard={(key) =>
                                                        apply({
                                                            kaart: key,
                                                        })
                                                    }
                                                />
                                            </td>
                                        </tr>
                                    )}
                                </Fragment>
                            );
                        })}
                    </tbody>
                </table>
            </div>

            {(page.current > 1 || page.hasMore) && (
                <div className="mt-3 flex items-center gap-2 text-[13px]">
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={page.current <= 1}
                        onClick={() => apply({}, page.current - 1)}
                    >
                        <ChevronLeft /> {t('Newer')}
                    </Button>
                    <span className="text-gray-600 dark:text-slate-400">
                        {t('Line :from–:to', { from: (page.current - 1) * page.perPage + 1, to: (page.current - 1) * page.perPage + rows.length })}
                    </span>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={!page.hasMore}
                        onClick={() => apply({}, page.current + 1)}
                    >
                        {t('Older')} <ChevronRight />
                    </Button>
                </div>
            )}
        </>
    );
}

/** Korte samenvatting in de tabel; alles staat in de uitgeklapte regel. */
export function summary(r: AuditRow): string {
    const c = r.changes;
    if (r.description && !c.length) return r.description;
    if (!c.length) return '';
    if (r.event === 'linked' || r.event === 'unlinked')
        return c.map((x) => `${x.f}: ${x.n ?? x.o ?? ''}`).join('; ');
    if (r.event === 'created' || r.event === 'deleted')
        return c.length === 1
            ? `${c[0].f}: ${c[0].o ?? c[0].n ?? ''}`
            : t(':count fields', { count: c.length });
    if (c.length === 1) {
        const x = c[0];
        return `${x.f}: ${x.o ?? t('empty')} → ${x.n ?? t('empty')}`;
    }
    const names = c.slice(0, 3).map((x) => x.f);
    return c.length > 3
        ? t(':names and :count more', { names: names.join(', '), count: c.length - 3 })
        : names.join(', ');
}

function Details({
    row,
    onOnlyCard,
}: {
    row: AuditRow;
    onOnlyCard: (key: string) => void;
}) {
    const card = row.parent ?? row.subject;
    return (
        <div className="space-y-2 pt-1">
            {row.changes.length > 0 && (
                <table className="w-full max-w-5xl table-fixed border border-gray-300 bg-white text-[13px] dark:border-slate-700 dark:bg-slate-900">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <th className="w-60 px-2 py-1 text-left font-semibold">
                                {t('Field')}
                            </th>
                            <th className="px-2 py-1 text-left font-semibold">
                                {t('Old')}
                            </th>
                            <th className="px-2 py-1 text-left font-semibold">
                                {t('New (value)')}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {row.changes.map((c, i) => (
                            <tr
                                key={i}
                                className="border-t border-gray-200 align-top dark:border-slate-700"
                            >
                                <td className="px-2 py-1 font-medium break-words">
                                    {c.f}
                                </td>
                                <td className="px-2 py-1 break-words whitespace-pre-wrap text-gray-500 dark:text-slate-400">
                                    {c.o ?? <Empty />}
                                </td>
                                <td className="px-2 py-1 break-words whitespace-pre-wrap">
                                    {c.n ?? <Empty />}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
            <div className="flex flex-wrap gap-x-6 gap-y-1 text-[12px] text-gray-600 dark:text-slate-400">
                {row.description && (
                    <span>
                        <b className="font-semibold">{t('Explanation:')}</b>{' '}
                        {row.description}
                    </span>
                )}
                <span>
                    <b className="font-semibold">{t('Via:')}</b>{' '}
                    {SOURCES()[row.source] ?? row.source}
                </span>
                {row.ip && (
                    <span>
                        <b className="font-semibold">{t('IP address:')}</b> {row.ip}
                    </span>
                )}
                {row.url && (
                    <span className="font-mono text-[11px]">{row.url}</span>
                )}
                {card && (
                    <button
                        type="button"
                        className="text-primary hover:underline"
                        onClick={() => onOnlyCard(card.key)}
                    >
                        Alles van {card.label} tonen
                    </button>
                )}
            </div>
        </div>
    );
}

const Empty = () => <span className="text-gray-400 italic">{t('empty')}</span>;

function LinkText({
    url,
    className,
    children,
}: {
    url: string | null;
    className?: string;
    children: React.ReactNode;
}) {
    if (!url) return <span className={className}>{children}</span>;
    return (
        <button
            type="button"
            className={cn('text-primary hover:underline', className)}
            onClick={(e) => {
                e.stopPropagation();
                open(url);
            }}
        >
            {children}
        </button>
    );
}

function FilterField({
    label,
    narrow,
    children,
}: {
    label: string;
    narrow?: boolean;
    children: React.ReactNode;
}) {
    return (
        <label className={cn('block', narrow ? 'w-36' : 'w-56')}>
            <span className="mb-0.5 block text-[12px] text-gray-600 dark:text-slate-400">
                {label}
            </span>
            {children}
        </label>
    );
}

/** Keuzefilter met aanvullen zoals overal; leeg = alles. */
function OptionFilter({
    options,
    value,
    onChange,
}: {
    options: AuditOption[];
    value: string | null;
    onChange: (v: string | null) => void;
}) {
    const items: CompleteItem[] = options.map((o, i) => ({
        id: i + 1,
        text: o.label,
        sub: null,
    }));
    const source = (prefix: string, list: boolean): CompleteItem[] => {
        const p = prefix.toLowerCase();
        const hits = items.filter((o) => o.text.toLowerCase().startsWith(p));
        return list ? (p ? hits : items) : hits.slice(0, 1);
    };
    const current = options.find((o) => o.value === value)?.label ?? '';
    return (
        <InlineComplete
            source={source}
            value={current}
            placeholder={t('All')}
            onPick={(item) =>
                onChange(item ? (options[item.id - 1]?.value ?? null) : null)
            }
        />
    );
}

/**
 * Geschiedenis op een kaart: de regels uit het auditlog over deze kaart, nieuwste eerst.
 * Klik op een regel voor oud → nieuw per veld.
 */
export function CardHistory({ rows }: { rows: AuditRow[] }) {
    const [openId, setOpenId] = useState<number | null>(null);
    if (!rows.length)
        return (
            <p className="py-6 text-center text-[13px] text-gray-500">
                {t('No history yet.')}
            </p>
        );
    const th = 'px-2 py-1.5 text-left font-semibold';
    return (
        <table className="w-full table-fixed border border-gray-300 text-[13px] dark:border-slate-700">
            <thead className="bg-gray-100 dark:bg-slate-800">
                <tr>
                    <th className={cn(th, 'w-40')}>{t('Date')}</th>
                    <th className={cn(th, 'w-48')}>{t('By')}</th>
                    <th className={cn(th, 'w-36')}>{t('Action')}</th>
                    <th className={th}>{t('What')}</th>
                </tr>
            </thead>
            <tbody>
                {rows.map((r) => (
                    <Fragment key={r.id}>
                        <tr
                            onClick={() =>
                                setOpenId(openId === r.id ? null : r.id)
                            }
                            className={cn(
                                'cursor-pointer border-t border-gray-200 align-top hover:bg-gray-50 dark:border-slate-700 dark:hover:bg-slate-800/60',
                                ALERT.includes(r.event) && 'text-red-700',
                            )}
                        >
                            <td className="px-2 py-1 tabular-nums">{r.at}</td>
                            <td className="truncate px-2 py-1">
                                {r.actor.name}
                            </td>
                            <td className="px-2 py-1">{r.event_label}</td>
                            <td className="truncate px-2 py-1">
                                {r.parent && r.subject
                                    ? `${r.type} ${r.subject.label ?? ''}: `
                                    : ''}
                                {summary(r)}
                            </td>
                        </tr>
                        {openId === r.id && (
                            <tr className="border-t border-gray-100 bg-gray-50 dark:border-slate-800 dark:bg-slate-900/60">
                                <td colSpan={4} className="px-2 pb-2">
                                    <Details row={r} onOnlyCard={() => {}} />
                                </td>
                            </tr>
                        )}
                    </Fragment>
                ))}
            </tbody>
        </table>
    );
}
