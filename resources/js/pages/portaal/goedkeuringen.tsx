import { Head, router } from '@inertiajs/react';
import { Check, ShieldCheck, X } from 'lucide-react';
import { useState } from 'react';
import { RichText } from '@/components/rich-editor';
import { Crumbs, Empty, card, field, outlineBtn, primaryBtn } from './ui';
import { t } from '@/lib/i18n';

type Row = {
    id: number;
    status: 'pending' | 'approved' | 'rejected';
    note: string | null;
    requester: string | null;
    form: string | null;
    number: string | null;
    subject: string | null;
    request: string | null;
    at: string;
    decided: string | null;
    /** Autorisatie-activiteit: de wijziging waar hij bij hoort */
    context: { number: string; subject: string; request: string | null } | null;
};

function Pending({ a }: { a: Row }) {
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const decide = (decision: 'approve' | 'reject') => {
        if (decision === 'reject' && !note.trim())
            return setError(t('Say why you are rejecting the request.'));
        setBusy(true);
        router.post(
            `/portaal/goedkeuringen/${a.id}`,
            { decision, note },
            {
                preserveScroll: true,
                onFinish: () => setBusy(false),
                onError: (e) => setError(Object.values(e)[0] ?? null),
            },
        );
    };
    return (
        <li className={card}>
            <div className="mb-2 flex flex-wrap items-baseline gap-x-3">
                <span className="text-[16px] font-semibold">{a.subject}</span>
                <span className="text-[13px] text-gray-500">
                    {a.number} · {a.form}
                </span>
            </div>
            <p className="mb-3 text-[14px]">
                {(() => {
                    const [before, after] = t(
                        a.context
                            ? 'For :name · requested on :date'
                            : 'Requested by :name · requested on :date',
                        { date: a.at },
                    ).split(':name');
                    return (
                        <>
                            {before}
                            <b>{a.requester}</b>
                            {after}
                        </>
                    );
                })()}
            </p>
            {a.request && (
                <div className="mb-4 rounded-lg bg-gray-50 p-3 text-[14px] dark:bg-slate-800/60">
                    <RichText html={a.request} />
                </div>
            )}
            {a.context && (
                <details className="mb-4 rounded-lg border border-gray-200 px-3 py-2 text-[14px] dark:border-slate-700">
                    <summary className="cursor-pointer text-[13px] text-gray-600 dark:text-slate-400">
                        {(() => {
                            const [before, after] = t(
                                'For change :number: :subject',
                                { subject: a.context.subject },
                            ).split(':number');
                            return (
                                <>
                                    {before}
                                    <b>{a.context.number}</b>
                                    {after}
                                </>
                            );
                        })()}
                    </summary>
                    {a.context.request && (
                        <div className="mt-2">
                            <RichText html={a.context.request} />
                        </div>
                    )}
                </details>
            )}
            <textarea
                rows={2}
                className={field}
                placeholder={t('Explanation (required when rejecting)')}
                value={note}
                onChange={(e) => (setNote(e.target.value), setError(null))}
            />
            {error && <p className="mt-1 text-[13px] text-red-600">{error}</p>}
            <div className="mt-3 flex justify-end gap-2">
                <button
                    type="button"
                    disabled={busy}
                    className={outlineBtn}
                    onClick={() => decide('reject')}
                >
                    <X className="size-4" /> {t('Reject')}
                </button>
                <button
                    type="button"
                    disabled={busy}
                    className={primaryBtn}
                    onClick={() => decide('approve')}
                >
                    <Check className="size-4" /> {t('Approve (portal)')}
                </button>
            </div>
        </li>
    );
}

/** Goedkeuringen: akkoordverzoeken van je mensen (bijv. extra rechten, aanschaf). */
export default function PortalApprovals({
    pending,
    done,
}: {
    pending: Row[];
    done: Row[];
}) {
    return (
        <>
            <Head title={t('Approvals')} />
            <Crumbs items={[{ label: t('Approvals') }]} />
            <h1 className="mb-1 flex items-center gap-2 text-2xl font-bold">
                <ShieldCheck className="size-6 text-primary" />{' '}
                {t('Approvals')}
            </h1>
            <p className="mb-5 text-[14px] text-gray-600 dark:text-slate-400">
                {t('Requests from your staff awaiting your approval.')}
            </p>
            {pending.length === 0 ? (
                <Empty title={t('Nothing to review')}>
                    {t('No requests are awaiting your approval.')}
                </Empty>
            ) : (
                <ul className="space-y-4">
                    {pending.map((a) => (
                        <Pending key={a.id} a={a} />
                    ))}
                </ul>
            )}
            {done.length > 0 && (
                <section className="mt-8">
                    <h2 className="mb-2 text-[17px] font-semibold">
                        {t('Previously reviewed')}
                    </h2>
                    <div className={`${card} p-2`}>
                        <table className="w-full text-[14px]">
                            <tbody>
                                {done.map((a) => (
                                    <tr
                                        key={a.id}
                                        className="border-b border-gray-100 last:border-0 dark:border-slate-800"
                                    >
                                        <td className="px-3 py-2">
                                            <span className="font-medium">
                                                {a.subject}
                                            </span>
                                            <span className="block text-[12px] text-gray-500">
                                                {a.number} · {a.requester}
                                            </span>
                                        </td>
                                        <td className="px-3 py-2">
                                            {a.status === 'approved' ? (
                                                <span className="font-semibold text-green-700">
                                                    {t('Approved (portal)')}
                                                </span>
                                            ) : (
                                                <span className="font-semibold text-red-700">
                                                    {t('Rejected')}
                                                </span>
                                            )}
                                            {a.note && (
                                                <span className="block text-[12px] text-gray-500 italic">
                                                    "{a.note}"
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2 text-right whitespace-nowrap text-gray-500">
                                            {a.decided}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            )}
        </>
    );
}
