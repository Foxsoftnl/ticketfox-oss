import { useCallback, useRef, useState } from 'react';
import { OptionComplete } from '@/components/fields/inline-complete';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/** reason = vrije tekst (toelichting), reasonId = waarde uit de opzoeklijst Reden voor tijdregistratie */
export type TimeAnswer =
    | { minutes: number; reason: string; reasonId: number | null }
    | 'skip'
    | null;

type Ask = {
    required: boolean;
    reason: boolean;
    moment: string;
    /** Opzoeklijst Reden voor tijdregistratie; leeg = alleen vrije tekst */
    reasons?: { value: number; label: string }[];
};

const QUICK = [5, 15, 30, 60];

/**
 * Bestede tijd vragen bij opslaan (Instellingen → Meldingenbeheer → Bestede tijd), als venster in het tabblad:
 * `const { askTime, timeDialog } = useTimeSpent()`; `await askTime({ required, reason, moment })` geeft
 * {minutes, reason}, 'skip' (overgeslagen) of null (geannuleerd).
 */
export function useTimeSpent() {
    const [opts, setOpts] = useState<Ask | null>(null);
    const [minutes, setMinutes] = useState('');
    const [reason, setReason] = useState('');
    const [reasonId, setReasonId] = useState<number | null>(null);
    const [tried, setTried] = useState(false);
    const resolver = useRef<((a: TimeAnswer) => void) | null>(null);

    const askTime = useCallback(
        (o: Ask) =>
            new Promise<TimeAnswer>((resolve) => {
                resolver.current?.(null);
                resolver.current = resolve;
                setMinutes('');
                setReason('');
                setReasonId(null);
                setTried(false);
                setOpts(o);
            }),
        [],
    );

    const done = (a: TimeAnswer) => {
        resolver.current?.(a);
        resolver.current = null;
        setOpts(null);
    };
    const value = Math.max(0, Math.min(6000, parseInt(minutes, 10) || 0));
    const save = () => {
        if (value <= 0) {
            setTried(true);
            return;
        }
        done({ minutes: value, reason: reason.trim(), reasonId });
    };

    const timeDialog = (
        <Dialog open={!!opts} onOpenChange={(o) => !o && done(null)}>
            <DialogContent
                className="sm:max-w-md"
                onKeyDown={(e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        save();
                    }
                }}
            >
                <DialogHeader>
                    <DialogTitle>{t('Time spent')}</DialogTitle>
                </DialogHeader>
                <p className="text-sm text-gray-700 dark:text-slate-300">
                    {t('How much time have you spent on this ticket?')}
                </p>
                <div className="flex flex-wrap items-center gap-1.5">
                    {QUICK.map((m) => (
                        <button
                            key={m}
                            type="button"
                            onClick={() => setMinutes(String(m))}
                            className={cn(
                                'h-8 rounded border border-gray-300 px-3 text-[13px] hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800',
                                value === m &&
                                    'border-primary bg-brand-soft font-medium',
                            )}
                        >
                            {t(':minutes min', { minutes: m })}
                        </button>
                    ))}
                    <label className="ml-1 flex items-center gap-1.5 text-[13px]">
                        <input
                            autoFocus
                            type="number"
                            min={1}
                            max={6000}
                            value={minutes}
                            onChange={(e) => setMinutes(e.target.value)}
                            aria-label={t('Minutes')}
                            className={cn(
                                'h-8 w-20 rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900',
                                tried && value <= 0 && 'border-red-500',
                            )}
                        />
                        {t('minutes')}
                    </label>
                </div>
                {opts?.reason && !!opts.reasons?.length && (
                    <div className="grid gap-1 text-sm">
                        <span className="text-gray-600 dark:text-slate-400">
                            {t('Reason')}
                        </span>
                        <OptionComplete
                            value={reasonId}
                            options={opts.reasons}
                            onChange={setReasonId}
                        />
                    </div>
                )}
                {opts?.reason && (
                    <label className="grid gap-1 text-sm">
                        <span className="text-gray-600 dark:text-slate-400">
                            {opts.reasons?.length
                                ? t('Explanation (optional)')
                                : t('Reason')}
                        </span>
                        <input
                            value={reason}
                            maxLength={250}
                            onChange={(e) => setReason(e.target.value)}
                            className="h-8 rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900"
                        />
                    </label>
                )}
                {tried && value <= 0 && (
                    <p className="text-[13px] text-red-600">
                        {t('Fill in the time spent.')}
                    </p>
                )}
                <DialogFooter>
                    <Button variant="outline" onClick={() => done(null)}>
                        {t('Cancel')}
                    </Button>
                    {!opts?.required && (
                        <Button variant="outline" onClick={() => done('skip')}>
                            {t('Skip')}
                        </Button>
                    )}
                    <Button onClick={save}>{t('Save')}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );

    return { askTime, timeDialog };
}
