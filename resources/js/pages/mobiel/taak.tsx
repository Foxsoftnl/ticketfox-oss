import { Head, Link, router, usePage } from '@inertiajs/react';
import { CheckCircle2, RotateCcw, SendHorizontal } from 'lucide-react';
import { useState } from 'react';
import {
    Card,
    Field,
    MobileHeader,
    Row,
    Sheet,
    inputCls,
    toHtml,
} from '@/components/mobile/ui';
import { OperatorIcon } from '@/components/operator/icons';
import { RichText } from '@/components/rich-editor';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Outcome = 'done' | 'skipped' | 'anomaly';
type Entry = {
    id: number;
    type: string;
    body: string;
    at: string;
    author: string;
};
type Props = {
    task: {
        id: number;
        number: string;
        subject: string;
        type: string | null;
        status: string | null;
        category: string | null;
        start: string | null;
        end: string | null;
        operator: string | null;
        group: string | null;
        description: string | null;
        outcome: Outcome | null;
        outcome_label: string | null;
        outcome_reason: string | null;
        overdue: boolean;
        archived: boolean;
        state: string;
        time_total: number;
        objects: {
            id: number;
            number: string;
            type: string | null;
            summary: string;
        }[];
        timeline: Entry[];
    };
    outcomes: Record<Outcome, string>;
    reasons: Record<Outcome, boolean>;
    time: boolean;
    can: { write: boolean };
};

const minutes = (n: number) =>
    n >= 60
        ? n % 60
            ? t(':hours h :minutes min', {
                  hours: Math.floor(n / 60),
                  minutes: n % 60,
              })
            : t(':hours h', { hours: Math.floor(n / 60) })
        : t(':minutes min', { minutes: n });

/**
 * Taak (operationele activiteit) op de telefoon: gegevens, objecten en tijdlijn; onderin een actie toevoegen (met
 * bestede tijd) en afronden met Gereed, Overgeslagen of Afwijking (met reden), of heropenen.
 */
export default function Taak({ task, outcomes, reasons, time, can }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [text, setText] = useState('');
    const [mins, setMins] = useState('');
    const [busy, setBusy] = useState(false);
    const [finish, setFinish] = useState<Outcome | null>(null);
    const [reason, setReason] = useState('');
    const writable = can.write;

    const post = (data: Record<string, unknown>, after?: () => void) => {
        setBusy(true);
        router.post(
            `/m/taken/${task.id}`,
            data as Parameters<typeof router.post>[1],
            {
                preserveScroll: true,
                onSuccess: () => after?.(),
                onFinish: () => setBusy(false),
            },
        );
    };
    const entries = [...task.timeline].reverse();

    return (
        <>
            <Head title={`${task.number} ${task.subject}`} />
            <MobileHeader
                back="/m"
                title={task.subject}
                sub={`${task.number} · ${task.state}`}
            />

            <Card
                title={
                    <span className="flex items-center gap-2">
                        <OperatorIcon
                            name={task.outcome ? 'task_done' : 'task'}
                            className="size-5 text-primary"
                        />
                        {t('Task')}
                    </span>
                }
            >
                <div className="py-1.5">
                    <Row label={t('Type')}>{task.type ?? '—'}</Row>
                    {task.category && <Row label={t('Category')}>{task.category}</Row>}
                    <Row label={t('Status')}>{task.status ?? '—'}</Row>
                    <Row label={t('Start date')}>{task.start ?? '—'}</Row>
                    <Row label={t('End date')}>
                        <span
                            className={cn(
                                task.overdue && 'font-semibold text-red-700',
                            )}
                        >
                            {task.end ?? '—'}
                        </span>
                    </Row>
                    <Row label={t('Operator')}>
                        {task.operator
                            ? `${task.operator}${task.group ? ` (${task.group})` : ''}`
                            : (task.group ?? t('Not assigned'))}
                    </Row>
                    {time && task.time_total > 0 && (
                        <Row label={t('Time spent')}>{minutes(task.time_total)}</Row>
                    )}
                    {task.outcome && (
                        <Row label={t('Completed')}>
                            <span className="font-semibold">
                                {task.outcome_label}
                            </span>
                            {task.outcome_reason && (
                                <span className="block text-[13px] text-gray-600 dark:text-slate-400">
                                    {task.outcome_reason}
                                </span>
                            )}
                        </Row>
                    )}
                </div>
                {writable && (
                    <div className="flex flex-wrap gap-2 border-t border-gray-200 px-4 py-3 dark:border-slate-800">
                        {task.outcome ? (
                            <button
                                type="button"
                                disabled={busy}
                                onClick={() => post({ outcome: null })}
                                className="flex h-10 items-center gap-2 rounded border border-gray-300 px-4 text-[15px] font-semibold"
                            >
                                <RotateCcw className="size-4" /> {t('Reopen')}
                            </button>
                        ) : (
                            (Object.keys(outcomes) as Outcome[]).map((k) => (
                                <button
                                    key={k}
                                    type="button"
                                    disabled={busy}
                                    onClick={() => {
                                        setReason('');
                                        setFinish(k);
                                    }}
                                    className={cn(
                                        'flex h-10 flex-1 items-center justify-center gap-1.5 rounded px-3 text-[15px] font-semibold',
                                        k === 'done'
                                            ? 'bg-green-700 text-white'
                                            : 'border border-gray-300',
                                    )}
                                >
                                    {k === 'done' && (
                                        <CheckCircle2 className="size-4" />
                                    )}
                                    {outcomes[k]}
                                </button>
                            ))
                        )}
                    </div>
                )}
            </Card>

            {task.description && (
                <Card title={t('Task description')}>
                    <RichText
                        html={task.description}
                        className="px-4 py-3 text-[15px] break-words [&_img]:max-w-full"
                    />
                </Card>
            )}

            {task.objects.length > 0 && (
                <Card title={t('Objects (:count)', { count: task.objects.length })}>
                    <ul>
                        {task.objects.map((o) => (
                            <li
                                key={o.id}
                                className="border-b border-gray-200 last:border-b-0 dark:border-slate-800"
                            >
                                <Link
                                    href={`/m/assets/${o.id}`}
                                    className="block px-4 py-2.5 active:bg-gray-50"
                                >
                                    <span className="text-[15px] font-semibold">
                                        {o.number}
                                    </span>
                                    <span className="block truncate text-[13px] text-gray-600 dark:text-slate-400">
                                        {[o.type, o.summary]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Card>
            )}

            <div
                className={cn(
                    'mt-3 space-y-2.5 border-t border-gray-200 bg-slate-100 px-3 pt-3 dark:border-slate-800 dark:bg-slate-950',
                    writable ? 'pb-40' : 'pb-6',
                )}
            >
                {entries.length === 0 && (
                    <p className="px-2 py-4 text-center text-[13px] text-gray-500">
                        {t('No actions yet.')}
                    </p>
                )}
                {entries.map((e) =>
                    e.type === 'system' ? (
                        <p
                            key={e.id}
                            className="px-2 text-center text-[12px] text-gray-500"
                        >
                            {e.body.replace(/<[^>]+>/g, '')}
                            {e.author ? ` ${t('by :name', { name: e.author })}` : ''} ·{' '}
                            {e.at}
                        </p>
                    ) : (
                        <div
                            key={e.id}
                            className="ml-8 rounded-2xl rounded-br-md border border-gray-200 bg-white px-3 py-2.5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div className="flex items-baseline gap-2 text-[13px]">
                                <span className="min-w-0 flex-1 truncate font-bold">
                                    {e.author}
                                </span>
                                <span className="text-[12px] text-gray-500">
                                    {e.at}
                                </span>
                            </div>
                            {e.body && (
                                <RichText
                                    html={e.body}
                                    className="mt-1 text-[15px] break-words [&_img]:max-w-full"
                                />
                            )}
                        </div>
                    ),
                )}
            </div>

            {writable && !task.archived && (
                <div className="fixed inset-x-0 bottom-[calc(env(safe-area-inset-bottom)+54px)] z-30 border-t border-gray-300 bg-white px-2 py-2 dark:border-slate-800 dark:bg-slate-900">
                    {errors.time_spent && (
                        <p className="px-2 pb-1 text-[13px] text-red-600">
                            {errors.time_spent}
                        </p>
                    )}
                    <div className="flex items-end gap-1">
                        <textarea
                            value={text}
                            onChange={(e) => setText(e.target.value)}
                            rows={Math.min(
                                5,
                                Math.max(1, text.split('\n').length),
                            )}
                            placeholder={t('Add an action')}
                            className={cn(
                                inputCls,
                                'h-auto min-h-10 resize-none rounded-full px-4 py-2 leading-snug',
                            )}
                        />
                        {time && (
                            <input
                                type="number"
                                inputMode="numeric"
                                min={0}
                                max={100000}
                                value={mins}
                                onChange={(e) => setMins(e.target.value)}
                                aria-label={t('Time spent (minutes)')}
                                title={t('Time spent (minutes)')}
                                placeholder={t('min (minutes)')}
                                className={cn(
                                    inputCls,
                                    'w-16 shrink-0 rounded-full px-2 text-center',
                                )}
                            />
                        )}
                        <button
                            type="button"
                            disabled={
                                busy || (!text.trim() && !(Number(mins) > 0))
                            }
                            onClick={() =>
                                post(
                                    {
                                        action: text.trim()
                                            ? toHtml(text)
                                            : null,
                                        time_spent: Number(mins) || 0,
                                    },
                                    () => {
                                        setText('');
                                        setMins('');
                                    },
                                )
                            }
                            aria-label={t('Save')}
                            className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-white disabled:opacity-50"
                        >
                            <SendHorizontal className="size-4.5" />
                        </button>
                    </div>
                </div>
            )}

            <Sheet
                open={!!finish}
                onClose={() => setFinish(null)}
                title={finish ? outcomes[finish] : ''}
            >
                {finish && (
                    <div className="space-y-3 p-4">
                        <Field label={t('Reason')} required={reasons[finish]}>
                            <textarea
                                autoFocus
                                value={reason}
                                onChange={(e) => setReason(e.target.value)}
                                rows={4}
                                maxLength={2000}
                                className={cn(inputCls, 'h-auto py-2')}
                            />
                            {errors.outcome_reason && (
                                <p className="mt-1 text-[13px] text-red-600">
                                    {errors.outcome_reason}
                                </p>
                            )}
                        </Field>
                        {time && (
                            <Field label={t('Time spent (minutes)')}>
                                <input
                                    type="number"
                                    inputMode="numeric"
                                    min={0}
                                    max={100000}
                                    value={mins}
                                    onChange={(e) => setMins(e.target.value)}
                                    className={inputCls}
                                />
                                {errors.time_spent && (
                                    <p className="mt-1 text-[13px] text-red-600">
                                        {errors.time_spent}
                                    </p>
                                )}
                            </Field>
                        )}
                        <button
                            type="button"
                            disabled={
                                busy || (reasons[finish] && !reason.trim())
                            }
                            onClick={() =>
                                post(
                                    {
                                        outcome: finish,
                                        outcome_reason: reason.trim() || null,
                                        time_spent: Number(mins) || 0,
                                    },
                                    () => {
                                        setFinish(null);
                                        setMins('');
                                    },
                                )
                            }
                            className="h-10 w-full rounded bg-primary text-[15px] font-semibold text-white disabled:opacity-50"
                        >
                            {t('Report :outcome', { outcome: outcomes[finish] })}
                        </button>
                    </div>
                )}
            </Sheet>
        </>
    );
}
