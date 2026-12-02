import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { PortalTileGrid, PortalTileGridV2 } from '@/components/portal-tiles';
import type { PortalTileData } from '@/components/portal-tiles';
import { t } from '@/lib/i18n';

/** Subpagina uit de SSP-designer: kruimelpad, titel en de tegels van deze pagina. */
export default function PortalPage({
    page,
    trail,
    tiles,
    home,
}: {
    page: { id: number | string; title: string; text: string | null };
    /** href: subpagina in een ontwerp per organisatie/groep */
    trail: { id: number | string; title: string; href?: string }[];
    tiles: PortalTileData[];
    home: {
        title: string;
        tile_size: 'large' | 'small';
        mode?: 'classic' | 'grid';
        columns?: number;
    };
}) {
    return (
        <>
            <Head title={`${page.title} · ${home.title}`} />
            <nav className="mb-3 flex flex-wrap items-center gap-1 text-[13px] text-gray-600 dark:text-slate-400">
                <Link
                    href="/portaal"
                    className="hover:text-primary hover:underline"
                >
                    {t('Start (breadcrumb)')}
                </Link>
                {trail.map((crumb) => (
                    <span key={crumb.id} className="flex items-center gap-1">
                        <ChevronRight className="size-3.5" />
                        <Link
                            href={crumb.href ?? `/portaal/pagina/${crumb.id}`}
                            className="hover:text-primary hover:underline"
                        >
                            {crumb.title}
                        </Link>
                    </span>
                ))}
                <ChevronRight className="size-3.5" />
                <span className="text-gray-900 dark:text-slate-100">
                    {page.title}
                </span>
            </nav>
            <h1 className="mb-1 text-2xl font-bold">{page.title}</h1>
            {page.text && (
                <p className="mb-5 text-gray-600 dark:text-slate-400">
                    {page.text}
                </p>
            )}
            {tiles.length === 0 ? (
                <p className="mt-6 text-gray-500">
                    {t('Nothing here yet.')}
                </p>
            ) : home.mode === 'grid' ? (
                <PortalTileGridV2
                    tiles={tiles}
                    columns={home.columns}
                    data={{}}
                    className="mt-4"
                />
            ) : (
                <PortalTileGrid
                    tiles={tiles}
                    size={home.tile_size}
                    columns={home.columns === 4 ? 4 : 3}
                    className="mt-4"
                />
            )}
        </>
    );
}
