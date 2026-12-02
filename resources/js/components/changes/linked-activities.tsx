import { t } from '@/lib/i18n';
export type LinkedActivity = {
    id: number;
    number: string;
    subject: string;
    done: boolean;
    change: { id: number; number: string; subject: string } | null;
    url: string;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/**
 * Wijzigingsactiviteiten die aan deze kaart gekoppeld zijn (koppelen gebeurt op de activiteit: Koppelingen).
 * Nummer opent de activiteit, het wijzigingsnummer de wijziging.
 */
export function LinkedActivities({ rows }: { rows: LinkedActivity[] }) {
    return (
        <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white text-[13px] dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
            {rows.length === 0 && (
                <li className="px-3 py-3 text-gray-500">
                    {t('No activities linked yet. You link them on the activity itself (Links tab).')}
                </li>
            )}
            {rows.map((a) => (
                <li key={a.id} className="flex items-center gap-3 px-3 py-1.5">
                    <button
                        type="button"
                        className="shrink-0 text-primary hover:underline"
                        onClick={() => open(a.url)}
                    >
                        {a.number}
                    </button>
                    <span className="truncate">{a.subject}</span>
                    {a.change && (
                        <button
                            type="button"
                            className="ml-auto shrink-0 text-gray-500 hover:text-primary hover:underline"
                            onClick={() => open(`/wijzigingen/${a.change!.id}`)}
                        >
                            {a.change.number}
                        </button>
                    )}
                    <span
                        className={
                            'shrink-0 rounded px-1.5 text-[11px] ' +
                            (a.done
                                ? 'bg-gray-100 text-gray-600 dark:bg-slate-800 dark:text-slate-300'
                                : 'bg-green-50 text-green-700')
                        }
                    >
                        {a.done ? t('Resolved') : t('Open (status)')}
                    </span>
                </li>
            ))}
        </ul>
    );
}
