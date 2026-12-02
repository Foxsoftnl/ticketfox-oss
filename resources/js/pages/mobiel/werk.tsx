import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Check,
    ChevronDown,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    UserRoundCheck,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    DueBadge,
    Field,
    MobileHeader,
    Picker,
    SelectBox,
    Sheet,
    inputCls,
    primeKeyboard,
    searchResource,
} from '@/components/mobile/ui';
import { OperatorIcon, ticketIconName } from '@/components/operator/icons';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

export type Item = {
    /** Melding of taak (functie Taken); zonder = melding */
    kind?: 'ticket' | 'task';
    /** Taak: soort taak */
    type?: string | null;
    id: number;
    number: string;
    subject: string;
    line: number;
    status: string | null;
    priority: string | null;
    operator: string | null;
    group: string | null;
    caller: string | null;
    place: string | null;
    asset: string | null;
    deadline: string | null;
    days: number | null;
    overdue: boolean;
    on_hold: boolean;
    completed: boolean;
};

type View = {
    id: string;
    name: string;
    wie: 'mijn' | 'open' | 'mijn_open' | 'alle';
    groepen: number[];
    vestiging: { id: number; label: string } | null;
    categorie: number | null;
    lijn: number | null;
    sort?: string;
    /** Wat de weergave toont (functie Taken): meldingen, taken of beide */
    toon?: 'meldingen' | 'taken' | 'beide';
    fixed?: boolean;
    changed?: boolean;
};

type Props = {
    view: View;
    views: View[];
    items: Item[];
    counts: { open: number };
    who: Record<View['wie'], string>;
    sorts: Record<string, string>;
    /** Keuze meldingen / taken / beide (alleen als de functie Taken aan staat) */
    shows?: Record<NonNullable<View['toon']>, string> | null;
    groups: { value: number; label: string; mine: boolean }[];
    categories: { value: number; label: string }[];
    lines: number[];
};

/**
 * Meldingen volgens een weergave (opgeslagen filters): bv. "Werkplekbeheer Alkmaar" vandaag en
 * "Werkplekbeheer Den Helder" morgen. Bovenin wissel je van weergave (elk met eigen filters en sortering); vegen
 * om op te pakken of gereed te melden (als dat aan staat).
 */
export default function Werk({
    view,
    views,
    items,
    counts,
    who,
    sorts,
    shows,
    groups,
    categories,
    lines,
}: Props) {
    const { mobile } = usePage<{ mobile?: { tickets_swipe: boolean } }>().props;
    const [pickView, setPickView] = useState(false);
    const [refreshing, setRefreshing] = useState(false);
    const [edit, setEdit] = useState<View | null>(null);
    const go = (patch: Record<string, string | null>) =>
        router.get(
            '/m',
            Object.fromEntries(
                Object.entries({ weergave: view.id, ...patch }).filter(
                    ([, v]) => v,
                ),
            ),
            { preserveState: true, replace: true },
        );

    // Elke minuut verversen zolang de app open is
    useEffect(() => {
        const t = window.setInterval(
            () =>
                document.visibilityState === 'visible' &&
                router.reload({ only: ['items', 'counts'] }),
            60_000,
        );
        return () => window.clearInterval(t);
    }, []);
    const pull = usePullToRefresh(() =>
        router.reload({ only: ['items', 'counts'] }),
    );

    return (
        <>
            <Head title={view.name} />
            <MobileHeader
                title={
                    <button
                        type="button"
                        onClick={() => setPickView(true)}
                        className="flex max-w-full items-center gap-1 text-left"
                    >
                        <span className="truncate">{view.name}</span>
                        <ChevronDown className="size-4 shrink-0 opacity-80" />
                    </button>
                }
                sub={[
                    t(':count open', { count: counts.open }),
                    shows && view.toon && view.toon !== 'meldingen'
                        ? shows[view.toon]
                        : null,
                    view.fixed && !view.changed ? null : who[view.wie],
                    groupNames(groups, view.groepen),
                    view.vestiging?.label,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                bell
                right={
                    <>
                        <button
                            type="button"
                            aria-label={t('Refresh')}
                            onClick={() =>
                                router.reload({
                                    onStart: () => setRefreshing(true),
                                    onFinish: () => setRefreshing(false),
                                })
                            }
                            className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                        >
                            <RefreshCw
                                className={cn(
                                    'size-5',
                                    refreshing && 'animate-spin',
                                )}
                            />
                        </button>
                        <Link
                            href="/m/zoeken"
                            onClick={primeKeyboard}
                            aria-label={t('Search')}
                            className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                        >
                            <Search className="size-5" />
                        </Link>
                    </>
                }
            />

            <div
                ref={pull.ref}
                style={{
                    transform: pull.offset
                        ? `translateY(${pull.offset}px)`
                        : undefined,
                }}
                className="transition-transform"
            >
                {pull.offset > 0 && (
                    <div className="-mt-9 flex h-9 items-center justify-center text-[13px] text-gray-500">
                        {pull.offset > 60
                            ? t('Release to refresh')
                            : t('Pull to refresh')}
                    </div>
                )}
                {items.length ? (
                    <ul className="border-y border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        {items.map((t) =>
                            t.kind === 'task' ? (
                                <li
                                    key={`t${t.id}`}
                                    className="border-b border-gray-200 last:border-b-0 dark:border-slate-800"
                                >
                                    <Link
                                        href={`/m/taken/${t.id}`}
                                        className="block bg-white px-4 py-2.5 active:bg-gray-50 dark:bg-slate-900"
                                    >
                                        <TaskRow t={t} />
                                    </Link>
                                </li>
                            ) : (
                                <SwipeRow
                                    key={t.id}
                                    item={t}
                                    swipe={mobile?.tickets_swipe !== false}
                                />
                            ),
                        )}
                    </ul>
                ) : (
                    <p className="px-6 py-12 text-center text-[14px] text-gray-500">
                        {view.toon === 'taken'
                            ? t('No open tasks in this view.')
                            : view.toon === 'beide'
                              ? t('No open tickets or tasks in this view.')
                              : t('No open tickets in this view.')}
                    </p>
                )}
                {items.length >= 100 && (
                    <p className="px-6 py-3 text-center text-[13px] text-gray-500">
                        {t('The first 100. Use a view or search to see more.')}
                    </p>
                )}
            </div>

            <Sheet
                open={pickView}
                onClose={() => setPickView(false)}
                title={t('View (list)')}
            >
                {views.map((v) => (
                    <div
                        key={v.id}
                        className="flex items-center border-b border-gray-200 dark:border-slate-800"
                    >
                        <button
                            type="button"
                            className="flex min-w-0 flex-1 items-center gap-3 px-4 py-3 text-left active:bg-gray-50"
                            onClick={() => {
                                setPickView(false);
                                go({ weergave: v.id });
                            }}
                        >
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-[15px]">
                                    {v.name}
                                </span>
                                <span className="block truncate text-[12px] text-gray-500">
                                    {[
                                        shows &&
                                        v.toon &&
                                        v.toon !== 'meldingen'
                                            ? shows[v.toon]
                                            : null,
                                        who[v.wie],
                                        groupNames(groups, v.groepen),
                                        v.vestiging?.label,
                                        categories.find(
                                            (c) => c.value === v.categorie,
                                        )?.label,
                                        v.sort && v.sort !== 'streefdatum'
                                            ? sorts[v.sort]
                                            : null,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            </span>
                            {v.id === view.id && (
                                <Check className="size-4 text-primary" />
                            )}
                        </button>
                        {
                            <button
                                type="button"
                                aria-label={t('Edit view')}
                                className="flex size-12 items-center justify-center text-gray-500"
                                onClick={() => {
                                    setPickView(false);
                                    setEdit(v);
                                }}
                            >
                                <Pencil className="size-4" />
                            </button>
                        }
                    </div>
                ))}
                <button
                    type="button"
                    className="flex w-full items-center gap-2 px-4 py-3.5 text-[15px] font-semibold text-primary"
                    onClick={() => {
                        setPickView(false);
                        setEdit({
                            id: '',
                            name: '',
                            wie: 'mijn_open',
                            groepen: [],
                            vestiging: null,
                            categorie: null,
                            lijn: null,
                            sort: 'streefdatum',
                            toon: 'meldingen',
                        });
                    }}
                >
                    <Plus className="size-4" /> {t('New view')}
                </button>
            </Sheet>

            {edit && (
                <ViewEditor
                    view={edit}
                    onClose={() => setEdit(null)}
                    who={who}
                    sorts={sorts}
                    shows={shows}
                    groups={groups}
                    categories={categories}
                    lines={lines}
                />
            )}
        </>
    );
}

/** Weergave maken of wijzigen: naam, wie, behandelaarsgroep, vestiging, categorie, lijn en sortering. */
function ViewEditor({
    view,
    onClose,
    who,
    sorts,
    shows,
    groups,
    categories,
    lines,
}: {
    view: View;
    onClose: () => void;
    who: Props['who'];
    sorts: Props['sorts'];
    shows?: Props['shows'];
    groups: Props['groups'];
    categories: Props['categories'];
    lines: number[];
}) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [v, setV] = useState<View>(view);
    const [pick, setPick] = useState<
        null | 'groep' | 'vestiging' | 'categorie' | 'lijn' | 'sort'
    >(null);
    const save = () =>
        router.post(
            '/m/weergaven',
            { ...v, id: v.id || null } as Parameters<typeof router.post>[1],
            { preserveScroll: true, onSuccess: onClose },
        );

    return (
        <Sheet
            open
            onClose={onClose}
            title={view.id ? t('Change view') : t('New view')}
            full
        >
            <div className="space-y-3 p-4">
                <Field label={t('Name')} required>
                    <input
                        autoFocus
                        value={v.name}
                        maxLength={60}
                        onChange={(e) => setV({ ...v, name: e.target.value })}
                        className={inputCls}
                    />
                    {errors.name && (
                        <p className="mt-1 text-[13px] text-red-600">
                            {errors.name}
                        </p>
                    )}
                </Field>
                {shows && (
                    <Field label={t('Show')}>
                        <div className="overflow-hidden rounded border border-gray-300 dark:border-slate-700">
                            {(
                                Object.keys(shows) as NonNullable<
                                    View['toon']
                                >[]
                            ).map((k) => {
                                const on = (v.toon ?? 'meldingen') === k;
                                return (
                                    <button
                                        key={k}
                                        type="button"
                                        onClick={() => setV({ ...v, toon: k })}
                                        className="flex w-full items-center gap-2 border-b border-gray-200 px-3 py-2.5 text-left text-[15px] last:border-b-0 dark:border-slate-800"
                                    >
                                        <span
                                            className={cn(
                                                'flex size-4.5 items-center justify-center rounded-full border-2',
                                                on
                                                    ? 'border-primary'
                                                    : 'border-gray-400',
                                            )}
                                        >
                                            {on && (
                                                <span className="size-2 rounded-full bg-primary" />
                                            )}
                                        </span>
                                        {shows[k]}
                                    </button>
                                );
                            })}
                        </div>
                    </Field>
                )}
                <Field label={shows ? t('Whose') : t('Which tickets')}>
                    <div className="overflow-hidden rounded border border-gray-300 dark:border-slate-700">
                        {(Object.keys(who) as View['wie'][]).map((k) => (
                            <button
                                key={k}
                                type="button"
                                onClick={() => setV({ ...v, wie: k })}
                                className="flex w-full items-center gap-2 border-b border-gray-200 px-3 py-2.5 text-left text-[15px] last:border-b-0 dark:border-slate-800"
                            >
                                <span
                                    className={cn(
                                        'flex size-4.5 items-center justify-center rounded-full border-2',
                                        v.wie === k
                                            ? 'border-primary'
                                            : 'border-gray-400',
                                    )}
                                >
                                    {v.wie === k && (
                                        <span className="size-2 rounded-full bg-primary" />
                                    )}
                                </span>
                                {who[k]}
                            </button>
                        ))}
                    </div>
                </Field>
                <Field label={t('Operator groups')}>
                    <SelectBox
                        value={groupNames(groups, v.groepen)}
                        placeholder={t('My groups')}
                        onClick={() => setPick('groep')}
                    />
                </Field>
                <Field label={t('Site (of the requester)')}>
                    <SelectBox
                        value={v.vestiging?.label}
                        placeholder={t('All sites')}
                        onClick={() => setPick('vestiging')}
                    />
                </Field>
                <Field label={t('Category')}>
                    <SelectBox
                        value={
                            categories.find((c) => c.value === v.categorie)
                                ?.label
                        }
                        placeholder={t('All categories')}
                        onClick={() => setPick('categorie')}
                    />
                </Field>
                {lines.length > 1 && (
                    <Field label={t('Line')}>
                        <SelectBox
                            value={
                                v.lijn
                                    ? v.lijn === 2
                                        ? t('Second-line')
                                        : t('First-line')
                                    : undefined
                            }
                            placeholder={t('First and second-line')}
                            onClick={() => setPick('lijn')}
                        />
                    </Field>
                )}
                <Field label={t('Sort by')}>
                    <SelectBox
                        value={sorts[v.sort ?? 'streefdatum']}
                        placeholder={t('Target date')}
                        onClick={() => setPick('sort')}
                    />
                </Field>
                <div className="flex gap-2 pt-1">
                    {view.id && (!view.fixed || view.changed) && (
                        <button
                            type="button"
                            onClick={() =>
                                router.delete(`/m/weergaven/${view.id}`, {
                                    onSuccess: onClose,
                                })
                            }
                            className="h-10 rounded border border-gray-300 px-4 text-[15px] font-semibold text-red-700"
                        >
                            {view.fixed
                                ? t('Restore default')
                                : t('Delete')}
                        </button>
                    )}
                    <button
                        type="button"
                        disabled={!v.name.trim()}
                        onClick={save}
                        className="h-10 flex-1 rounded bg-primary text-[15px] font-semibold text-white disabled:opacity-50"
                    >
                        {t('Save')}
                    </button>
                </div>
            </div>
            {pick === 'groep' && (
                <GroupChecklist
                    groups={groups}
                    value={v.groepen}
                    onClose={() => setPick(null)}
                    onChange={(ids) => setV({ ...v, groepen: ids })}
                />
            )}
            <Picker
                open={pick === 'vestiging'}
                onClose={() => setPick(null)}
                title={t('Site')}
                load={(q) => searchResource('vestigingen', q)}
                value={v.vestiging?.id}
                clearable
                onPick={(o) =>
                    setV({
                        ...v,
                        vestiging: o
                            ? { id: Number(o.value), label: o.label }
                            : null,
                    })
                }
            />
            <Picker
                open={pick === 'categorie'}
                onClose={() => setPick(null)}
                title={t('Category')}
                options={categories}
                value={v.categorie}
                clearable
                onPick={(o) =>
                    setV({ ...v, categorie: o ? Number(o.value) : null })
                }
            />
            <Picker
                open={pick === 'lijn'}
                onClose={() => setPick(null)}
                title={t('Line')}
                options={[
                    { value: 1, label: t('First-line') },
                    { value: 2, label: t('Second-line') },
                ]}
                value={v.lijn}
                clearable
                onPick={(o) => setV({ ...v, lijn: o ? Number(o.value) : null })}
            />
            <Picker
                open={pick === 'sort'}
                onClose={() => setPick(null)}
                title={t('Sort by')}
                options={Object.entries(sorts).map(([value, label]) => ({
                    value,
                    label,
                }))}
                value={v.sort ?? 'streefdatum'}
                onPick={(o) =>
                    setV({ ...v, sort: o ? String(o.value) : 'streefdatum' })
                }
            />
        </Sheet>
    );
}

/** Melding in een lijst: icoon zoals op de werkplek (1e/2e lijn, gereed), nummer, onderwerp, aanmelder/plek, behandelaar. */
export function TicketRow({ t: item }: { t: Item }) {
    return (
        <div className="flex gap-3">
            <OperatorIcon
                name={ticketIconName(item.line, item.completed)}
                className="mt-0.5 size-5 shrink-0"
            />
            <div className="min-w-0 flex-1">
                <div className="flex items-baseline gap-2">
                    <span className="text-[13px] text-gray-500 tabular-nums">
                        {item.number}
                    </span>
                    <span className="min-w-0 flex-1 truncate text-[13px] text-gray-500">
                        {item.status}
                    </span>
                    <DueBadge
                        days={item.days}
                        overdue={item.overdue}
                        completed={item.completed}
                        onHold={item.on_hold}
                    />
                </div>
                <div className="mt-0.5 line-clamp-2 text-[15px] leading-snug font-semibold">
                    {item.subject}
                </div>
                <div className="mt-0.5 truncate text-[13px] text-gray-600 dark:text-slate-400">
                    {[item.caller, item.place, item.asset].filter(Boolean).join(' · ')}
                </div>
                <div className="truncate text-[12px] text-gray-500">
                    {item.operator
                        ? `${item.operator} (${item.group})`
                        : (item.group ?? t('Not assigned'))}
                </div>
            </div>
        </div>
    );
}

/** Taak in de lijst: icoon, nummer, status, einddatum (rood als verlopen), soort en behandelaar. */
export function TaskRow({ t: item }: { t: Item }) {
    return (
        <div className="flex gap-3">
            <OperatorIcon
                name={item.completed ? 'task_done' : 'task'}
                className="mt-0.5 size-5 shrink-0 text-primary"
            />
            <div className="min-w-0 flex-1">
                <div className="flex items-baseline gap-2">
                    <span className="text-[13px] text-gray-500 tabular-nums">
                        {item.number}
                    </span>
                    <span className="min-w-0 flex-1 truncate text-[13px] text-gray-500">
                        {item.status}
                    </span>
                    <DueBadge
                        days={item.days}
                        overdue={item.overdue}
                        completed={item.completed}
                    />
                </div>
                <div className="mt-0.5 line-clamp-2 text-[15px] leading-snug font-semibold">
                    {item.subject}
                </div>
                {item.type && (
                    <div className="mt-0.5 truncate text-[13px] text-gray-600 dark:text-slate-400">
                        {t('Task · :type', { type: item.type })}
                    </div>
                )}
                <div className="truncate text-[12px] text-gray-500">
                    {item.operator
                        ? `${item.operator}${item.group ? ` (${item.group})` : ''}`
                        : (item.group ?? t('Not assigned'))}
                </div>
            </div>
        </div>
    );
}

/** Vegen: rechts = oppakken (op mijn naam), links = gereedmelden. Tikken opent de melding. */
function SwipeRow({ item, swipe }: { item: Item; swipe: boolean }) {
    const [dx, setDx] = useState(0);
    const start = useRef<{ x: number; y: number; lock?: 'x' | 'y' } | null>(
        null,
    );
    const act = (what: 'oppakken' | 'gereed') =>
        router.post(
            `/m/meldingen/${item.id}/snel`,
            { what },
            { preserveScroll: true, onFinish: () => setDx(0) },
        );
    const canDone = !item.completed;

    return (
        <li className="relative overflow-hidden border-b border-gray-200 last:border-b-0 dark:border-slate-800">
            {swipe && (
                <div className="absolute inset-0 flex items-center justify-between text-[13px] font-semibold text-white">
                    <span
                        className={cn(
                            'flex h-full items-center gap-2 bg-navy px-5',
                            dx <= 0 && 'opacity-0',
                        )}
                    >
                        <UserRoundCheck className="size-5" /> {t('Pick up')}
                    </span>
                    <span
                        className={cn(
                            'flex h-full items-center gap-2 bg-green-700 px-5',
                            dx >= 0 && 'opacity-0',
                        )}
                    >
                        {t('Resolved')} <Check className="size-5" />
                    </span>
                </div>
            )}
            <Link
                href={`/m/meldingen/${item.id}`}
                className="relative block bg-white px-4 py-2.5 active:bg-gray-50 dark:bg-slate-900"
                style={{
                    transform: `translateX(${dx}px)`,
                    transition: start.current ? 'none' : 'transform .2s',
                }}
                onTouchStart={(e) =>
                    swipe &&
                    (start.current = {
                        x: e.touches[0].clientX,
                        y: e.touches[0].clientY,
                    })
                }
                onTouchMove={(e) => {
                    const s = start.current;
                    if (!s) return;
                    const x = e.touches[0].clientX - s.x;
                    const y = e.touches[0].clientY - s.y;
                    if (!s.lock && Math.abs(x) + Math.abs(y) > 10)
                        s.lock = Math.abs(x) > Math.abs(y) ? 'x' : 'y';
                    if (s.lock === 'x')
                        setDx(Math.max(canDone ? -140 : 0, Math.min(140, x)));
                }}
                onTouchEnd={() => {
                    const s = start.current;
                    start.current = null;
                    if (s?.lock === 'x' && dx > 100) return act('oppakken');
                    if (s?.lock === 'x' && dx < -100) return act('gereed');
                    setDx(0);
                }}
                onClick={(e) => {
                    if (dx !== 0) e.preventDefault();
                }}
            >
                <TicketRow t={item} />
            </Link>
        </li>
    );
}

/** Trekken om te verversen bovenaan de lijst. */
function usePullToRefresh(onRefresh: () => void) {
    const ref = useRef<HTMLDivElement>(null);
    const cb = useRef(onRefresh);
    cb.current = onRefresh;
    const [offset, setOffset] = useState(0);
    useEffect(() => {
        const el = ref.current;
        if (!el) return;
        let y0: number | null = null;
        let x0 = 0;
        let cur = 0;
        const down = (e: TouchEvent) => {
            y0 = window.scrollY <= 0 ? e.touches[0].clientY : null;
            x0 = e.touches[0].clientX;
        };
        const move = (e: TouchEvent) => {
            if (y0 === null) return;
            const dy = e.touches[0].clientY - y0;
            if (Math.abs(e.touches[0].clientX - x0) > Math.abs(dy)) return;
            cur = Math.max(0, Math.min(90, dy * 0.5));
            setOffset(cur);
        };
        const up = () => {
            if (cur > 60) cb.current();
            y0 = null;
            cur = 0;
            setOffset(0);
        };
        el.addEventListener('touchstart', down, { passive: true });
        el.addEventListener('touchmove', move, { passive: true });
        el.addEventListener('touchend', up);
        return () => {
            el.removeEventListener('touchstart', down);
            el.removeEventListener('touchmove', move);
            el.removeEventListener('touchend', up);
        };
    }, []);
    return { ref, offset };
}

/** Namen van gekozen groepen: één naam, of "Servicedesk + 2". */
function groupNames(
    groups: Props['groups'],
    ids: number[] = [],
): string | undefined {
    const names = ids
        .map((id) => groups.find((g) => g.value === id)?.label)
        .filter(Boolean) as string[];
    if (!names.length) return undefined;
    return names.length === 1 ? names[0] : `${names[0]} + ${names.length - 1}`;
}

/** Behandelaarsgroepen aanvinken (meerdere), met zoeken; mijn groepen bovenaan. */
export function GroupChecklist({
    groups,
    value,
    onClose,
    onChange,
}: {
    groups: Props['groups'];
    value: number[];
    onClose: () => void;
    onChange: (ids: number[]) => void;
}) {
    const [q, setQ] = useState('');
    const [ids, setIds] = useState<number[]>(value ?? []);
    const list = groups.filter((g) =>
        g.label.toLowerCase().includes(q.trim().toLowerCase()),
    );
    const toggle = (id: number) =>
        setIds(ids.includes(id) ? ids.filter((x) => x !== id) : [...ids, id]);
    return (
        <Sheet open onClose={onClose} title={t('Operator groups')} full>
            <div className="sticky top-0 z-10 border-b border-gray-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                <input
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder={t('Search')}
                    className={inputCls}
                />
            </div>
            {list.map((g) => (
                <button
                    key={g.value}
                    type="button"
                    onClick={() => toggle(g.value)}
                    className="flex w-full items-center gap-3 border-b border-gray-200 px-4 py-3 text-left active:bg-gray-50 dark:border-slate-800"
                >
                    <span
                        className={cn(
                            'flex size-5 shrink-0 items-center justify-center rounded border-2',
                            ids.includes(g.value)
                                ? 'border-primary bg-primary text-white'
                                : 'border-gray-400',
                        )}
                    >
                        {ids.includes(g.value) && (
                            <Check className="size-3.5" strokeWidth={3} />
                        )}
                    </span>
                    <span className="min-w-0 flex-1">
                        <span className="block truncate text-[15px]">
                            {g.label}
                        </span>
                        {g.mine && (
                            <span className="block text-[12px] text-gray-500">
                                {t('My group')}
                            </span>
                        )}
                    </span>
                </button>
            ))}
            <div className="sticky bottom-0 flex gap-2 border-t border-gray-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                <button
                    type="button"
                    onClick={() => setIds([])}
                    className="h-10 rounded border border-gray-300 px-4 text-[15px]"
                >
                    {t('None (my groups)')}
                </button>
                <button
                    type="button"
                    onClick={() => {
                        onChange(ids);
                        onClose();
                    }}
                    className="h-10 flex-1 rounded bg-primary text-[15px] font-semibold text-white"
                >
                    {t('Done (:count)', { count: ids.length })}
                </button>
            </div>
        </Sheet>
    );
}
