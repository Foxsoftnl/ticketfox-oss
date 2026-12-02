import { Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { RichText } from '@/components/rich-editor';
import { Crumbs, StageLabel, card } from './ui';
import type { PortalTicket } from './ui';
import { t } from '@/lib/i18n';

/** Tekst met <b>…</b> uit een vertaling als React-knopen (vet blijft vet). */
const withBold = (text: string) =>
    text
        .split(/<b>(.*?)<\/b>/)
        .map((part, i) => (i % 2 ? <b key={i}>{part}</b> : part));

type Props = {
    change: PortalTicket & {
        request: string | null;
        type: string | null;
        phase: string;
        created_at: string;
        planned: string | null;
        approval: {
            status: string;
            approver: string | null;
            note: string | null;
            at: string | null;
        } | null;
    };
    created: boolean;
};

/** Aanvraag die een (eenvoudige) wijziging werd, bijv. extra rechten. */
export default function PortalChange({ change: c, created }: Props) {
    return (
        <>
            <Head title={`${c.number} ${c.subject}`} />
            <Crumbs
                items={[
                    {
                        label: t('My requests'),
                        href: '/portaal/meldingen?soort=wijzigingen',
                    },
                    { label: c.subject },
                ]}
            />
            {created && (
                <div className="mb-4 rounded-lg bg-green-50 p-4 text-[14px] text-green-900 dark:bg-green-950/40 dark:text-green-200">
                    {withBold(
                        t(
                            '<b>Your request has been received</b> under number :number.',
                            { number: c.number },
                        ),
                    )}{' '}
                    {c.state === 'approval'
                        ? t(
                              'As soon as your manager approves, we will get started on it.',
                          )
                        : t('We will get started on it.')}
                </div>
            )}
            <div className="mb-5">
                <h1 className="text-2xl font-bold break-words">{c.subject}</h1>
                <p className="text-[14px] text-gray-500">{c.number}</p>
            </div>
            <div className="grid gap-5 md:grid-cols-[minmax(0,1fr)_300px]">
                <div className={`${card} text-[14px]`}>
                    <p className="mb-2 text-[12px] text-gray-500">
                        {t('Requested by :name on :date', {
                            name: c.caller,
                            date: c.created_at,
                        })}
                    </p>
                    {c.request ? (
                        <RichText html={c.request} />
                    ) : (
                        <p className="text-gray-500">{t('No description.')}</p>
                    )}
                </div>
                <aside className={`${card} h-fit`}>
                    <h2 className="mb-3 text-[17px] font-semibold">
                        {t('Request details')}
                    </h2>
                    <div className="mb-3 rounded-lg bg-brand-soft px-3 py-2.5">
                        <StageLabel t={c} detail={false} />
                    </div>
                    {c.approval && (
                        <div className="mb-3 flex gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[13px] text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                            <span>
                                {c.approval.status === 'pending'
                                    ? t('Waiting for approval from :name', {
                                          name:
                                              c.approval.approver ??
                                              t('your manager'),
                                      })
                                    : (() => {
                                          const vars = {
                                              name: c.approval.approver ?? t('manager'),
                                              date: c.approval.at,
                                          };
                                          if (c.approval.status === 'approved')
                                              return c.approval.at
                                                  ? t('Approved by :name on :date', vars)
                                                  : t('Approved by :name', vars);
                                          return c.approval.at
                                              ? t('Rejected by :name on :date', vars)
                                              : t('Rejected by :name', vars);
                                      })()}
                                {c.approval.note && (
                                    <span className="block italic">
                                        "{c.approval.note}"
                                    </span>
                                )}
                            </span>
                        </div>
                    )}
                    <dl className="space-y-2.5 border-t border-gray-100 pt-3 text-[14px] dark:border-slate-800">
                        <div>
                            <dt className="text-[12px] font-semibold text-gray-500">
                                {t('Status')}
                            </dt>
                            <dd>{c.status ?? '—'}</dd>
                        </div>
                        <div>
                            <dt className="text-[12px] font-semibold text-gray-500">
                                {t('Phase')}
                            </dt>
                            <dd>{c.phase}</dd>
                        </div>
                        {c.type && (
                            <div>
                                <dt className="text-[12px] font-semibold text-gray-500">
                                    {t('Type')}
                                </dt>
                                <dd>{c.type}</dd>
                            </div>
                        )}
                        {c.planned && (
                            <div>
                                <dt className="text-[12px] font-semibold text-gray-500">
                                    {t('Planned')}
                                </dt>
                                <dd>{c.planned}</dd>
                            </div>
                        )}
                    </dl>
                </aside>
            </div>
        </>
    );
}
