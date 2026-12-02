import { ChevronDown, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { useTabState } from '@/components/operator/tabs';
import { isRequiredError } from '@/lib/field-error';
import { cn } from '@/lib/utils';

/** Gedeelde bouwstenen voor kaarten in de stijl van de melding (probleem, wijziging, activiteit). */
export const input =
    'h-7 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:bg-gray-100 dark:border-slate-700 dark:bg-slate-900 dark:disabled:bg-slate-800';

/** "1:30" ↔ 90 minuten */
export const fmtMinutes = (m: number | null | undefined) =>
    `${Math.floor((m ?? 0) / 60)}:${String((m ?? 0) % 60).padStart(2, '0')}`;
export const parseMinutes = (s: string) => {
    const m = s.trim().match(/^(\d+)(?:[:.,](\d{1,2}))?$/);
    return m ? Number(m[1]) * 60 + Number(m[2] ?? 0) : null;
};

export function MinutesInput({
    value,
    onChange,
    disabled,
}: {
    value: number;
    onChange: (v: number) => void;
    disabled?: boolean;
}) {
    const [text, setText] = useState(fmtMinutes(value));
    return (
        <input
            className={cn(input, 'w-28 tabular-nums')}
            value={text}
            disabled={disabled}
            onChange={(e) => setText(e.target.value)}
            onBlur={() => {
                const m = parseMinutes(text);
                if (m === null) setText(fmtMinutes(value));
                else {
                    onChange(m);
                    setText(fmtMinutes(m));
                }
            }}
            title="uu:mm"
        />
    );
}

export function Row({
    label,
    children,
    error,
    required,
}: {
    label: string;
    children: React.ReactNode;
    error?: string;
    required?: boolean;
}) {
    return (
        <div className="grid items-start gap-x-3 sm:grid-cols-[140px_minmax(0,1fr)]">
            <span
                className={cn(
                    'truncate pt-1 text-[13px]',
                    error
                        ? 'text-red-600'
                        : 'text-gray-700 dark:text-slate-300',
                )}
            >
                {label}
                {required && <span className="text-red-600"> *</span>}
            </span>
            <div className={cn('min-w-0', error && 'tf-invalid')}>
                {children}
                {error && !isRequiredError(error) && (
                    <p className="mt-0.5 text-[11px] text-red-600">{error}</p>
                )}
            </div>
        </div>
    );
}

/**
 * Blok in de linkerkolom van een kaart, inklapbaar zoals op de melding (pijltje voor de titel); de stand blijft per
 * tabblad bewaard. `id` = vaste sleutel als de titel kan wisselen (bv. "Objecten (3)").
 */
export function Block({
    title,
    id,
    extra,
    children,
}: {
    title: string;
    id?: string;
    /** Iets rechts in de kop (bv. een knop) */
    extra?: React.ReactNode;
    children: React.ReactNode;
}) {
    const [state, setState] = useTabState(`blok:${id ?? title}`, {
        open: true,
    });
    return (
        <section className="border-b border-gray-200 pb-4 dark:border-slate-800">
            <div className="mb-2 flex items-center">
                <button
                    type="button"
                    tabIndex={-1}
                    onClick={() => setState({ open: !state.open })}
                    className="flex flex-1 items-center gap-1.5 text-left"
                >
                    {state.open ? (
                        <ChevronDown className="size-4 text-gray-500" />
                    ) : (
                        <ChevronRight className="size-4 text-gray-500" />
                    )}
                    <h2 className="text-sm font-bold">{title}</h2>
                </button>
                {extra}
            </div>
            {state.open && <div className="space-y-1">{children}</div>}
        </section>
    );
}
