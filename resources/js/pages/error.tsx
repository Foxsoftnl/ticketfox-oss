import { Head, router, usePage } from '@inertiajs/react';
import {
    ExternalLink,
    FileQuestion,
    Home,
    Lock,
    RotateCw,
    ServerCrash,
    Timer,
    Wrench,
} from 'lucide-react';
import { useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { CopyText } from '@/components/copy-text';
import { useTab } from '@/components/operator/tabs';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const texts = (): Record<
    number,
    { title: string; body: string; icon: typeof FileQuestion }
> => ({
    403: {
        title: t('No access'),
        body: t('You do not have permission for this card or action. Ask your administrator for the right permission group.'),
        icon: Lock,
    },
    404: {
        title: t('Not found'),
        body: t('This card or page does not exist (any more). It may have been archived or deleted.'),
        icon: FileQuestion,
    },
    405: {
        title: t('This is not possible this way'),
        body: t('This action is not possible this way. Refresh the tab and try again.'),
        icon: FileQuestion,
    },
    422: {
        title: t('This is not possible (yet)'),
        body: t('Something is missing to be able to do this.'),
        icon: FileQuestion,
    },
    429: {
        title: t('Slow down a little'),
        body: t('Too many requests in a row. Try again in a minute.'),
        icon: Timer,
    },
    500: {
        title: t('Something went wrong'),
        body: t('An unexpected error occurred. Try again; if it keeps happening, please report it.'),
        icon: ServerCrash,
    },
    503: {
        title: t('Temporarily unavailable'),
        body: t('This environment is temporarily unavailable (maintenance or paused).'),
        icon: Wrench,
    },
});

export default function ErrorPage({
    status,
    message,
    path,
    code,
    category,
    detail,
    location,
    at,
    report: reportTo,
    debug,
}: {
    status: number;
    message: string | null;
    path: string;
    /** Foutcode, bv. TF-DB-7F3A9C (ook in het serverlogboek) */
    code?: string;
    /** Soort fout uit de foutcode, met uitleg */
    category?: { key: string; label: string | null } | null;
    /** Wat er precies misging (alleen bij een serverfout) */
    detail?: string | null;
    /** Plek in de code (eerste eigen regel) */
    location?: string | null;
    at?: string;
    /** Waar je de fout meldt (selfserviceportal van de leverancier) */
    report?: {
        url: string;
        name: string;
        version: string;
        where?: string;
        field?: string;
        extra?: Record<string, string>;
        environment?: string | null;
    } | null;
    /** Alleen lokaal (debug): technische details van een serverfout */
    debug?: {
        exception: string;
        message: string;
        location: string;
        frames: string[];
        url: string;
    } | null;
}) {
    const TEXT = texts();
    const info = TEXT[status] ?? TEXT[500];
    const page = usePage<{ tenant?: { name?: string; id?: string } }>();
    const tenant = page.props.tenant;
    const [retrying, setRetrying] = useState(false);
    const env = tenant?.name ?? tenant?.id;
    // Alles wat nodig is om de fout te melden, in één keer te kopiëren
    // Zonder naam of e-mail: veilig om te delen; met de foutcode vinden we de rest in het serverlogboek
    const report = [
        t('--- TicketFox error report ---'),
        t('Error code: :value', { value: code ?? '-' }),
        t('Error: :value', { value: `${status} ${info.title}` }),
        category ? t('Type: :value', { value: category.key }) : null,
        at ? t('Time: :value', { value: at }) : null,
        t('Address: :value', { value: path }),
        reportTo?.environment || env
            ? t('Environment: :value', {
                  value: reportTo?.environment ?? env,
              })
            : null,
        reportTo?.version
            ? t('Version: :value', { value: reportTo.version })
            : null,
        detail
            ? t('What went wrong: :value', { value: detail })
            : message
              ? t('Message: :value', { value: message })
              : null,
        location ? t('Location: :value', { value: location }) : null,
        // Lokaal: ook de stappen ernaartoe
        ...(debug?.frames.length ? [t('Steps:'), ...debug.frames] : []),
        t('--- end ---'),
    ]
        .filter(Boolean)
        .join('\n');
    const reportHref = reportTo?.url
        ? `${reportTo.url}?${new URLSearchParams({
              ...Object.fromEntries(
                  Object.entries(reportTo.extra ?? {}).map(([k, val]) => [
                      `v[${k}]`,
                      val,
                  ]),
              ),
              [`v[${reportTo.field || 'foutgegevens'}]`]: report,
          })}`
        : null;
    useTab({ title: `${status} ${info.title}`, subtitle: path, icon: 'file' });
    const serious = status >= 500;

    return (
        <>
            <Head title={`${status} – ${info.title}`} />
            <div className="h-full overflow-auto bg-gray-100 dark:bg-slate-950">
                <div
                    className={cn(
                        'mx-auto flex flex-col gap-4 px-6 py-10',
                        debug ? 'max-w-5xl' : 'max-w-3xl',
                    )}
                >
                    <div className="flex items-center gap-2 text-[13px] text-gray-500 dark:text-slate-400">
                        <AppLogoIcon className="size-6" />
                        <span className="font-semibold text-gray-800 dark:text-slate-200">
                            TicketFox
                        </span>
                    </div>

                    <section className="rounded-md border border-gray-300 bg-white p-6 dark:border-slate-700 dark:bg-slate-900">
                        <div className="mb-4 flex flex-wrap items-center gap-2 font-mono text-[12px]">
                            <span
                                className={cn(
                                    'rounded px-2 py-0.5 font-semibold text-white',
                                    serious ? 'bg-red-600' : 'bg-amber-600',
                                )}
                            >
                                {status}
                            </span>
                            {category && (
                                <span className="rounded border border-gray-300 px-2 py-0.5 text-gray-700 dark:border-slate-600 dark:text-slate-300">
                                    {category.key}
                                </span>
                            )}
                            {code && (
                                <span className="text-gray-500 dark:text-slate-400">
                                    {code}
                                </span>
                            )}
                        </div>
                        <div className="flex items-start gap-4">
                            <info.icon className="mt-1 size-8 shrink-0 text-gray-400 dark:text-slate-500" />
                            <div className="min-w-0">
                                <h1 className="text-2xl font-semibold text-gray-900 dark:text-slate-100">
                                    {info.title}
                                </h1>
                                <p className="mt-1 max-w-[65ch] text-[14px] text-gray-600 dark:text-slate-400">
                                    {info.body}
                                </p>
                                {message && message !== info.title && (
                                    <p className="mt-3 border-l-2 border-gray-300 pl-3 text-[13px] text-gray-700 dark:border-slate-600 dark:text-slate-300">
                                        {message}
                                    </p>
                                )}
                            </div>
                        </div>
                        <div className="mt-6 flex flex-wrap gap-2">
                            <button
                                type="button"
                                disabled={retrying}
                                onClick={() => {
                                    // Het adres van dít tabblad opnieuw laden (niet de pagina eronder)
                                    setRetrying(true);
                                    router.visit(page.url, {
                                        replace: true,
                                        preserveScroll: true,
                                        onFinish: () => setRetrying(false),
                                    });
                                }}
                                className="flex items-center gap-1.5 rounded border border-gray-300 px-3 py-1.5 text-[13px] hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                            >
                                <RotateCw
                                    className={cn(
                                        'size-4',
                                        retrying && 'animate-spin',
                                    )}
                                />{' '}
                                {t('Try again')}
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    window.dispatchEvent(
                                        new CustomEvent('tf:open', {
                                            detail: '/werkplek',
                                        }),
                                    )
                                }
                                className="flex items-center gap-1.5 rounded border border-gray-300 px-3 py-1.5 text-[13px] hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                            >
                                <Home className="size-4" /> {t('Go to Home')}
                            </button>
                            {reportHref && serious && (
                                <a
                                    href={reportHref}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="flex items-center gap-1.5 rounded bg-primary px-3 py-1.5 text-[13px] font-medium text-white hover:opacity-90"
                                >
                                    <ExternalLink className="size-4" />{' '}
                                    {t('Create bug report')}
                                </a>
                            )}
                            {code && (
                                <CopyText
                                    text={report}
                                    title={t('Copy error details to report')}
                                    label={t('Copy all')}
                                    className="rounded border border-gray-300 px-3 py-1.5 text-[13px] hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                                />
                            )}
                        </div>
                    </section>

                    {serious && reportTo?.url && (
                        <section className="rounded-md border border-gray-300 bg-white px-6 py-5 text-[14px] dark:border-slate-700 dark:bg-slate-900">
                            <h2 className="mb-1 font-semibold text-gray-900 dark:text-slate-100">
                                {t('Help us fix this')}
                            </h2>
                            <p className="max-w-[70ch] text-gray-600 dark:text-slate-400">
                                {t(
                                    'This should not have happened. We would really appreciate it if you created a bug report with :name, so we can fix it quickly. Tell us what you were doing: which card or page, which button you clicked and what you had filled in.',
                                    { name: reportTo.name },
                                )}
                            </p>
                            <ol className="mt-3 list-decimal space-y-1 pl-5 text-gray-700 dark:text-slate-300">
                                <li>
                                    <WithButton
                                        text={t(
                                            'Click :button. The form opens with the error details already filled in.',
                                        )}
                                        button={t('Create bug report')}
                                    />
                                </li>
                                <li>
                                    <WithButton
                                        text={t(
                                            'Or click :button and paste it into the Error details field of the form.',
                                        )}
                                        button={t('Copy all')}
                                    />
                                </li>
                            </ol>
                            {reportTo.where && (
                                <p className="mt-3 text-[13px] text-gray-500 dark:text-slate-400">
                                    {t('The form is located in: :where', {
                                        where: reportTo.where,
                                    })}
                                </p>
                            )}
                            <p className="mt-1 text-[13px] text-gray-500 dark:text-slate-400">
                                {t(
                                    'The error details do not contain any names or email addresses.',
                                )}
                            </p>
                        </section>
                    )}

                    <section className="rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                        <h2 className="border-b border-gray-200 px-6 py-3 text-[13px] font-semibold text-gray-700 dark:border-slate-800 dark:text-slate-300">
                            {t('Details to report')}
                        </h2>
                        <dl className="grid grid-cols-[10rem_minmax(0,1fr)] gap-x-4 gap-y-2 px-6 py-4 text-[13px]">
                            {code && (
                                <>
                                    <dt className="text-gray-500 dark:text-slate-400">
                                        {t('Error code')}
                                    </dt>
                                    <dd className="font-mono font-semibold">
                                        {code}
                                    </dd>
                                </>
                            )}
                            {category?.label && (
                                <>
                                    <dt className="text-gray-500 dark:text-slate-400">
                                        {t('Error type')}
                                    </dt>
                                    <dd>{category.label}</dd>
                                </>
                            )}
                            {detail && (
                                <>
                                    <dt className="text-gray-500 dark:text-slate-400">
                                        {t('What went wrong')}
                                    </dt>
                                    <dd className="font-mono text-[12px] break-words">
                                        {detail}
                                    </dd>
                                </>
                            )}
                            {location && (
                                <>
                                    <dt className="text-gray-500 dark:text-slate-400">
                                        {t('Location in the code')}
                                    </dt>
                                    <dd className="font-mono text-[12px] break-all">
                                        {location}
                                    </dd>
                                </>
                            )}
                            {at && (
                                <>
                                    <dt className="text-gray-500 dark:text-slate-400">
                                        {t('Time of error')}
                                    </dt>
                                    <dd className="tabular-nums">{at}</dd>
                                </>
                            )}
                            <dt className="text-gray-500 dark:text-slate-400">
                                {t('Address')}
                            </dt>
                            <dd className="font-mono text-[12px] break-all">
                                {path}
                            </dd>
                            {env && (
                                <>
                                    <dt className="text-gray-500 dark:text-slate-400">
                                        {t('Environment')}
                                    </dt>
                                    <dd>{env}</dd>
                                </>
                            )}
                            {reportTo?.version && (
                                <>
                                    <dt className="text-gray-500 dark:text-slate-400">
                                        {t('Version')}
                                    </dt>
                                    <dd className="tabular-nums">
                                        {reportTo.version}
                                    </dd>
                                </>
                            )}
                        </dl>
                    </section>

                    {debug && (
                        <section className="rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                            <h2 className="flex items-center justify-between gap-2 border-b border-gray-200 px-6 py-3 text-[13px] font-semibold text-gray-700 dark:border-slate-800 dark:text-slate-300">
                                <span>{t('Technical details (local only)')}</span>
                                <a
                                    href={debug.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="font-normal text-primary underline"
                                >
                                    {t('Full error page')}
                                </a>
                            </h2>
                            <div className="px-6 py-4 font-mono text-[12px]">
                                <div className="font-semibold break-words">
                                    {debug.exception}
                                </div>
                                <div className="mt-1 break-words whitespace-pre-wrap">
                                    {debug.message}
                                </div>
                                <div className="mt-3 rounded bg-red-50 px-2 py-1 text-red-800 dark:bg-red-950/40 dark:text-red-300">
                                    {debug.location}
                                </div>
                                <ol className="mt-2 space-y-0.5 text-gray-600 dark:text-slate-400">
                                    {debug.frames.map((f, i) => (
                                        <li key={i} className="break-all">
                                            {f}
                                        </li>
                                    ))}
                                </ol>
                            </div>
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}

/** Zin met een knopnaam erin (:button), de knopnaam vet. */
function WithButton({ text, button }: { text: string; button: string }) {
    const [before, after] = text.split(':button');
    return (
        <>
            {before}
            <strong>{button}</strong>
            {after}
        </>
    );
}
