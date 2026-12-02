import { router } from '@inertiajs/react';
import { Bug, ExternalLink } from 'lucide-react';
import { useConfirm } from '@/components/confirm-dialog';
import { LinkDialog } from '@/components/link-dialog';
import { RichText } from '@/components/rich-editor';

import { t } from '@/lib/i18n';
export type TicketProblem = {
    id: number;
    number: string;
    subject: string;
    status: string | null;
    known_error: boolean;
    workaround: string | null;
    closed: boolean;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/**
 * Op de melding: het gekoppelde probleem. Regel 1 "Probleem: P2611 001" met open-icoon,
 * regel 2 de korte omschrijving, daaronder de workaround (bekende fout) met "Workaround als actie".
 * Ontkoppelen gaat via het tabblad Koppelingen.
 */
export function ProblemBlock({
    problem,
    canWrite,
    onUseWorkaround,
}: {
    problem: TicketProblem;
    canWrite: boolean;
    /** Workaround als actie op de melding zetten */
    onUseWorkaround?: (html: string) => void;
}) {
    return (
        <div className="mb-3 rounded border border-gray-300 bg-gray-50 px-3 py-2 text-[13px] dark:border-slate-700 dark:bg-slate-900">
            <div className="flex items-center gap-1.5">
                <Bug className="size-4 shrink-0 text-gray-500" />
                <span className="text-gray-600 dark:text-slate-400">
                    {t('Problem:')}
                </span>
                <span className="font-semibold">{problem.number}</span>
                <button
                    type="button"
                    tabIndex={-1}
                    title={t('Open problem')}
                    onClick={() => open(`/problemen/${problem.id}`)}
                    className="ml-auto rounded p-1 text-gray-500 hover:text-primary"
                >
                    <ExternalLink className="size-3.5" />
                </button>
            </div>
            <div className="truncate">{problem.subject}</div>
            {problem.workaround && (
                <div className="mt-2 border-t border-gray-200 pt-2 dark:border-slate-700">
                    <div className="mb-0.5 flex items-center text-[12px] font-semibold text-gray-600 dark:text-slate-400">
                        {t('Workaround')}
                        {canWrite && onUseWorkaround && (
                            <button
                                type="button"
                                className="ml-auto font-medium text-primary hover:underline"
                                onClick={() =>
                                    onUseWorkaround(problem.workaround!)
                                }
                            >
                                {t('Workaround as action')}
                            </button>
                        )}
                    </div>
                    <RichText html={problem.workaround} />
                </div>
            )}
        </div>
    );
}

/** "Koppelen aan probleem…": zoeken in de problemen en één kiezen. */
export function LinkProblemDialog({
    ticketId,
    open: isOpen,
    onOpenChange,
}: {
    ticketId: number;
    open: boolean;
    onOpenChange: (o: boolean) => void;
}) {
    return (
        <LinkDialog
            open={isOpen}
            onOpenChange={onOpenChange}
            title={t('Link to problem')}
            resource="problemen"
            single
            exclude={[]}
            onLink={(ids) =>
                ids[0] &&
                router.post(
                    `/meldingen/${ticketId}/probleem`,
                    { problem_id: ids[0] },
                    { preserveScroll: true },
                )
            }
        />
    );
}
