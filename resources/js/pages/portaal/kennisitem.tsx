import { Head, Link } from '@inertiajs/react';
import { Paperclip } from 'lucide-react';
import { RichText } from '@/components/rich-editor';
import { Crumbs, card } from './ui';
import { t } from '@/lib/i18n';

export default function PortalKnowledgeItem({
    item,
    path = [],
    attachments = [],
}: {
    /** Bijlagen (bv. pdf-handleiding) om te downloaden */
    attachments?: {
        id: number;
        name: string;
        url: string;
        viewable: boolean;
    }[];
    /** Mappen van hoofdmap tot de map van dit kennisitem */
    path?: { id: number; name: string }[];
    item: {
        id: number;
        number: string | null;
        folder: string | null;
        title: string;
        description: string | null;
        content: string | null;
        updated: string;
    };
}) {
    return (
        <>
            <Head title={item.title} />
            <Crumbs
                items={[
                    { label: t('Knowledge base (portal)'), href: '/portaal/kennis' },
                    ...path.map((f) => ({
                        label: f.name,
                        href: `/portaal/kennis?map=${f.id}`,
                    })),
                    { label: item.title },
                ]}
            />
            <article className={`${card} max-w-4xl p-7`}>
                <h1 className="mb-1 text-2xl font-bold">{item.title}</h1>
                <p className="mb-4 text-[12px] text-gray-500">
                    {item.number && `${item.number} · `}
                    {item.folder && `${item.folder} · `}
                    {t('Updated :date', { date: item.updated })}
                </p>
                {/* Omschrijving is opgemaakte tekst (net als de inhoud), niet als platte tekst tonen */}
                {item.description && (
                    <div className="mb-4 text-[15px] text-gray-700 dark:text-slate-300">
                        <RichText
                            className="tf-article"
                            html={item.description}
                        />
                    </div>
                )}
                <RichText className="tf-article" html={item.content ?? ''} />
                {attachments.length > 0 && (
                    <div className="mt-6 border-t border-gray-100 pt-4 dark:border-slate-800">
                        <h2 className="mb-2 text-[15px] font-semibold">
                            {t('Attachments')}
                        </h2>
                        <ul className="space-y-1">
                            {attachments.map((a) => (
                                <li key={a.id}>
                                    <a
                                        href={
                                            a.viewable
                                                ? `${a.url}?bekijken=1`
                                                : a.url
                                        }
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-2 text-[14px] text-primary hover:underline"
                                    >
                                        <Paperclip className="size-4" />
                                        {a.name}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </article>
            <p className="mt-4 text-[14px] text-gray-600">
                {(() => {
                    const [before, after] = t('Not solved? :link.').split(
                        ':link',
                    );
                    return (
                        <>
                            {before}
                            <Link
                                href="/portaal/meldingen/nieuw"
                                className="font-semibold text-primary hover:underline"
                            >
                                {t('Submit a ticket')}
                            </Link>
                            {after}
                        </>
                    );
                })()}
            </p>
        </>
    );
}
