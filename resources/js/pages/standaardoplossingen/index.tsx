import { Head } from '@inertiajs/react';
import { Lightbulb, Plus } from 'lucide-react';
import { useState } from 'react';
import { OperatorIcon } from '@/components/operator/icons';
import { ArchivedToggle } from '@/components/archive';
import { useTab } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Row = {
    id: number;
    name: string;
    category: string | null;
    subcategory: string | null;
    lines: number[];
    used: number;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Overzicht standaardoplossingen (Meldingenbeheer → Standaardoplossingen). */
export default function StandardSolutions({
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
        title: t('Standard solutions'),
        subtitle: t('Ticket management'),
        icon: 'ticket1',
    });
    const [q, setQ] = useState('');
    const th = 'px-2 py-1.5 text-left font-semibold';
    const list = rows.filter((r) =>
        [r.name, r.category, r.subcategory]
            .join(' ')
            .toLowerCase()
            .includes(q.toLowerCase()),
    );

    return (
        <>
            <Head title={t('Standard solutions')} />
            <div className="px-6 pt-4 pb-6">
                <div className="mb-3 flex items-center gap-3">
                    <h1 className="flex items-center gap-2 text-2xl">
                        <Lightbulb className="size-5 text-amber-500" />
                        <span className="font-bold">
                            {t('Standard solutions')}
                        </span>
                    </h1>
                    <input
                        className="ml-6 h-8 w-64 rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900"
                        placeholder={t('Search by name or category')}
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                    <span className="ml-auto" />
                    <ArchivedToggle
                        url="/standaardoplossingen"
                        archived={archived}
                        count={archivedCount}
                    />
                    {canCreate && (
                        <Button
                            className=""
                            onClick={() => open('/standaardoplossingen/nieuw')}
                        >
                            <Plus /> {t('New standard solution')}
                        </Button>
                    )}
                </div>
                <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <table className="tf-grid w-full table-fixed text-[13px]">
                        <thead className="bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <th className={cn(th, 'w-16')}>{t('Line')}</th>
                                <th className={th}>{t('Name')}</th>
                                <th className={cn(th, 'w-56')}>{t('Category')}</th>
                                <th className={cn(th, 'w-56')}>{t('Subcategory')}</th>
                                <th className={cn(th, 'w-24')}>{t('Used')}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {list.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-2 py-3 text-gray-500"
                                    >
                                        {t('No standard solutions.')}
                                    </td>
                                </tr>
                            )}
                            {list.map((r) => (
                                <tr
                                    key={r.id}
                                    className="cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60"
                                    onClick={() =>
                                        open(`/standaardoplossingen/${r.id}`)
                                    }
                                >
                                    <td className="px-2 py-1">
                                        <span className="inline-flex gap-0.5">
                                            {r.lines.map((l) => (
                                                <OperatorIcon
                                                    key={l}
                                                    name={
                                                        l === 2
                                                            ? 'ticket2'
                                                            : 'ticket1'
                                                    }
                                                    className="size-4 text-primary"
                                                />
                                            ))}
                                        </span>
                                    </td>
                                    <td className="truncate px-2 py-1 text-primary">
                                        {r.name}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.category ?? (
                                            <span className="text-gray-400">
                                                {t('All')}
                                            </span>
                                        )}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.subcategory ?? (
                                            <span className="text-gray-400">
                                                {t('All')}
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-2 py-1 tabular-nums">
                                        {r.used || ''}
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
