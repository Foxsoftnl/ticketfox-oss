import { Head, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { OperatorIcon } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { intlLocale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type ChangeItem = {
    id: number;
    number: string;
    subject: string;
    kind: 'simple' | 'extended';
    phase: string;
    phase_label: string;
    emergency: boolean;
    start: string;
    end: string;
    priority: string | null;
    coordinator: string | null;
    group: string | null;
};
type ActivityItem = {
    id: number;
    number: string;
    subject: string;
    kind: string;
    done: boolean;
    change: string | null;
    start: string;
    end: string;
    operator: string | null;
};
type Props = {
    month: string;
    date: string;
    from: string;
    to: string;
    changes: ChangeItem[];
    activities: ActivityItem[];
    filters: {
        activiteiten: boolean;
        gesloten: boolean;
        weergave: 'dag' | 'week' | 'maand' | 'lijst';
    };
    canCreate: boolean;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
const DAYS = () => [
    t('Mon'),
    t('Tue'),
    t('Wed'),
    t('Thu'),
    t('Fri'),
    t('Sat'),
    t('Sun'),
];
const ymd = (d: Date) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const fmt = (s: string) =>
    new Date(s).toLocaleString(intlLocale(), {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });

/** Wijzigingsagenda: welke wijzigingen (en activiteiten) staan wanneer gepland. */
export default function ChangeCalendar({
    month,
    date,
    from,
    to,
    changes,
    activities,
    filters,
    canCreate,
}: Props) {
    useTab({
        title: t('Change calendar'),
        subtitle: t('Change management'),
        icon: 'change_calendar',
    });
    const go = (patch: Record<string, string>) => {
        const q: Record<string, string> = {
            datum: date,
            activiteiten: filters.activiteiten ? '1' : '',
            gesloten: filters.gesloten ? '1' : '',
            weergave: filters.weergave,
            ...patch,
        };
        const params = new URLSearchParams(
            Object.entries(q).filter(([, v]) => v !== ''),
        );
        router.get(
            `/wijzigingsagenda?${params}`,
            {},
            { preserveState: true, preserveScroll: true },
        );
    };
    const view = filters.weergave;
    const shift = (delta: number) => {
        const d = new Date(`${date}T12:00:00`);
        if (view === 'dag') d.setDate(d.getDate() + delta);
        else if (view === 'week') d.setDate(d.getDate() + 7 * delta);
        else d.setMonth(d.getMonth() + delta, 1);
        go({ datum: ymd(d) });
    };
    const long = (s: string, o: Intl.DateTimeFormatOptions) =>
        new Date(`${s}T12:00:00`).toLocaleDateString(intlLocale(), o);
    const title =
        view === 'dag'
            ? long(date, {
                  weekday: 'long',
                  day: 'numeric',
                  month: 'long',
                  year: 'numeric',
              })
            : view === 'week'
              ? t(':from to :until (date range)', {
                    from: long(from, { day: 'numeric', month: 'short' }),
                    until: long(to, {
                        day: 'numeric',
                        month: 'short',
                        year: 'numeric',
                    }),
                })
              : long(`${month}-01`, { month: 'long', year: 'numeric' });
    const time = (s: string) =>
        new Date(s).toLocaleTimeString(intlLocale(), {
            hour: '2-digit',
            minute: '2-digit',
        });

    // Dagen van het raster (ma t/m zo, volledige weken)
    const days: Date[] = [];
    for (
        let d = new Date(`${from}T12:00:00`);
        ymd(d) <= to;
        d = new Date(d.getTime() + 86400000)
    )
        days.push(d);
    const onDay = <T extends { start: string; end: string }>(
        items: T[],
        day: Date,
    ) => {
        const key = ymd(day);
        return items.filter(
            (i) => ymd(new Date(i.start)) <= key && key <= ymd(new Date(i.end)),
        );
    };
    const today = ymd(new Date());

    const chip = (c: ChangeItem, day: Date) => {
        const isImpl = ymd(new Date(c.end)) === ymd(day);
        return (
            <button
                key={`c${c.id}`}
                type="button"
                onClick={() => open(`/wijzigingen/${c.id}`)}
                title={`${c.number} ${c.subject}\n${c.phase_label}${c.coordinator ? ` · ${c.coordinator}` : ''}\n${fmt(c.start)} → ${fmt(c.end)}`}
                className={cn(
                    'flex w-full items-center gap-1 truncate rounded px-1 py-0.5 text-left text-[11px]',
                    c.emergency
                        ? 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200'
                        : c.phase === 'closed'
                          ? 'bg-gray-100 text-gray-500 dark:bg-slate-800'
                          : 'bg-brand-soft text-gray-900 dark:text-slate-100',
                    isImpl && 'font-semibold',
                )}
            >
                <OperatorIcon name="change" className="size-3 shrink-0" />
                <span className="truncate">
                    {c.number} {c.subject}
                </span>
            </button>
        );
    };

    return (
        <>
            <Head title={t('Change calendar')} />
            <div className="px-6 pt-4 pb-6 text-[13px]">
                <div className="mb-3 flex flex-wrap items-center gap-3">
                    <h1 className="text-2xl font-bold">
                        {t('Change calendar')}
                    </h1>
                    <div className="flex items-center gap-1">
                        <Button
                            variant="outline"
                            size="icon"
                            title={t('Previous')}
                            onClick={() => shift(-1)}
                        >
                            <ChevronLeft />
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => go({ datum: ymd(new Date()) })}
                        >
                            {t('Today')}
                        </Button>
                        <Button
                            variant="outline"
                            size="icon"
                            title={t('Next')}
                            onClick={() => shift(1)}
                        >
                            <ChevronRight />
                        </Button>
                        <span className="ml-2 text-lg capitalize">{title}</span>
                    </div>
                    <div className="ml-auto flex flex-wrap items-center gap-4">
                        <label className="flex items-center gap-1.5">
                            <Checkbox
                                checked={filters.activiteiten}
                                onCheckedChange={(v) =>
                                    go({ activiteiten: v === true ? '1' : '' })
                                }
                            />
                            {t('Show activities')}
                        </label>
                        <label className="flex items-center gap-1.5">
                            <Checkbox
                                checked={filters.gesloten}
                                onCheckedChange={(v) =>
                                    go({ gesloten: v === true ? '1' : '' })
                                }
                            />
                            {t('Include rejected')}
                        </label>
                        <div className="flex rounded border border-gray-300 dark:border-slate-600">
                            {(['dag', 'week', 'maand', 'lijst'] as const).map(
                                (w) => (
                                    <button
                                        key={w}
                                        type="button"
                                        onClick={() => go({ weergave: w })}
                                        className={cn(
                                            'px-3 py-1',
                                            filters.weergave === w
                                                ? 'bg-primary text-white'
                                                : 'hover:bg-gray-100 dark:hover:bg-slate-800',
                                        )}
                                    >
                                        {
                                            {
                                                dag: t('Day'),
                                                week: t('Week'),
                                                maand: t('Month'),
                                                lijst: t('List'),
                                            }[w]
                                        }
                                    </button>
                                ),
                            )}
                        </div>
                        {canCreate && (
                            <Button
                                onClick={() =>
                                    open('/wijzigingen/nieuw?soort=uitgebreid')
                                }
                            >
                                <Plus /> {t('New change')}
                            </Button>
                        )}
                    </div>
                </div>

                {view === 'dag' || view === 'week' ? (
                    <div
                        className={cn(
                            'grid border-t border-l border-gray-300 dark:border-slate-700',
                            view === 'week' ? 'grid-cols-7' : 'grid-cols-1',
                        )}
                    >
                        {days.map((day) => {
                            const key = ymd(day);
                            const cs = onDay(changes, day);
                            const as = onDay(activities, day);
                            return (
                                <div
                                    key={key}
                                    className="min-h-[60vh] border-r border-b border-gray-300 dark:border-slate-700"
                                >
                                    <button
                                        type="button"
                                        onClick={() =>
                                            go({ weergave: 'dag', datum: key })
                                        }
                                        className={cn(
                                            'w-full border-b border-gray-300 bg-gray-100 px-2 py-1 text-left text-[12px] font-semibold dark:border-slate-700 dark:bg-slate-800',
                                            key === today && 'text-primary',
                                        )}
                                    >
                                        {day.toLocaleDateString(intlLocale(), {
                                            weekday:
                                                view === 'dag'
                                                    ? 'long'
                                                    : 'short',
                                            day: 'numeric',
                                            month: 'short',
                                        })}
                                    </button>
                                    <div className="space-y-1 p-1.5">
                                        {cs.length + as.length === 0 && (
                                            <p className="px-1 text-[12px] text-gray-400">
                                                {t('Nothing planned')}
                                            </p>
                                        )}
                                        {cs.map((c) => (
                                            <button
                                                key={`c${c.id}`}
                                                type="button"
                                                onClick={() =>
                                                    open(`/wijzigingen/${c.id}`)
                                                }
                                                className={cn(
                                                    'block w-full rounded px-2 py-1 text-left text-[12px]',
                                                    c.emergency
                                                        ? 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200'
                                                        : c.phase === 'closed'
                                                          ? 'bg-gray-100 text-gray-500 dark:bg-slate-800'
                                                          : 'bg-brand-soft',
                                                )}
                                            >
                                                <div className="font-semibold">
                                                    {ymd(new Date(c.end)) ===
                                                    key
                                                        ? t(
                                                              'Implementation :time',
                                                              {
                                                                  time: time(
                                                                      c.end,
                                                                  ),
                                                              },
                                                          )
                                                        : ymd(
                                                                new Date(
                                                                    c.start,
                                                                ),
                                                            ) === key
                                                          ? t('Start :time', {
                                                                time: time(
                                                                    c.start,
                                                                ),
                                                            })
                                                          : t('Continues')}
                                                </div>
                                                <div className="truncate">
                                                    {c.number} {c.subject}
                                                </div>
                                                {view === 'dag' && (
                                                    <div className="text-gray-500">
                                                        {c.phase_label}
                                                        {c.coordinator &&
                                                            ` · ${c.coordinator}`}
                                                        {c.priority &&
                                                            ` · ${c.priority}`}
                                                    </div>
                                                )}
                                            </button>
                                        ))}
                                        {as.map((a) => (
                                            <button
                                                key={`a${a.id}`}
                                                type="button"
                                                onClick={() =>
                                                    open(
                                                        `/activiteiten/${a.id}`,
                                                    )
                                                }
                                                className={cn(
                                                    'block w-full rounded border border-dashed px-2 py-1 text-left text-[12px]',
                                                    a.done
                                                        ? 'border-green-300 text-green-700'
                                                        : 'border-gray-300 dark:border-slate-600',
                                                )}
                                            >
                                                <span className="text-gray-500">
                                                    {time(a.start)}
                                                </span>{' '}
                                                {a.number} {a.subject}
                                                {view === 'dag' && (
                                                    <div className="text-gray-500">
                                                        {a.change}
                                                        {a.operator &&
                                                            ` · ${a.operator}`}
                                                    </div>
                                                )}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                ) : view === 'maand' ? (
                    <div className="grid grid-cols-7 border-t border-l border-gray-300 dark:border-slate-700">
                        {DAYS().map((d) => (
                            <div
                                key={d}
                                className="border-r border-b border-gray-300 bg-gray-100 px-2 py-1 text-[12px] font-semibold uppercase dark:border-slate-700 dark:bg-slate-800"
                            >
                                {d}
                            </div>
                        ))}
                        {days.map((day) => {
                            const key = ymd(day);
                            const inMonth = key.slice(0, 7) === month;
                            const cs = onDay(changes, day);
                            const as = onDay(activities, day);
                            return (
                                <div
                                    key={key}
                                    className={cn(
                                        'min-h-28 space-y-0.5 border-r border-b border-gray-300 p-1 dark:border-slate-700',
                                        !inMonth &&
                                            'bg-gray-50 text-gray-400 dark:bg-slate-900/60',
                                        day.getDay() % 6 === 0 &&
                                            inMonth &&
                                            'bg-gray-50/60 dark:bg-slate-900/40',
                                    )}
                                >
                                    <button
                                        type="button"
                                        onClick={() =>
                                            go({ weergave: 'dag', datum: key })
                                        }
                                        title={t('Day view')}
                                        className={cn(
                                            'mb-0.5 block w-full text-right text-[12px] hover:underline',
                                            key === today &&
                                                'font-bold text-primary',
                                        )}
                                    >
                                        {day.getDate()}
                                    </button>
                                    {cs.slice(0, 4).map((c) => chip(c, day))}
                                    {as.slice(0, 3).map((a) => (
                                        <button
                                            key={`a${a.id}`}
                                            type="button"
                                            onClick={() =>
                                                open(`/activiteiten/${a.id}`)
                                            }
                                            title={`${a.number} ${a.subject} (${a.change})${a.operator ? ` · ${a.operator}` : ''}`}
                                            className={cn(
                                                'block w-full truncate rounded border border-dashed px-1 text-left text-[11px]',
                                                a.done
                                                    ? 'border-green-300 text-green-700'
                                                    : 'border-gray-300 text-gray-600 dark:border-slate-600',
                                            )}
                                        >
                                            {a.number} {a.subject}
                                        </button>
                                    ))}
                                    {cs.length + as.length > 7 && (
                                        <div className="text-[11px] text-gray-500">
                                            {t('+:count more', {
                                                count:
                                                    cs.length + as.length - 7,
                                            })}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                ) : (
                    <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                        <table className="tf-grid w-full table-fixed">
                            <thead className="bg-gray-100 dark:bg-slate-800">
                                <tr>
                                    {[
                                        t('Planned from'),
                                        t('Implementation'),
                                        t('Number'),
                                        t('Brief description'),
                                        t('Type'),
                                        t('Phase'),
                                        t('Priority'),
                                        t('Coordinator'),
                                    ].map((h, i) => (
                                        <th
                                            key={h}
                                            className={cn(
                                                'px-2 py-1.5 text-left font-semibold',
                                                [
                                                    i === 0 || i === 1
                                                        ? 'w-36'
                                                        : i === 2
                                                          ? 'w-28'
                                                          : i === 3
                                                            ? ''
                                                            : 'w-36',
                                                ],
                                            )}
                                        >
                                            {h}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {changes.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-2 py-3 text-gray-500"
                                        >
                                            {t(
                                                'No changes planned in this period.',
                                            )}
                                        </td>
                                    </tr>
                                )}
                                {changes.map((c) => (
                                    <tr
                                        key={c.id}
                                        className={cn(
                                            'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                            c.emergency && 'text-red-700',
                                        )}
                                        onClick={() =>
                                            open(`/wijzigingen/${c.id}`)
                                        }
                                    >
                                        <td className="truncate px-2 py-1">
                                            {fmt(c.start)}
                                        </td>
                                        <td className="truncate px-2 py-1 font-semibold">
                                            {fmt(c.end)}
                                        </td>
                                        <td className="truncate px-2 py-1 text-primary">
                                            {c.number}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {c.subject}
                                            {c.emergency &&
                                                ` · ${t('emergency change')}`}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {c.kind === 'extended'
                                                ? t('Extended')
                                                : t('Simple')}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {c.phase_label}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {c.priority}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {c.coordinator}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <p className="mt-2 text-[12px] text-gray-500">
                    {t(
                        'A change is shown from the planned start to the planned implementation (in bold on the implementation day); red = emergency change. Plan the dates on the change (Planning / Management) or via the activities.',
                    )}
                </p>
            </div>
        </>
    );
}
