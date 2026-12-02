import { Head, Link, router } from '@inertiajs/react';
import { Crumbs, Empty, StageLabel, card, field } from './ui';
import type { PortalTicket } from './ui';
import { t } from '@/lib/i18n';

type Props = {
    rows: PortalTicket[];
    status: 'open' | 'gesloten' | 'alle';
    soort: 'alle' | 'meldingen' | 'wijzigingen';
    mine: boolean;
    canWiden: boolean;
};

/** Mijn aanvragen: meldingen en aanvragen (wijzigingen), met filters SSP. */
export default function PortalTickets({
    rows,
    status,
    soort,
    mine,
    canWiden,
}: Props) {
    const go = (p: Partial<{ status: string; soort: string; mijn: string }>) =>
        router.get(
            '/portaal/meldingen',
            { status, soort, mijn: mine ? '1' : '0', ...p },
            { preserveState: true, preserveScroll: true },
        );
    return (
        <>
            <Head title={t('My requests')} />
            <Crumbs items={[{ label: t('My requests') }]} />
            <h1 className="mb-5 text-2xl font-bold">{t('My requests')}</h1>
            <div className="mb-5 flex flex-wrap items-end gap-4">
                <label className="block text-[13px] font-semibold">
                    {t('Status')}
                    <select
                        className={`${field} mt-1 w-44`}
                        value={status}
                        onChange={(e) => go({ status: e.target.value })}
                    >
                        <option value="open">{t('Open (status)')}</option>
                        <option value="gesloten">{t('Closed (portal filter)')}</option>
                        <option value="alle">{t('All (filter)')}</option>
                    </select>
                </label>
                <label className="block text-[13px] font-semibold">
                    {t('Request type')}
                    <select
                        className={`${field} mt-1 w-44`}
                        value={soort}
                        onChange={(e) => go({ soort: e.target.value })}
                    >
                        <option value="alle">{t('All (filter)')}</option>
                        <option value="meldingen">{t('Tickets')}</option>
                        <option value="wijzigingen">
                            {t('Requests (changes)')}
                        </option>
                    </select>
                </label>
                {canWiden && (
                    <label className="flex cursor-pointer items-center gap-3 pb-2 text-[14px]">
                        {t('Only show my requests')}
                        <button
                            type="button"
                            role="switch"
                            aria-checked={mine}
                            onClick={() => go({ mijn: mine ? '0' : '1' })}
                            className={`relative h-6 w-11 rounded-full transition ${mine ? 'bg-primary' : 'bg-gray-300 dark:bg-slate-600'}`}
                        >
                            <span
                                className={`absolute top-0.5 size-5 rounded-full bg-white shadow transition-all ${mine ? 'left-[22px]' : 'left-0.5'}`}
                            />
                        </button>
                    </label>
                )}
            </div>
            {rows.length === 0 ? (
                <Empty title={t('No requests found')}>
                    <Link
                        href="/portaal/meldingen/nieuw"
                        className="text-primary hover:underline"
                    >
                        {t('Create a ticket')}
                    </Link>
                </Empty>
            ) : (
                <div className={`${card} overflow-x-auto p-2`}>
                    <table className="w-full text-[14px]">
                        <thead>
                            <tr className="border-b-2 border-gray-200 text-left dark:border-slate-700">
                                <th className="px-3 py-2.5 font-semibold">
                                    {t('Number')}
                                </th>
                                <th className="px-3 py-2.5 font-semibold">
                                    {t('Description (request)')}
                                </th>
                                {!mine && (
                                    <th className="px-3 py-2.5 font-semibold">
                                        {t('Applicant')}
                                    </th>
                                )}
                                <th className="px-3 py-2.5 font-semibold">
                                    {t('Status')}
                                </th>
                                <th className="px-3 py-2.5 font-semibold whitespace-nowrap">
                                    {t('Reported on')}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => (
                                <tr
                                    key={`${row.kind}${row.id}`}
                                    className="border-b border-gray-100 align-top last:border-0 hover:bg-gray-50 dark:border-slate-800 dark:hover:bg-slate-800/50"
                                >
                                    <td className="px-3 py-3 whitespace-nowrap">
                                        <Link
                                            href={row.url!}
                                            className="text-primary underline-offset-2 hover:underline"
                                        >
                                            {row.number}
                                        </Link>
                                    </td>
                                    <td className="px-3 py-3">
                                        <Link
                                            href={row.url!}
                                            className="font-medium hover:text-primary"
                                        >
                                            {row.subject}
                                        </Link>
                                        {row.kind === 'change' && (
                                            <span className="ml-2 rounded bg-gray-100 px-1.5 text-[11px] text-gray-600 dark:bg-slate-800">
                                                {t('Request (badge)')}
                                            </span>
                                        )}
                                    </td>
                                    {!mine && (
                                        <td className="px-3 py-3 text-gray-600 dark:text-slate-300">
                                            {row.caller}
                                        </td>
                                    )}
                                    <td className="px-3 py-3">
                                        <StageLabel t={row} />
                                    </td>
                                    <td className="px-3 py-3 whitespace-nowrap text-gray-600 dark:text-slate-300">
                                        {row.created}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </>
    );
}
