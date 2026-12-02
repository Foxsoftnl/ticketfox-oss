import { router } from '@inertiajs/react';
import { Link2, Unlink } from 'lucide-react';
import { useState } from 'react';
import { LinkDialog } from '@/components/link-dialog';
import { Button } from '@/components/ui/button';
import { LinkedAppointments } from '@/components/linked-appointments';
import type { LinkedAppointment } from '@/components/linked-appointments';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type ActivityLinkRow = {
    id: number;
    number: string | null;
    title: string;
    url: string;
};
export type ActivityLinkSets = Record<
    'meldingen' | 'problemen' | 'wijzigingen' | 'kennis' | 'personen',
    ActivityLinkRow[]
>;

// [sleutel, label, resource, endpoint, titel van het koppelvenster]
const TABS = () =>
    [
        ['meldingen', t('Tickets'), 'meldingen', undefined, t('Link tickets to this activity')],
        ['problemen', t('Problems'), 'problemen', undefined, t('Link problems to this activity')],
        ['wijzigingen', t('Changes'), 'wijzigingen', undefined, t('Link changes to this activity')],
        ['kennis', t('Knowledge articles'), 'kennisitems', '/kennis/suggesties', t('Link knowledge articles to this activity')],
        ['personen', t('Persons'), 'personen', undefined, t('Link persons to this activity')],
    ] as const;

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Tabblad Koppelingen van een wijzigingsactiviteit (zoals bij de wijziging): per soort een lijst, koppelen en ontkoppelen. */
export function ActivityLinks({
    activityId,
    links,
    appointments = [],
    canWrite,
}: {
    activityId: number;
    links: ActivityLinkSets;
    /** Afspraken waaraan deze activiteit gekoppeld is (koppelen op de afspraak) */
    appointments?: LinkedAppointment[];
    canWrite: boolean;
}) {
    const [sub, setSub] = useState<keyof ActivityLinkSets | 'afspraken'>(
        'meldingen',
    );
    const [dialog, setDialog] = useState(false);
    const current = TABS().find((x) => x[0] === sub) ?? TABS()[0];
    const rows = sub === 'afspraken' ? [] : (links[sub] ?? []);
    return (
        <div className="px-6 py-3 text-[13px]">
            <nav className="mb-3 flex items-center gap-1 border-b border-gray-200 dark:border-slate-700">
                {TABS().map(([k, label]) => (
                    <button
                        key={k}
                        type="button"
                        onClick={() => setSub(k)}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
                            sub === k
                                ? 'border-primary text-primary'
                                : 'border-transparent text-gray-600',
                        )}
                    >
                        {label} ({links[k]?.length ?? 0})
                    </button>
                ))}
                <button
                    type="button"
                    onClick={() => setSub('afspraken')}
                    className={cn(
                        '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
                        sub === 'afspraken'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-gray-600',
                    )}
                >
                    Afspraken ({appointments.length})
                </button>
                {canWrite && sub !== 'afspraken' && (
                    <Button
                        size="sm"
                        className="mb-1 ml-auto"
                        onClick={() => setDialog(true)}
                    >
                        <Link2 /> {t('Link wizard')}
                    </Button>
                )}
            </nav>
            {sub === 'afspraken' && <LinkedAppointments rows={appointments} />}
            <ul
                className={cn(
                    'divide-y divide-gray-200 rounded border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900',
                    sub === 'afspraken' && 'hidden',
                )}
            >
                {rows.length === 0 && (
                    <li className="px-3 py-3 text-gray-500">
                        {t('Nothing linked yet.')}
                    </li>
                )}
                {rows.map((r) => (
                    <li
                        key={r.id}
                        className="flex items-center gap-3 px-3 py-1.5"
                    >
                        <button
                            type="button"
                            className="shrink-0 text-primary hover:underline"
                            onClick={() => open(r.url)}
                        >
                            {r.number ?? r.title}
                        </button>
                        {r.number && (
                            <span className="truncate">{r.title}</span>
                        )}
                        {canWrite && (
                            <button
                                type="button"
                                title={t('Unlink')}
                                className="ml-auto rounded p-1 text-gray-500 hover:bg-gray-200 dark:hover:bg-slate-800"
                                onClick={() =>
                                    router.delete(
                                        `/activiteiten/${activityId}/koppelingen/${sub}/${r.id}`,
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <Unlink className="size-3.5" />
                            </button>
                        )}
                    </li>
                ))}
            </ul>
            <LinkDialog
                open={dialog}
                onOpenChange={setDialog}
                title={current[4]}
                resource={current[2]}
                endpoint={current[3]}
                exclude={rows.map((r) => r.id)}
                onLink={(ids) => {
                    setDialog(false);
                    router.post(
                        `/activiteiten/${activityId}/koppelingen/${sub}`,
                        { ids },
                        { preserveScroll: true },
                    );
                }}
            />
        </div>
    );
}
