import { router, usePage } from '@inertiajs/react';
import type { VisitOptions } from '@inertiajs/core';
import { RotateCcw } from 'lucide-react';
import { useCallback, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { OptionComplete } from '@/components/fields/inline-complete';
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
/** Vinkje in een overzicht: alleen de gearchiveerde kaarten tonen (?gearchiveerd=1). Verborgen als er niets gearchiveerd is. */
export function ArchivedToggle({
    url,
    archived,
    count,
    label = t('Archived'),
}: {
    url: string;
    archived: boolean;
    count: number;
    label?: string;
}) {
    if (!archived && count === 0) return null;
    return (
        <label className="flex items-center gap-1.5 text-[13px]">
            <Checkbox
                checked={archived}
                onCheckedChange={(v) =>
                    router.get(url, v === true ? { gearchiveerd: 1 } : {}, {
                        preserveScroll: true,
                        replace: true,
                    })
                }
            />
            {label} ({count})
        </label>
    );
}

/** Balk bovenaan een gearchiveerde kaart met "De-archiveren" (POST naar restoreUrl). */
export function ArchivedBanner({
    date,
    reason,
    restoreUrl,
    canRestore,
    what = t('This card'),
}: {
    date: string | null;
    reason?: string | null;
    restoreUrl: string;
    canRestore: boolean;
    what?: string;
}) {
    if (!date) return null;
    return (
        <div className="mx-6 mt-3 flex items-center gap-3 rounded border border-gray-300 bg-gray-50 px-3 py-2 text-[13px] text-gray-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
            <span>
                {reason
                    ? t('Archived on :date · reason: :reason. :what is no longer offered anywhere.', { date, reason, what })
                    : t('Archived on :date. :what is no longer offered anywhere.', { date, what })}
            </span>
            {canRestore && (
                <Button
                    size="sm"
                    variant="outline"
                    className="ml-auto"
                    onClick={() =>
                        router.post(restoreUrl, {}, { preserveScroll: true })
                    }
                >
                    <RotateCcw /> {t('Unarchive')}
                </Button>
            )}
        </div>
    );
}

type ArchiveAsk = {
    url: string;
    /** Bv. "Melding M2611 001" of "deze dienst" */
    title?: string;
    message?: ReactNode;
    /** Extra velden bij het archiveren (bv. "ook de assets"), opgehaald op het moment van bevestigen */
    data?: () => Record<string, string | number | boolean | null>;
    options?: VisitOptions;
};

/**
 * Archiveren met reden: `const { archive, dialog } = useArchive()`, render `{dialog}` en roep
 * `archive({ url: '/assets/12/archiveren' })` aan. Het venster vraagt de reden uit de opzoeklijst "Reden voor
 * archiveren" en post die als archive_reason_id. De-archiveren gaat zonder venster.
 */
export function useArchive() {
    const reasons =
        (
            usePage().props as {
                archiveReasons?: { value: number; label: string }[];
            }
        ).archiveReasons ?? [];
    const [current, setCurrent] = useState<ArchiveAsk | null>(null);
    const [reason, setReason] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);
    const resolver = useRef<((ok: boolean) => void) | null>(null);

    const archive = useCallback(
        (ask: ArchiveAsk) =>
            new Promise<boolean>((resolve) => {
                resolver.current?.(false);
                resolver.current = resolve;
                setReason(null);
                setCurrent(ask);
            }),
        [],
    );
    const close = (ok: boolean) => {
        resolver.current?.(ok);
        resolver.current = null;
        setCurrent(null);
        setBusy(false);
    };
    const missing = reasons.length > 0 && !reason;
    const submit = () => {
        if (!current || missing || busy) return;
        setBusy(true);
        const opts = current.options ?? {};
        router.post(
            current.url,
            { ...current.data?.(), archive_reason_id: reason },
            {
                preserveScroll: true,
                ...opts,
                onFinish: (...args) => {
                    (
                        opts.onFinish as ((...a: unknown[]) => void) | undefined
                    )?.(...args);
                    close(true);
                },
            },
        );
    };

    const dialog = (
        <Dialog open={!!current} onOpenChange={(o) => !o && close(false)}>
            <DialogContent className="overflow-visible sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{current?.title ?? t('Archive')}</DialogTitle>
                </DialogHeader>
                {current?.message && (
                    <div className="text-sm text-gray-700 dark:text-slate-300">
                        {current.message}
                    </div>
                )}
                {reasons.length > 0 && (
                    <div
                        className="grid gap-1 text-sm"
                        onKeyDown={(e) =>
                            e.key === 'Enter' &&
                            reason &&
                            (e.preventDefault(), submit())
                        }
                    >
                        <span className="text-gray-600 dark:text-slate-400">
                            {t('Reason for archiving')}{' '}
                            <span className="text-red-600">*</span>
                        </span>
                        <OptionComplete
                            value={reason}
                            options={reasons}
                            onChange={setReason}
                            invalid={missing}
                        />
                    </div>
                )}
                <DialogFooter className="gap-2">
                    <Button variant="outline" onClick={() => close(false)}>
                        {t('Cancel')}
                    </Button>
                    <Button disabled={missing || busy} onClick={submit}>
                        {t('Archive')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );

    return { archive, dialog };
}

/** Label in de kop van een gearchiveerde kaart, met de reden (bv. "Gearchiveerd · Afgevoerd"). */
export function ArchivedBadge({ reason }: { reason?: string | null }) {
    return (
        <span
            className="shrink-0 rounded bg-gray-200 px-2 py-0.5 text-xs font-semibold whitespace-nowrap text-gray-700 dark:bg-slate-700 dark:text-slate-200"
            title={reason ? t('Reason for archiving: :reason', { reason }) : undefined}
        >
            {t('Archived')}{reason ? ` · ${reason}` : ''}
        </span>
    );
}
