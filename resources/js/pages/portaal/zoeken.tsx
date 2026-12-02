import { Head, Link, router } from '@inertiajs/react';
import { BookOpen, Search } from 'lucide-react';
import { useState } from 'react';
import { PortalIcon } from '@/components/portal-icons';
import { Crumbs, Empty, field } from './ui';
import { t } from '@/lib/i18n';

type Props = {
    q: string;
    services: {
        id: number;
        name: string;
        description: string | null;
        icon: string;
    }[];
    knowledge: { id: number; title: string; snippet: string }[];
};

/** Zoeken in diensten en kennisitems. */
export default function PortalSearch({
    q: initial,
    services,
    knowledge,
}: Props) {
    const [q, setQ] = useState(initial);
    return (
        <>
            <Head title={t('Search')} />
            <Crumbs items={[{ label: t('Search') }]} />
            <form
                className="relative mb-6 max-w-2xl"
                onSubmit={(e) => (
                    e.preventDefault(),
                    router.get('/portaal/zoeken', { q })
                )}
            >
                <Search className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-400" />
                <input
                    autoFocus
                    className={`${field} py-3 pl-10 text-[15px]`}
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder={t('Search…')}
                />
            </form>
            {initial && services.length === 0 && knowledge.length === 0 && (
                <Empty title={t('Nothing found for ":query"', { query: initial })}>
                    {(() => {
                        const [before, after] = t(
                            'Try another word, or :link.',
                        ).split(':link');
                        return (
                            <>
                                {before}
                                <Link
                                    href="/portaal/meldingen/nieuw"
                                    className="text-primary hover:underline"
                                >
                                    {t('create a ticket')}
                                </Link>
                                {after}
                            </>
                        );
                    })()}
                </Empty>
            )}
            {services.length > 0 && (
                <section className="mb-6">
                    <h2 className="mb-2 text-[17px] font-semibold">{t('Services')}</h2>
                    <div className="grid gap-2 sm:grid-cols-2">
                        {services.map((s) => (
                            <Link
                                key={s.id}
                                href={`/portaal/diensten/${s.id}`}
                                className="group flex gap-3 rounded-xl border border-gray-200 bg-white p-3 hover:border-primary dark:border-slate-800 dark:bg-slate-900"
                            >
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary text-white">
                                    <PortalIcon
                                        name={s.icon}
                                        className="size-5"
                                    />
                                </span>
                                <span className="min-w-0">
                                    <span className="block font-semibold group-hover:text-primary">
                                        {s.name}
                                    </span>
                                    <span className="line-clamp-1 text-[13px] text-gray-600">
                                        {s.description}
                                    </span>
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>
            )}
            {knowledge.length > 0 && (
                <section>
                    <h2 className="mb-2 text-[17px] font-semibold">
                        {t('Knowledge articles')}
                    </h2>
                    <ul className="space-y-2">
                        {knowledge.map((k) => (
                            <li key={k.id}>
                                <Link
                                    href={`/portaal/kennis/${k.id}`}
                                    className="group flex gap-3 rounded-xl border border-gray-200 bg-white p-3 hover:border-primary dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <BookOpen className="mt-0.5 size-5 shrink-0 text-gray-400" />
                                    <span>
                                        <span className="block font-semibold group-hover:text-primary">
                                            {k.title}
                                        </span>
                                        <span className="text-[13px] text-gray-600 dark:text-slate-400">
                                            {k.snippet}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </>
    );
}
