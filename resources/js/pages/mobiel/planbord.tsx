import { Head, Link, router } from '@inertiajs/react';
import { CalendarClock, ChevronLeft, ChevronRight, Users } from 'lucide-react';
import { useState } from 'react';
import { MobileHeader, Sheet } from '@/components/mobile/ui';
import { roleBackground } from '@/components/planning/segments-editor';
import { GroupChecklist } from '@/pages/mobiel/werk';
import { cn } from '@/lib/utils';
import { intlLocale, t, tc } from '@/lib/i18n';

type Role = {
    value: number;
    label: string;
    color: string;
    striped: boolean;
    presence?: string;
};
type Segment = { start: string; end: string; role_id: number | null };
type Appointment = {
    id: number;
    title: string;
    start: string;
    end: string;
    ticket: { id: number; number: string } | null;
    place: string | null;
};
type Operator = {
    id: number;
    name: string;
    me: boolean;
    segments: Segment[];
    appointments: Appointment[];
};
type Props = {
    date: string;
    today: string;
    from: string;
    to: string;
    groups: { value: number; label: string; mine: boolean }[];
    chosen: number[];
    roles: Role[];
    operators: Operator[];
};

const min = (t: string) => {
    const [h, m] = t.slice(0, 5).split(':').map(Number);
    return h * 60 + (m || 0);
};
const iso = (d: Date) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const hhmm = (s: string) =>
    new Date(s).toLocaleTimeString(intlLocale(), {
        hour: '2-digit',
        minute: '2-digit',
    });

/**
 * Planbord op de telefoon: kies een dag in de weekstrook; per behandelaar de dienst als balk in de rolkleuren
 * (afwezig gestreept, zoals op de werkplek) en de afspraken. Tik op iemand voor de details.
 */
export default function Planbord({
    date,
    today,
    from,
    to,
    groups,
    chosen,
    roles,
    operators,
}: Props) {
    const [pickGroups, setPickGroups] = useState(false);
    const [open, setOpen] = useState<Operator | null>(null);
    const go = (patch: Record<string, string>) =>
        router.get(
            '/m/planbord',
            { datum: date, groepen: chosen.join(','), ...patch },
            { preserveState: true, replace: true },
        );

    const d = new Date(`${date}T00:00:00`);
    const monday = new Date(d);
    monday.setDate(d.getDate() - ((d.getDay() + 6) % 7));
    const week = Array.from({ length: 7 }, (_, i) => {
        const x = new Date(monday);
        x.setDate(monday.getDate() + i);
        return x;
    });
    const shift = (days: number) => {
        const x = new Date(d);
        x.setDate(d.getDate() + days);
        go({ datum: iso(x) });
    };
    const [f, last] = [min(from), min(to)];
    const pos = (a: number, b: number) => {
        const l = Math.max(0, ((a - f) / (last - f)) * 100);
        const r = Math.min(100, ((b - f) / (last - f)) * 100);
        return r > l ? { left: `${l}%`, width: `${r - l}%` } : null;
    };
    const role = (id: number | null) =>
        roles.find((r) => r.value === id) ?? null;
    const groupLabel =
        chosen.length === 1
            ? groups.find((g) => g.value === chosen[0])?.label
            : chosen.length
              ? tc(':count group|:count groups', chosen.length)
              : t('Choose a group');
    const hours = Array.from(
        { length: Math.floor((last - f) / 60) + 1 },
        (_, i) => Math.ceil(f / 60) + i,
    ).filter((h) => h * 60 <= last);

    return (
        <>
            <Head title={t('Planner')} />
            <MobileHeader
                title={t('Planner')}
                sub={d.toLocaleDateString(intlLocale(), {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                })}
                right={
                    <button
                        type="button"
                        onClick={() => setPickGroups(true)}
                        aria-label={t('Groups')}
                        className="flex h-10 items-center gap-1.5 rounded px-2 text-[13px] active:bg-navy-light"
                    >
                        <Users className="size-4.5" />
                        <span className="max-w-28 truncate">{groupLabel}</span>
                    </button>
                }
            >
                <div className="flex items-center px-1 pb-2">
                    <button
                        type="button"
                        aria-label={t('Previous week')}
                        onClick={() => shift(-7)}
                        className="flex size-9 items-center justify-center rounded active:bg-navy-light"
                    >
                        <ChevronLeft className="size-5" />
                    </button>
                    <div className="grid flex-1 grid-cols-7 gap-1">
                        {week.map((x) => {
                            const key = iso(x);
                            return (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => go({ datum: key })}
                                    className={cn(
                                        'flex flex-col items-center rounded py-1 text-[11px] leading-tight',
                                        key === date
                                            ? 'bg-primary font-bold text-white'
                                            : key === today
                                              ? 'bg-navy-light text-white'
                                              : 'text-white/80',
                                        (x.getDay() === 0 ||
                                            x.getDay() === 6) &&
                                            key !== date &&
                                            'text-white/50',
                                    )}
                                >
                                    <span>
                                        {x
                                            .toLocaleDateString(intlLocale(), {
                                                weekday: 'short',
                                            })
                                            .replace('.', '')}
                                    </span>
                                    <span className="text-[15px] font-semibold">
                                        {x.getDate()}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                    <button
                        type="button"
                        aria-label={t('Next week')}
                        onClick={() => shift(7)}
                        className="flex size-9 items-center justify-center rounded active:bg-navy-light"
                    >
                        <ChevronRight className="size-5" />
                    </button>
                </div>
            </MobileHeader>

            {date !== today && (
                <button
                    type="button"
                    onClick={() => go({ datum: today })}
                    className="mx-3 mt-2 text-[13px] font-semibold text-primary"
                >
                    {t('Go to today')}
                </button>
            )}

            <section className="mx-3 mt-2 overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                {/* Uren */}
                <div className="flex border-b border-gray-200 py-1 pr-3 pl-[104px] text-[10px] text-gray-500 dark:border-slate-800">
                    <div className="relative h-3 flex-1">
                        {hours.map((h) => (
                            <span
                                key={h}
                                className="absolute -translate-x-1/2"
                                style={{
                                    left: `${((h * 60 - f) / (last - f)) * 100}%`,
                                }}
                            >
                                {h}
                            </span>
                        ))}
                    </div>
                </div>
                {operators.length === 0 && (
                    <p className="px-4 py-6 text-center text-[14px] text-gray-500">
                        {t('No operators in this group.')}
                    </p>
                )}
                {operators.map((o) => (
                    <button
                        key={o.id}
                        type="button"
                        onClick={() => setOpen(o)}
                        className="flex w-full items-center gap-2 border-b border-gray-100 py-2 pr-3 pl-3 text-left last:border-b-0 active:bg-gray-50 dark:border-slate-800"
                    >
                        <span
                            className={cn(
                                'w-[88px] shrink-0 truncate text-[13px]',
                                o.me && 'font-bold',
                            )}
                        >
                            {o.me ? t('Me (self)') : o.name}
                        </span>
                        <span className="relative h-7 flex-1 rounded-sm bg-gray-100 dark:bg-slate-800">
                            {o.segments.map((s, i) => {
                                const p = pos(min(s.start), min(s.end));
                                return p ? (
                                    <span
                                        key={i}
                                        className="absolute inset-y-0 rounded-sm"
                                        style={{
                                            ...p,
                                            ...roleBackground(role(s.role_id)),
                                        }}
                                    />
                                ) : null;
                            })}
                            {o.appointments.map((a) => {
                                const s = new Date(a.start);
                                const e = new Date(a.end);
                                const sameDay = iso(s) === date;
                                const p = pos(
                                    sameDay
                                        ? s.getHours() * 60 + s.getMinutes()
                                        : f,
                                    iso(e) === date
                                        ? e.getHours() * 60 + e.getMinutes()
                                        : last,
                                );
                                return p ? (
                                    <span
                                        key={a.id}
                                        className="absolute bottom-0.5 h-2 rounded-full bg-navy ring-1 ring-white"
                                        style={p}
                                    />
                                ) : null;
                            })}
                        </span>
                    </button>
                ))}
            </section>

            {/* Legenda rollen */}
            <div className="mx-3 mt-2 flex flex-wrap gap-x-3 gap-y-1 pb-4 text-[12px] text-gray-600">
                {roles.map((r) => (
                    <span key={r.value} className="flex items-center gap-1">
                        <span
                            className="size-3 rounded-sm"
                            style={roleBackground(r)}
                        />
                        {r.label}
                    </span>
                ))}
                <span className="flex items-center gap-1">
                    <span className="h-2 w-3 rounded-full bg-navy" />{' '}
                    {t('Appointment')}
                </span>
            </div>

            {pickGroups && (
                <GroupChecklist
                    groups={groups}
                    value={chosen}
                    onClose={() => setPickGroups(false)}
                    onChange={(ids) =>
                        ids.length && go({ groepen: ids.join(',') })
                    }
                />
            )}

            <Sheet
                open={!!open}
                onClose={() => setOpen(null)}
                title={open?.name ?? ''}
            >
                {open && (
                    <div className="space-y-3 p-4 text-[14px]">
                        <div>
                            <div className="mb-1 text-[13px] font-semibold text-gray-500">
                                {t('Shift')}
                            </div>
                            {open.segments.length ? (
                                open.segments.map((s, i) => {
                                    const r = role(s.role_id);
                                    return (
                                        <div
                                            key={i}
                                            className="flex items-center gap-2 py-0.5"
                                        >
                                            <span
                                                className="size-3 rounded-sm"
                                                style={roleBackground(r)}
                                            />
                                            <span className="tabular-nums">
                                                {s.start.slice(0, 5)} –{' '}
                                                {s.end.slice(0, 5)}
                                            </span>
                                            <span className="text-gray-600">
                                                {r?.label ?? t('No role')}
                                            </span>
                                        </div>
                                    );
                                })
                            ) : (
                                <p className="text-gray-500">
                                    {t('Not rostered')}
                                </p>
                            )}
                        </div>
                        <div>
                            <div className="mb-1 text-[13px] font-semibold text-gray-500">
                                {t('Appointments')}
                            </div>
                            {open.appointments.length ? (
                                open.appointments.map((a) => (
                                    <div
                                        key={a.id}
                                        className="flex items-start gap-2 py-1"
                                    >
                                        <CalendarClock className="mt-0.5 size-4 shrink-0 text-gray-500" />
                                        <span className="min-w-0 flex-1">
                                            <span className="block font-medium">
                                                {a.title}
                                            </span>
                                            <span className="block text-[13px] text-gray-500">
                                                {hhmm(a.start)} – {hhmm(a.end)}
                                                {a.place && ` · ${a.place}`}
                                            </span>
                                            {a.ticket && (
                                                <Link
                                                    href={`/m/meldingen/${a.ticket.id}`}
                                                    className="text-[13px] font-medium text-primary"
                                                >
                                                    {t('Ticket :number', {
                                                        number: a.ticket.number,
                                                    })}
                                                </Link>
                                            )}
                                        </span>
                                    </div>
                                ))
                            ) : (
                                <p className="text-gray-500">
                                    {t('No appointments')}
                                </p>
                            )}
                        </div>
                    </div>
                )}
            </Sheet>
        </>
    );
}
