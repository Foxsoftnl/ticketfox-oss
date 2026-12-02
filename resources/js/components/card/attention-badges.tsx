import { AlertTriangle } from 'lucide-react';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type Attention = {
    name: string;
    color: string | null;
    /** 'persoon' of 'organisatie' (waar de attentie op staat) */
    source: string;
};

/**
 * Attentie van de aanmelder (Instellingen → Opzoeklijsten → Attentie), bv. "VIP": opvallend label met de kleur van
 * de waarde. Zonder kleur: neutraal met een waarschuwingsicoon.
 */
export function AttentionBadges({
    items,
    className,
}: {
    items?: Attention[] | null;
    className?: string;
}) {
    if (!items?.length) return null;
    return (
        <span className={cn('inline-flex flex-wrap gap-1', className)}>
            {items.map((a) => (
                <span
                    key={a.name}
                    title={t('Attention (:source)', { source: a.source })}
                    className="inline-flex items-center gap-1 rounded border px-1.5 py-px text-[12px] leading-5 font-semibold"
                    style={
                        a.color
                            ? {
                                  borderColor: a.color,
                                  color: a.color,
                                  backgroundColor: `${a.color}14`,
                              }
                            : undefined
                    }
                >
                    {!a.color && (
                        <AlertTriangle className="size-3 text-amber-600" />
                    )}
                    {a.name}
                </span>
            ))}
        </span>
    );
}

/**
 * Attentie als één gekleurd bolletje: bij meerdere attenties verdeeld in taartpunten (half om half, of drie of meer
 * stukken). Na 0,4 s hoveren een tooltip met alle attenties onder elkaar. Zonder kleur: oranje.
 */
export function AttentionDots({
    items,
    className,
}: {
    items?: Attention[] | null;
    className?: string;
}) {
    if (!items?.length) return null;
    const colors = items.map((a) => a.color || '#d97706');
    const step = 360 / colors.length;
    const background =
        colors.length === 1
            ? colors[0]
            : `conic-gradient(${colors.map((c, i) => `${c} ${i * step}deg ${(i + 1) * step}deg`).join(', ')})`;
    return (
        <TooltipProvider delayDuration={400}>
            <Tooltip>
                <TooltipTrigger asChild>
                    <span
                        tabIndex={0}
                        aria-label={t('Attention: :names', { names: items.map((a) => a.name).join(', ') })}
                        className={cn(
                            'inline-block size-3.5 shrink-0 cursor-default rounded-full ring-2 ring-white dark:ring-slate-900',
                            className,
                        )}
                        style={{ background }}
                    />
                </TooltipTrigger>
                <TooltipContent>
                    <div className="space-y-1">
                        {items.map((a) => (
                            <div
                                key={`${a.source}-${a.name}`}
                                className="flex items-center gap-1.5"
                            >
                                <span
                                    className="inline-block size-2.5 rounded-full"
                                    style={{
                                        backgroundColor: a.color || '#d97706',
                                    }}
                                />
                                {a.name}
                                <span className="opacity-70">({a.source})</span>
                            </div>
                        ))}
                    </div>
                </TooltipContent>
            </Tooltip>
        </TooltipProvider>
    );
}
