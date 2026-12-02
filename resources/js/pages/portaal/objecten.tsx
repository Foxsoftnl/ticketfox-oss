import { Head, Link } from '@inertiajs/react';
import { MapPin, UserRound } from 'lucide-react';
import { AssetIcon } from '@/components/asset-icon';
import { Crumbs, Empty, card } from './ui';
import { t } from '@/lib/i18n';

type Row = {
    id: number;
    number: string;
    summary: string | null;
    type: string | null;
    icon: string | null;
    personal: boolean;
};

/** Mijn objecten: aan mij of aan mijn vestiging toegewezen. */
export default function PortalAssets({
    rows,
    location,
}: {
    rows: Row[];
    location: string | null;
}) {
    const mine = rows.filter((r) => r.personal);
    const loc = rows.filter((r) => !r.personal);
    const list = (items: Row[]) => (
        <ul className="grid gap-2 sm:grid-cols-2">
            {items.map((a) => (
                <li
                    key={a.id}
                    className="flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900"
                >
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary text-white">
                        {/* Icoon zoals ingesteld in de sjabloondesigner */}
                        <AssetIcon name={a.icon} className="size-5" />
                    </span>
                    <span className="min-w-0">
                        <span className="block truncate font-semibold">
                            {a.number}
                        </span>
                        {a.summary && (
                            <span className="block truncate text-[13px] text-gray-700 dark:text-slate-300">
                                {a.summary}
                            </span>
                        )}
                        <span className="block text-[12px] text-gray-500">
                            {a.type}
                        </span>
                    </span>
                </li>
            ))}
        </ul>
    );
    return (
        <>
            <Head title={t('My assets')} />
            <Crumbs items={[{ label: t('My assets') }]} />
            <h1 className="mb-1 text-2xl font-bold">{t('My assets')}</h1>
            <p className="mb-5 text-[14px] text-gray-600 dark:text-slate-400">
                {(() => {
                    const [before, after] = t(
                        'Something not right? :link.',
                    ).split(':link');
                    return (
                        <>
                            {before}
                            <Link
                                href="/portaal/meldingen/nieuw"
                                className="text-primary hover:underline"
                            >
                                {t('Let us know')}
                            </Link>
                            {after}
                        </>
                    );
                })()}
            </p>
            {rows.length === 0 && (
                <Empty title={t('No assets have been assigned to you.')} />
            )}
            {mine.length > 0 && (
                <section className="mb-6">
                    <h2 className="mb-2 flex items-center gap-2 text-[17px] font-semibold">
                        <UserRound className="size-4" />{' '}
                        {t('Mine (:count)', { count: mine.length })}
                    </h2>
                    {list(mine)}
                </section>
            )}
            {loc.length > 0 && (
                <section className={card}>
                    <h2 className="mb-2 flex items-center gap-2 text-[17px] font-semibold">
                        <MapPin className="size-4" />{' '}
                        {location
                            ? t('At my site (:site) (:count)', {
                                  site: location,
                                  count: loc.length,
                              })
                            : t('At my site (:count)', { count: loc.length })}
                    </h2>
                    {list(loc)}
                </section>
            )}
        </>
    );
}
