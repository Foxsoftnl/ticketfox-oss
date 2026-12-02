import { Head, router } from '@inertiajs/react';
import { ExternalLink, GripVertical, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { OperatorIcon } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { PortalIcon } from '@/components/portal-icons';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';
import { t, tc } from '@/lib/i18n';

type Row = {
    id: number;
    name: string;
    description: string | null;
    icon: string;
    active: boolean;
    forms: number;
    active_forms: number;
    for: string;
};
const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Diensten van de selfserviceportal als tegels, in de volgorde van het portaal (slepen om te ordenen). */
export default function PortalServices({
    rows,
    canCreate,
    canWrite: canWriteProp,
    archived,
    archivedCount,
}: {
    rows: Row[];
    canCreate: boolean;
    canWrite: boolean;
    archived: boolean;
    archivedCount: number;
}) {
    // Gearchiveerde diensten: alleen bekijken (en via de kaart herstellen/verwijderen), niet ordenen
    const canWrite = canWriteProp && !archived;
    useTab({
        title: t('Services'),
        subtitle: t('Self-service portal'),
        icon: 'portal',
    });
    const [list, setList] = useState(rows);
    const [drag, setDrag] = useState<number | null>(null);
    useEffect(() => setList(rows), [rows]);

    const drop = () => {
        setDrag(null);
        const ids = list.map((r) => r.id);
        if (ids.join() !== rows.map((r) => r.id).join())
            router.post(
                '/portaaldiensten/volgorde',
                { ids },
                { preserveScroll: true },
            );
    };
    const over = (id: number) => {
        if (drag === null || drag === id) return;
        const from = list.findIndex((r) => r.id === drag);
        const to = list.findIndex((r) => r.id === id);
        const next = [...list];
        next.splice(to, 0, next.splice(from, 1)[0]);
        setList(next);
    };

    return (
        <>
            <Head title={t('Self-service portal services')} />
            <div className="px-6 pt-4 pb-6">
                <div className="mb-1 flex items-center gap-3">
                    <h1 className="flex items-center gap-2 text-2xl font-bold">
                        <OperatorIcon
                            name="portal"
                            className="size-5 text-primary"
                        />
                        {t('Services and forms')}
                    </h1>
                    <div className="ml-auto flex items-center gap-2">
                        {(archivedCount > 0 || archived) && (
                            <label className="mr-2 flex items-center gap-1.5 text-[13px]">
                                <Checkbox
                                    checked={archived}
                                    onCheckedChange={(v) =>
                                        router.get(
                                            '/portaaldiensten',
                                            v === true
                                                ? { gearchiveerd: 1 }
                                                : {},
                                            {
                                                preserveScroll: true,
                                                replace: true,
                                            },
                                        )
                                    }
                                />
                                {t('Archived services (:count)', {
                                    count: archivedCount,
                                })}
                            </label>
                        )}
                        <Button
                            variant="outline"
                            onClick={() => window.open('/portaal', '_blank')}
                        >
                            <ExternalLink /> {t('View portal')}
                        </Button>
                        {canCreate && (
                            <Button
                                onClick={() => open('/portaaldiensten/nieuw')}
                            >
                                <Plus /> {t('New service')}
                            </Button>
                        )}
                    </div>
                </div>
                <p className="mb-4 text-[13px] text-gray-600 dark:text-slate-400">
                    {t(
                        'Each service is a tile on the portal home page. A service has forms that create a ticket or a simple change.',
                    )}
                    {canWrite && ` ${t('Drag tiles to set the order.')}`}
                </p>
                {list.length === 0 && archived && (
                    <div className="rounded-lg border border-dashed border-gray-300 p-10 text-center text-gray-500 dark:border-slate-700">
                        {t('No archived services.')}
                    </div>
                )}
                {list.length === 0 && !archived && (
                    <div className="rounded-lg border border-dashed border-gray-300 p-10 text-center text-gray-500 dark:border-slate-700">
                        {t(
                            'No services yet. Start with, for example, "Request hardware" or "Accounts and permissions".',
                        )}
                    </div>
                )}
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                    {list.map((r) => (
                        <div
                            key={r.id}
                            draggable={canWrite}
                            onDragStart={() => setDrag(r.id)}
                            onDragOver={(e) => (e.preventDefault(), over(r.id))}
                            onDragEnd={drop}
                            onClick={() => open(`/portaaldiensten/${r.id}`)}
                            className={cn(
                                'group relative flex cursor-pointer gap-3 rounded-lg border border-gray-300 bg-white p-4 hover:border-primary dark:border-slate-700 dark:bg-slate-900',
                                drag === r.id && 'opacity-40',
                                !r.active && 'opacity-60',
                            )}
                        >
                            <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-primary text-white">
                                <PortalIcon name={r.icon} className="size-6" />
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block truncate font-semibold">
                                    {r.name}
                                </span>
                                <span className="line-clamp-2 text-[12px] text-gray-600 dark:text-slate-400">
                                    {r.description || '—'}
                                </span>
                                <span className="mt-1.5 flex flex-wrap gap-1.5 text-[11px]">
                                    <span className="rounded bg-gray-100 px-1.5 py-0.5 dark:bg-slate-800">
                                        {tc(
                                            ':count form|:count forms',
                                            r.active_forms,
                                        )}
                                    </span>
                                    <span className="rounded bg-gray-100 px-1.5 py-0.5 dark:bg-slate-800">
                                        {r.for}
                                    </span>
                                    {archived && (
                                        <span className="rounded bg-gray-200 px-1.5 py-0.5 text-gray-700 dark:bg-slate-700 dark:text-slate-200">
                                            {t('Archived')}
                                        </span>
                                    )}
                                    {!r.active && !archived && (
                                        <span className="rounded bg-amber-100 px-1.5 py-0.5 text-amber-800">
                                            {t('Not visible')}
                                        </span>
                                    )}
                                </span>
                            </span>
                            {canWrite && (
                                <GripVertical className="absolute top-2 right-1.5 size-4 text-gray-300 opacity-0 group-hover:opacity-100" />
                            )}
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}
