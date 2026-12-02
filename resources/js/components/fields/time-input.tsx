import { CalendarDays } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/** "1200" → "12:00", "930" → "09:30", "9" → "09:00", "12:3" → "12:30". Null = ongeldig. */
export function normalizeTime(raw: string): string | null {
    const digits = raw.replace(/\D/g, '').slice(0, 4);
    if (!digits) return null;
    let h: number;
    let m: number;
    if (raw.includes(':')) {
        const [a, b = ''] = raw.split(':');
        h = Number(a.replace(/\D/g, '') || 0);
        m = Number((b.replace(/\D/g, '') + '00').slice(0, 2));
    } else if (digits.length <= 2) {
        h = Number(digits);
        m = 0;
    } else if (digits.length === 3) {
        h = Number(digits.slice(0, 1));
        m = Number(digits.slice(1));
    } else {
        h = Number(digits.slice(0, 2));
        m = Number(digits.slice(2));
    }
    if (h > 23 || m > 59) return null;
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
}

/** Tijdens typen: na twee cijfers vanzelf een dubbele punt ("120" → "12:0"). */
function display(raw: string) {
    if (raw.includes(':')) return raw.slice(0, 5);
    const d = raw.replace(/\D/g, '').slice(0, 4);
    return d.length > 2 ? `${d.slice(0, 2)}:${d.slice(2)}` : d;
}

/**
 * Tijdveld: gewoon "1200" typen geeft 12:00 (ook "930" → 09:30).
 * Pijltjes omhoog/omlaag = 15 minuten verschuiven. Ongeldige invoer wordt bij verlaten teruggezet.
 */
export function TimeInput({
    value,
    onChange,
    className,
    disabled,
    id,
    'aria-label': ariaLabel,
    invalid,
}: {
    value: string;
    onChange: (v: string) => void;
    className?: string;
    disabled?: boolean;
    id?: string;
    'aria-label'?: string;
    invalid?: boolean;
}) {
    const [text, setText] = useState(value ?? '');
    useEffect(() => setText(value ?? ''), [value]);

    const commit = (raw: string) => {
        const t = normalizeTime(raw);
        if (t) {
            setText(t);
            if (t !== value) onChange(t);
        } else {
            setText(value ?? '');
        }
    };

    return (
        <input
            id={id}
            type="text"
            inputMode="numeric"
            placeholder="uu:mm"
            aria-label={ariaLabel}
            disabled={disabled}
            value={text}
            onChange={(e) => {
                const next = display(e.target.value);
                setText(next);
                // Vier cijfers getypt → direct doorgeven
                const t = next.length === 5 ? normalizeTime(next) : null;
                if (t && t !== value) onChange(t);
            }}
            onBlur={(e) => commit(e.target.value)}
            onKeyDown={(e) => {
                if (e.key === 'Enter')
                    commit((e.target as HTMLInputElement).value);
                if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    const t = normalizeTime(text) ?? '09:00';
                    const [h, m] = t.split(':').map(Number);
                    const total =
                        (h * 60 + m + (e.key === 'ArrowUp' ? 15 : -15) + 1440) %
                        1440;
                    const next = `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
                    setText(next);
                    onChange(next);
                }
            }}
            onFocus={(e) => e.target.select()}
            className={cn(
                'h-7 w-20 rounded-md border border-gray-300 bg-white px-2 text-[13px] tabular-nums dark:border-slate-700 dark:bg-slate-900',
                invalid && 'border-red-400',
                className,
            )}
        />
    );
}

const pad = (n: number) => String(n).padStart(2, '0');
const toIso = (d: Date) =>
    `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

/** "2026-12-03" → "03-12-2026" */
function isoToText(iso: string | null | undefined): string {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso ?? '');
    return m ? `${m[3]}-${m[2]}-${m[1]}` : '';
}

/**
 * Tijdens typen opmaken als dd-mm-jjjj. Na twee cijfers (of een dag > 3 / maand > 1)
 * springt het vanzelf naar het volgende deel; '-', '/', '.' of spatie sluit een deel af ("3-" → "03-").
 */
function maskDate(raw: string): string {
    const segs: string[] = [];
    let buf = '';
    const push = () => {
        segs.push(buf.padStart(2, '0'));
        buf = '';
    };
    for (const ch of raw) {
        const idx = segs.length;
        if (/\d/.test(ch)) {
            if (idx >= 2) {
                if (buf.length < 4) buf += ch;
                continue;
            }
            buf += ch;
            const limit = idx === 0 ? 3 : 1;
            if (buf.length === 2 || (buf.length === 1 && Number(ch) > limit))
                push();
        } else if (/[-/. ]/.test(ch) && idx < 2 && buf) {
            push();
        }
    }
    return segs.length === 0 ? buf : `${segs.join('-')}-${buf}`;
}

/** "12-12-26" / "12122026" / "t" (vandaag) → ISO "2026-12-12". Null = ongeldig. */
export function parseDate(text: string): string | null {
    const t = text.trim().toLowerCase();
    if (t === 't' || t === 'vandaag') return toIso(new Date());
    const m = /^(\d{1,2})-(\d{1,2})(?:-(\d{0,4}))?$/.exec(
        maskDate(t).replace(/-$/, ''),
    );
    if (!m) return null;
    const day = Number(m[1]);
    const month = Number(m[2]);
    let year = m[3] ? Number(m[3]) : new Date().getFullYear();
    if (m[3] && m[3].length <= 2) year += 2000;
    if (m[3] && m[3].length === 3) return null;
    const d = new Date(year, month - 1, day);
    if (
        d.getFullYear() !== year ||
        d.getMonth() !== month - 1 ||
        d.getDate() !== day
    )
        return null;
    return toIso(d);
}

/**
 * Datumveld: gewoon cijfers typen ("12122026" → 12-12-2026), na dag en maand springt het
 * vanzelf door. Jaar weglaten = dit jaar, twee cijfers = 20xx, "t" = vandaag.
 * Pijltjes omhoog/omlaag = dag verder/terug. Kalenderknop voor de keuzelijst van de browser.
 * Waarde is ISO ("YYYY-MM-DD") of "" (leeg).
 */
export function DateInput({
    value,
    onChange,
    disabled,
    id,
    className,
    invalid,
    autoFocus,
}: {
    value: string | null;
    onChange: (v: string) => void;
    disabled?: boolean;
    id?: string;
    className?: string;
    invalid?: boolean;
    autoFocus?: boolean;
}) {
    const [text, setText] = useState(isoToText(value));
    const [bad, setBad] = useState(false);
    const picker = useRef<HTMLInputElement>(null);
    useEffect(() => {
        setText(isoToText(value));
        setBad(false);
    }, [value]);

    const commit = (raw: string) => {
        if (!raw.trim()) {
            setBad(false);
            if (value) onChange('');
            return;
        }
        const iso = parseDate(raw);
        if (iso) {
            setBad(false);
            setText(isoToText(iso));
            if (iso !== (value ?? '').slice(0, 10)) onChange(iso);
        } else {
            setBad(true);
        }
    };

    return (
        <div className={cn('relative flex min-w-0 items-center', className)}>
            <input
                id={id}
                type="text"
                inputMode="numeric"
                placeholder="dd-mm-jjjj"
                autoComplete="off"
                autoFocus={autoFocus}
                disabled={disabled}
                value={text}
                onChange={(e) => {
                    const raw = e.target.value;
                    // Bij wissen niet opnieuw opmaken (anders komt het streepje steeds terug)
                    const next = raw.length < text.length ? raw : maskDate(raw);
                    setText(next);
                    setBad(false);
                    if (/^\d{2}-\d{2}-\d{4}$/.test(next)) {
                        const iso = parseDate(next);
                        if (iso && iso !== (value ?? '').slice(0, 10))
                            onChange(iso);
                    }
                }}
                onBlur={(e) => commit(e.target.value)}
                onFocus={(e) => e.target.select()}
                onKeyDown={(e) => {
                    if (e.key === 'Enter')
                        commit((e.target as HTMLInputElement).value);
                    if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                        e.preventDefault();
                        const base = parseDate(text) ?? toIso(new Date());
                        const d = new Date(`${base}T12:00:00`);
                        d.setDate(d.getDate() + (e.key === 'ArrowUp' ? 1 : -1));
                        setText(isoToText(toIso(d)));
                        onChange(toIso(d));
                    }
                }}
                title={bad ? t('Invalid date (dd-mm-yyyy)') : undefined}
                className={cn(
                    'h-7 w-full min-w-0 rounded-md border border-gray-300 bg-white pr-7 pl-2 text-[13px] tabular-nums dark:border-slate-700 dark:bg-slate-900',
                    (invalid || bad) &&
                        'border-red-400 bg-red-50 dark:bg-red-950/30',
                )}
            />
            {!disabled && (
                <button
                    type="button"
                    tabIndex={-1}
                    title={t('Calendar')}
                    className="absolute right-1 flex size-5 items-center justify-center text-gray-500 hover:text-gray-900 dark:hover:text-white"
                    onClick={() => {
                        const el = picker.current;
                        if (!el) return;
                        try {
                            el.showPicker();
                        } catch {
                            el.focus();
                        }
                    }}
                >
                    <CalendarDays className="size-4" />
                </button>
            )}
            <input
                ref={picker}
                type="date"
                tabIndex={-1}
                aria-hidden
                className="pointer-events-none absolute right-0 bottom-0 h-0 w-0 opacity-0"
                value={(value ?? '').slice(0, 10)}
                onChange={(e) => onChange(e.target.value)}
            />
        </div>
    );
}

/** Datum + tijd (waarde "YYYY-MM-DDTHH:mm", zoals datetime-local). */
export function DateTimeInput({
    value,
    onChange,
    disabled,
    id,
    className,
    invalid,
}: {
    value: string | null;
    onChange: (v: string) => void;
    disabled?: boolean;
    id?: string;
    className?: string;
    invalid?: boolean;
}) {
    const [date, time] = (value ?? '').split('T');
    return (
        <div className={cn('flex items-center gap-1.5', className)}>
            <DateInput
                id={id}
                disabled={disabled}
                value={date ?? ''}
                onChange={(d) => onChange(d ? `${d}T${time || '09:00'}` : '')}
                invalid={invalid}
                className="flex-1"
            />
            <TimeInput
                value={(time ?? '').slice(0, 5)}
                disabled={disabled || !date}
                onChange={(t) => onChange(`${date}T${t}`)}
                aria-label={t('Clock time')}
                invalid={invalid}
            />
        </div>
    );
}
