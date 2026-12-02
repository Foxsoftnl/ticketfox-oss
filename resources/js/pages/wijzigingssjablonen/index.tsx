import { Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { OperatorIcon } from '@/components/operator/icons';
import { ArchivedToggle } from '@/components/archive';
import { useTab } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

type Row = { id: number; name: string; kind: string; activities: number };
const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Overzicht wijzigingssjablonen. */
export default function ChangeTemplates({
    rows,
    canCreate,
    archived,
    archivedCount,
}: {
    rows: Row[];
    canCreate: boolean;
    archived: boolean;
    archivedCount: number;
}) {
    useTab({
        title: t('Change templates'),
        subtitle: t('Change management'),
        icon: 'change',
    });
    const th = 'px-2 py-1.5 text-left font-semibold';
    return (
        <>
            <Head title={t('Change templates')} />
            <div className="px-6 pt-4 pb-6">
                <div className="mb-3 flex items-center gap-3">
                    <h1 className="flex items-center gap-2 text-2xl font-bold">
                        <OperatorIcon
                            name="change"
                            className="size-5 text-primary"
                        />{' '}
                        {t('Change templates')}
                    </h1>
                    <span className="ml-auto" />
                    <ArchivedToggle
                        url="/wijzigingssjablonen"
                        archived={archived}
                        count={archivedCount}
                    />
                    {canCreate && (
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                onClick={() =>
                                    open(
                                        '/wijzigingssjablonen/nieuw?soort=eenvoudig',
                                    )
                                }
                            >
                                <Plus /> {t('Simple template')}
                            </Button>
                            <Button
                                onClick={() =>
                                    open('/wijzigingssjablonen/nieuw')
                                }
                            >
                                <Plus /> {t('Extended template')}
                            </Button>
                        </div>
                    )}
                </div>
                <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <table className="tf-grid w-full table-fixed text-[13px]">
                        <thead className="bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <th className={th}>{t('Name')}</th>
                                <th className={`${th} w-48`}>{t('Type')}</th>
                                <th className={`${th} w-32`}>{t('Activities')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={3}
                                        className="px-2 py-3 text-gray-500"
                                    >
                                        {t(
                                            'No templates yet. A template sets the type, category, request and the fixed activities per phase.',
                                        )}
                                    </td>
                                </tr>
                            )}
                            {rows.map((r) => (
                                <tr
                                    key={r.id}
                                    className="cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60"
                                    onClick={() =>
                                        open(`/wijzigingssjablonen/${r.id}`)
                                    }
                                >
                                    <td className="truncate px-2 py-1 text-primary">
                                        {r.name}
                                    </td>
                                    <td className="px-2 py-1">
                                        {r.kind === 'extended'
                                            ? t('Extended change')
                                            : t('Simple change')}
                                    </td>
                                    <td className="px-2 py-1 tabular-nums">
                                        {r.activities}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
