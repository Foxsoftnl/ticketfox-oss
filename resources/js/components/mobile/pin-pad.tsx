import { Delete } from 'lucide-react';
import { useEffect } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/**
 * Pincode van 6 cijfers met een eigen toetsenblok (groot, zoals een telefoon). Bij 6 cijfers volgt onComplete.
 * Een hardwaretoetsenbord werkt ook.
 */
export function PinPad({
    value,
    onChange,
    onComplete,
    error,
    disabled,
}: {
    value: string;
    onChange: (v: string) => void;
    onComplete: (v: string) => void;
    error?: string | null;
    disabled?: boolean;
}) {
    const press = (d: string) => {
        if (disabled || value.length >= 6) return;
        const next = value + d;
        onChange(next);
        if (next.length === 6) window.setTimeout(() => onComplete(next), 120);
    };
    useEffect(() => {
        const h = (e: KeyboardEvent) => {
            if (/^\d$/.test(e.key)) press(e.key);
            if (e.key === 'Backspace') onChange(value.slice(0, -1));
        };
        window.addEventListener('keydown', h);
        return () => window.removeEventListener('keydown', h);
    });

    return (
        <div className="flex flex-col items-center">
            <div
                className={cn(
                    'mb-2 flex gap-3',
                    error && 'animate-[shake_.3s]',
                )}
            >
                {Array.from({ length: 6 }, (_, i) => (
                    <span
                        key={i}
                        className={cn(
                            'size-3.5 rounded-full border-2',
                            i < value.length
                                ? 'border-navy bg-navy dark:border-white dark:bg-white'
                                : 'border-gray-400',
                        )}
                    />
                ))}
            </div>
            <p
                className={cn(
                    'mb-4 h-5 text-[14px]',
                    error ? 'text-red-600' : 'text-transparent',
                )}
            >
                {error ?? '.'}
            </p>
            <div className="grid grid-cols-3 gap-3">
                {['1', '2', '3', '4', '5', '6', '7', '8', '9'].map((d) => (
                    <button
                        key={d}
                        type="button"
                        disabled={disabled}
                        onClick={() => press(d)}
                        className="size-18 rounded-full bg-white text-[26px] font-medium shadow-sm active:bg-gray-200 dark:bg-slate-800"
                    >
                        {d}
                    </button>
                ))}
                <span />
                <button
                    type="button"
                    disabled={disabled}
                    onClick={() => press('0')}
                    className="size-18 rounded-full bg-white text-[26px] font-medium shadow-sm active:bg-gray-200 dark:bg-slate-800"
                >
                    0
                </button>
                <button
                    type="button"
                    aria-label={t('Erase')}
                    onClick={() => onChange(value.slice(0, -1))}
                    className="flex size-18 items-center justify-center rounded-full text-gray-600 active:bg-gray-200"
                >
                    <Delete className="size-7" />
                </button>
            </div>
        </div>
    );
}
