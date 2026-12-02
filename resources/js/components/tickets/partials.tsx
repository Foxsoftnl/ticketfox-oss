import { Plus } from 'lucide-react';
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
export type PartialRow = {
    id: number;
    number: string;
    subject: string;
    caller: string | null;
    status: string | null;
    operator: string | null;
    group: string | null;
    completed: boolean;
    deadline: string | null;
    overdue: boolean;
    category: string | null;
    impact: string | null;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/**
 * Tabblad Deelmeldingen op een tweedelijns melding: lijst van de deelmeldingen en "Nieuwe deelmelding"
 * (opent een nieuwe kaart met aanmelder, object en categorie van deze melding).
 */
export function PartialsTab({
    ticketId,
    rows,
    canCreate,
    onCreate,
}: {
    ticketId: number;
    rows: PartialRow[];
    canCreate: boolean;
    /** Opent Aanmaken → Melding, waar je Deelmelding kiest */
    onCreate: () => void;
}) {
    const done = rows.filter((r) => r.completed).length;
    const th = 'px-2 py-1.5 text-left font-semibold';
    const td = 'truncate px-2 py-1';
    return (
        <div className="px-6 py-3 text-[13px]">
            <div className="mb-3 flex items-center gap-3">
                <span className="text-gray-600 dark:text-slate-400">
                    {rows.length === 0
                        ? t('No sub-tickets yet. Split this ticket if other groups need to do part of it.')
                        : t(':done of :total resolved', { done, total: rows.length })}
                </span>
                {canCreate && (
                    <Button
                        size="sm"
                        className="ml-auto"
                        title={t('Via Create → Ticket → Sub-ticket')}
                        onClick={onCreate}
                    >
                        <Plus /> {t('New sub-ticket')}
                    </Button>
                )}
            </div>
            {rows.length > 0 && (
                <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <table className="tf-grid w-full table-fixed">
                        <thead className="bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <th className={cn(th, 'w-36')}>
                                    {t('Ticket number')}
                                </th>
                                <th className={th}>{t('Brief description')}</th>
                                <th className={cn(th, 'w-40')}>
                                    {t('Operator group')}
                                </th>
                                <th className={cn(th, 'w-36')}>{t('Operator')}</th>
                                <th className={cn(th, 'w-32')}>{t('Status')}</th>
                                <th className={cn(th, 'w-16')}>{t('Resolved')}</th>
                                <th className={cn(th, 'w-36')}>{t('Target date')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((r) => (
                                <tr
                                    key={r.id}
                                    onClick={() => open(`/meldingen/${r.id}`)}
                                    className={cn(
                                        'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                        r.completed && 'text-gray-500',
                                    )}
                                >
                                    <td className={cn(td, 'text-primary')}>
                                        {r.number}
                                    </td>
                                    <td className={td}>{r.subject}</td>
                                    <td className={td}>{r.group}</td>
                                    <td className={td}>{r.operator}</td>
                                    <td className={td}>{r.status}</td>
                                    <td className={td}>
                                        {r.completed ? t('Yes') : t('No')}
                                    </td>
                                    <td
                                        className={cn(
                                            td,
                                            r.overdue &&
                                                !r.completed &&
                                                'font-semibold text-red-600',
                                        )}
                                    >
                                        {r.deadline}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}

/** Waarschuwing bij gereed-/afmelden van een melding waarvan nog deelmeldingen open staan. */
export function OpenPartialsDialog({
    open: isOpen,
    rows,
    onCancel,
    onConfirm,
}: {
    open: boolean;
    rows: PartialRow[];
    onCancel: () => void;
    onConfirm: () => void;
}) {
    return (
        <Dialog open={isOpen} onOpenChange={(o) => !o && onCancel()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{t('There are still open sub-tickets')}</DialogTitle>
                </DialogHeader>
                <div className="space-y-2 text-sm">
                    <p>
                        {rows.length === 1
                            ? t('This sub-ticket is not resolved yet:')
                            : t('These :count sub-tickets are not resolved yet:', { count: rows.length })}
                    </p>
                    <ul className="max-h-40 space-y-0.5 overflow-auto">
                        {rows.map((r) => (
                            <li key={r.id}>
                                <span className="font-medium">{r.number}</span>{' '}
                                {r.subject}
                                {r.group && (
                                    <span className="text-gray-500">
                                        {' '}
                                        · {r.group}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                    <p className="text-gray-600">
                        {t('Do you still want to resolve the ticket? The sub-tickets remain open.')}
                    </p>
                </div>
                <DialogFooter className="gap-2">
                    <Button variant="outline" autoFocus onClick={onCancel}>
                        {t('Cancel')}
                    </Button>
                    <Button onClick={onConfirm}>{t('Resolve anyway')}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
