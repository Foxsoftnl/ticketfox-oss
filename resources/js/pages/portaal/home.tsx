import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronRight, TriangleAlert } from 'lucide-react';
import type { PortalShared } from '@/layouts/portal-layout';
import { PortalHero } from '@/components/portal-hero';
import { PortalTileGrid, PortalTileGridV2 } from '@/components/portal-tiles';
import type { PortalTileData } from '@/components/portal-tiles';
import { cn } from '@/lib/utils';
import { AffectedButton, StateBadge, card } from './ui';
import type { PortalTicket } from './ui';
import { t } from '@/lib/i18n';

type Props = {
    open: PortalTicket[];
    majors: {
        id: number;
        number: string;
        subject: string;
        since: string;
        update: string;
        reported: { id: number; number: string } | null;
    }[];
    news: { id: number; title: string; date: string; snippet: string }[];
    popular?: { id: number; title: string; number: string | null }[];
    tiles: PortalTileData[];
    home: {
        /** Klassiek (zoals altijd) of Raster (kolommen, tegelgrootte en widgets) */
        mode?: 'classic' | 'grid';
        welcome?: string;
        show_major?: boolean;
        search: string;
        title: string;
        tile_size: 'large' | 'small';
        columns?: number;
        /** Bovenbalk: huisstijlkleur, licht, foto of geen */
        hero?: 'brand' | 'light' | 'photo' | 'none';
        hero_align?: 'center' | 'left';
        hero_size?: 'compact' | 'normal' | 'large';
        /** Begroeting "Hallo [voornaam]" boven de welkomsttekst */
        show_greeting?: boolean;
        subtitle?: string;
        show_requests?: boolean;
        photo?: string | null;
    };
};

/** Startpagina: bekende storingen, zoeken, tegels (ingedeeld in de SSP-designer), lopende aanvragen en nieuws. */
export default function PortalHome({
    open,
    majors,
    news,
    popular = [],
    tiles,
    home,
}: Props) {
    const grid = home.mode === 'grid';
    // In het raster staan storingen alleen bovenaan als dat aanstaat (anders via de widget)
    const showMajorsTop = majors.length > 0 && home.show_major !== false;
    const { portal } = usePage<PortalShared>().props;
    return (
        <>
            <Head title={home.title} />
            {showMajorsTop && (
                <section className="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/40">
                    <h2 className="mb-2 flex items-center gap-2 font-bold text-red-800 dark:text-red-200">
                        <TriangleAlert className="size-5" /> {t('Known disruptions')}
                    </h2>
                    <ul className="space-y-1.5 text-[14px]">
                        {majors.map((m) => (
                            <li
                                key={m.id}
                                className="flex flex-wrap items-start gap-3"
                            >
                                <span className="min-w-0 flex-1">
                                    <span className="font-semibold">
                                        {m.subject}
                                    </span>
                                    <span className="ml-2 text-red-700/80 dark:text-red-300/80">
                                        {t('since :date', { date: m.since })}
                                    </span>
                                    {m.update && (
                                        <span className="block text-[13px] text-red-900/80 dark:text-red-200/80">
                                            {m.update}
                                        </span>
                                    )}
                                </span>
                                <Link
                                    href="/portaal/verstoringen"
                                    className="shrink-0 self-center text-[13px] font-medium text-red-800 underline underline-offset-2 dark:text-red-200"
                                >
                                    {t('Details (heading)')}
                                </Link>
                                <AffectedButton major={m} />
                            </li>
                        ))}
                    </ul>
                    <p className="mt-2 text-[13px] text-red-800/80 dark:text-red-200/80">
                        {t(
                            'We are working on it. Affected by a disruption? Let us know with one click and you will be notified when it is solved.',
                        )}
                    </p>
                </section>
            )}

            <PortalHero
                settings={home}
                greeting={
                    home.show_greeting !== false
                        ? t('Hello :name', {
                              name: portal.person?.first_name ?? '',
                          })
                        : null
                }
                welcome={
                    home.welcome ||
                    portal.welcome ||
                    t('How can we help you?')
                }
                subtitle={home.subtitle}
                search={home.search}
            />

            {grid ? (
                <PortalTileGridV2
                    tiles={tiles}
                    columns={home.columns}
                    data={{ open, majors, popular, news }}
                    className="mb-8"
                />
            ) : (
                <PortalTileGrid
                    tiles={tiles}
                    size={home.tile_size}
                    columns={home.columns === 4 ? 4 : 3}
                    className="mb-8"
                />
            )}

            {/* Klassiek: vaste blokken onder de tegels; in het raster zijn dit widgets */}
            <div className={cn('grid gap-5 md:grid-cols-2', grid && 'hidden')}>
                {home.show_requests !== false && (
                    <section className={card}>
                        <div className="mb-3 flex items-center">
                            <h2 className="font-bold">
                                {t('My open requests')}
                            </h2>
                            <Link
                                href="/portaal/meldingen"
                                className="ml-auto text-[13px] text-primary hover:underline"
                            >
                                {t('View all')}
                            </Link>
                        </div>
                        {open.length === 0 && (
                            <p className="text-[14px] text-gray-500">
                                {t('You have no open requests.')}
                            </p>
                        )}
                        <ul className="divide-y divide-gray-100 dark:divide-slate-800">
                            {open.map((t) => (
                                <li key={`${t.kind}${t.id}`}>
                                    <Link
                                        href={
                                            t.url ??
                                            `/portaal/meldingen/${t.id}`
                                        }
                                        className="flex items-center gap-3 py-2.5 text-[14px] hover:text-primary"
                                    >
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate font-medium">
                                                {t.subject}
                                            </span>
                                            <span className="text-[12px] text-gray-500">
                                                {t.number} · {t.created}
                                            </span>
                                        </span>
                                        <StateBadge t={t} />
                                        <ChevronRight className="size-4 text-gray-400" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
                {news.length > 0 && (
                    <section className={card}>
                        <div className="mb-3 flex items-center">
                            <h2 className="font-bold">{t('News')}</h2>
                            <Link
                                href="/portaal/nieuws"
                                className="ml-auto text-[13px] text-primary hover:underline"
                            >
                                {t('All news')}
                            </Link>
                        </div>
                        <ul className="space-y-3">
                            {news.map((n) => (
                                <li key={n.id}>
                                    <Link
                                        href={`/portaal/kennis/${n.id}`}
                                        className="group block text-[14px]"
                                    >
                                        <span className="font-medium group-hover:text-primary">
                                            {n.title}
                                        </span>
                                        <span className="ml-2 text-[12px] text-gray-500">
                                            {n.date}
                                        </span>
                                        <span className="block text-[13px] text-gray-600 dark:text-slate-400">
                                            {n.snippet}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}
