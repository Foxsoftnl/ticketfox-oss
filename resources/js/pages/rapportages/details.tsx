import { useState } from 'react';
import { useTab } from '@/components/operator/tabs';
import { t } from '@/lib/i18n';

type Row = { id: number; number: string; subject: string | null; url: string };

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Doorklikken vanuit een rapport: de kaarten achter een staaf of getal. */
export default function ReportDetails({
    title,
    context,
    source,
    rows,
}: {
    title: string;
    context: string[];
    source: string;
    rows: Row[];
}) {
    useTab({
        title: context.length ? context.join(' · ') : title,
        subtitle: title,
        icon: 'report',
    });
    const [q, setQ] = useState('');
    const list = rows.filter((r) =>
        `${r.number} ${r.subject ?? ''}`
            .toLowerCase()
            .includes(q.toLowerCase()),
    );
    return (
        <div className="h-full overflow-y-auto p-5 text-[13px]">
            <div className="mb-3 flex flex-wrap items-center gap-3">
                <div>
                    <h1 className="text-lg font-semibold">{title}</h1>
                    <p className="text-gray-600 dark:text-slate-400">
                        {source}
                        {context.map((c) => ` · ${c}`)} ·{' '}
                        {t(':count cards', {
                            count: `${rows.length}${rows.length >= 500 ? '+' : ''}`,
                        })}
                    </p>
                </div>
                <input
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder={t('Search…')}
                    className="ml-auto h-8 w-64 rounded border border-gray-300 bg-white px-2 dark:border-slate-600 dark:bg-slate-800"
                />
            </div>
            <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                <table className="tf-grid w-full table-fixed">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <th className="w-40 px-2 py-1.5 text-left font-semibold">
                                {t('Number')}
                            </th>
                            <th className="px-2 py-1.5 text-left font-semibold">
                                {t('Description')}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {list.map((r) => (
                            <tr
                                key={r.id}
                                className="cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60"
                                onClick={() => open(r.url)}
                            >
                                <td className="truncate px-2 py-1 text-primary">
                                    {r.number}
                                </td>
                                <td className="truncate px-2 py-1">
                                    {r.subject}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
