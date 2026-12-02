import { useConfirm } from '@/components/confirm-dialog';
import { Head, router } from '@inertiajs/react';
import {
    CalendarDays,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Circle,
    Filter,
    PaintBucket,
    Repeat,
    Plus,
    RefreshCw,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { FastTips } from '@/components/fast-tips';
import { OperatorIcon } from '@/components/operator/icons';
import { useIsActiveTab, useTab } from '@/components/operator/tabs';
import {
    roleBackground,
    SegmentsEditor,
} from '@/components/planning/segments-editor';
import type {
    RoleOption,
    Segment,
} from '@/components/planning/segments-editor';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Popover,
    PopoverAnchor,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';
import { DateInput, TimeInput } from '@/components/fields/time-input';
import { intlLocale, t, tc } from '@/lib/i18n';

type Task = {
    id: number;
    /** Taak (functie Taken) in plaats van een melding */
    kind?: 'task';
    /** Taak: begindatum (deadline = einddatum) */
    start?: string | null;
    number: string;
    subject: string | null;
    line: number;
    deadline: string | null;
    completed: boolean;
    caller: string | null;
    organisation: string | null;
    group?: string | null;
};
type Counters = {
    overdue_old: Task[];
    overdue_recent: Task[];
    none: Task[];
    later: Task[];
};
type Appointment = {
    id: number;
    number: string;
    title: string;
    description: string | null;
    start: string;
    end: string;
    ticket: { id: number; number: string; subject?: string } | null;
    person?: { id: number; name: string } | null;
    place?: string | null;
};
type DayCell = {
    segments: Segment[];
    schedule_id: number | null;
    default: boolean;
    tasks: Task[];
};
type Operator = {
    id: number;
    name: string;
    is_admin: boolean;
    counters: Counters;
    days: Record<string, DayCell>;
    appointments: Appointment[];
};
type Group = {
    id: number;
    name: string;
    unassigned: { counters: Counters; tasks: Record<string, Task[]> };
    operators: Operator[];
};
type Schedule = {
    id: number;
    name: string;
    segments: Segment[];
    groups: number[] | null;
};
type Prefs = {
    days: number;
    from: string;
    to: string;
    show: { tasks: boolean; appointments: boolean; availability: boolean };
    collapsed: number[];
    dispatch: boolean;
    groups: number[];
};

type Props = {
    range: {
        start: string;
        end: string;
        days: number;
        week: number;
        today: string;
        dates: {
            date: string;
            weekend: boolean;
            /** Standaard servicewindows (Instellingen → Servicewindow-beheer) */
            windows: { name: string; from: string; to: string }[];
        }[];
    };
    prefs: Prefs;
    groups: Group[];
    allGroups: { id: number; name: string }[];
    dispatch: { filter: string; group: number | null; items: Task[] };
    roles: RoleOption[];
    schedules: Schedule[];
    can: {
        plan: boolean;
        roster: boolean;
        appointments: boolean;
        settings: boolean;
    };
};

/** Maandnaam (0 = januari) en dagnaam (0 = zondag) in de taal van de gebruiker */
const monthName = (m: number) =>
    new Intl.DateTimeFormat(intlLocale(), { month: 'long' }).format(
        new Date(2000, m, 1),
    );
const dayName = (day: number, weekday: 'short' | 'long' = 'short') =>
    new Intl.DateTimeFormat(intlLocale(), { weekday }).format(
        new Date(2000, 0, 2 + day),
    );
const HOURS = Array.from(
    { length: 25 },
    (_, h) => `${String(h).padStart(2, '0')}:00`,
).slice(0, 24);

const d = (iso: string) => new Date(`${iso}T00:00:00`);
const toMin = (t: string) => {
    const [h, m] = t.split(':').map(Number);
    return h * 60 + (m || 0);
};
const hhmm = (date: Date) =>
    `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
const isoDate = (date: Date) =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
const addDays = (iso: string, n: number) => {
    const x = d(iso);
    x.setDate(x.getDate() + n);
    return isoDate(x);
};

function rangeTitle(r: Props['range']) {
    const a = d(r.start);
    const b = d(r.dates[r.dates.length - 1].date);
    if (r.days === 1)
        return `${dayName(a.getDay(), 'long')} ${a.getDate()} ${monthName(a.getMonth())} ${a.getFullYear()}`;
    if (a.getMonth() === b.getMonth())
        return `${a.getDate()} - ${b.getDate()} ${monthName(a.getMonth())} ${a.getFullYear()}`;
    if (a.getFullYear() === b.getFullYear())
        return `${a.getDate()} ${monthName(a.getMonth())} - ${b.getDate()} ${monthName(b.getMonth())} ${a.getFullYear()}`;
    return `${a.getDate()} ${monthName(a.getMonth())} ${a.getFullYear()} - ${b.getDate()} ${monthName(b.getMonth())} ${b.getFullYear()}`;
}

const openUrl = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
const DRAG_TYPE = 'application/x-tf-ticket';
/** Sleepwaarde en sleutel: meldingen als id, taken als k+id (zodat ze niet botsen). */
const itemKey = (t: Task) => (t.kind === 'task' ? `k${t.id}` : String(t.id));
const itemUrl = (t: Task) =>
    t.kind === 'task' ? `/taken/${t.id}` : `/meldingen/${t.id}`;
const DRAG_APPOINTMENT = 'application/x-tf-appointment';

export default function Planbord({
    range,
    prefs,
    groups,
    allGroups,
    dispatch,
    roles,
    schedules,
    can,
}: Props) {
    useTab({ title: t('Planner'), icon: 'planning' });
    const active = useIsActiveTab();
    const boardRef = useRef<HTMLDivElement>(null);
    const [paint, setPaint] = useState<{
        mode: 'schedule' | 'clear' | 'default';
        id?: number;
        label: string;
    } | null>(null);
    const [painting, setPainting] = useState(false);
    // Nieuwe afspraak / bewerken: direct de afspraakkaart (tabblad), behandelaar en tijd vooraf ingevuld
    const openAppointment = (
        a: (Partial<Appointment> & { user_id?: number; date?: string }) | null,
    ) => {
        if (!a) return;
        if (a.id) return openUrl(`/afspraken/${a.id}`);
        const local = (iso?: string) => (iso ? iso.slice(0, 16) : '');
        const qs = new URLSearchParams();
        if (a.user_id) qs.set('user_id', String(a.user_id));
        if (a.start) qs.set('starts_at', local(a.start));
        if (a.end) qs.set('ends_at', local(a.end));
        if (a.ticket?.id) qs.set('ticket_id', String(a.ticket.id));
        openUrl(`/afspraken/nieuw?${qs.toString()}`);
    };
    const [dispatchOpen, setDispatchOpen] = useState(prefs.dispatch);
    const [patternFor, setPatternFor] = useState<number | null>(null);
    const [info, setInfo] = useState<{
        a: Appointment & { user_id: number; operator: string };
        rect: DOMRect;
    } | null>(null);
    useEffect(() => {
        const onOpen = (e: Event) =>
            setPatternFor((e as CustomEvent<number>).detail);
        window.addEventListener('tf:blokrooster', onOpen);
        return () => window.removeEventListener('tf:blokrooster', onOpen);
    }, []);
    const from = toMin(prefs.from);
    const to = Math.max(from + 60, toMin(prefs.to));

    const params = {
        datum: range.start,
        dagen: range.days,
        dispatch: dispatch.filter,
        dispatch_groep: dispatch.group ?? undefined,
    };
    const go = (patch: Record<string, unknown>) =>
        router.get(
            '/planbord',
            { ...params, ...patch },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    const savePrefs = (patch: Partial<Prefs>) =>
        router.patch('/planbord/voorkeuren', patch, {
            preserveState: true,
            preserveScroll: true,
        });
    const reload = () => router.reload({ only: ['groups', 'dispatch'] });

    // Elke minuut verversen zolang dit tabblad actief is (later live via websockets)
    useEffect(() => {
        if (!active) return;
        const t = setInterval(
            () => document.visibilityState === 'visible' && reload(),
            60000,
        );
        return () => clearInterval(t);
    }, [active]);

    // Verfkwast: Esc stopt, muis loslaten stopt slepen
    useEffect(() => {
        const up = () => setPainting(false);
        const key = (e: KeyboardEvent) => e.key === 'Escape' && setPaint(null);
        window.addEventListener('mouseup', up);
        window.addEventListener('keydown', key);
        return () => {
            window.removeEventListener('mouseup', up);
            window.removeEventListener('keydown', key);
        };
    }, []);

    const applyRoster = (
        cells: { user_id: number; date: string }[],
        body: Record<string, unknown>,
    ) =>
        router.post(
            '/planbord/rooster',
            { cells, ...body },
            { preserveState: true, preserveScroll: true, only: ['groups'] },
        );

    const paintCell = (user_id: number, date: string) => {
        if (!paint || !can.roster) return;
        applyRoster(
            [{ user_id, date }],
            paint.mode === 'schedule'
                ? { mode: 'schedule', day_schedule_id: paint.id }
                : { mode: paint.mode },
        );
    };

    const plan = (
        key: string,
        target: { user_id?: number | null; group_id?: number; date?: string },
    ) =>
        router.post(
            '/planbord/plannen',
            {
                ...(key.startsWith('k')
                    ? { task_id: Number(key.slice(1)) }
                    : { ticket_id: Number(key) }),
                ...target,
            },
            {
                preserveState: true,
                preserveScroll: true,
                only: ['groups', 'dispatch', 'flash', 'errors'],
            },
        );

    const moveAppointment = (
        id: number,
        target: { user_id: number; date: string; start?: string },
    ) =>
        router.post(`/planbord/afspraken/${id}/verplaatsen`, target, {
            preserveState: true,
            preserveScroll: true,
            only: ['groups'],
        });

    const dates = range.dates;
    const gridCols = `240px 96px repeat(${dates.length}, minmax(${range.days === 1 ? 600 : 110}px, 1fr)) 40px`;

    return (
        <>
            <Head title={t('Planner')} />
            {patternFor !== null && (
                <PatternDialog
                    userId={patternFor}
                    schedules={schedules}
                    roles={roles}
                    canWrite={can.roster}
                    onClose={() => setPatternFor(null)}
                />
            )}
            <FastTips scope={boardRef} />
            <div
                ref={boardRef}
                className="flex h-full min-h-0 flex-col px-6 pt-4 pb-3"
            >
                {/* Kop: navigatie */}
                <div className="mb-3 flex items-center gap-2">
                    <NavButton
                        title={t('Previous (Alt+←)')}
                        onClick={() =>
                            go({
                                datum: addDays(
                                    range.start,
                                    range.days === 1 ? -1 : -7,
                                ),
                            })
                        }
                    >
                        <ChevronLeft className="size-4" />
                    </NavButton>
                    <NavButton
                        title={t('Today')}
                        onClick={() => go({ datum: range.today })}
                    >
                        <Circle className="size-2 fill-current" />
                    </NavButton>
                    <NavButton
                        title={t('Next (Alt+→)')}
                        onClick={() =>
                            go({
                                datum: addDays(
                                    range.start,
                                    range.days === 1 ? 1 : 7,
                                ),
                            })
                        }
                    >
                        <ChevronRight className="size-4" />
                    </NavButton>
                    <h1 className="ml-2 text-2xl font-bold">
                        {rangeTitle(range)}
                    </h1>
                    <span className="ml-3 text-2xl text-gray-600 dark:text-slate-400">
                        {t('Week :number', { number: range.week })}
                    </span>
                    <label
                        className="relative ml-2 inline-flex size-8 cursor-pointer items-center justify-center rounded-md text-primary hover:bg-gray-100 dark:hover:bg-slate-800"
                        title={t('Choose date')}
                    >
                        <CalendarDays className="size-5" />
                        <input
                            type="date"
                            className="absolute inset-0 cursor-pointer opacity-0"
                            value={range.start}
                            onChange={(e) =>
                                e.target.value && go({ datum: e.target.value })
                            }
                        />
                    </label>
                    <button
                        type="button"
                        onClick={reload}
                        className="ml-auto inline-flex h-8 items-center gap-1.5 rounded-md border border-gray-300 bg-white px-2.5 text-[13px] hover:bg-gray-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800"
                        title={t('Refresh')}
                    >
                        <RefreshCw className="size-4" />
                    </button>
                </div>

                <div className="flex min-h-0 flex-1 gap-3">
                    {/* Dispatch-panel */}
                    {dispatchOpen ? (
                        <DispatchPanel
                            dispatch={dispatch}
                            allGroups={allGroups}
                            onFilter={(patch) => go(patch)}
                            onClose={() => {
                                setDispatchOpen(false);
                                savePrefs({ dispatch: false });
                            }}
                        />
                    ) : (
                        <button
                            type="button"
                            onClick={() => {
                                setDispatchOpen(true);
                                savePrefs({ dispatch: true });
                            }}
                            className="flex w-9 shrink-0 flex-col items-center gap-2 rounded-md border border-gray-300 bg-gray-50 pt-2 text-gray-500 hover:text-primary dark:border-slate-700 dark:bg-slate-900"
                            title={t('Open dispatch panel')}
                        >
                            <ChevronsRight className="size-4" />
                            <span className="text-[12px] font-semibold">
                                {dispatch.items.length}
                            </span>
                        </button>
                    )}

                    {/* Planbord */}
                    <div className="flex min-w-0 flex-1 flex-col overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                        <Toolbar
                            prefs={prefs}
                            days={range.days}
                            schedules={schedules}
                            roles={roles}
                            paint={paint}
                            canRoster={can.roster}
                            onPaint={setPaint}
                            onDays={(n) => {
                                savePrefs({ days: n });
                                go({ dagen: n });
                            }}
                            onPrefs={savePrefs}
                        />

                        <div
                            className={cn(
                                'min-h-0 flex-1 overflow-auto select-none',
                                paint && 'cursor-cell',
                            )}
                        >
                            <div
                                className="grid min-w-fit"
                                style={{ gridTemplateColumns: gridCols }}
                            >
                                {/* Kolomkoppen */}
                                <div className="sticky top-0 left-0 z-30 flex items-center gap-2 border-r border-b border-gray-300 bg-white px-3 py-2 dark:border-slate-700 dark:bg-slate-900">
                                    <span className="font-bold">
                                        {t('Operator groups')}
                                    </span>
                                    <GroupFilter
                                        allGroups={allGroups}
                                        selected={prefs.groups}
                                        onChange={(ids) =>
                                            savePrefs({ groups: ids })
                                        }
                                    />
                                </div>
                                <div className="sticky top-0 z-20 border-r border-b border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900" />
                                {range.days === 1 ? (
                                    <HourHeader from={from} to={to} />
                                ) : (
                                    dates.map((x) => {
                                        const dt = d(x.date);
                                        const today = x.date === range.today;
                                        return (
                                            <button
                                                key={x.date}
                                                type="button"
                                                onClick={() =>
                                                    go({
                                                        datum: x.date,
                                                        dagen: 1,
                                                    })
                                                }
                                                className={cn(
                                                    'sticky top-0 z-20 border-r border-b border-gray-300 py-2 text-center text-[14px] font-semibold dark:border-slate-700',
                                                    today
                                                        ? 'bg-primary text-white'
                                                        : 'bg-white hover:bg-gray-50 dark:bg-slate-900 dark:hover:bg-slate-800',
                                                    x.weekend &&
                                                        !today &&
                                                        'text-gray-400',
                                                )}
                                                title={t('Day view')}
                                            >
                                                {dayName(dt.getDay())}{' '}
                                                {dt.getDate()}
                                            </button>
                                        );
                                    })
                                )}
                                <div className="sticky top-0 z-20 border-b border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900" />

                                {groups.length === 0 && (
                                    <div className="col-span-full px-4 py-10 text-center text-gray-500">
                                        {t(
                                            'No operator groups on the planner. Tick the "Visible on planner" task for an operator group.',
                                        )}
                                    </div>
                                )}

                                {groups.map((g) => {
                                    const collapsed = prefs.collapsed.includes(
                                        g.id,
                                    );
                                    return (
                                        <GroupRows
                                            key={g.id}
                                            group={g}
                                            collapsed={collapsed}
                                            onToggle={() =>
                                                savePrefs({
                                                    collapsed: collapsed
                                                        ? prefs.collapsed.filter(
                                                              (x) => x !== g.id,
                                                          )
                                                        : [
                                                              ...prefs.collapsed,
                                                              g.id,
                                                          ],
                                                })
                                            }
                                            dates={dates}
                                            today={range.today}
                                            from={from}
                                            to={to}
                                            prefs={prefs}
                                            roles={roles}
                                            schedules={schedules}
                                            can={can}
                                            paint={paint}
                                            painting={painting}
                                            setPainting={setPainting}
                                            paintCell={paintCell}
                                            applyRoster={applyRoster}
                                            plan={plan}
                                            moveAppointment={moveAppointment}
                                            onAppointment={openAppointment}
                                            onAppointmentInfo={(a, rect) =>
                                                setInfo({ a, rect })
                                            }
                                            dayView={range.days === 1}
                                        />
                                    );
                                })}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {info && (
                <AppointmentInfo
                    a={info.a}
                    rect={info.rect}
                    canEdit={can.appointments}
                    onClose={() => setInfo(null)}
                    onEdit={() => {
                        openAppointment(info.a);
                        setInfo(null);
                    }}
                />
            )}
        </>
    );
}

function NavButton({
    children,
    title,
    onClick,
}: {
    children: React.ReactNode;
    title: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            title={title}
            onClick={onClick}
            className="flex size-8 items-center justify-center rounded-full border border-gray-400 text-gray-700 hover:bg-gray-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
        >
            {children}
        </button>
    );
}

function HourHeader({ from, to }: { from: number; to: number }) {
    const hours = HOURS.filter((h) => toMin(h) >= from && toMin(h) < to);
    return (
        <div className="sticky top-0 z-20 border-r border-b border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <div className="relative h-full min-h-10">
                {hours.map((h) => (
                    <span
                        key={h}
                        className="absolute top-1 -translate-x-1/2 text-[11px] text-gray-500"
                        style={{
                            left: `${((toMin(h) - from) / (to - from)) * 100}%`,
                        }}
                    >
                        {h}
                    </span>
                ))}
                {hours.map((h) => (
                    <span
                        key={`t${h}`}
                        className="absolute bottom-0 h-2 border-l border-gray-300"
                        style={{
                            left: `${((toMin(h) - from) / (to - from)) * 100}%`,
                        }}
                    />
                ))}
            </div>
        </div>
    );
}

/* ------------------------------------------------------------------ Werkbalk */

function Toolbar({
    prefs,
    days,
    schedules,
    roles,
    paint,
    canRoster,
    onPaint,
    onDays,
    onPrefs,
}: {
    prefs: Prefs;
    days: number;
    schedules: Schedule[];
    roles: RoleOption[];
    paint: { mode: string; id?: number; label: string } | null;
    canRoster: boolean;
    onPaint: (
        p: {
            mode: 'schedule' | 'clear' | 'default';
            id?: number;
            label: string;
        } | null,
    ) => void;
    onDays: (n: number) => void;
    onPrefs: (p: Partial<Prefs>) => void;
}) {
    const [time, setTime] = useState({ from: prefs.from, to: prefs.to });
    // Na "Openingstijden" komen de tijden van de server
    useEffect(
        () => setTime({ from: prefs.from, to: prefs.to }),
        [prefs.from, prefs.to],
    );
    // Tijden als 08:30 (servicewindow) ook kiesbaar naast de hele uren
    const withValue = (list: string[], v: string) =>
        v && !list.includes(v) ? [...list, v].sort() : list;
    const [timeOpen, setTimeOpen] = useState(false);
    const paintSchedule = schedules.find((s) => s.id === paint?.id);
    const paintRole = roles.find(
        (r) => r.value === paintSchedule?.segments[0]?.role_id,
    );

    return (
        <div className="flex flex-wrap items-center justify-end gap-3 border-b border-gray-300 px-3 py-2 text-[13px] dark:border-slate-700">
            {paint && (
                <span className="mr-auto inline-flex items-center gap-2 rounded-md bg-brand-soft px-2.5 py-1 text-[12px]">
                    <PaintBucket className="size-3.5" />{' '}
                    {(() => {
                        const [before, after] = t(
                            'Click or drag across days to apply :schedule',
                        ).split(':schedule');
                        return (
                            <>
                                {before}
                                <b>{paint.label}</b>
                                {after}
                            </>
                        );
                    })()}
                    <button
                        type="button"
                        className="text-gray-500 hover:text-gray-900"
                        onClick={() => onPaint(null)}
                        title={t('Stop (Esc)')}
                    >
                        <X className="size-3.5" />
                    </button>
                </span>
            )}

            {canRoster && (
                <Popover>
                    <PopoverTrigger asChild>
                        <button
                            type="button"
                            className={cn(
                                'inline-flex h-8 items-center gap-1.5 rounded-md border px-2',
                                paint
                                    ? 'border-primary bg-primary text-white'
                                    : 'border-gray-300 hover:bg-gray-50 dark:border-slate-700 dark:hover:bg-slate-800',
                            )}
                            title={t('Paintbrush: apply day schedule')}
                        >
                            <PaintBucket className="size-4" />
                            <span
                                className="h-4 w-7 rounded-sm border border-white/60"
                                style={
                                    paint?.mode === 'schedule'
                                        ? roleBackground(paintRole)
                                        : { background: '#fff' }
                                }
                            />
                            <ChevronDown className="size-3.5" />
                        </button>
                    </PopoverTrigger>
                    <PopoverContent align="end" className="w-72 p-0">
                        <div className="border-b border-gray-200 px-3 py-2 font-bold dark:border-slate-700">
                            {t('Day schedule')}
                        </div>
                        <ul className="max-h-80 overflow-auto py-1">
                            {paint && (
                                <li>
                                    <button
                                        type="button"
                                        onClick={() => onPaint(null)}
                                        className="flex w-full items-center gap-2 border-b border-gray-200 px-3 py-1.5 text-left font-medium hover:bg-gray-100 dark:border-slate-700 dark:hover:bg-slate-800"
                                    >
                                        <X className="size-4" /> {t('Stop painting')}
                                    </button>
                                </li>
                            )}
                            {schedules.map((s) => (
                                <li key={s.id}>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            // Nogmaals op de gekozen dagindeling = uitzetten
                                            onPaint(
                                                paint?.mode === 'schedule' &&
                                                    paint.id === s.id
                                                    ? null
                                                    : {
                                                          mode: 'schedule',
                                                          id: s.id,
                                                          label: s.name,
                                                      },
                                            )
                                        }
                                        className={cn(
                                            'flex w-full items-center gap-2 px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-slate-800',
                                            paint?.mode === 'schedule' &&
                                                paint.id === s.id &&
                                                'bg-brand-soft font-semibold',
                                        )}
                                    >
                                        <ScheduleSwatch
                                            schedule={s}
                                            roles={roles}
                                        />
                                        <span className="flex-1">{s.name}</span>
                                        <span className="text-[11px] text-gray-500">
                                            {s.segments[0]?.start}–
                                            {
                                                s.segments[
                                                    s.segments.length - 1
                                                ]?.end
                                            }
                                        </span>
                                    </button>
                                </li>
                            ))}
                            <li className="mt-1 border-t border-gray-200 pt-1 dark:border-slate-700">
                                <button
                                    type="button"
                                    onClick={() =>
                                        onPaint({
                                            mode: 'default',
                                            label: t('Default (block roster)'),
                                        })
                                    }
                                    className="w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-slate-800"
                                >
                                    {t('Back to block roster / default')}
                                </button>
                            </li>
                            <li>
                                <button
                                    type="button"
                                    onClick={() =>
                                        onPaint({
                                            mode: 'clear',
                                            label: t('Not rostered'),
                                        })
                                    }
                                    className="w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-slate-800"
                                >
                                    {t('Not rostered (clear)')}
                                </button>
                            </li>
                        </ul>
                    </PopoverContent>
                </Popover>
            )}

            <div
                className="flex items-center gap-0.5"
                role="group"
                aria-label={t('View (list)')}
            >
                {[1, 5, 7].map((n) => (
                    <button
                        key={n}
                        type="button"
                        onClick={() => onDays(n)}
                        title={
                            n === 1
                                ? t('Day view')
                                : n === 5
                                  ? t('Work week')
                                  : t('Week')
                        }
                        className={cn(
                            'flex size-7 items-center justify-center rounded text-[12px] font-bold',
                            days === n
                                ? 'bg-primary text-white'
                                : 'bg-gray-200 text-gray-600 hover:bg-gray-300 dark:bg-slate-700 dark:text-slate-300',
                        )}
                    >
                        {n}
                    </button>
                ))}
            </div>

            <Popover open={timeOpen} onOpenChange={setTimeOpen}>
                <PopoverTrigger asChild>
                    <button
                        type="button"
                        className="inline-flex items-center gap-1 font-semibold text-primary hover:underline"
                    >
                        {t('Visible time')} <ChevronDown className="size-3.5" />
                    </button>
                </PopoverTrigger>
                <PopoverContent align="end" className="w-64">
                    <div className="flex items-center gap-2">
                        <select
                            value={time.from}
                            onChange={(e) =>
                                setTime({ ...time, from: e.target.value })
                            }
                            className="h-8 flex-1 rounded-md border border-gray-300 px-2 dark:border-slate-700 dark:bg-slate-900"
                        >
                            {withValue(HOURS, time.from).map((h) => (
                                <option key={h}>{h}</option>
                            ))}
                        </select>
                        <span>–</span>
                        <select
                            value={time.to}
                            onChange={(e) =>
                                setTime({ ...time, to: e.target.value })
                            }
                            className="h-8 flex-1 rounded-md border border-gray-300 px-2 dark:border-slate-700 dark:bg-slate-900"
                        >
                            {withValue(
                                [...HOURS.slice(1), '23:59'],
                                time.to,
                            ).map((h) => (
                                <option key={h}>{h}</option>
                            ))}
                        </select>
                    </div>
                    <div className="mt-3 flex items-center justify-between">
                        <button
                            type="button"
                            className="text-[12px] text-primary hover:underline"
                            title={t(
                                'Back to the default: the opening hours (service window)',
                            )}
                            onClick={() => {
                                onPrefs({
                                    from: null,
                                    to: null,
                                } as unknown as Partial<Prefs>);
                                setTimeOpen(false);
                            }}
                        >
                            {t('Opening hours')}
                        </button>
                        <Button
                            size="sm"
                            disabled={toMin(time.to) <= toMin(time.from)}
                            onClick={() => {
                                onPrefs(time);
                                setTimeOpen(false);
                            }}
                        >
                            {t('OK')}
                        </Button>
                    </div>
                </PopoverContent>
            </Popover>
            <span className="text-gray-600 dark:text-slate-400">
                {prefs.from} - {prefs.to}
            </span>

            <Popover>
                <PopoverTrigger asChild>
                    <button
                        type="button"
                        className="inline-flex items-center gap-1 font-semibold text-primary hover:underline"
                    >
                        {t('Show')} <ChevronDown className="size-3.5" />
                    </button>
                </PopoverTrigger>
                <PopoverContent align="end" className="w-64 space-y-2">
                    {(
                        [
                            ['tasks', t('Tasks (tickets by target date)')],
                            ['appointments', t('Appointments')],
                            [
                                'availability',
                                t('Availability (day schedule)'),
                            ],
                        ] as const
                    ).map(([k, l]) => (
                        <label
                            key={k}
                            className="flex items-center gap-2 text-[13px]"
                        >
                            <Checkbox
                                checked={prefs.show[k]}
                                onCheckedChange={(v) =>
                                    onPrefs({
                                        show: {
                                            ...prefs.show,
                                            [k]: v === true,
                                        },
                                    })
                                }
                            />{' '}
                            {l}
                        </label>
                    ))}
                </PopoverContent>
            </Popover>
        </div>
    );
}

function ScheduleSwatch({
    schedule,
    roles,
}: {
    schedule: Schedule;
    roles: RoleOption[];
}) {
    return (
        <span className="flex h-4 w-7 shrink-0 overflow-hidden rounded-sm border border-gray-300 dark:border-slate-600">
            {schedule.segments.map((s, i) => (
                <span
                    key={i}
                    className="h-full flex-1"
                    style={roleBackground(
                        roles.find((r) => r.value === s.role_id),
                    )}
                />
            ))}
        </span>
    );
}

function GroupFilter({
    allGroups,
    selected,
    onChange,
}: {
    allGroups: { id: number; name: string }[];
    selected: number[];
    onChange: (ids: number[]) => void;
}) {
    const [value, setValue] = useState(selected);
    useEffect(() => setValue(selected), [selected]);
    return (
        <Popover
            onOpenChange={(open) =>
                !open &&
                JSON.stringify(value) !== JSON.stringify(selected) &&
                onChange(value)
            }
        >
            <PopoverTrigger asChild>
                <button
                    type="button"
                    className={cn(
                        'ml-auto rounded p-1 hover:bg-gray-100 dark:hover:bg-slate-800',
                        selected.length ? 'text-primary' : 'text-gray-500',
                    )}
                    title={t('Choose groups')}
                >
                    <Filter
                        className={cn(
                            'size-4',
                            selected.length && 'fill-current',
                        )}
                    />
                </button>
            </PopoverTrigger>
            <PopoverContent align="start" className="w-64 space-y-1.5">
                <p className="mb-1 text-[12px] font-semibold text-gray-500">
                    {t('Show operator groups')}
                </p>
                {allGroups.map((g) => (
                    <label
                        key={g.id}
                        className="flex items-center gap-2 text-[13px]"
                    >
                        <Checkbox
                            checked={value.length === 0 || value.includes(g.id)}
                            onCheckedChange={(v) =>
                                setValue(
                                    v === true
                                        ? value.length === 0
                                            ? []
                                            : [...value, g.id]
                                        : (value.length === 0
                                              ? allGroups.map((x) => x.id)
                                              : value
                                          ).filter((x) => x !== g.id),
                                )
                            }
                        />
                        {g.name}
                    </label>
                ))}
                {value.length > 0 && (
                    <button
                        type="button"
                        className="pt-1 text-[12px] text-primary hover:underline"
                        onClick={() => setValue([])}
                    >
                        {t('Show all groups')}
                    </button>
                )}
            </PopoverContent>
        </Popover>
    );
}

/* ------------------------------------------------------------------ Rijen */

type RowCtx = {
    dates: Props['range']['dates'];
    today: string;
    from: number;
    to: number;
    prefs: Prefs;
    roles: RoleOption[];
    schedules: Schedule[];
    can: Props['can'];
    paint: { mode: string; id?: number; label: string } | null;
    painting: boolean;
    setPainting: (v: boolean) => void;
    paintCell: (userId: number, date: string) => void;
    applyRoster: (
        cells: { user_id: number; date: string }[],
        body: Record<string, unknown>,
    ) => void;
    plan: (
        key: string,
        target: { user_id?: number | null; group_id?: number; date?: string },
    ) => void;
    moveAppointment: (
        id: number,
        target: { user_id: number; date: string; start?: string },
    ) => void;
    onAppointment: (
        a: (Partial<Appointment> & { user_id?: number; date?: string }) | null,
    ) => void;
    onAppointmentInfo: (
        a: Appointment & { user_id: number; operator: string },
        rect: DOMRect,
    ) => void;
    dayView: boolean;
};

function GroupRows({
    group: g,
    collapsed,
    onToggle,
    ...ctx
}: { group: Group; collapsed: boolean; onToggle: () => void } & RowCtx) {
    return (
        <>
            {/* Groepsrij: meldingen in de bak zonder behandelaar */}
            <div className="sticky left-0 z-10 flex items-center gap-2 border-r border-b border-gray-300 bg-gray-100 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                <button
                    type="button"
                    onClick={onToggle}
                    className="flex size-5 items-center justify-center rounded-full border border-gray-400 text-gray-600"
                    title={collapsed ? t('Expand') : t('Collapse')}
                >
                    <ChevronDown
                        className={cn(
                            'size-3 transition-transform',
                            collapsed && '-rotate-90',
                        )}
                    />
                </button>
                <span className="truncate font-bold">{g.name}</span>
                <span className="text-gray-500">({g.operators.length})</span>
            </div>
            <CounterCell
                counters={g.unassigned.counters}
                kind="left"
                bg="bg-gray-100 dark:bg-slate-800"
            />
            {ctx.dates.map((x) => (
                <DropCell
                    key={x.date}
                    className="bg-gray-100 dark:bg-slate-800"
                    canDrop={ctx.can.plan}
                    onDropTicket={(id) =>
                        ctx.plan(id, {
                            group_id: g.id,
                            user_id: null,
                            date: x.date,
                        })
                    }
                >
                    {ctx.prefs.show.tasks && (
                        <DayCounter tasks={g.unassigned.tasks[x.date] ?? []} />
                    )}
                </DropCell>
            ))}
            <CounterCell
                counters={g.unassigned.counters}
                kind="right"
                bg="bg-gray-100 dark:bg-slate-800"
            />

            {!collapsed &&
                g.operators.map((op) => (
                    <OperatorRow key={op.id} op={op} groupId={g.id} {...ctx} />
                ))}
        </>
    );
}

function OperatorRow({
    op,
    groupId,
    ...ctx
}: { op: Operator; groupId: number } & RowCtx) {
    return (
        <>
            <div className="group sticky left-0 z-10 flex min-h-12 flex-col justify-center border-r border-b border-gray-200 bg-white px-3 py-1 pr-6 dark:border-slate-700 dark:bg-slate-900">
                <button
                    type="button"
                    className="truncate text-left font-semibold hover:text-primary"
                    onClick={() => openUrl(`/behandelaars/${op.id}`)}
                >
                    {op.name}
                </button>
                {ctx.can.roster && (
                    <button
                        type="button"
                        title={t('Block roster (repeating weekly pattern)')}
                        onClick={() =>
                            window.dispatchEvent(
                                new CustomEvent('tf:blokrooster', {
                                    detail: op.id,
                                }),
                            )
                        }
                        className="absolute top-1 right-1 hidden rounded p-0.5 text-gray-500 group-hover:block hover:bg-gray-100 hover:text-primary dark:hover:bg-slate-800"
                    >
                        <Repeat className="size-3.5" />
                    </button>
                )}
                {op.is_admin && (
                    <span className="text-[11px] text-gray-500">
                        SaaS Admin
                    </span>
                )}
            </div>
            <CounterCell counters={op.counters} kind="left" />
            {ctx.dates.map((x) => (
                <OperatorDayCell
                    key={x.date}
                    op={op}
                    groupId={groupId}
                    date={x.date}
                    weekend={x.weekend}
                    cell={op.days[x.date]}
                    {...ctx}
                />
            ))}
            <CounterCell counters={op.counters} kind="right" />
        </>
    );
}

function OperatorDayCell({
    op,
    groupId,
    date,
    weekend,
    cell,
    ...ctx
}: {
    op: Operator;
    groupId: number;
    date: string;
    weekend: boolean;
    cell: DayCell;
} & RowCtx) {
    const [open, setOpen] = useState(false);
    const { from, to } = ctx;
    const pos = (startMin: number, endMin: number) => {
        // Over de volle breedte: een dienst gelijk aan het tijdvenster (openingstijden) vult de hele cel;
        // de teller "taken deze dag" heeft een eigen achtergrond en ligt erbovenop
        const l = Math.max(0, ((startMin - from) / (to - from)) * 100);
        const r = Math.min(100, ((endMin - from) / (to - from)) * 100);
        return r > l ? { left: `${l}%`, width: `${r - l}%` } : null;
    };
    const dayStart = d(date).getTime();
    const appts = ctx.prefs.show.appointments
        ? op.appointments
              .map((a) => {
                  const s = new Date(a.start);
                  const e = new Date(a.end);
                  const sMin = Math.max(0, (s.getTime() - dayStart) / 60000);
                  const eMin = Math.min(1440, (e.getTime() - dayStart) / 60000);
                  return eMin > 0 && sMin < 1440
                      ? { a, style: pos(sMin, eMin) }
                      : null;
              })
              .filter(
                  (
                      x,
                  ): x is {
                      a: Appointment;
                      style: { left: string; width: string };
                  } => !!x && !!x.style,
              )
        : [];

    const onMouseDown = (e: React.MouseEvent) => {
        if (!ctx.paint || e.button !== 0) return;
        e.preventDefault();
        ctx.setPainting(true);
        ctx.paintCell(op.id, date);
    };

    return (
        <Popover open={open} onOpenChange={(v) => !ctx.paint && setOpen(v)}>
            <PopoverAnchor asChild>
                <DropCell
                    className={cn(
                        'min-h-12',
                        weekend && 'bg-gray-50 dark:bg-slate-900/60',
                        date === ctx.today && 'bg-brand-soft/40',
                    )}
                    canDrop={ctx.can.plan}
                    onDropTicket={(id) =>
                        ctx.plan(id, {
                            user_id: op.id,
                            group_id: groupId,
                            date,
                        })
                    }
                    onDropAppointment={
                        ctx.can.appointments
                            ? (id, fraction) => {
                                  // Dagweergave: begintijd volgt de plek waar je loslaat (per kwartier)
                                  const minutes =
                                      Math.round(
                                          (from + fraction * (to - from)) / 15,
                                      ) * 15;
                                  const start = ctx.dayView
                                      ? `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`
                                      : undefined;
                                  ctx.moveAppointment(id, {
                                      user_id: op.id,
                                      date,
                                      start,
                                  });
                              }
                            : undefined
                    }
                    onMouseDown={onMouseDown}
                    onMouseEnter={() =>
                        ctx.painting && ctx.paintCell(op.id, date)
                    }
                    onClick={(e) => {
                        if (
                            ctx.paint ||
                            (e.target as HTMLElement).closest('[data-item]')
                        )
                            return;
                        if (ctx.can.roster || ctx.can.appointments)
                            setOpen(true);
                    }}
                >
                    {/* Servicewindows: gearceerde strook bovenin over de duur van het venster */}
                    {(
                        ctx.dates.find((x) => x.date === date)?.windows ?? []
                    ).map((w, i) => {
                        const style = pos(
                            toMin(w.from),
                            w.to <= w.from ? 1440 : toMin(w.to),
                        );
                        return style ? (
                            <div
                                key={`sw${i}`}
                                className="absolute top-0 h-1 bg-[repeating-linear-gradient(135deg,#64748b_0_3px,transparent_3px_6px)] opacity-70"
                                style={style}
                                data-tip={t('Service window :name (:from - :to)', {
                                    name: w.name,
                                    from: w.from,
                                    to: w.to,
                                })}
                            />
                        ) : null;
                    })}
                    {/* Dagindeling (rooster) */}
                    {ctx.prefs.show.availability &&
                        cell.segments.map((s, i) => {
                            const style = pos(toMin(s.start), toMin(s.end));
                            const role = ctx.roles.find(
                                (r) => r.value === s.role_id,
                            );
                            return style ? (
                                <div
                                    key={i}
                                    className={cn(
                                        'absolute inset-y-1',
                                        cell.default && 'opacity-60',
                                    )}
                                    style={{
                                        ...style,
                                        ...roleBackground(role),
                                    }}
                                    data-tip={t(
                                        cell.default
                                            ? ':role (:start - :end) – default day schedule'
                                            : ':role (:start - :end)',
                                        {
                                            role: role?.label ?? '',
                                            start: s.start,
                                            end: s.end,
                                        },
                                    )}
                                />
                            ) : null;
                        })}
                    {/* Afspraken: rustig blok over de duur van de afspraak, volle rijhoogte */}
                    {appts.map(({ a, style }) => (
                        <button
                            key={a.id}
                            type="button"
                            data-item
                            draggable={ctx.can.appointments}
                            onDragStart={(e) => {
                                e.dataTransfer.setData(
                                    DRAG_APPOINTMENT,
                                    String(a.id),
                                );
                                e.dataTransfer.setData(
                                    'application/x-tf-grab',
                                    String(
                                        e.clientX -
                                            e.currentTarget.getBoundingClientRect()
                                                .left,
                                    ),
                                );
                                e.dataTransfer.effectAllowed = 'move';
                            }}
                            // Eerst een klein informatievenster, van daaruit openen/bewerken
                            onClick={(e) => {
                                e.stopPropagation();
                                ctx.onAppointmentInfo(
                                    { ...a, user_id: op.id, operator: op.name },
                                    e.currentTarget.getBoundingClientRect(),
                                );
                            }}
                            className="absolute top-1 bottom-1 z-[2] min-w-6 cursor-pointer overflow-hidden rounded-[2px] border border-slate-500 bg-white/95 px-1 py-0.5 text-left text-[11px] leading-tight text-gray-900 hover:border-slate-900 hover:bg-white active:cursor-grabbing dark:border-slate-400 dark:bg-slate-900/95 dark:text-slate-100"
                            style={style}
                            data-tip={`${a.title} (${a.number}) (${hhmm(new Date(a.start))} - ${hhmm(new Date(a.end))})${a.description ? `\n${a.description}` : ''}`}
                        >
                            <span className="block truncate">{a.title}</span>
                        </button>
                    ))}
                    {ctx.prefs.show.tasks && <DayCounter tasks={cell.tasks} />}
                </DropCell>
            </PopoverAnchor>
            <PopoverContent
                align="start"
                className="w-80 p-0"
                onOpenAutoFocus={(e) => e.preventDefault()}
            >
                <DayMenu
                    op={op}
                    date={date}
                    cell={cell}
                    roles={ctx.roles}
                    schedules={ctx.schedules.filter(
                        (s) => !s.groups || s.groups.includes(groupId),
                    )}
                    can={ctx.can}
                    onApply={(body) => {
                        ctx.applyRoster([{ user_id: op.id, date }], body);
                        setOpen(false);
                    }}
                    onAppointment={() => {
                        setOpen(false);
                        const start = cell.segments[0]?.start ?? '09:00';
                        ctx.onAppointment({
                            user_id: op.id,
                            date,
                            start: `${date}T${start}`,
                            end: `${date}T${String(Math.min(23, Number(start.slice(0, 2)) + 1)).padStart(2, '0')}${start.slice(2)}`,
                            title: '',
                        });
                    }}
                />
            </PopoverContent>
        </Popover>
    );
}

/** Menu bij klik op een dag: dagindeling kiezen/aanpassen, afspraak maken. */
function DayMenu({
    op,
    date,
    cell,
    roles,
    schedules,
    can,
    onApply,
    onAppointment,
}: {
    op: Operator;
    date: string;
    cell: DayCell;
    roles: RoleOption[];
    schedules: Schedule[];
    can: Props['can'];
    onApply: (body: Record<string, unknown>) => void;
    onAppointment: () => void;
}) {
    const [custom, setCustom] = useState<Segment[] | null>(null);
    const dt = d(date);
    return (
        <div className="text-[13px]">
            <div className="border-b border-gray-200 px-3 py-2 dark:border-slate-700">
                <div className="font-bold">{op.name}</div>
                <div className="text-gray-500">
                    {dayName(dt.getDay(), 'long')} {dt.getDate()}{' '}
                    {monthName(dt.getMonth())}
                    {cell.segments.length > 0 &&
                        ` · ${cell.segments[0].start} - ${cell.segments[cell.segments.length - 1].end}`}
                    {cell.default &&
                        cell.segments.length > 0 &&
                        ` ${t('(default)')}`}
                </div>
            </div>
            {can.roster && (
                <>
                    <div className="px-3 pt-2 pb-1 text-[11px] font-semibold tracking-wide text-gray-500 uppercase">
                        {t('Day schedule')}
                    </div>
                    {custom ? (
                        <div className="space-y-2 px-3 pb-3">
                            <SegmentsEditor
                                value={custom}
                                roles={roles}
                                onChange={setCustom}
                            />
                            <div className="flex justify-end gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setCustom(null)}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        onApply({
                                            mode: 'custom',
                                            segments: custom,
                                        })
                                    }
                                >
                                    {t('Apply')}
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <ul className="max-h-64 overflow-auto pb-1">
                            {schedules.map((s) => (
                                <li key={s.id}>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            onApply({
                                                mode: 'schedule',
                                                day_schedule_id: s.id,
                                            })
                                        }
                                        className={cn(
                                            'flex w-full items-center gap-2 px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-slate-800',
                                            cell.schedule_id === s.id &&
                                                'bg-brand-soft font-semibold',
                                        )}
                                    >
                                        <ScheduleSwatch
                                            schedule={s}
                                            roles={roles}
                                        />
                                        <span className="flex-1">{s.name}</span>
                                        <span className="text-[11px] text-gray-500">
                                            {s.segments[0]?.start}–
                                            {
                                                s.segments[
                                                    s.segments.length - 1
                                                ]?.end
                                            }
                                        </span>
                                    </button>
                                </li>
                            ))}
                            <li className="mt-1 flex flex-wrap gap-x-3 gap-y-1 border-t border-gray-200 px-3 pt-2 dark:border-slate-700">
                                <button
                                    type="button"
                                    className="text-primary hover:underline"
                                    onClick={() =>
                                        setCustom(
                                            cell.segments.length
                                                ? cell.segments
                                                : [
                                                      {
                                                          start: '09:00',
                                                          end: '17:00',
                                                          role_id:
                                                              roles[0]?.value ??
                                                              null,
                                                      },
                                                  ],
                                        )
                                    }
                                >
                                    {t('Custom times…')}
                                </button>
                                {!cell.default && (
                                    <button
                                        type="button"
                                        className="text-primary hover:underline"
                                        onClick={() =>
                                            onApply({ mode: 'default' })
                                        }
                                    >
                                        {t('Back to block roster')}
                                    </button>
                                )}
                                {cell.segments.length > 0 && (
                                    <button
                                        type="button"
                                        className="inline-flex items-center gap-1 text-gray-600 hover:text-red-600"
                                        onClick={() =>
                                            onApply({ mode: 'clear' })
                                        }
                                    >
                                        <Trash2 className="size-3.5" />{' '}
                                        {t('Clear')}
                                    </button>
                                )}
                            </li>
                        </ul>
                    )}
                </>
            )}
            {can.appointments && !custom && (
                <div className="border-t border-gray-200 p-3 dark:border-slate-700">
                    <Button
                        variant="outline"
                        size="sm"
                        className="w-full"
                        onClick={onAppointment}
                    >
                        <Plus /> {t('Appointment')}
                    </Button>
                </div>
            )}
        </div>
    );
}

/** Cel waarop je een melding kunt neerzetten (slepen vanuit dispatch-panel, tellers of een andere dag). */
function DropCell({
    children,
    className,
    canDrop,
    onDropTicket,
    onDropAppointment,
    ...rest
}: {
    children?: React.ReactNode;
    className?: string;
    canDrop: boolean;
    /** Melding (id) of taak (k+id) neergezet */
    onDropTicket: (key: string) => void;
    /** Afspraak neergezet; fraction = horizontale positie in de cel (0–1), voor de begintijd in dagweergave. */
    onDropAppointment?: (appointmentId: number, fraction: number) => void;
} & Omit<React.HTMLAttributes<HTMLDivElement>, 'onDrop'>) {
    const [over, setOver] = useState(false);
    const accepts = (types: readonly string[]) =>
        (canDrop && types.includes(DRAG_TYPE)) ||
        (!!onDropAppointment && types.includes(DRAG_APPOINTMENT));
    return (
        <div
            {...rest}
            onDragOver={(e) => {
                if (!accepts(e.dataTransfer.types)) return;
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                setOver(true);
            }}
            onDragLeave={() => setOver(false)}
            onDrop={(e) => {
                setOver(false);
                const appointment = Number(
                    e.dataTransfer.getData(DRAG_APPOINTMENT),
                );
                if (appointment && onDropAppointment) {
                    e.preventDefault();
                    const rect = e.currentTarget.getBoundingClientRect();
                    const grab = Number(
                        e.dataTransfer.getData('application/x-tf-grab') || 0,
                    );
                    onDropAppointment(
                        appointment,
                        Math.max(
                            0,
                            Math.min(
                                1,
                                (e.clientX - grab - rect.left) /
                                    Math.max(1, rect.width - 28),
                            ),
                        ),
                    );
                    return;
                }
                const key = e.dataTransfer.getData(DRAG_TYPE);
                if (key) {
                    e.preventDefault();
                    onDropTicket(key);
                }
            }}
            className={cn(
                'relative border-r border-b border-gray-200 dark:border-slate-700',
                over && 'outline-2 -outline-offset-2 outline-primary',
                className,
            )}
        >
            {children}
        </div>
    );
}

const fmtTip = (iso: string) =>
    new Date(iso).toLocaleString(intlLocale(), {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

function TaskChip({ t: task, compact }: { t: Task; compact?: boolean }) {
    return (
        <button
            type="button"
            data-item
            draggable
            onDragStart={(e) => {
                e.dataTransfer.setData(DRAG_TYPE, itemKey(task));
                e.dataTransfer.effectAllowed = 'move';
            }}
            onClick={() => openUrl(itemUrl(task))}
            data-tip={
                task.kind === 'task'
                    ? `${task.number} ${task.subject ?? ''}${task.caller ? `\n${task.caller}` : ''}${task.start ? `\n${t('Start: :date', { date: fmtTip(task.start) })}` : ''}${task.deadline ? `\n${t('End: :date', { date: fmtTip(task.deadline) })}` : ''}`
                    : `${task.number} ${task.subject ?? ''}\n${task.caller ?? ''}${task.organisation ? ` (${task.organisation})` : ''}${task.deadline ? `\n${t('Target date: :date', { date: fmtTip(task.deadline) })}` : ''}`
            }
            className={cn(
                'flex w-full min-w-0 items-center gap-1.5 rounded-sm border border-gray-300 bg-white/95 px-1.5 text-left text-[11px] shadow-sm hover:border-primary dark:border-slate-600 dark:bg-slate-900/95',
                compact ? 'py-0.5' : 'py-1',
                task.completed && 'opacity-60',
            )}
        >
            {task.kind === 'task' ? (
                <OperatorIcon
                    name={task.completed ? 'task_done' : 'task'}
                    className="size-4 shrink-0 text-primary"
                />
            ) : (
                <span
                    className={cn(
                        'flex h-4 w-3.5 shrink-0 items-center justify-center rounded-[2px] text-[9px] font-bold text-white',
                        task.line === 2 ? 'bg-slate-600' : 'bg-primary',
                    )}
                >
                    {task.line}
                </span>
            )}
            <span className="min-w-0 flex-1 truncate">
                <b>{task.subject || task.number}</b>
                {!compact && task.caller && (
                    <span className="block truncate text-gray-500">
                        {task.caller}
                    </span>
                )}
            </span>
        </button>
    );
}

/** Blauwe teller rechts in een dag: taken met streefdatum deze dag (klik = lijst, slepen = plannen). */
function DayCounter({ tasks }: { tasks: Task[] }) {
    if (!tasks.length) return null;
    return (
        <div
            data-item
            className="absolute top-1/2 right-1 z-[3] -translate-y-1/2"
        >
            <Counter
                tasks={tasks}
                tone="blue"
                title={t('Number of tasks with a deadline on this day')}
            />
        </div>
    );
}

/** Tellers: grijs = zonder streefdatum, rood = streefdatum vóór deze periode, blauw = na deze periode. */
function CounterCell({
    counters,
    kind,
    bg,
}: {
    counters: Counters;
    kind: 'left' | 'right';
    bg?: string;
}) {
    return (
        <div
            className={cn(
                'flex items-center justify-center gap-1 border-r border-b border-gray-200 px-1 py-1 dark:border-slate-700',
                bg ?? 'bg-white dark:bg-slate-900',
                kind === 'right' && 'border-r-0',
            )}
        >
            {kind === 'left' ? (
                <>
                    <Counter
                        tasks={counters.none}
                        tone="grey"
                        title={t('Number of tasks without a target date')}
                    />
                    <Counter
                        tasks={counters.overdue_old}
                        tone="red"
                        title={t(
                            'Number of tasks with a deadline more than a week ago',
                        )}
                    />
                    <Counter
                        tasks={counters.overdue_recent}
                        tone="red"
                        title={t('Number of tasks with a deadline a week ago')}
                    />
                </>
            ) : (
                <Counter
                    tasks={counters.later}
                    tone="blue"
                    title={t('Number of tasks with a deadline after this period')}
                />
            )}
        </div>
    );
}

function Counter({
    tasks,
    tone,
    title,
}: {
    tasks: Task[];
    tone: 'grey' | 'red' | 'blue';
    title: string;
}) {
    if (!tasks.length) return null;
    const cls = {
        grey: 'border-gray-400 text-gray-600',
        red: 'border-red-600 text-red-700',
        blue: 'border-primary text-primary',
    }[tone];
    return (
        <Popover>
            <PopoverTrigger asChild>
                <button
                    type="button"
                    data-tip={title}
                    className={cn(
                        'min-w-7 rounded-sm border-2 bg-white px-1 text-[11px] leading-4 font-bold dark:bg-slate-900',
                        cls,
                    )}
                >
                    {tasks.length}
                </button>
            </PopoverTrigger>
            <PopoverContent align="start" className="w-80 p-0">
                <div className="border-b border-gray-200 px-3 py-2 dark:border-slate-700">
                    <div className="font-bold">{t('Tasks')}</div>
                    <div className="text-[12px] text-gray-500">{title}</div>
                </div>
                <div className="max-h-80 space-y-1 overflow-auto p-2">
                    {tasks.map((t) => (
                        <TaskChip key={itemKey(t)} t={t} />
                    ))}
                </div>
                <p className="border-t border-gray-200 px-3 py-1.5 text-[11px] text-gray-500 dark:border-slate-700">
                    {t('Drag a task to a day to schedule it.')}
                </p>
            </PopoverContent>
        </Popover>
    );
}

/* ------------------------------------------------------------------ Dispatch-panel */

function DispatchPanel({
    dispatch,
    allGroups,
    onFilter,
    onClose,
}: {
    dispatch: Props['dispatch'];
    allGroups: { id: number; name: string }[];
    onFilter: (p: Record<string, unknown>) => void;
    onClose: () => void;
}) {
    const [q, setQ] = useState('');
    const items = useMemo(() => {
        const t = q.trim().toLowerCase();
        return t
            ? dispatch.items.filter((i) =>
                  `${i.number} ${i.subject} ${i.caller} ${i.organisation}`
                      .toLowerCase()
                      .includes(t),
              )
            : dispatch.items;
    }, [q, dispatch.items]);
    const sel =
        'h-7 w-full rounded-md border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-700 dark:bg-slate-900';

    return (
        <aside className="flex w-72 shrink-0 flex-col overflow-hidden rounded-md border border-gray-300 bg-gray-50 dark:border-slate-700 dark:bg-slate-900/60">
            <div className="flex items-center border-b border-gray-300 px-3 py-2 dark:border-slate-700">
                <h2 className="font-bold">{t('Dispatch panel')}</h2>
                <span className="ml-1.5 text-gray-500">
                    ({dispatch.items.length})
                </span>
                <button
                    type="button"
                    onClick={onClose}
                    className="ml-auto rounded p-1 text-gray-500 hover:bg-gray-200 dark:hover:bg-slate-800"
                    title={t('Collapse')}
                >
                    <ChevronsLeft className="size-4" />
                </button>
            </div>
            <div className="space-y-1.5 border-b border-gray-200 p-2 dark:border-slate-700">
                <select
                    value={dispatch.filter}
                    onChange={(e) => onFilter({ dispatch: e.target.value })}
                    className={sel}
                    aria-label={t('Which tickets')}
                >
                    <option value="unassigned">
                        {t('Not assigned to an operator')}
                    </option>
                    <option value="no_deadline">
                        {t('Without target date')}
                    </option>
                    <option value="all">{t('All open tickets')}</option>
                </select>
                <select
                    value={dispatch.group ?? ''}
                    onChange={(e) =>
                        onFilter({
                            dispatch_groep: e.target.value || undefined,
                        })
                    }
                    className={sel}
                    aria-label={t('Operator group')}
                >
                    <option value="">{t('All operator groups')}</option>
                    {allGroups.map((g) => (
                        <option key={g.id} value={g.id}>
                            {g.name}
                        </option>
                    ))}
                </select>
                <input
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder={t('Search…')}
                    className={sel}
                />
            </div>
            <div className="min-h-0 flex-1 space-y-1 overflow-auto p-2">
                {items.length === 0 && (
                    <p className="px-2 py-6 text-center text-[13px] text-gray-500">
                        {t('Nothing matches these criteria')}
                    </p>
                )}
                {items.map((t) => (
                    <div key={itemKey(t)}>
                        <TaskChip t={t} />
                        <div className="flex justify-between px-1 pt-0.5 text-[10px] text-gray-500">
                            <span>
                                {t.number}
                                {t.group ? ` · ${t.group}` : ''}
                            </span>
                            {t.deadline && (
                                <span
                                    className={cn(
                                        new Date(t.deadline) < new Date() &&
                                            'font-semibold text-red-600',
                                    )}
                                >
                                    {new Date(t.deadline).toLocaleDateString(
                                        intlLocale(),
                                        { day: 'numeric', month: 'short' },
                                    )}
                                </span>
                            )}
                        </div>
                    </div>
                ))}
            </div>
            <p className="border-t border-gray-200 px-3 py-1.5 text-[11px] text-gray-500 dark:border-slate-700">
                {t('Drag a ticket to an operator and day.')}
            </p>
        </aside>
    );
}

/* ------------------------------------------------------------------ Afspraak */

/** Maandag t/m zondag, kort */
const WEEKDAYS = () => [1, 2, 3, 4, 5, 6, 0].map((i) => dayName(i));

/**
 * Blokrooster van een behandelaar: een cyclus van N weken (standaard 4) die zich herhaalt.
 * Kies een dagindeling (of Niet ingeroosterd) en klik/sleep over de vakjes. Uitzonderingen zet je gewoon op het planbord;
 * "Standaard" op het planbord zet een dag terug naar het blokrooster.
 */
function PatternDialog({
    userId,
    schedules,
    roles,
    canWrite,
    onClose,
}: {
    userId: number;
    schedules: Schedule[];
    roles: RoleOption[];
    canWrite: boolean;
    onClose: () => void;
}) {
    const { ask, dialog } = useConfirm();
    const [data, setData] = useState<{
        user: { id: number; name: string };
        weeks: number;
        start_date: string;
        days: Record<string, number | null>;
        exists: boolean;
        current_week: number | null;
        exceptions: number;
    } | null>(null);
    const [brush, setBrush] = useState<number | null>(schedules[0]?.id ?? null);
    const [dragging, setDragging] = useState(false);
    const [clearExceptions, setClearExceptions] = useState(false);

    useEffect(() => {
        fetch(`/planbord/blokrooster/${userId}`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => r.json())
            .then(setData);
    }, [userId]);
    useEffect(() => {
        const up = () => setDragging(false);
        window.addEventListener('mouseup', up);
        return () => window.removeEventListener('mouseup', up);
    }, []);

    if (!data) return null;
    const set = (key: string) =>
        canWrite && setData({ ...data, days: { ...data.days, [key]: brush } });
    const byId = (id: number | null | undefined) =>
        schedules.find((x) => x.id === id);
    const save = () =>
        router.put(
            `/planbord/blokrooster/${userId}`,
            {
                weeks: data.weeks,
                start_date: data.start_date,
                days: data.days,
                clear_exceptions: clearExceptions,
            },
            { preserveScroll: true, onSuccess: onClose },
        );

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="gap-0 p-0 sm:max-w-3xl">
                {dialog}
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {t('Block roster – :name', { name: data.user.name })}
                    </DialogTitle>
                </DialogHeader>
                <div className="space-y-4 px-5 py-4 text-[13px] select-none">
                    <div className="flex flex-wrap items-center gap-4">
                        <label className="flex items-center gap-2">
                            {t('Cycle of')}
                            <select
                                disabled={!canWrite}
                                value={data.weeks}
                                onChange={(e) =>
                                    setData({
                                        ...data,
                                        weeks: Number(e.target.value),
                                    })
                                }
                                className="h-8 rounded border border-gray-300 bg-white px-1 dark:border-slate-600 dark:bg-slate-900"
                            >
                                {[1, 2, 3, 4, 5, 6, 7, 8].map((n) => (
                                    <option key={n} value={n}>
                                        {n}
                                    </option>
                                ))}
                            </select>
                            {tc('week|weeks', data.weeks)}
                        </label>
                        <label className="flex items-center gap-2">
                            {t('Week 1 starts on')}
                            <DateInput
                                value={data.start_date}
                                disabled={!canWrite}
                                onChange={(v) =>
                                    v && setData({ ...data, start_date: v })
                                }
                                className="w-40"
                            />
                        </label>
                        {data.current_week && (
                            <span className="text-gray-500">
                                {t('This week is week :week of the cycle.', {
                                    week: data.current_week,
                                })}
                            </span>
                        )}
                    </div>

                    {canWrite && (
                        <div className="flex flex-wrap items-center gap-1.5">
                            <span className="mr-1 text-gray-600">
                                {t('Choose and click/drag across the days:')}
                            </span>
                            {schedules.map((sc) => (
                                <button
                                    key={sc.id}
                                    type="button"
                                    onClick={() => setBrush(sc.id)}
                                    className={cn(
                                        'inline-flex items-center gap-1.5 rounded border px-2 py-1',
                                        brush === sc.id
                                            ? 'border-primary bg-brand-soft font-semibold'
                                            : 'border-gray-300 hover:bg-gray-50 dark:border-slate-600',
                                    )}
                                >
                                    <ScheduleSwatch
                                        schedule={sc}
                                        roles={roles}
                                    />{' '}
                                    {sc.name}
                                </button>
                            ))}
                            <button
                                type="button"
                                onClick={() => setBrush(null)}
                                className={cn(
                                    'inline-flex items-center gap-1.5 rounded border px-2 py-1',
                                    brush === null
                                        ? 'border-primary bg-brand-soft font-semibold'
                                        : 'border-gray-300 hover:bg-gray-50 dark:border-slate-600',
                                )}
                            >
                                <span className="h-4 w-7 rounded-sm border border-dashed border-gray-400" />{' '}
                                {t('Not rostered')}
                            </button>
                        </div>
                    )}

                    <table className="w-full border-collapse text-[12px]">
                        <thead>
                            <tr>
                                <th className="w-16" />
                                {WEEKDAYS().map((d) => (
                                    <th
                                        key={d}
                                        className="pb-1 font-semibold text-gray-600"
                                    >
                                        {d}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {Array.from(
                                { length: data.weeks },
                                (_, w) => w + 1,
                            ).map((w) => (
                                <tr
                                    key={w}
                                    className={cn(
                                        data.current_week === w &&
                                            'outline outline-1 outline-primary',
                                    )}
                                >
                                    <td className="pr-2 font-semibold whitespace-nowrap text-gray-600">
                                        {t('Week :number', { number: w })}
                                    </td>
                                    {WEEKDAYS().map((_, i) => {
                                        const key = `${w}-${i + 1}`;
                                        const sc = byId(data.days[key]);
                                        return (
                                            <td key={key} className="p-0.5">
                                                <button
                                                    type="button"
                                                    disabled={!canWrite}
                                                    onMouseDown={() => {
                                                        setDragging(true);
                                                        set(key);
                                                    }}
                                                    onMouseEnter={() =>
                                                        dragging && set(key)
                                                    }
                                                    title={
                                                        sc?.name ??
                                                        t('Not rostered')
                                                    }
                                                    className={cn(
                                                        'flex h-11 w-full flex-col items-center justify-center gap-0.5 rounded border',
                                                        sc
                                                            ? 'border-gray-300 bg-white dark:border-slate-600 dark:bg-slate-900'
                                                            : 'border-dashed border-gray-300 text-gray-400 dark:border-slate-600',
                                                    )}
                                                >
                                                    {sc ? (
                                                        <>
                                                            <ScheduleSwatch
                                                                schedule={sc}
                                                                roles={roles}
                                                            />
                                                            <span className="max-w-full truncate px-1 text-[11px]">
                                                                {sc.name}
                                                            </span>
                                                        </>
                                                    ) : (
                                                        '–'
                                                    )}
                                                </button>
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>

                    {canWrite && data.exceptions > 0 && (
                        <label className="flex items-center gap-2 text-gray-700 dark:text-slate-300">
                            <Checkbox
                                checked={clearExceptions}
                                onCheckedChange={(v) =>
                                    setClearExceptions(v === true)
                                }
                            />
                            {tc(
                                'Clear the :count exception from today onwards (otherwise it stays)|Clear the :count exceptions from today onwards (otherwise they stay)',
                                data.exceptions,
                            )}
                        </label>
                    )}
                    <p className="text-xs text-gray-500">
                        {t(
                            'You set exceptions and changes per day on the planner (bucket). "Default" resets a day to this block roster.',
                        )}
                    </p>
                </div>
                <DialogFooter className="items-center border-t border-gray-200 px-5 py-3 sm:justify-between dark:border-slate-700">
                    {canWrite && data.exists ? (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={async () =>
                                (await ask({
                                    title: t('Delete block roster?'),
                                    message:
                                        t('Days fall back to the default week.'),
                                    confirmLabel: t('Delete'),
                                    destructive: true,
                                })) &&
                                router.put(
                                    `/planbord/blokrooster/${userId}`,
                                    { remove: true },
                                    { onSuccess: onClose },
                                )
                            }
                        >
                            {t('Delete block roster')}
                        </Button>
                    ) : (
                        <span />
                    )}
                    <div className="flex gap-2">
                        <Button variant="outline" size="sm" onClick={onClose}>
                            {t('Cancel')}
                        </Button>
                        {canWrite && (
                            <Button size="sm" onClick={save}>
                                {t('Save')}
                            </Button>
                        )}
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Klein informatievenster bij een afspraak. */
function AppointmentInfo({
    a,
    rect,
    canEdit,
    onClose,
    onEdit,
}: {
    a: Appointment & { operator: string };
    rect: DOMRect;
    canEdit: boolean;
    onClose: () => void;
    onEdit: () => void;
}) {
    const ref = useRef<HTMLDivElement>(null);
    useEffect(() => {
        const down = (e: MouseEvent) =>
            !ref.current?.contains(e.target as Node) && onClose();
        const key = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
        const t = window.setTimeout(
            () => window.addEventListener('mousedown', down),
            0,
        );
        window.addEventListener('keydown', key);
        return () => {
            window.clearTimeout(t);
            window.removeEventListener('mousedown', down);
            window.removeEventListener('keydown', key);
        };
    }, [onClose]);
    const start = new Date(a.start);
    const end = new Date(a.end);
    const W = 320;
    const left = Math.min(window.innerWidth - W - 8, Math.max(8, rect.left));
    const below = rect.bottom + 230 < window.innerHeight;
    const row = (label: string, value: React.ReactNode) =>
        value ? (
            <div className="grid grid-cols-[90px_minmax(0,1fr)] gap-2">
                <span className="text-gray-500">{label}</span>
                <span className="min-w-0 truncate">{value}</span>
            </div>
        ) : null;
    return (
        <div
            ref={ref}
            style={{
                left,
                top: below ? rect.bottom + 4 : undefined,
                bottom: below ? undefined : window.innerHeight - rect.top + 4,
                width: W,
            }}
            className="fixed z-50 rounded-md border border-gray-300 bg-white text-[13px] shadow-xl dark:border-slate-600 dark:bg-slate-900"
        >
            <div className="border-b border-gray-200 px-3 py-2 dark:border-slate-700">
                <div className="text-xs text-gray-500 tabular-nums">
                    {a.number} · {t('Appointment')}
                </div>
                <div className="font-bold">{a.title}</div>
            </div>
            <div className="space-y-1 px-3 py-2">
                {row(
                    t('When'),
                    `${start.toLocaleDateString(intlLocale(), { weekday: 'short', day: 'numeric', month: 'short' })} ${hhmm(start)} – ${hhmm(end)}`,
                )}
                {row(t('Operator'), a.operator)}
                {row(t('Person'), a.person?.name)}
                {row(t('Place'), a.place)}
                {row(
                    t('Ticket'),
                    a.ticket && (
                        <button
                            type="button"
                            className="text-primary hover:underline"
                            onClick={() =>
                                openUrl(`/meldingen/${a.ticket!.id}`)
                            }
                        >
                            {a.ticket.number}
                            {a.ticket.subject ? ` ${a.ticket.subject}` : ''}
                        </button>
                    ),
                )}
                {a.description && (
                    <p className="line-clamp-3 pt-1 whitespace-pre-line text-gray-600 dark:text-slate-400">
                        {a.description}
                    </p>
                )}
            </div>
            <div className="flex justify-end gap-2 border-t border-gray-200 px-3 py-2 dark:border-slate-700">
                {canEdit && (
                    <Button size="sm" variant="outline" onClick={onEdit}>
                        {t('Edit')}
                    </Button>
                )}
                <Button
                    size="sm"
                    onClick={() => {
                        onClose();
                        openUrl(`/afspraken/${a.id}`);
                    }}
                >
                    {t('Open')}
                </Button>
            </div>
        </div>
    );
}
