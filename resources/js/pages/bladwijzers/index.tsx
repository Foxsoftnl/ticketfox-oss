import { Head, router } from '@inertiajs/react';
import { Search, Star } from 'lucide-react';
import { useMemo, useState } from 'react';
import { OperatorIcon } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { SortableTh, useClientSort } from '@/components/sortable-th';
import { t, tc } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Row = {
    id: number;
    url: string;
    line: number;
    number: string;
    subject: string;
    caller: string | null;
    status: string | null;
    operator: string | null;
    deadline: string | null;
    overdue: boolean;
    done: boolean;
    archived: boolean;
    major: boolean;
    since: string;
    /** Soort kaart en het adres om de ster uit te zetten */
    kind: 'ticket' | 'change' | 'problem';
    toggle: string;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Mijn bladwijzers: meldingen, wijzigingen en problemen waaraan je een ster gaf (ster op de kaart = toevoegen/verwijderen). */
export default function Bookmarks({ rows }: { rows: Row[] }) {
    useTab({
        title: t('My bookmarks'),
        subtitle: t('Overview'),
        icon: 'bookmark',
    });
    const [q, setQ] = useState('');
    const filtered = useMemo(() => {
        const term = q.trim().toLowerCase().replace(/\s/g, '');
        if (!term) return rows;
        return rows.filter((r) =>
            [r.number, r.subject, r.caller, r.status, r.operator]
                .join(' ')
                .toLowerCase()
                .replace(/\s/g, '')
                .includes(term),
        );
    }, [rows, q]);
    const { rows: sorted, sort, setSort } = useClientSort(filtered);
    const th = 'px-2 py-1.5 text-left font-semibold';

    return (
        <>
            <Head title={t('My bookmarks')} />
            <div className="flex h-full flex-col px-6 pt-4 pb-6">
                <div className="mb-3 flex items-center gap-3">
                    <h1 className="text-2xl">{t('My bookmarks')}</h1>
                    <span className="text-sm text-gray-500">
                        {tc(':count ticket|:count tickets', rows.length)}
                    </span>
                    <div className="relative ml-auto">
                        <Search className="absolute top-2 left-2 size-4 text-gray-400" />
                        <input
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder={t('Search bookmarks…')}
                            className="h-8 w-72 rounded border border-gray-300 bg-white pr-2 pl-8 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                        />
                    </div>
                </div>
                <div className="min-h-0 flex-1 overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <table className="tf-grid w-full table-fixed text-[13px]">
                        <thead className="sticky top-0 z-10 bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <th className={cn(th, 'w-9')} />
                                <th className={cn(th, 'w-12')}>{t('Line')}</th>
                                <SortableTh
                                    label={t('Ticket number')}
                                    sortKey="number"
                                    sort={sort}
                                    onSort={setSort}
                                    className={cn(th, 'w-32')}
                                />
                                <SortableTh
                                    label={t('Brief description')}
                                    sortKey="subject"
                                    sort={sort}
                                    onSort={setSort}
                                    className={th}
                                />
                                <SortableTh
                                    label={t('Requester')}
                                    sortKey="caller"
                                    sort={sort}
                                    onSort={setSort}
                                    className={cn(th, 'w-44')}
                                />
                                <SortableTh
                                    label={t('Status')}
                                    sortKey="status"
                                    sort={sort}
                                    onSort={setSort}
                                    className={cn(th, 'w-36')}
                                />
                                <SortableTh
                                    label={t('Operator')}
                                    sortKey="operator"
                                    sort={sort}
                                    onSort={setSort}
                                    className={cn(th, 'w-44')}
                                />
                                <SortableTh
                                    label={t('Target date')}
                                    sortKey="deadline"
                                    sort={sort}
                                    onSort={setSort}
                                    className={cn(th, 'w-36')}
                                />
                                <SortableTh
                                    label={t('Bookmarked since')}
                                    sortKey="since"
                                    sort={sort}
                                    onSort={setSort}
                                    className={cn(th, 'w-36')}
                                />
                            </tr>
                        </thead>
                        <tbody>
                            {sorted.map((r) => (
                                <tr
                                    key={`${r.kind}-${r.id}`}
                                    onDoubleClick={() => open(r.url)}
                                    className={cn(
                                        'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                        (r.done || r.archived) &&
                                            'text-gray-400 dark:text-slate-500',
                                    )}
                                >
                                    <td
                                        className="px-2 py-1"
                                        onClick={(e) => e.stopPropagation()}
                                    >
                                        <button
                                            type="button"
                                            title={t('Remove bookmark')}
                                            onClick={() =>
                                                router.post(
                                                    r.toggle,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className="text-amber-500 hover:text-gray-400"
                                        >
                                            <Star className="size-4 fill-current" />
                                        </button>
                                    </td>
                                    <td className="px-2 py-1">
                                        <OperatorIcon
                                            name={
                                                r.kind === 'change'
                                                    ? 'change'
                                                    : r.kind === 'problem'
                                                      ? 'problem'
                                                      : r.line === 2
                                                        ? 'ticket2'
                                                        : 'ticket1'
                                            }
                                            className="size-4 text-primary"
                                        />
                                    </td>
                                    <td className="px-2 py-1">
                                        <button
                                            type="button"
                                            className="text-primary tabular-nums hover:underline"
                                            onClick={() => open(r.url)}
                                        >
                                            {r.number}
                                        </button>
                                    </td>
                                    <td
                                        className="truncate px-2 py-1"
                                        onClick={() => open(r.url)}
                                    >
                                        {r.subject}
                                        {r.major && (
                                            <span className="ml-2 rounded bg-red-100 px-1.5 text-[11px] font-semibold text-red-700">
                                                {t('Major')}
                                            </span>
                                        )}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.caller}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.status}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.operator}
                                    </td>
                                    <td
                                        className={cn(
                                            'truncate px-2 py-1 tabular-nums',
                                            r.overdue &&
                                                !r.done &&
                                                'font-semibold text-red-600',
                                        )}
                                    >
                                        {r.deadline}
                                    </td>
                                    <td className="truncate px-2 py-1 tabular-nums">
                                        {r.since}
                                    </td>
                                </tr>
                            ))}
                            {sorted.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={9}
                                        className="px-4 py-10 text-center text-gray-500"
                                    >
                                        {rows.length
                                            ? t('Nothing found.')
                                            : t('No bookmarks yet. Star a ticket (☆ at the top of the card) to find it here.')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
