import { Head, Link } from '@inertiajs/react';
import { Crumbs, Empty } from './ui';
import { t } from '@/lib/i18n';

type Row = { id: number; title: string; date: string; snippet: string };

/** Nieuwsberichten (kennisitems als nieuws, openbaar in het portaal). */
export default function PortalNews({ rows }: { rows: Row[] }) {
    return (
        <>
            <Head title={t('News')} />
            <Crumbs items={[{ label: t('News') }]} />
            <h1 className="mb-5 text-2xl font-bold">{t('News')}</h1>
            {rows.length === 0 && (
                <Empty title={t('No news')}>
                    {t('There are no news items at the moment.')}
                </Empty>
            )}
            <ul className="max-w-3xl space-y-3">
                {rows.map((n) => (
                    <li key={n.id}>
                        <Link
                            href={`/portaal/kennis/${n.id}`}
                            className="group block rounded-xl border border-gray-200 bg-white p-4 hover:border-primary dark:border-slate-800 dark:bg-slate-900"
                        >
                            <span className="text-[12px] text-gray-500">
                                {n.date}
                            </span>
                            <span className="block text-[16px] font-semibold group-hover:text-primary">
                                {n.title}
                            </span>
                            <span className="mt-1 block text-[14px] text-gray-600 dark:text-slate-400">
                                {n.snippet}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </>
    );
}
