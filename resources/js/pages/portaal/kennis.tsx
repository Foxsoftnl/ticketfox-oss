import { Head, Link, router } from '@inertiajs/react';
import { ChevronRight, FileText, Folder, Search } from 'lucide-react';
import { useState } from 'react';
import { Crumbs, Empty, card, field } from './ui';
import { t, tc } from '@/lib/i18n';

type FolderTile = {
    id: number;
    name: string;
    count: number;
    subfolders: number;
};
type Item = { id: number; number: string | null; title: string };

type Props = {
    q: string;
    rows: (Item & { snippet: string; path: string })[];
    /** Huidige map (null = hoofdniveau) */
    folder: { id: number; name: string } | null;
    /** Mappen van hoofdmap tot de huidige map */
    path: { id: number; name: string }[];
    /** Submappen van de huidige map (of de hoofdmappen) met openbare kennisitems */
    folders: FolderTile[];
    /** Kennisitems direct in de huidige map */
    items: Item[];
};

/** KI-nummer vóór de titel, zodat aanmelders kunnen zoeken op het nummer waarnaar de servicedesk verwijst. */
function KiNumber({ n }: { n: string | null }) {
    return n ? (
        <span className="shrink-0 text-[12px] font-semibold text-gray-500 tabular-nums">
            {n}
        </span>
    ) : null;
}

/** Kennisbank: bladeren door de mappen of zoeken op tekst en KI-nummer. Alleen openbare kennisitems. */
export default function PortalKnowledge({
    q,
    rows,
    folder,
    path,
    folders,
    items,
}: Props) {
    const [term, setTerm] = useState(q);
    return (
        <>
            <Head title={folder ? folder.name : t('Knowledge base (portal)')} />
            <Crumbs
                items={
                    folder || q
                        ? [
                              {
                                  label: t('Knowledge base (portal)'),
                                  href: '/portaal/kennis',
                              },
                              ...path.map((f) => ({
                                  label: f.name,
                                  href:
                                      f.id === folder?.id
                                          ? undefined
                                          : `/portaal/kennis?map=${f.id}`,
                              })),
                              ...(q
                                  ? [{ label: t('Search: :query', { query: q }) }]
                                  : []),
                          ]
                        : [{ label: t('Knowledge base (portal)') }]
                }
            />
            <h1 className="mb-4 text-2xl font-bold">
                {folder ? folder.name : t('Knowledge base (portal)')}
            </h1>
            <form
                className="relative mb-6 max-w-2xl"
                onSubmit={(e) => (
                    e.preventDefault(),
                    router.get(
                        '/portaal/kennis',
                        term.trim() ? { q: term } : {},
                        { preserveState: true },
                    )
                )}
            >
                <Search className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-400" />
                <input
                    className={`${field} py-3 pl-10`}
                    placeholder={t(
                        'Search the knowledge base or by knowledge article number…',
                    )}
                    value={term}
                    onChange={(e) => setTerm(e.target.value)}
                />
            </form>
            {q ? (
                rows.length === 0 ? (
                    <Empty title={t('Nothing found for ":query"', { query: q })}>
                        {(() => {
                            const [before, after] = t(
                                ':link, then we will help you further.',
                            ).split(':link');
                            return (
                                <>
                                    {before}
                                    <Link
                                        href="/portaal/meldingen/nieuw"
                                        className="text-primary hover:underline"
                                    >
                                        {t('Submit a ticket')}
                                    </Link>
                                    {after}
                                </>
                            );
                        })()}
                    </Empty>
                ) : (
                    <ul className="space-y-2">
                        {rows.map((k) => (
                            <li key={k.id}>
                                <Link
                                    href={`/portaal/kennis/${k.id}`}
                                    className="group flex gap-3 rounded-xl border border-gray-200 bg-white p-3 hover:border-primary dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <FileText className="mt-0.5 size-5 shrink-0 text-gray-400" />
                                    <span className="min-w-0">
                                        <span className="flex items-baseline gap-2">
                                            <KiNumber n={k.number} />
                                            <span className="font-semibold group-hover:text-primary">
                                                {k.title}
                                            </span>
                                        </span>
                                        {k.path && (
                                            <span className="block text-[12px] text-gray-500">
                                                {k.path}
                                            </span>
                                        )}
                                        <span className="text-[13px] text-gray-600 dark:text-slate-400">
                                            {k.snippet}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )
            ) : folders.length === 0 && items.length === 0 ? (
                <Empty
                    title={
                        folder
                            ? t('This folder is empty.')
                            : t('The knowledge base is still empty.')
                    }
                />
            ) : (
                <div className="space-y-4">
                    {folders.length > 0 && (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {folders.map((f) => (
                                <Link
                                    key={f.id}
                                    href={`/portaal/kennis?map=${f.id}`}
                                    className="group flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 hover:border-primary dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <Folder className="size-6 shrink-0 text-primary" />
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-semibold group-hover:text-primary">
                                            {f.name}
                                        </span>
                                        <span className="text-[12px] text-gray-500">
                                            {tc(
                                                '1 knowledge article|:count knowledge articles',
                                                f.count,
                                            )}
                                            {f.subfolders > 0 &&
                                                ` · ${tc('1 folder|:count folders', f.subfolders)}`}
                                        </span>
                                    </span>
                                    <ChevronRight className="size-4 text-gray-300" />
                                </Link>
                            ))}
                        </div>
                    )}
                    {items.length > 0 && (
                        <section className={card}>
                            <ul className="divide-y divide-gray-100 dark:divide-slate-800">
                                {items.map((k) => (
                                    <li key={k.id}>
                                        <Link
                                            href={`/portaal/kennis/${k.id}`}
                                            className="group flex items-center gap-3 rounded-md px-2 py-2 text-[14px] hover:bg-gray-50 dark:hover:bg-slate-800"
                                        >
                                            <FileText className="size-4 shrink-0 text-gray-400" />
                                            <KiNumber n={k.number} />
                                            <span className="flex-1 group-hover:text-primary">
                                                {k.title}
                                            </span>
                                            <ChevronRight className="size-4 text-gray-300" />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>
            )}
        </>
    );
}
