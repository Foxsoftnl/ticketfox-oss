import { Head, Link, router, usePage } from '@inertiajs/react';
import { Plus, ScanLine, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Scanner } from '@/components/mobile/scanner';
import { MobileHeader, inputCls } from '@/components/mobile/ui';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Item = {
    id: number;
    number: string;
    type: string | null;
    icon: string | null;
    summary: string | null;
    operational: boolean;
};

/**
 * Assets zoeken op ID, naam of serienummer (vult aan tijdens typen). Leeg = laatst gewijzigd.
 * Het scan-icoon in het zoekveld opent de camera (QR-label of barcode), voor wie labels gebruikt.
 */
export default function Assets({
    q,
    items,
    status,
}: {
    q: string;
    items: Item[];
    status: boolean;
}) {
    const [search, setSearch] = useState(q);
    const [scan, setScan] = useState(false);
    const { mobile } = usePage<{
        mobile?: { assets_scan: boolean; assets_create: boolean };
    }>().props;
    const canScan = mobile?.assets_scan !== false;
    useEffect(() => {
        if (search === q) return;
        const t = window.setTimeout(
            () =>
                router.get('/m/assets', search ? { q: search } : {}, {
                    preserveState: true,
                    replace: true,
                }),
            250,
        );
        return () => window.clearTimeout(t);
    }, [search, q]);

    return (
        <>
            <Head title={t('Assets')} />
            <MobileHeader
                title={t('Assets')}
                right={
                    mobile?.assets_create ? (
                        <Link
                            href="/m/assets/nieuw"
                            aria-label={t('New asset (app)')}
                            className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                        >
                            <Plus className="size-5" />
                        </Link>
                    ) : null
                }
            >
                <div className="px-3 pb-2.5">
                    <div className="relative">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-500" />
                        <input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={t('Asset ID, name or serial number')}
                            className={cn(
                                inputCls,
                                'border-0 pl-9',
                                canScan && 'pr-11',
                            )}
                            enterKeyHint="search"
                        />
                        {canScan && (
                            <button
                                type="button"
                                onClick={() => setScan(true)}
                                aria-label={t('Scan')}
                                title={t('Scan')}
                                className="absolute top-1/2 right-1 flex size-8 -translate-y-1/2 items-center justify-center rounded text-gray-600 active:bg-gray-100"
                            >
                                <ScanLine className="size-5" />
                            </button>
                        )}
                    </div>
                </div>
            </MobileHeader>
            {!q && (
                <p className="border-b border-gray-200 px-4 py-1.5 text-[13px] text-gray-500 dark:border-slate-800">
                    {t('Last modified')}
                </p>
            )}
            {items.length ? (
                <ul>
                    {items.map((a) => (
                        <li
                            key={a.id}
                            className="border-b border-gray-200 dark:border-slate-800"
                        >
                            <Link
                                href={`/m/assets/${a.id}`}
                                className="flex items-center gap-3 px-4 py-2.5 active:bg-gray-50"
                            >
                                <span className="min-w-0 flex-1">
                                    <span className="block text-[15px] font-semibold">
                                        {a.number}
                                    </span>
                                    <span className="block truncate text-[13px] text-gray-500">
                                        {[a.type, a.summary]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </span>
                                {status && !a.operational && (
                                    <span className="rounded bg-red-100 px-1.5 py-px text-[12px] font-semibold text-red-800">
                                        {t('Not operational')}
                                    </span>
                                )}
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="px-6 py-12 text-center text-[14px] text-gray-500">
                    {q ? t('No assets found (search).') : t('No assets yet.')}
                </p>
            )}
            {scan && <Scanner onClose={() => setScan(false)} />}
        </>
    );
}
