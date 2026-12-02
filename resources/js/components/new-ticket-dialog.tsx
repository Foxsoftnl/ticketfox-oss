import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import { t } from '@/lib/i18n';
const PARTS = [
    {
        key: 'aanmelder',
        get label() {
            return t('Copy requester details');
        },
    },
    {
        key: 'aanvraag',
        get label() {
            return t('Copy request');
        },
    },
    {
        key: 'actie',
        get label() {
            return t('Copy data from the action field');
        },
    },
    {
        key: 'overig',
        get label() {
            return t('Copy other details');
        },
        get help() {
            return t('Brief description, type/category, object, planning and operator (group). Status is never copied.');
        },
    },
] as const;

type PartKey = (typeof PARTS)[number]['key'];

const STORAGE = 'tf:new-ticket-copy';
/** Tekst uit het actieveld gaat via sessionStorage mee naar de nieuwe kaart (kan lang zijn en is nog niet opgeslagen). */
export const COPY_ACTION_KEY = 'tf:copy-action';

/**
 * Venster "Nieuwe melding" (Aanmaken → Melding, Alt+N): kies wat er van deze melding mee moet.
 * Handig bij twee telefoontjes na elkaar over hetzelfde probleem. De laatste keuze wordt onthouden.
 */
export function NewTicketDialog({
    open,
    onOpenChange,
    ticketId,
    actionHtml,
    canPartial = false,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    ticketId: number;
    actionHtml: string;
    /** Tweedelijns melding (geen deelmelding): ook "Deelmelding" aanbieden */
    canPartial?: boolean;
}) {
    const [parts, setParts] = useState<Set<PartKey>>(() => {
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE) ?? 'null');
            if (Array.isArray(saved)) return new Set(saved as PartKey[]);
        } catch {
            /* standaard */
        }
        return new Set<PartKey>(['aanmelder']);
    });

    const toggle = (k: PartKey, on: boolean) => {
        const next = new Set(parts);
        if (on) next.add(k);
        else next.delete(k);
        setParts(next);
        localStorage.setItem(STORAGE, JSON.stringify([...next]));
    };

    const create = (line: 1 | 2, partial = false) => {
        const mee = [...parts].filter((p) => p !== 'actie');
        const withAction =
            parts.has('actie') &&
            actionHtml.replace(/<[^>]*>/g, '').trim() !== '';
        if (withAction) sessionStorage.setItem(COPY_ACTION_KEY, actionHtml);
        const qs = new URLSearchParams({
            lijn: String(line),
            kopie: String(ticketId),
            mee: mee.join(','),
        });
        if (withAction) qs.set('actie', '1');
        // Deelmelding van deze melding: altijd tweedelijns, nummer hoofdmelding-n
        if (partial) qs.set('deel', String(ticketId));
        onOpenChange(false);
        window.dispatchEvent(
            new CustomEvent('tf:open', {
                detail: `/meldingen/nieuw?${qs.toString()}`,
            }),
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-lg">
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {t('New ticket')}
                    </DialogTitle>
                </DialogHeader>
                <div className="min-w-0 space-y-2 px-5 py-4 text-sm">
                    {PARTS.map((p) => (
                        <label
                            key={p.key}
                            className="flex items-start gap-2"
                            title={'help' in p ? p.help : undefined}
                        >
                            <Checkbox
                                className="mt-0.5"
                                checked={parts.has(p.key)}
                                onCheckedChange={(v) =>
                                    toggle(p.key, v === true)
                                }
                            />
                            <span>
                                {p.label}
                                {'help' in p && (
                                    <span className="block text-xs text-gray-500">
                                        {p.help}
                                    </span>
                                )}
                            </span>
                        </label>
                    ))}
                </div>
                <DialogFooter className="flex-wrap gap-2 border-t border-gray-200 px-5 py-3 dark:border-slate-700">
                    <Button size="sm" autoFocus onClick={() => create(1)}>
                        {t('First-line ticket')}
                    </Button>
                    <Button size="sm" onClick={() => create(2)}>
                        {t('Second-line ticket')}
                    </Button>
                    {canPartial && (
                        <Button
                            size="sm"
                            title={t('Part of this ticket for another group (number of this ticket + sequence number)')}
                            onClick={() => create(2, true)}
                        >
                            {t('Sub-ticket')}
                        </Button>
                    )}
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('Cancel')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
