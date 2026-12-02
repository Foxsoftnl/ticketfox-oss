import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { PortalIcon } from '@/components/portal-icons';
import { Crumbs, Empty } from './ui';
import { t } from '@/lib/i18n';

type Service = {
    id: number;
    name: string;
    description: string | null;
    icon: string;
};

/** Alle diensten als lijst. */
export default function PortalServices({ services }: { services: Service[] }) {
    return (
        <>
            <Head title={t('Services')} />
            <Crumbs items={[{ label: t('Services') }]} />
            <h1 className="mb-5 text-2xl font-bold">{t('Services')}</h1>
            {services.length === 0 && (
                <Empty title={t('There are no services yet.')} />
            )}
            <ul className="max-w-3xl space-y-2">
                {services.map((s) => (
                    <li key={s.id}>
                        <Link
                            href={`/portaal/diensten/${s.id}`}
                            className="group flex items-center gap-4 rounded-xl border border-gray-200 bg-white p-3 hover:border-primary dark:border-slate-800 dark:bg-slate-900"
                        >
                            <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-primary text-white">
                                <PortalIcon name={s.icon} className="size-5" />
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block font-semibold group-hover:text-primary">
                                    {s.name}
                                </span>
                                {s.description && (
                                    <span className="line-clamp-1 text-[13px] text-gray-600 dark:text-slate-400">
                                        {s.description}
                                    </span>
                                )}
                            </span>
                            <ChevronRight className="size-5 text-gray-400" />
                        </Link>
                    </li>
                ))}
            </ul>
        </>
    );
}
