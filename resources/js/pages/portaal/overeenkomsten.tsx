import { Head, Link } from '@inertiajs/react';
import { FileSignature } from 'lucide-react';
import { card, primaryBtn } from './ui';
import { t } from '@/lib/i18n';

type Row = {
    id: number;
    title: string;
    status: 'to_sign' | 'signed' | 'ended';
    status_label: string;
    assets: string;
    signed_at: string | null;
    pdf: string | null;
};

/** Selfserviceportal: mijn overeenkomsten (bv. bruikleen van een laptop). */
export default function PortalAgreements({
    agreements,
}: {
    agreements: Row[];
}) {
    return (
        <>
            <Head title={t('Agreements')} />
            <section className={card}>
                <h1 className="mb-4 flex items-center gap-2 text-xl font-bold">
                    <FileSignature className="size-5" /> {t('Agreements')}
                </h1>
                {agreements.length === 0 ? (
                    <p className="text-[14px] text-gray-500">
                        {t('There are no agreements.')}
                    </p>
                ) : (
                    <ul className="divide-y divide-gray-200 dark:divide-slate-800">
                        {agreements.map((a) => (
                            <li
                                key={a.id}
                                className="flex flex-wrap items-center gap-3 py-3 text-[14px]"
                            >
                                <div className="min-w-0 flex-1">
                                    <div className="font-semibold">
                                        {a.title}
                                    </div>
                                    <div className="text-[13px] text-gray-500">
                                        {[
                                            a.assets,
                                            a.signed_at
                                                ? t('signed on :date', { date: a.signed_at })
                                                : a.status_label,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </div>
                                </div>
                                {a.status === 'to_sign' ? (
                                    <Link
                                        href={`/portaal/overeenkomsten/${a.id}`}
                                        className={primaryBtn}
                                    >
                                        {t('Sign agreement')}
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href={`/portaal/overeenkomsten/${a.id}`}
                                            className="text-primary hover:underline"
                                        >
                                            {t('View (link)')}
                                        </Link>
                                        {a.pdf && (
                                            <a
                                                href={`${a.pdf}?bekijken=1`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-primary hover:underline"
                                            >
                                                {t('Pdf')}
                                            </a>
                                        )}
                                    </>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </>
    );
}
