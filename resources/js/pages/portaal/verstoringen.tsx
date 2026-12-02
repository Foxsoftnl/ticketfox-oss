import { Head } from '@inertiajs/react';
import { CircleCheck, TriangleAlert } from 'lucide-react';
import { RichText } from '@/components/rich-editor';
import { AffectedButton, Crumbs } from './ui';
import { t } from '@/lib/i18n';

type Row = {
    id: number;
    number: string;
    subject: string;
    since: string;
    update: string;
    /** Omschrijving van de storing (opgemaakt) */
    request?: string;
    reported: { id: number; number: string } | null;
};

/** Verstoringen: gepubliceerde major meldingen. */
export default function PortalDisruptions({ rows }: { rows: Row[] }) {
    return (
        <>
            <Head title={t('Disruptions')} />
            <Crumbs items={[{ label: t('Disruptions') }]} />
            <h1 className="mb-5 text-2xl font-bold">{t('Disruptions')}</h1>
            {rows.length === 0 ? (
                <div className="flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 p-5 text-green-900 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200">
                    <CircleCheck className="size-6" />
                    <span>
                        <b>{t('Everything is working.')}</b>{' '}
                        {t('There are no known disruptions at the moment.')}
                    </span>
                </div>
            ) : (
                <ul className="space-y-3">
                    {rows.map((m) => (
                        <li
                            key={m.id}
                            className="rounded-xl border border-red-200 bg-white p-4 dark:border-red-900 dark:bg-slate-900"
                        >
                            <div className="flex items-start gap-3">
                                <TriangleAlert className="mt-0.5 size-5 shrink-0 text-red-600" />
                                <div className="min-w-0 flex-1">
                                    <p className="font-semibold">{m.subject}</p>
                                    <p className="text-[13px] text-gray-500">
                                        {t('Since :date', { date: m.since })}
                                    </p>
                                    {m.request && (
                                        <div className="mt-2 text-[14px] text-gray-700 dark:text-slate-300">
                                            <RichText
                                                className="tf-article"
                                                html={m.request}
                                            />
                                        </div>
                                    )}
                                    {m.update && (
                                        <div className="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-[14px] text-gray-700 dark:bg-slate-800 dark:text-slate-300">
                                            <span className="block text-[12px] font-semibold text-gray-500">
                                                {t('Latest update')}
                                            </span>
                                            {m.update}
                                        </div>
                                    )}
                                </div>
                                <AffectedButton major={m} />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
            <p className="mt-4 text-[13px] text-gray-500">
                {t(
                    'Affected by a disruption? Click "This affects me": we then know it affects you too and you will be notified when it is resolved.',
                )}
            </p>
        </>
    );
}
