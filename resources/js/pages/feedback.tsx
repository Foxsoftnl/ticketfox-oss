import { Head, useForm, usePage } from '@inertiajs/react';
import { Star } from 'lucide-react';
import { useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { t, tc } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Props = {
    branding: { name: string; logo_url: string | null };
    state: 'open' | 'done' | 'expired' | 'invalid';
    ticket: {
        number: string;
        subject: string;
        completed_at: string | null;
    } | null;
    given: { rating: number; comment: string | null; at: string } | null;
    stars: number | null;
    commentRequiredMax: number;
    token: string;
};

const words = () => [
    '',
    t('Very dissatisfied'),
    t('Dissatisfied'),
    t('Neutral'),
    t('Satisfied'),
    t('Very satisfied'),
];

/** Openbare feedbackpagina (link uit de feedbackmail): sterren aanpassen, toelichting, één keer versturen. */
export default function Feedback({
    branding,
    state,
    ticket,
    given,
    stars,
    commentRequiredMax,
    token,
}: Props) {
    const color =
        (usePage().props as { tenant?: { primary_color?: string | null } })
            .tenant?.primary_color || '#2f8f4e';
    const form = useForm({ rating: stars ?? 0, comment: '' });
    const [hover, setHover] = useState(0);
    const required =
        form.data.rating > 0 && form.data.rating <= commentRequiredMax;
    const shown = hover || form.data.rating;

    return (
        <div className="min-h-screen bg-gray-50 px-4 py-10 text-gray-900 dark:bg-slate-950 dark:text-slate-100">
            <Head title={t('Feedback')} />
            <div className="mx-auto max-w-lg">
                <div className="mb-6 flex items-center gap-3">
                    {branding.logo_url ? (
                        <img
                            src={branding.logo_url}
                            alt={branding.name}
                            className="h-9 max-w-[180px] object-contain"
                        />
                    ) : (
                        <span className="text-lg font-semibold">
                            {branding.name}
                        </span>
                    )}
                </div>
                <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    {state === 'invalid' && (
                        <>
                            <h1 className="text-lg font-semibold">
                                {t('This link does not work')}
                            </h1>
                            <p className="mt-2 text-sm text-gray-600 dark:text-slate-400">
                                {t('Check that you opened the full link from the email.')}
                            </p>
                        </>
                    )}
                    {state === 'expired' && (
                        <>
                            <h1 className="text-lg font-semibold">
                                {t('This link has expired')}
                            </h1>
                            <p className="mt-2 text-sm text-gray-600 dark:text-slate-400">
                                {t(
                                    'Feedback on ticket :number could be given up to 7 days after our email. Thank you for taking the time to respond; if you have another question or problem, feel free to submit a new ticket.',
                                    { number: ticket?.number },
                                )}
                            </p>
                        </>
                    )}
                    {state === 'done' && given && (
                        <>
                            <h1 className="text-lg font-semibold">
                                {t('Thank you for your feedback')}
                            </h1>
                            <p className="mt-2 text-sm text-gray-600 dark:text-slate-400">
                                {t('You rated ticket :number on :date with:', {
                                    number: ticket?.number,
                                    date: given.at,
                                })}
                            </p>
                            <Stars
                                value={given.rating}
                                color={color}
                                className="mt-3"
                            />
                            {given.comment && (
                                <p className="mt-3 rounded-md bg-gray-50 p-3 text-sm whitespace-pre-wrap dark:bg-slate-800">
                                    {given.comment}
                                </p>
                            )}
                        </>
                    )}
                    {state === 'open' && ticket && (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(`/feedback/${token}`, {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            <h1 className="text-lg font-semibold">
                                {t('How satisfied are you?')}
                            </h1>
                            <p className="mt-1 text-sm text-gray-600 dark:text-slate-400">
                                {t('Ticket')}{' '}
                                <span className="font-medium tabular-nums">
                                    {ticket.number}
                                </span>
                                {ticket.completed_at && (
                                    <>
                                        {' '}
                                        ·{' '}
                                        {t('completed on :date', {
                                            date: ticket.completed_at,
                                        })}
                                    </>
                                )}
                            </p>
                            <p className="mt-1 text-sm">{ticket.subject}</p>

                            <div
                                className="mt-5 flex items-center gap-1"
                                onMouseLeave={() => setHover(0)}
                            >
                                {[1, 2, 3, 4, 5].map((n) => (
                                    <button
                                        key={n}
                                        type="button"
                                        aria-label={tc(':count star|:count stars', n)}
                                        aria-pressed={form.data.rating === n}
                                        onMouseEnter={() => setHover(n)}
                                        onClick={() =>
                                            form.setData('rating', n)
                                        }
                                        className="rounded p-0.5 focus-visible:outline-2 focus-visible:outline-offset-2"
                                    >
                                        <Star
                                            className="size-9"
                                            style={{
                                                color:
                                                    n <= shown
                                                        ? '#f5a400'
                                                        : '#cbd5e1',
                                            }}
                                            fill={
                                                n <= shown ? '#f5a400' : 'none'
                                            }
                                            strokeWidth={1.5}
                                        />
                                    </button>
                                ))}
                                <span className="ml-3 text-sm text-gray-600 dark:text-slate-400">
                                    {words()[shown] ?? ''}
                                </span>
                            </div>
                            {form.errors.rating && (
                                <p className="mt-1 text-sm text-red-600">
                                    {form.errors.rating}
                                </p>
                            )}

                            <label
                                htmlFor="comment"
                                className="mt-5 block text-sm font-medium"
                            >
                                {t('Your comment')}{' '}
                                {required ? (
                                    <span className="text-red-600">*</span>
                                ) : (
                                    <span className="font-normal text-gray-500">
                                        {t('(optional)')}
                                    </span>
                                )}
                            </label>
                            <textarea
                                id="comment"
                                rows={4}
                                value={form.data.comment}
                                onChange={(e) =>
                                    form.setData('comment', e.target.value)
                                }
                                placeholder={
                                    required
                                        ? t('What could have been better?')
                                        : t('Anything else you would like to add?')
                                }
                                className={cn(
                                    'mt-1 w-full rounded-md border bg-white p-2 text-sm dark:bg-slate-950',
                                    form.errors.comment
                                        ? 'border-red-500'
                                        : 'border-gray-300 dark:border-slate-700',
                                )}
                            />
                            {form.errors.comment && (
                                <p className="mt-1 text-sm text-red-600">
                                    {form.errors.comment}
                                </p>
                            )}

                            <button
                                type="submit"
                                disabled={
                                    !form.data.rating ||
                                    (required && !form.data.comment.trim()) ||
                                    form.processing
                                }
                                className="mt-5 rounded-md px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                                style={{ background: color }}
                            >
                                {t('Send feedback')}
                            </button>
                            <p className="mt-3 text-xs text-gray-500">
                                {t('You can give feedback once per ticket.')}
                            </p>
                        </form>
                    )}
                </div>
                <div className="mt-6 flex items-center justify-center gap-2 text-xs text-gray-500 dark:text-slate-500">
                    <AppLogoIcon className="h-4 w-auto" />
                    <span>Powered by Foxsoft TicketFox</span>
                </div>
            </div>
        </div>
    );
}

function Stars({
    value,
    color,
    className,
}: {
    value: number;
    color: string;
    className?: string;
}) {
    return (
        <div
            className={cn('flex items-center gap-1', className)}
            aria-label={t(':value of 5 stars', { value })}
            data-color={color}
        >
            {[1, 2, 3, 4, 5].map((n) => (
                <Star
                    key={n}
                    className="size-7"
                    style={{ color: n <= value ? '#f5a400' : '#cbd5e1' }}
                    fill={n <= value ? '#f5a400' : 'none'}
                    strokeWidth={1.5}
                />
            ))}
            <span className="ml-2 text-sm text-gray-600 dark:text-slate-400">
                {words()[value]}
            </span>
        </div>
    );
}
