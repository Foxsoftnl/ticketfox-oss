import { Plus, Search, Users } from 'lucide-react';
import { useState } from 'react';
import { OperatorIcon } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Item = {
    key: string;
    url: string;
    name: string;
    description: string | null;
    source: string;
    kind: 'standard' | 'mine' | 'shared';
    owner: string | null;
    shared: boolean;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

const KINDS = (): { key: Item['kind'] | 'all'; label: string }[] => [
    { key: 'all', label: t('All reports') },
    { key: 'mine', label: t('My reports') },
    { key: 'shared', label: t('Shared reports') },
    { key: 'standard', label: t('Standard reports') },
];

/** Rapportenoverzicht ("Alle rapporten"): per module, standaard + eigen + gedeelde rapporten. */
export default function Reports({
    reports,
    sources,
    can,
}: {
    reports: Item[];
    sources: { value: string; label: string }[];
    can: { create: boolean };
}) {
    useTab({
        title: t('Reports'),
        subtitle: t('All reports'),
        icon: 'report',
    });
    const [q, setQ] = useState('');
    const [kind, setKind] = useState<Item['kind'] | 'all'>('all');
    const list = reports.filter(
        (r) =>
            (kind === 'all' || r.kind === kind) &&
            `${r.name} ${r.description ?? ''}`
                .toLowerCase()
                .includes(q.toLowerCase()),
    );
    const count = (k: Item['kind'] | 'all') =>
        k === 'all'
            ? reports.length
            : reports.filter((r) => r.kind === k).length;

    return (
        <div className="flex h-full min-h-0 text-[13px]">
            <aside className="w-56 shrink-0 border-r border-gray-200 bg-gray-50 p-3 dark:border-slate-700 dark:bg-slate-900/40">
                <ul className="space-y-0.5">
                    {KINDS().map((k) => (
                        <li key={k.key}>
                            <button
                                type="button"
                                onClick={() => setKind(k.key)}
                                className={cn(
                                    'flex w-full items-center rounded px-2 py-1.5 text-left hover:bg-gray-200/70 dark:hover:bg-slate-800',
                                    kind === k.key &&
                                        'bg-white font-semibold shadow-sm dark:bg-slate-800',
                                )}
                            >
                                {k.label}
                                <span className="ml-auto text-gray-500 tabular-nums">
                                    {count(k.key)}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            </aside>
            <main className="min-w-0 flex-1 overflow-y-auto p-5">
                <div className="mb-4 flex items-center gap-3">
                    <h1 className="text-lg font-semibold">{t('Reports')}</h1>
                    <div className="relative ml-4">
                        <Search className="absolute top-2 left-2 size-4 text-gray-400" />
                        <input
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder={t('Search reports…')}
                            className="h-8 w-72 rounded border border-gray-300 bg-white pr-2 pl-8 dark:border-slate-600 dark:bg-slate-800"
                        />
                    </div>
                    {can.create && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button size="sm" className="ml-auto">
                                    <Plus /> {t('New report')}
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                {sources.map((s) => (
                                    <DropdownMenuItem
                                        key={s.value}
                                        onSelect={() =>
                                            open(
                                                `/rapportages/nieuw?bron=${s.value}`,
                                            )
                                        }
                                    >
                                        {s.label}
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}
                </div>

                {sources.map((s) => {
                    const items = list.filter((r) => r.source === s.value);
                    if (!items.length) return null;
                    return (
                        <section key={s.value} className="mb-6">
                            <h2 className="mb-2 border-b border-gray-200 pb-1 font-semibold text-gray-700 dark:border-slate-700 dark:text-slate-300">
                                {s.label}
                            </h2>
                            <ul className="grid [grid-template-columns:repeat(auto-fill,minmax(300px,1fr))] gap-2">
                                {items.map((r) => (
                                    <li key={`${r.kind}-${r.key}`}>
                                        <button
                                            type="button"
                                            onClick={() => open(r.url)}
                                            className="flex h-full w-full items-start gap-3 rounded border border-gray-200 bg-white p-3 text-left hover:border-gray-400 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-500"
                                        >
                                            <OperatorIcon
                                                name="report"
                                                className="mt-0.5 size-4 shrink-0 text-gray-500"
                                            />
                                            <span className="min-w-0">
                                                <span className="block font-medium">
                                                    {r.name}
                                                </span>
                                                {r.description && (
                                                    <span className="mt-0.5 block text-[12px] text-gray-600 dark:text-slate-400">
                                                        {r.description}
                                                    </span>
                                                )}
                                                {r.kind !== 'standard' && (
                                                    <span className="mt-1 flex items-center gap-1 text-[12px] text-gray-500">
                                                        {r.kind === 'mine' ? (
                                                            r.shared ? (
                                                                <>
                                                                    <Users className="size-3" />{' '}
                                                                    {t(
                                                                        'Own report, shared',
                                                                    )}
                                                                </>
                                                            ) : (
                                                                t('Own report')
                                                            )
                                                        ) : (
                                                            t('Shared by :name', {
                                                                name:
                                                                    r.owner ??
                                                                    t('colleague'),
                                                            })
                                                        )}
                                                    </span>
                                                )}
                                            </span>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    );
                })}
                {list.length === 0 && (
                    <p className="text-gray-500">
                        {t('No reports found.')}
                    </p>
                )}
            </main>
        </div>
    );
}
