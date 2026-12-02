import { Plus, Trash2 } from 'lucide-react';
import { cn } from '@/lib/utils';
import { TimeInput } from '@/components/fields/time-input';

import { t } from '@/lib/i18n';
export type Segment = { start: string; end: string; role_id: number | null };
export type RoleOption = {
    value: number;
    label: string;
    color: string;
    striped: boolean;
    presence: string;
};

/** Achtergrond van een rolblok: effen, of gearceerd bij een afwezige rol of als dat bij de rol is aangezet. */
export function roleBackground(
    role?: { color: string; striped: boolean; presence?: string } | null,
): React.CSSProperties {
    if (!role) return { background: '#cbd5e1' };
    if (!role.striped && role.presence !== 'absent')
        return { background: role.color };
    return {
        background: `repeating-linear-gradient(135deg, ${role.color} 0 5px, color-mix(in oklab, ${role.color} 55%, white) 5px 10px)`,
    };
}

const toMin = (t: string) => {
    const [h, m] = t.split(':').map(Number);
    return h * 60 + (m || 0);
};

/** Voorbeeldbalk van een dagindeling over 00:00–24:00 (of het opgegeven venster). */
export function SegmentsPreview({
    segments,
    roles,
    from = '06:00',
    to = '22:00',
    className,
}: {
    segments: Segment[];
    roles: RoleOption[];
    from?: string;
    to?: string;
    className?: string;
}) {
    const a = toMin(from);
    const b = toMin(to);
    return (
        <div
            className={cn(
                'relative h-8 overflow-hidden rounded border border-gray-300 bg-gray-50 dark:border-slate-700 dark:bg-slate-800',
                className,
            )}
        >
            {segments.map((s, i) => {
                const role = roles.find((r) => r.value === s.role_id);
                const left = Math.max(
                    0,
                    ((toMin(s.start) - a) / (b - a)) * 100,
                );
                const right = Math.min(
                    100,
                    ((toMin(s.end) - a) / (b - a)) * 100,
                );
                if (right <= left) return null;
                return (
                    <div
                        key={i}
                        className="absolute inset-y-0"
                        style={{
                            left: `${left}%`,
                            width: `${right - left}%`,
                            ...roleBackground(role),
                        }}
                        title={`${role?.label ?? ''} ${s.start}–${s.end}`}
                    />
                );
            })}
        </div>
    );
}

/** Segmenten bewerken: begin, einde en rol per regel; regels toevoegen/verwijderen. */
export function SegmentsEditor({
    value,
    roles,
    onChange,
    disabled,
}: {
    value: Segment[];
    roles: RoleOption[];
    onChange: (v: Segment[]) => void;
    disabled?: boolean;
}) {
    const set = (i: number, patch: Partial<Segment>) =>
        onChange(value.map((s, j) => (j === i ? { ...s, ...patch } : s)));
    const input =
        'h-7 rounded-md border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-700 dark:bg-slate-900';

    return (
        <div className="space-y-1.5">
            <SegmentsPreview segments={value} roles={roles} />
            {value.map((s, i) => {
                const role = roles.find((r) => r.value === s.role_id);
                return (
                    <div key={i} className="flex items-center gap-1.5">
                        <TimeInput
                            disabled={disabled}
                            value={s.start}
                            onChange={(v) => set(i, { start: v })}
                            aria-label={t('Start (time)')}
                        />
                        <span className="text-gray-400">–</span>
                        <TimeInput
                            disabled={disabled}
                            value={s.end}
                            onChange={(v) => set(i, { end: v })}
                            aria-label={t('End')}
                        />
                        <span
                            className="size-7 shrink-0 rounded border border-gray-300 dark:border-slate-700"
                            style={roleBackground(role)}
                        />
                        <select
                            disabled={disabled}
                            value={s.role_id ?? ''}
                            onChange={(e) =>
                                set(i, { role_id: Number(e.target.value) })
                            }
                            className={cn(input, 'min-w-0 flex-1')}
                            aria-label={t('Role')}
                        >
                            <option value="" disabled>
                                {t('Choose a role…')}
                            </option>
                            {roles.map((r) => (
                                <option key={r.value} value={r.value}>
                                    {r.label}
                                </option>
                            ))}
                        </select>
                        {!disabled && value.length > 1 && (
                            <button
                                type="button"
                                onClick={() =>
                                    onChange(value.filter((_, j) => j !== i))
                                }
                                className="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-red-600 dark:hover:bg-slate-800"
                                title={t('Delete segment')}
                            >
                                <Trash2 className="size-4" />
                            </button>
                        )}
                    </div>
                );
            })}
            {!disabled && (
                <button
                    type="button"
                    onClick={() => {
                        const last = value[value.length - 1];
                        onChange([
                            ...value,
                            {
                                start: last?.end ?? '09:00',
                                end: last
                                    ? `${String(Math.min(23, Number(last.end.slice(0, 2)) + 1)).padStart(2, '0')}:${last.end.slice(3)}`
                                    : '17:00',
                                role_id:
                                    last?.role_id ?? roles[0]?.value ?? null,
                            },
                        ]);
                    }}
                    className="inline-flex items-center gap-1 text-[13px] text-primary hover:underline"
                >
                    <Plus className="size-3.5" /> {t('Add segment')}
                </button>
            )}
        </div>
    );
}
