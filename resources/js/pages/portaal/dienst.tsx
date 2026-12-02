import { Head, Link } from '@inertiajs/react';
import {
    BookOpen,
    ChevronRight,
    ExternalLink,
    ShieldCheck,
} from 'lucide-react';
import { PortalIcon } from '@/components/portal-icons';
import { Crumbs, Empty, card } from './ui';
import { t } from '@/lib/i18n';

type Props = {
    service: {
        id: number;
        name: string;
        description: string | null;
        icon: string;
    };
    forms: {
        id: number;
        name: string;
        intro: string | null;
        url: string;
        external: boolean;
        approval: boolean;
    }[];
    knowledge: { id: number; title: string }[];
};

/** Dienst: omschrijving en "Volgende stappen" (formulieren). */
export default function PortalService({ service, forms, knowledge }: Props) {
    return (
        <>
            <Head title={service.name} />
            <Crumbs
                items={[
                    { label: t('Services'), href: '/portaal/diensten' },
                    { label: service.name },
                ]}
            />
            <div className="mb-6 flex items-start gap-4">
                <span className="flex size-14 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                    <PortalIcon name={service.icon} className="size-7" />
                </span>
                <div>
                    <h1 className="text-2xl font-bold">{service.name}</h1>
                    {service.description && (
                        <p className="mt-1 max-w-2xl whitespace-pre-line text-gray-600 dark:text-slate-300">
                            {service.description}
                        </p>
                    )}
                </div>
            </div>
            <div className="grid gap-6 md:grid-cols-[minmax(0,1fr)_300px]">
                <section>
                    <h2 className="mb-3 text-[17px] font-semibold">
                        {t('Next steps')}
                    </h2>
                    {forms.length === 0 && (
                        <Empty title={t('You cannot request anything here (yet).')} />
                    )}
                    <ul className="space-y-2">
                        {forms.map((f) => {
                            const inner = (
                                <>
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-center gap-2 font-semibold group-hover:text-primary">
                                            {f.name}
                                            {f.approval && (
                                                <span className="flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                                    <ShieldCheck className="size-3" />{' '}
                                                    {t('With manager approval')}
                                                </span>
                                            )}
                                        </span>
                                        {f.intro && (
                                            <span className="line-clamp-2 text-[13px] text-gray-600 dark:text-slate-400">
                                                {f.intro}
                                            </span>
                                        )}
                                    </span>
                                    {f.external ? (
                                        <ExternalLink className="size-5 text-gray-400" />
                                    ) : (
                                        <ChevronRight className="size-5 text-gray-400" />
                                    )}
                                </>
                            );
                            const cls =
                                'group flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 hover:border-primary dark:border-slate-800 dark:bg-slate-900';
                            return (
                                <li key={f.id}>
                                    {f.external ? (
                                        <a
                                            href={f.url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className={cls}
                                        >
                                            {inner}
                                        </a>
                                    ) : (
                                        <Link href={f.url} className={cls}>
                                            {inner}
                                        </Link>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </section>
                {knowledge.length > 0 && (
                    <aside className={`${card} h-fit`}>
                        <h2 className="mb-2 flex items-center gap-2 text-[15px] font-semibold">
                            <BookOpen className="size-4" /> {t('Good to know')}
                        </h2>
                        <ul className="space-y-1.5 text-[14px]">
                            {knowledge.map((k) => (
                                <li key={k.id}>
                                    <Link
                                        href={`/portaal/kennis/${k.id}`}
                                        className="text-primary hover:underline"
                                    >
                                        {k.title}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </aside>
                )}
            </div>
        </>
    );
}
