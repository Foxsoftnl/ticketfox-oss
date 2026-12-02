import { Head, Link } from '@inertiajs/react';
import { FileQuestion, Lock, ServerCrash, Timer } from 'lucide-react';
import { t } from '@/lib/i18n';

const TEXT = (): Record<
    number,
    { title: string; body: string; icon: typeof FileQuestion }
> => ({
    403: {
        title: t('No access'),
        body: t('You do not have access to this page.'),
        icon: Lock,
    },
    404: {
        title: t('Not found'),
        body: t('This page does not exist (anymore).'),
        icon: FileQuestion,
    },
    429: {
        title: t('Slow down a moment'),
        body: t('Too many requests in a row. Please try again in a minute.'),
        icon: Timer,
    },
    500: {
        title: t('Something went wrong'),
        body: t(
            'An unexpected error occurred. Check My tickets to see whether your ticket arrived before you try again.',
        ),
        icon: ServerCrash,
    },
});

/** Foutpagina in de selfserviceportal (in de portalopmaak, nooit de werkplek). */
export default function PortalError({
    status,
    message,
    code,
    at,
}: {
    status: number;
    message: string | null;
    /** Foutcode om door te geven aan de servicedesk (geen techniek) */
    code?: string;
    at?: string;
}) {
    const texts = TEXT();
    const tx = texts[status] ?? texts[500];
    return (
        <>
            <Head title={`${status} – ${tx.title}`} />
            <div className="mx-auto my-10 max-w-md rounded-md border border-gray-200 bg-white p-8 text-center dark:border-slate-700 dark:bg-slate-900">
                <tx.icon className="mx-auto mb-3 size-10 text-primary" />
                <h1 className="mb-2 text-lg font-bold">{tx.title}</h1>
                <p className="text-[14px] text-gray-600 dark:text-slate-400">
                    {tx.body}
                </p>
                {message && message !== tx.title && (
                    <p className="mt-3 rounded bg-gray-100 px-2 py-1 text-[13px] text-gray-600 dark:bg-slate-800 dark:text-slate-400">
                        {message}
                    </p>
                )}
                {code && status >= 500 && (
                    <p className="mt-3 text-[13px] text-gray-600 dark:text-slate-400">
                        {(() => {
                            const [before, after] = t(
                                at
                                    ? 'Contact the service desk and quote error code :code (:at).'
                                    : 'Contact the service desk and quote error code :code.',
                                { at },
                            ).split(':code');
                            return (
                                <>
                                    {before}
                                    <span className="font-mono font-semibold text-gray-900 dark:text-slate-100">
                                        {code}
                                    </span>
                                    {after}
                                </>
                            );
                        })()}
                    </p>
                )}
                <div className="mt-5 flex justify-center gap-2">
                    <Link
                        href="/portaal/meldingen"
                        className="rounded border border-gray-300 px-3 py-1.5 text-[14px] font-medium hover:bg-gray-50 dark:border-slate-600 dark:hover:bg-slate-800"
                    >
                        {t('My tickets')}
                    </Link>
                    <Link
                        href="/portaal"
                        className="rounded bg-primary px-3 py-1.5 text-[14px] font-medium text-white hover:opacity-90"
                    >
                        {t('Go to home')}
                    </Link>
                </div>
            </div>
        </>
    );
}
