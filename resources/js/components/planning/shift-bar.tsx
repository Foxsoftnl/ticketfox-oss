import { useEffect, useState } from 'react';
import { roleBackground } from '@/components/planning/segments-editor';
import type {
    RoleOption,
    Segment,
} from '@/components/planning/segments-editor';

import { t } from '@/lib/i18n';
type Shift = {
    date: string;
    segments: Segment[];
    schedule: string | null;
    source: string;
    roles: RoleOption[];
};

const toMin = (t: string) => Number(t.slice(0, 2)) * 60 + Number(t.slice(3, 5));

/**
 * Dienst van een behandelaar op de dag van de afspraak (zoals op het planbord):
 * balk met de rollen in hun kleur, de tijden, en de afspraak zelf als kader erover.
 */
export function ShiftBar({
    userId,
    start,
    end,
}: {
    userId: number | null;
    start: string | null;
    end: string | null;
}) {
    const date = start?.slice(0, 10) ?? null;
    const [shift, setShift] = useState<Shift | null>(null);
    const [error, setError] = useState(false);

    useEffect(() => {
        if (!userId || !date) {
            setShift(null);
            return;
        }
        let cancelled = false;
        fetch(`/planbord/dienst?user=${userId}&datum=${date}`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : Promise.reject()))
            .then((s) => !cancelled && (setShift(s), setError(false)))
            .catch(() => !cancelled && setError(true));
        return () => {
            cancelled = true;
        };
    }, [userId, date]);

    if (!userId || !date)
        return (
            <p className="pt-1 text-[12px] text-gray-500">
                {t('Choose an operator and a start time.')}
            </p>
        );
    if (error) return null;
    if (!shift)
        return <p className="pt-1 text-[12px] text-gray-400">{t('Loading shift…')}</p>;
    if (!shift.segments.length)
        return (
            <p className="pt-1 text-[12px] text-amber-700">
                Niet ingeroosterd op deze dag ({shift.source}).
            </p>
        );

    const from =
        Math.min(
            toMin(shift.segments[0].start),
            start ? toMin(start.slice(11, 16)) : 24 * 60,
        ) - 30;
    const to =
        Math.max(
            toMin(shift.segments[shift.segments.length - 1].end),
            end ? toMin(end.slice(11, 16)) : 0,
        ) + 30;
    const pct = (m: number) => `${((m - from) / (to - from)) * 100}%`;
    const a =
        start && end && end.slice(0, 10) === date
            ? { s: toMin(start.slice(11, 16)), e: toMin(end.slice(11, 16)) }
            : null;
    const outside =
        a &&
        !shift.segments.some(
            (sg) => a.s >= toMin(sg.start) && a.e <= toMin(sg.end),
        );

    return (
        <div className="space-y-1 pt-0.5">
            <div className="relative h-6 rounded-sm bg-gray-100 dark:bg-slate-800">
                {shift.segments.map((sg, i) => {
                    const role = shift.roles.find(
                        (r) => r.value === sg.role_id,
                    );
                    return (
                        <div
                            key={i}
                            title={`${role?.label ?? t('Shift')} ${sg.start} – ${sg.end}`}
                            className="absolute top-0 bottom-0"
                            style={{
                                left: pct(toMin(sg.start)),
                                width: `calc(${pct(toMin(sg.end))} - ${pct(toMin(sg.start))})`,
                                ...roleBackground(role),
                            }}
                        />
                    );
                })}
                {a && (
                    <div
                        title={t('This appointment')}
                        className="absolute -top-0.5 -bottom-0.5 rounded-[2px] border-2 border-slate-900 dark:border-white"
                        style={{
                            left: pct(a.s),
                            width: `calc(${pct(a.e)} - ${pct(a.s)})`,
                        }}
                    />
                )}
            </div>
            <div className="flex flex-wrap gap-x-3 text-[11px] text-gray-600 dark:text-slate-400">
                {shift.segments.map((sg, i) => (
                    <span key={i}>
                        {sg.start}–{sg.end}{' '}
                        {shift.roles.find((r) => r.value === sg.role_id)
                            ?.label ?? ''}
                    </span>
                ))}
                <span className="text-gray-400">
                    {shift.schedule ? `${shift.schedule} · ` : ''}
                    {shift.source}
                </span>
            </div>
            {outside && (
                <p className="text-[11px] font-medium text-amber-700">
                    {t('Note: the appointment falls (partly) outside the shift.')}
                </p>
            )}
        </div>
    );
}
