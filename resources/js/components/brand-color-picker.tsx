import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export const BRAND_PRESETS = (): { name: string; color: string }[] => [
    { name: t('TicketFox orange'), color: '#f26514' },
    { name: t('Care green'), color: '#16a34a' },
    { name: 'Teal', color: '#0d9488' },
    { name: t('Blue'), color: '#2563eb' },
    { name: 'Indigo', color: '#4f46e5' },
    { name: t('Purple'), color: '#7c3aed' },
    { name: t('Red'), color: '#dc2626' },
    { name: t('Pink'), color: '#db2777' },
];

/** Kies de huisstijlkleur van een omgeving: voorbeeldkleuren + vrije kleur. */
export function BrandColorPicker({
    value,
    onChange,
}: {
    value: string;
    onChange: (color: string) => void;
}) {
    return (
        <div className="flex flex-wrap items-center gap-2">
            {BRAND_PRESETS().map((p) => (
                <button
                    key={p.color}
                    type="button"
                    title={p.name}
                    onClick={() => onChange(p.color)}
                    className={cn(
                        'flex size-8 items-center justify-center rounded-full ring-offset-2 transition hover:scale-110',
                        value.toLowerCase() === p.color &&
                            'ring-2 ring-slate-900 dark:ring-white',
                    )}
                    style={{ backgroundColor: p.color }}
                >
                    {value.toLowerCase() === p.color && (
                        <Check className="size-4 text-white" />
                    )}
                </button>
            ))}
            <label
                className="ml-1 flex items-center gap-2 rounded-md border border-slate-300 px-2 py-1 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300"
                title={t('Custom colour')}
            >
                <input
                    type="color"
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    className="size-6 cursor-pointer rounded border-0 bg-transparent p-0"
                />
                <span className="font-mono">{value}</span>
            </label>
        </div>
    );
}

/** Kleine preview: logo-chevron + knop in de gekozen kleur. */
export function BrandPreview({ color }: { color: string }) {
    const light = `color-mix(in oklab, ${color}, white 18%)`;
    return (
        <div className="flex items-center gap-3 rounded-lg bg-navy p-3">
            <svg viewBox="0 0 240 212" className="h-auto w-7">
                <path
                    d="M14 2 H124 Q133 2 140 9 L228 97 Q237 106 228 115 L140 203 Q133 210 124 210 H8 Q2 210 6 205 L104 106 L10 7 Q6 2 14 2 Z"
                    style={{ fill: light }}
                />
                <path
                    d="M104 106 L176 168 L140 203 Q133 210 124 210 H8 Q2 210 6 205 Z"
                    style={{ fill: color }}
                />
            </svg>
            <span
                className="rounded-md px-3 py-1.5 text-xs font-medium text-white"
                style={{ backgroundColor: color }}
            >
                {t('New ticket')}
            </span>
            <span
                className="rounded-md px-2 py-1 text-xs font-semibold"
                style={{
                    backgroundColor: `color-mix(in oklab, ${color} 12%, white)`,
                    color,
                }}
            >
                {t('My tasks :count', { count: 3 })}
            </span>
        </div>
    );
}
