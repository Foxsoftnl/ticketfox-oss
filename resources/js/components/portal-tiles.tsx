import { Link, router } from '@inertiajs/react';
import { ChevronRight, Search } from 'lucide-react';
import { useState } from 'react';
import { PortalIcon } from '@/components/portal-icons';
import { RichText } from '@/components/rich-editor';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/** Grootte in de rasterindeling: breedte × hoogte in cellen (bv. '3x2'), of de volle breedte. */
export type PortalTileSize = string;

/** Breedte en hoogte uit een grootte ('full' = alle kolommen). */
export function parseSize(size: string | undefined, columns: number) {
    if (size === 'full') return { w: columns, h: 1, full: true };
    const m = /^(\d)x(\d)$/.exec(size ?? '');
    return {
        w: m ? Math.min(Number(m[1]), columns) : 1,
        h: m ? Number(m[2]) : 1,
        full: false,
    };
}

export type PortalTileData = {
    /** Tegel in het portaal; bij een ontwerp per organisatie/groep een vaste sleutel */
    id: number | string;
    type: string;
    title: string;
    text: string | null;
    icon: string;
    href: string | null;
    new_tab: boolean;
    body: string | null;
    /** Brede tegel: beslaat twee kolommen */
    wide?: boolean;
    size?: PortalTileSize;
    /** Instellingen van een widget (aantal regels, periode en stijl van een aankondiging) */
    options?: {
        limit?: number;
        style?: 'info' | 'warning' | 'success';
        from?: string;
        until?: string;
        /** HTML-widget: hoogte van het frame in pixels */
        height?: number;
    } | null;
};

/** Gegevens voor de widgets op de startpagina (rasterindeling). */
export type PortalWidgetData = {
    open?: {
        id: number;
        kind?: string;
        url?: string;
        number: string;
        subject: string;
        status: string | null;
        created: string;
    }[];
    majors?: { id: number; subject: string; since: string; update: string }[];
    popular?: { id: number; title: string; number: string | null }[];
    news?: { id: number; title: string; date: string; snippet: string }[];
};

/** Opgemaakte tekst uit de designer (oude tegels: platte tekst met regeleinden). */
function Body({ html, className }: { html: string; className?: string }) {
    return /<[a-z][\s\S]*>/i.test(html) ? (
        <RichText html={html} className={cn('tf-article', className)} />
    ) : (
        <p className={cn('whitespace-pre-line', className)}>{html}</p>
    );
}

/** Eén tegel zoals in het portaal (ook gebruikt als voorbeeld in de SSP-designer). */
export function PortalTileView({
    tile,
    size = 'large',
    preview,
}: {
    tile: PortalTileData;
    size?: 'large' | 'small';
    /** In de designer: geen echte link, alleen het uiterlijk */
    preview?: boolean;
}) {
    const small = size === 'small';
    // Kopje boven een groep tegels (volle breedte)
    if (tile.type === 'heading') {
        return (
            <div className="pt-3 first:pt-0">
                <h2 className="text-[17px] font-bold">{tile.title}</h2>
                {tile.text && (
                    <p className="text-[13px] text-gray-600 dark:text-slate-400">
                        {tile.text}
                    </p>
                )}
            </div>
        );
    }
    if (tile.type === 'text') {
        return (
            <div className="rounded-xl border border-gray-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                {tile.title && (
                    <span className="block text-[15px] font-semibold">
                        {tile.title}
                    </span>
                )}
                {tile.body && (
                    <Body
                        html={tile.body}
                        className="mt-1 text-[13px] text-gray-600 dark:text-slate-400"
                    />
                )}
            </div>
        );
    }
    const inner = (
        <>
            <span
                className={cn(
                    'flex shrink-0 items-center justify-center rounded-xl bg-primary text-white',
                    small ? 'size-9' : 'size-12',
                )}
            >
                <PortalIcon
                    name={tile.icon}
                    className={small ? 'size-5' : 'size-6'}
                />
            </span>
            <span className="min-w-0 flex-1">
                <span
                    className={cn(
                        'block font-semibold group-hover:text-primary',
                        small ? 'text-[14px]' : 'text-[15px]',
                    )}
                >
                    {tile.title}
                </span>
                {tile.text && !small && (
                    <span className="line-clamp-2 text-[13px] text-gray-600 dark:text-slate-400">
                        {tile.text}
                    </span>
                )}
            </span>
        </>
    );
    const cls = cn(
        'group flex items-center gap-3.5 rounded-xl border border-gray-200 bg-white transition hover:-translate-y-0.5 hover:border-primary hover:shadow-md dark:border-slate-800 dark:bg-slate-900',
        small ? 'p-3' : 'items-start p-4',
    );
    if (preview || !tile.href) return <div className={cls}>{inner}</div>;
    if (tile.type === 'link' || /^(https?:|mailto:)/.test(tile.href))
        return (
            <a
                href={tile.href}
                target={tile.new_tab ? '_blank' : undefined}
                rel={tile.new_tab ? 'noreferrer' : undefined}
                className={cls}
            >
                {inner}
            </a>
        );
    return (
        <Link href={tile.href} className={cls}>
            {inner}
        </Link>
    );
}

export type PortalColumns = 3 | 4;

/** Raster van de tegels: kleine tegels standaard 4 kolommen, grote 3; in de SSP-designer in te stellen. */
export function portalGridClass(
    size: 'large' | 'small',
    columns?: PortalColumns,
) {
    const cols = columns ?? (size === 'small' ? 4 : 3);
    return cn(
        'grid sm:grid-cols-2',
        size === 'small' ? 'gap-2.5' : 'gap-3',
        cols === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3',
    );
}

/** Hoeveel ruimte een tegel inneemt: kopje de hele rij, brede tegel twee kolommen. */
export function tileSpanClass(tile: Pick<PortalTileData, 'type' | 'wide'>) {
    if (tile.type === 'heading') return 'col-span-full';
    return tile.wide ? 'sm:col-span-2' : '';
}

/** Alle tegels van een pagina in het raster (portaal). */
export function PortalTileGrid({
    tiles,
    size,
    columns,
    className,
}: {
    tiles: PortalTileData[];
    size: 'large' | 'small';
    columns?: PortalColumns;
    className?: string;
}) {
    return (
        <section className={cn(portalGridClass(size, columns), className)}>
            {tiles.map((t) => (
                <div key={t.id} className={cn('grid', tileSpanClass(t))}>
                    <PortalTileView tile={t} size={size} />
                </div>
            ))}
        </section>
    );
}

const GRID_COLS: Record<number, string> = {
    2: 'lg:grid-cols-2',
    3: 'lg:grid-cols-3',
    4: 'lg:grid-cols-4',
    6: 'lg:grid-cols-6',
};

// Vaste klassen (Tailwind moet ze in de code zien): breedte vanaf tablet/desktop, hoogte vanaf tablet
const COL_SPAN: Record<number, string> = {
    1: '',
    2: 'sm:col-span-2',
    3: 'sm:col-span-2 lg:col-span-3',
    4: 'sm:col-span-2 lg:col-span-4',
    5: 'sm:col-span-2 lg:col-span-5',
    6: 'sm:col-span-2 lg:col-span-6',
};
// Minimale hoogte per tegel (rijen zelf zijn zo hoog als nodig, zodat een kopje geen hele tegelhoogte inneemt)
const ROW_SPAN: Record<number, string> = {
    1: 'min-h-[6.5rem]',
    2: 'min-h-[6.5rem] sm:row-span-2 sm:min-h-[13.75rem]',
    3: 'min-h-[6.5rem] sm:row-span-3 sm:min-h-[21rem]',
    4: 'min-h-[6.5rem] sm:row-span-4 sm:min-h-[28.25rem]',
};

/** Ruimte van een tegel in de rasterindeling; op een telefoon staat alles onder elkaar. */
export function gridSpanClass(
    tile: Pick<PortalTileData, 'type' | 'size'>,
    columns = 6,
) {
    if (tile.type === 'heading') return 'col-span-full';
    if (tile.size === 'full') return cn('col-span-full', ROW_SPAN[1]);
    const { w, h } = parseSize(tile.size, columns);
    return cn(COL_SPAN[w], ROW_SPAN[h]);
}

/** Raster met instelbare kolommen; elke tegel heeft een minimale hoogte (per rij die hij beslaat), kopjes zijn zo hoog als de tekst. */
export function portalGridClassV2(columns?: number) {
    return cn(
        'grid gap-3 sm:grid-cols-2',
        GRID_COLS[columns ?? 3] ?? GRID_COLS[3],
    );
}

/** Tegels en widgets in de rasterindeling (portaal). */
export function PortalTileGridV2({
    tiles,
    columns,
    data,
    className,
}: {
    tiles: PortalTileData[];
    columns?: number;
    data: PortalWidgetData;
    className?: string;
}) {
    return (
        <section className={cn(portalGridClassV2(columns), className)}>
            {tiles.map((t) => (
                <div
                    key={t.id}
                    className={cn('grid', gridSpanClass(t, columns))}
                >
                    <PortalGridTile tile={t} data={data} />
                </div>
            ))}
        </section>
    );
}

/** Eén tegel of widget in het raster (ook het voorbeeld in de designer). */
export function PortalGridTile({
    tile,
    data,
    preview,
}: {
    tile: PortalTileData;
    data: PortalWidgetData;
    preview?: boolean;
}) {
    if (
        tile.type.startsWith('w_') ||
        ['announcement', 'contact', 'html'].includes(tile.type)
    )
        return <PortalWidget tile={tile} data={data} preview={preview} />;
    return <PortalTileView tile={tile} preview={preview} />;
}

const box =
    'flex h-full min-w-0 flex-col rounded-xl border border-gray-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900';

function WidgetHead({
    tile,
    more,
    preview,
}: {
    tile: PortalTileData;
    more?: string;
    preview?: boolean;
}) {
    return (
        <div className="mb-2 flex items-center gap-2">
            <PortalIcon name={tile.icon} className="size-4 text-primary" />
            <h2 className="min-w-0 flex-1 truncate text-[15px] font-semibold">
                {tile.title}
            </h2>
            {more &&
                (preview ? (
                    <span className="text-[12px] text-primary">
                        {t('View all')}
                    </span>
                ) : (
                    <Link
                        href={more}
                        className="text-[12px] text-primary hover:underline"
                    >
                        {t('View all')}
                    </Link>
                ))}
        </div>
    );
}

function Row({
    href,
    preview,
    children,
}: {
    href: string;
    preview?: boolean;
    children: React.ReactNode;
}) {
    const cls = 'flex items-center gap-2 py-1.5 text-[13px] hover:text-primary';
    return (
        <li>
            {preview ? (
                <span className={cls}>{children}</span>
            ) : (
                <Link href={href} className={cls}>
                    {children}
                </Link>
            )}
        </li>
    );
}

/** Widgets: lopende aanvragen, storingen, veelgelezen kennisitems, nieuws, zoeken, aankondiging, contact. */
export function PortalWidget({
    tile,
    data,
    preview,
}: {
    tile: PortalTileData;
    data: PortalWidgetData;
    preview?: boolean;
}) {
    const [q, setQ] = useState('');
    const limit = tile.options?.limit ?? 5;
    const empty = (text: string) => (
        <p className="text-[13px] text-gray-500">{text}</p>
    );
    switch (tile.type) {
        case 'w_requests': {
            const rows = (data.open ?? []).slice(0, limit);
            return (
                <section className={box}>
                    <WidgetHead
                        tile={tile}
                        more={tile.href ?? undefined}
                        preview={preview}
                    />
                    {rows.length === 0 ? (
                        empty(t('You have no open requests.'))
                    ) : (
                        <ul className="divide-y divide-gray-100 dark:divide-slate-800">
                            {rows.map((t) => (
                                <Row
                                    key={`${t.kind ?? 't'}${t.id}`}
                                    href={t.url ?? `/portaal/meldingen/${t.id}`}
                                    preview={preview}
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-medium">
                                            {t.subject}
                                        </span>
                                        <span className="text-[12px] text-gray-500">
                                            {t.number} · {t.created}
                                        </span>
                                    </span>
                                    {t.status && (
                                        <span className="shrink-0 text-[12px] text-gray-500">
                                            {t.status}
                                        </span>
                                    )}
                                    <ChevronRight className="size-4 shrink-0 text-gray-400" />
                                </Row>
                            ))}
                        </ul>
                    )}
                </section>
            );
        }
        case 'w_majors': {
            const rows = data.majors ?? [];
            return (
                <section
                    className={cn(
                        box,
                        rows.length > 0 &&
                            'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/40',
                    )}
                >
                    <WidgetHead
                        tile={tile}
                        more={
                            rows.length ? (tile.href ?? undefined) : undefined
                        }
                        preview={preview}
                    />
                    {rows.length === 0 ? (
                        empty(t('There are no known outages.'))
                    ) : (
                        <ul className="space-y-1.5 text-[13px]">
                            {rows.map((m) => (
                                <li key={m.id}>
                                    <span className="font-semibold">
                                        {m.subject}
                                    </span>
                                    <span className="ml-2 text-red-700/80 dark:text-red-300/80">
                                        sinds {m.since}
                                    </span>
                                    {m.update && (
                                        <span className="block text-[12px] text-red-900/80 dark:text-red-200/80">
                                            {m.update}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            );
        }
        case 'w_popular': {
            const rows = (data.popular ?? []).slice(0, limit);
            return (
                <section className={box}>
                    <WidgetHead
                        tile={tile}
                        more={tile.href ?? undefined}
                        preview={preview}
                    />
                    {rows.length === 0 ? (
                        empty(t('No knowledge articles yet.'))
                    ) : (
                        <ul className="divide-y divide-gray-100 dark:divide-slate-800">
                            {rows.map((k) => (
                                <Row
                                    key={k.id}
                                    href={`/portaal/kennis/${k.id}`}
                                    preview={preview}
                                >
                                    <span className="min-w-0 flex-1 truncate">
                                        {k.title}
                                    </span>
                                    <ChevronRight className="size-4 shrink-0 text-gray-400" />
                                </Row>
                            ))}
                        </ul>
                    )}
                </section>
            );
        }
        case 'w_news': {
            const rows = (data.news ?? []).slice(0, limit);
            return (
                <section className={box}>
                    <WidgetHead
                        tile={tile}
                        more={tile.href ?? undefined}
                        preview={preview}
                    />
                    {rows.length === 0 ? (
                        empty(t('There is no news.'))
                    ) : (
                        <ul className="space-y-2.5">
                            {rows.map((n) => (
                                <Row
                                    key={n.id}
                                    href={`/portaal/kennis/${n.id}`}
                                    preview={preview}
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="font-medium">
                                            {n.title}
                                        </span>
                                        <span className="ml-2 text-[12px] text-gray-500">
                                            {n.date}
                                        </span>
                                        <span className="line-clamp-2 block text-[12px] text-gray-600 dark:text-slate-400">
                                            {n.snippet}
                                        </span>
                                    </span>
                                </Row>
                            ))}
                        </ul>
                    )}
                </section>
            );
        }
        case 'w_search':
            return (
                <section className={cn(box, 'justify-center')}>
                    <WidgetHead tile={tile} />
                    <form
                        className="relative"
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!preview && q.trim())
                                router.get('/portaal/zoeken', { q });
                        }}
                    >
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
                        <input
                            className="w-full rounded-full border border-gray-300 bg-white py-2.5 pr-3 pl-9 text-[14px] outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 dark:border-slate-700 dark:bg-slate-950"
                            placeholder={
                                tile.text || t('E.g. password, printer or VPN')
                            }
                            value={q}
                            readOnly={preview}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </form>
                </section>
            );
        case 'announcement': {
            const style = tile.options?.style ?? 'info';
            return (
                <section
                    className={cn(
                        'flex h-full min-w-0 flex-col rounded-xl border p-4',
                        style === 'warning'
                            ? 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100'
                            : style === 'success'
                              ? 'border-green-300 bg-green-50 text-green-950 dark:border-green-800 dark:bg-green-950/40 dark:text-green-100'
                              : 'border-primary/40 bg-brand-soft',
                    )}
                >
                    {tile.title && (
                        <h2 className="text-[15px] font-semibold">
                            {tile.title}
                        </h2>
                    )}
                    {tile.body && (
                        <Body html={tile.body} className="mt-1 text-[13px]" />
                    )}
                </section>
            );
        }
        case 'html':
            // Eigen HTML in een afgeschermd frame: scripts mogen, maar zonder toegang tot het portaal (geen allow-same-origin)
            return (
                <section className={cn(box, 'p-0')}>
                    {tile.title && (
                        <h2 className="px-4 pt-3 text-[15px] font-semibold">
                            {tile.title}
                        </h2>
                    )}
                    <iframe
                        title={tile.title || 'HTML'}
                        sandbox="allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox"
                        referrerPolicy="no-referrer"
                        srcDoc={tile.body ?? ''}
                        className={cn(
                            'w-full flex-1 rounded-b-xl border-0 bg-transparent',
                            preview && 'pointer-events-none',
                        )}
                        style={{ height: tile.options?.height ?? 240 }}
                    />
                </section>
            );
        case 'contact':
            return (
                <section className={box}>
                    <WidgetHead tile={tile} />
                    {tile.body && (
                        <Body
                            html={tile.body}
                            className="text-[13px] text-gray-700 dark:text-slate-300"
                        />
                    )}
                </section>
            );
        default:
            return null;
    }
}
