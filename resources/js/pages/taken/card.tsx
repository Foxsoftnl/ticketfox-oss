import { Head, router, useForm } from '@inertiajs/react';
import { ChevronDown, Link2, Unlink } from 'lucide-react';
import { useState } from 'react';
import {
    ArchivedBanner,
    ArchivedBadge,
    useArchive,
} from '@/components/archive';
import { CardHistory } from '@/components/audit-log-view';
import type { AuditRow } from '@/components/audit-log-view';
import { CardTimeline } from '@/components/card-timeline';
import type { CardTimelineEntry } from '@/components/card-timeline';
import {
    Block,
    MinutesInput,
    Row,
    fmtMinutes,
    input,
} from '@/components/card/form-bits';
import { RequestBubble } from '@/components/card/request-bubble';
import { ResourceAttachments } from '@/components/card/resource-attachments';
import type { ResourceAttachment } from '@/components/card/resource-attachments';
import { CopyText } from '@/components/copy-text';
import { OptionComplete } from '@/components/fields/inline-complete';
import { PickMenu, applyPick } from '@/components/fields/pick-menu';
import { DateTimeInput } from '@/components/fields/time-input';
import { LinkDialog } from '@/components/link-dialog';
import { ObjectLinks } from '@/components/object-links';
import type { LinkedObject } from '@/components/object-links';
import {
    OperatorIcon,
    cardIconName,
    ticketIconName,
    IconBadge,
} from '@/components/operator/icons';
import {
    useDraft,
    useIsActiveTab,
    useTab,
    useTabSave,
} from '@/components/operator/tabs';
import { RefreshButton } from '@/components/refresh-button';
import { SaveButton } from '@/components/save-button';
import { useTimeSpent } from '@/components/tickets/time-spent-dialog';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Opt = { value: number; label: string };
type LinkRow = {
    id: number;
    number: string | null;
    title: string;
    sub?: string | null;
    url: string;
    line?: number;
    done?: boolean;
};
type LinkKey = 'meldingen' | 'vestigingen' | 'locaties';
type Outcome = 'done' | 'skipped' | 'anomaly';

type Props = {
    task: {
        id: number;
        number: string;
        done: boolean;
        archived: string | null;
        archive_reason: string | null;
        state: string;
        overdue: boolean;
        timeline: CardTimelineEntry[];
        links?: Record<string, string>;
        objects: LinkedObject[];
        link_cards: Record<LinkKey, LinkRow[]>;
        attachments: ResourceAttachment[];
        time_total: number;
        series: { id: number; subject: string } | null;
        completed: string | null;
        created: string;
        updated: string;
    } | null;
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    values: Record<string, any>;
    options: {
        types: Opt[];
        statuses: Opt[];
        time_reasons: Opt[];
        categories: (Opt & { children: Opt[] })[];
        groups: (Opt & { operators: Opt[] })[];
        operators: Opt[];
    };
    settings: {
        categories: boolean;
        reason_done: boolean;
        reason_skipped: boolean;
        reason_anomaly: boolean;
        time_registration: boolean;
        time_ask_complete: boolean;
        time_ask_status: boolean;
        time_required: boolean;
        time_reason: boolean;
    };
    history?: AuditRow[];
    can: {
        write: boolean;
        archive: boolean;
        create: boolean;
        series: boolean;
        series_read: boolean;
        ticket1: boolean;
        ticket2: boolean;
        assets: boolean;
    };
};

const outcomes = (): [Outcome, string][] => [
    ['done', t('Resolved')],
    ['skipped', t('Skipped')],
    ['anomaly', t('Anomaly')],
];

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Taak (T2611 001): een operationele activiteit. */
export default function TaskCard({
    task,
    values,
    options,
    settings,
    history,
    can,
}: Props) {
    const isNew = !task;
    const active = useIsActiveTab();
    const form = useForm(values);
    const changes = useRealDirty(form.data, values);
    useDraft(
        form.data,
        values,
        (c) => form.setData((v: typeof form.data) => ({ ...v, ...c })),
        [],
    );
    const { askTime, timeDialog } = useTimeSpent();
    const { archive, dialog: archiveDialog } = useArchive();
    const d = form.data;
    const err = form.errors as Record<string, string>;
    const readOnly = !can.write;
    const [tab, setTab] = useState<
        'algemeen' | 'koppelingen' | 'bijlagen' | 'geschiedenis'
    >('algemeen');

    const icon = cardIconName(
        'task',
        task?.done
            ? values.outcome === 'skipped'
                ? 'rejected'
                : 'done'
            : 'open',
    );
    useTab({
        title: isNew
            ? d.subject || t('New task')
            : `${task.number} ${d.subject}`,
        subtitle: t('Task'),
        icon,
        dirty: changes.dirty,
    });

    const set = (k: string, v: unknown) => form.setData(k, v);
    const opsOf = (group: number | null) =>
        group
            ? (options.groups.find((g) => g.value === group)?.operators ?? [])
            : options.operators;
    const reasonRequired = (o: Outcome | null) =>
        !!o &&
        (o === 'done'
            ? settings.reason_done
            : o === 'skipped'
              ? settings.reason_skipped
              : settings.reason_anomaly);

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (readOnly) return resolve(false);
            const submit = (
                time: {
                    minutes: number;
                    reason: string;
                    reasonId: number | null;
                } | null,
            ) => {
                form.transform((data) =>
                    time
                        ? {
                              ...data,
                              time_spent: time.minutes,
                              time_reason: time.reason,
                              time_reason_id: time.reasonId,
                          }
                        : data,
                );
                const opts = {
                    preserveScroll: true,
                    onSuccess: () => {
                        const next = {
                            ...form.data,
                            action: '',
                            time_spent: 0,
                            time_reason: '',
                            time_reason_id: null,
                        };
                        form.setData(next);
                        form.setDefaults(next);
                        changes.reset(next);
                        resolve(true);
                    },
                    onError: () => resolve(false),
                };
                if (isNew) form.post('/taken', opts);
                else form.put(`/taken/${task.id}`, opts);
            };
            // Bestede tijd vragen bij afronden of statuswijziging (Instellingen → Taken)
            const moment =
                isNew || !settings.time_registration || Number(d.time_spent) > 0
                    ? null
                    : settings.time_ask_complete && d.outcome && !values.outcome
                      ? 'afronden'
                      : settings.time_ask_status &&
                          (d.status_id ?? null) !== (values.status_id ?? null)
                        ? 'statuswijziging'
                        : null;
            if (moment) {
                void askTime({
                    required: settings.time_required,
                    reason: settings.time_reason,
                    reasons: options.time_reasons,
                    moment,
                }).then((answer) => {
                    if (answer === null) return resolve(false);
                    submit(answer === 'skip' ? null : answer);
                });
                return;
            }
            submit(null);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active,
    });
    useTabSave(save);

    const subcats =
        options.categories.find((c) => c.value === d.category_id)?.children ??
        [];
    const linkCount = task
        ? Object.values(task.link_cards).reduce((n, l) => n + l.length, 0) +
          task.objects.length
        : 0;
    const pick = (p: Parameters<typeof applyPick>[0]) => {
        const r = applyPick(p, options.groups, {
            group: d.operator_group_id ?? null,
            operator: d.operator_id ?? null,
        });
        form.setData({
            ...d,
            operator_group_id: r.group,
            operator_id: r.operator,
        });
    };

    /** Nieuwe taak → Herhalen…: nieuwe takenreeks openen, vooraf ingevuld met wat er al staat. */
    const repeat = () => {
        const q = new URLSearchParams();
        const put = (k: string, v: unknown) =>
            v !== null && v !== undefined && v !== '' && q.set(k, String(v));
        put('subject', d.subject);
        put('task_type_id', d.task_type_id);
        put('category_id', d.category_id);
        put('subcategory_id', d.subcategory_id);
        put('operator_group_id', d.operator_group_id);
        put('operator_id', d.operator_id);
        put('status_id', d.status_id);
        if (d.description && d.description.length < 4000)
            put('description', d.description);
        if (d.start_at) {
            put('start_date', String(d.start_at).slice(0, 10));
            put('time', String(d.start_at).slice(11, 16));
            if (d.end_at) {
                const minutes = Math.round(
                    (new Date(d.end_at).getTime() -
                        new Date(d.start_at).getTime()) /
                        60000,
                );
                if (minutes > 0) put('duration_minutes', minutes);
            }
        }
        open(`/takenreeksen/nieuw?${q.toString()}`);
    };

    return (
        <>
            {timeDialog}
            {archiveDialog}
            <Head
                title={isNew ? t('New task') : `${task.number} ${d.subject}`}
            />
            <div className="sticky top-0 z-20 bg-background">
                <div className="flex h-[52px] items-center gap-3 px-6 pt-2">
                    <h1 className="flex min-w-0 items-center gap-3 text-xl">
                        <IconBadge name={icon} />
                        {isNew ? (
                            <span className="text-gray-600 dark:text-slate-400">
                                {t('Task')}
                            </span>
                        ) : (
                            <CopyText
                                text={task.number}
                                title={t('Click to copy the task number')}
                                className="text-gray-600 tabular-nums dark:text-slate-400"
                            />
                        )}
                        <span className="truncate font-bold">
                            {d.subject || t('(new)')}
                        </span>
                        {task?.archived && (
                            <ArchivedBadge reason={task.archive_reason} />
                        )}
                    </h1>
                    <div className="ml-auto flex shrink-0 items-center gap-2">
                        {!readOnly && (
                            <SaveButton
                                dirty={changes.dirty}
                                processing={form.processing}
                                isNew={isNew}
                                onClick={() => void save()}
                            />
                        )}
                        {isNew && can.series && (
                            <Button variant="outline" onClick={repeat}>
                                <OperatorIcon name="task_series" />{' '}
                                {t('Repeat…')}
                            </Button>
                        )}
                        {!isNew && (
                            <div className="tf-button-group">
                                <RefreshButton />
                                {task.series
                                    ? can.series_read && (
                                          <Button
                                              variant="outline"
                                              onClick={() =>
                                                  open(
                                                      `/takenreeksen/${task.series!.id}`,
                                                  )
                                              }
                                          >
                                              <OperatorIcon name="task_series" />{' '}
                                              {t('Manage series')}
                                          </Button>
                                      )
                                    : can.series && (
                                          <Button
                                              variant="outline"
                                              onClick={() =>
                                                  open(
                                                      `/takenreeksen/nieuw?taak=${task.id}`,
                                                  )
                                              }
                                          >
                                              <OperatorIcon name="task_series" />{' '}
                                              {t('Make recurring')}
                                          </Button>
                                      )}
                                {(can.ticket1 || can.ticket2 || can.create) && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="outline">
                                                {t('Create')} <ChevronDown />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent
                                            align="end"
                                            className="w-56"
                                        >
                                            {can.ticket1 && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        open(
                                                            `/meldingen/nieuw?lijn=1&taak=${task.id}`,
                                                        )
                                                    }
                                                >
                                                    <OperatorIcon name="ticket1" />{' '}
                                                    {t('First-line ticket')}
                                                </DropdownMenuItem>
                                            )}
                                            {can.ticket2 && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        open(
                                                            `/meldingen/nieuw?lijn=2&taak=${task.id}`,
                                                        )
                                                    }
                                                >
                                                    <OperatorIcon name="ticket2" />{' '}
                                                    {t('Second-line ticket')}
                                                </DropdownMenuItem>
                                            )}
                                            {can.create && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        open('/taken/nieuw')
                                                    }
                                                >
                                                    <OperatorIcon name="task" />{' '}
                                                    {t('Task')}
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button variant="outline">
                                            {t('More')} <ChevronDown />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        align="end"
                                        className="w-52"
                                    >
                                        <DropdownMenuItem
                                            disabled={
                                                !can.archive || !!task.archived
                                            }
                                            onSelect={() =>
                                                void archive({
                                                    title: t('Archive task?'),
                                                    url: `/taken/${task.id}/archiveren`,
                                                })
                                            }
                                        >
                                            {t('Archive')}
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                        )}
                    </div>
                </div>
                <nav className="mt-3 flex gap-1 border-b border-gray-200 px-6 dark:border-slate-800">
                    {(
                        [
                            ['algemeen', t('General')],
                            ...(task
                                ? ([
                                      [
                                          'koppelingen',
                                          t('Links (:count)', {
                                              count: linkCount,
                                          }),
                                      ],
                                      [
                                          'bijlagen',
                                          t('Attachments (:count)', {
                                              count: task.attachments.length,
                                          }),
                                      ],
                                      ['geschiedenis', t('History')],
                                  ] as const)
                                : []),
                        ] as const
                    ).map(([k, label]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => {
                                setTab(k);
                                if (k === 'geschiedenis')
                                    router.reload({ only: ['history'] });
                            }}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
                                tab === k
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-gray-600 hover:text-gray-900',
                            )}
                        >
                            {label}
                        </button>
                    ))}
                </nav>
            </div>

            {task && (
                <ArchivedBanner
                    date={task.archived}
                    reason={task.archive_reason}
                    restoreUrl={`/taken/${task.id}/herstellen`}
                    canRestore={can.archive}
                    what={t('This task')}
                />
            )}

            {tab === 'algemeen' && (
                <div className="grid gap-8 px-6 py-4 text-[13px] lg:grid-cols-[minmax(380px,520px)_minmax(0,1fr)]">
                    <fieldset disabled={readOnly} className="space-y-4">
                        {task && (
                            <div
                                className={cn(
                                    'rounded bg-gray-100 px-3 py-1.5 dark:bg-slate-800',
                                    task.overdue &&
                                        'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300',
                                )}
                            >
                                <span className="text-gray-600 dark:text-slate-400">
                                    {t('Task')}
                                </span>{' '}
                                : <b>{task.state}</b>
                                {task.completed && (
                                    <span className="text-gray-600 dark:text-slate-400">
                                        {' '}
                                        · {task.completed}
                                    </span>
                                )}
                                {task.series && (
                                    <button
                                        type="button"
                                        className="ml-2 text-primary hover:underline"
                                        onClick={() =>
                                            open(
                                                `/takenreeksen/${task.series!.id}`,
                                            )
                                        }
                                    >
                                        {t('Series: :name', {
                                            name: task.series.subject,
                                        })}
                                    </button>
                                )}
                            </div>
                        )}
                        <Block title={t('Task')}>
                            <Row
                                label={t('Brief description')}
                                required
                                error={err.subject}
                            >
                                <input
                                    className={cn(
                                        input,
                                        err.subject && 'border-red-400',
                                    )}
                                    value={d.subject ?? ''}
                                    autoFocus={isNew}
                                    maxLength={255}
                                    onChange={(e) =>
                                        set('subject', e.target.value)
                                    }
                                />
                            </Row>
                            <Row
                                label={t('Type of task')}
                                error={err.task_type_id}
                            >
                                <OptionComplete
                                    value={d.task_type_id ?? null}
                                    options={options.types}
                                    disabled={readOnly}
                                    onChange={(v) => set('task_type_id', v)}
                                />
                            </Row>
                            {settings.categories && (
                                <>
                                    <Row
                                        label={t('Category')}
                                        error={err.category_id}
                                    >
                                        <OptionComplete
                                            value={d.category_id ?? null}
                                            options={options.categories}
                                            disabled={readOnly}
                                            onChange={(v) =>
                                                form.setData({
                                                    ...d,
                                                    category_id: v,
                                                    subcategory_id: null,
                                                })
                                            }
                                        />
                                    </Row>
                                    <Row
                                        label={t('Subcategory')}
                                        error={err.subcategory_id}
                                    >
                                        <OptionComplete
                                            value={d.subcategory_id ?? null}
                                            options={subcats}
                                            disabled={
                                                readOnly || !d.category_id
                                            }
                                            onChange={(v) =>
                                                set('subcategory_id', v)
                                            }
                                        />
                                    </Row>
                                </>
                            )}
                        </Block>
                        <Block title={t('Planning')}>
                            <Row label={t('Start date')} error={err.start_at}>
                                <DateTimeInput
                                    value={d.start_at ?? ''}
                                    disabled={readOnly}
                                    onChange={(v) => set('start_at', v)}
                                />
                            </Row>
                            <Row label={t('End date')} error={err.end_at}>
                                <DateTimeInput
                                    value={d.end_at ?? ''}
                                    disabled={readOnly}
                                    onChange={(v) => set('end_at', v)}
                                />
                            </Row>
                        </Block>
                        <Block title={t('Task handling')}>
                            <Row
                                label={t('Operator group')}
                                error={err.operator_group_id}
                            >
                                <div className="flex items-center gap-1">
                                    <div className="min-w-0 flex-1">
                                        <OptionComplete
                                            value={d.operator_group_id ?? null}
                                            options={options.groups}
                                            disabled={readOnly}
                                            onChange={(v) =>
                                                form.setData({
                                                    ...d,
                                                    operator_group_id: v,
                                                    operator_id: opsOf(v).some(
                                                        (o) =>
                                                            o.value ===
                                                            d.operator_id,
                                                    )
                                                        ? d.operator_id
                                                        : null,
                                                })
                                            }
                                        />
                                    </div>
                                    <PickMenu
                                        kinds={['user', 'group']}
                                        groups={options.groups}
                                        mailUserId={d.operator_id ?? null}
                                        disabled={readOnly}
                                        onPick={pick}
                                    />
                                </div>
                            </Row>
                            <Row label={t('Operator')} error={err.operator_id}>
                                <OptionComplete
                                    value={d.operator_id ?? null}
                                    options={opsOf(d.operator_group_id)}
                                    disabled={readOnly}
                                    onChange={(v) => set('operator_id', v)}
                                />
                            </Row>
                            <Row label={t('Status')} error={err.status_id}>
                                <OptionComplete
                                    value={d.status_id ?? null}
                                    options={options.statuses}
                                    disabled={readOnly}
                                    onChange={(v) => set('status_id', v)}
                                />
                            </Row>
                            {!isNew && (
                                <Row
                                    label={t('Complete (task)')}
                                    error={err.outcome}
                                >
                                    <span className="flex min-h-7 flex-wrap items-center gap-1.5">
                                        {outcomes().map(([k, label]) => (
                                            <Button
                                                key={k}
                                                type="button"
                                                size="sm"
                                                variant={
                                                    d.outcome === k
                                                        ? k === 'done'
                                                            ? 'default'
                                                            : 'destructive'
                                                        : 'outline'
                                                }
                                                disabled={readOnly}
                                                onClick={() =>
                                                    set(
                                                        'outcome',
                                                        d.outcome === k
                                                            ? null
                                                            : k,
                                                    )
                                                }
                                            >
                                                {label}
                                            </Button>
                                        ))}
                                    </span>
                                </Row>
                            )}
                            {d.outcome && (
                                <Row
                                    label={t('Reason')}
                                    required={reasonRequired(d.outcome)}
                                    error={err.outcome_reason}
                                >
                                    <textarea
                                        className={cn(
                                            input,
                                            'h-16 py-1',
                                            err.outcome_reason &&
                                                'border-red-400',
                                        )}
                                        value={d.outcome_reason ?? ''}
                                        maxLength={2000}
                                        onChange={(e) =>
                                            set(
                                                'outcome_reason',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Row>
                            )}
                            {settings.time_registration && !isNew && (
                                <Row
                                    label={t('Time spent')}
                                    error={err.time_spent}
                                >
                                    <span className="flex items-center gap-3">
                                        <MinutesInput
                                            key={task.updated}
                                            value={d.time_spent ?? 0}
                                            onChange={(v) =>
                                                set('time_spent', v)
                                            }
                                            disabled={readOnly}
                                        />
                                        <span className="text-gray-500">
                                            {t('Total :time', {
                                                time: fmtMinutes(
                                                    task.time_total,
                                                ),
                                            })}
                                        </span>
                                    </span>
                                </Row>
                            )}
                        </Block>
                        {task && can.assets && (
                            <Block
                                id="objecten"
                                title={t('Objects (:count)', {
                                    count: task.objects.length,
                                })}
                            >
                                <ObjectLinks
                                    bare
                                    base={`/taken/${task.id}`}
                                    objects={task.objects}
                                    canWrite={!readOnly}
                                />
                            </Block>
                        )}
                    </fieldset>

                    <div className="min-w-0 space-y-4">
                        <RequestBubble
                            kind="task"
                            isNew={isNew}
                            readOnly={readOnly}
                            value={d.description ?? ''}
                            onChange={(v) => set('description', v)}
                            minHeight={110}
                            savedKey={form.recentlySuccessful}
                            placeholder={t('What needs to be done?')}
                        />
                        <section>
                            <CardTimeline
                                value={d.action ?? ''}
                                entries={task?.timeline ?? []}
                                links={task?.links}
                                disabled={readOnly}
                                onChange={(v) => set('action', v)}
                            />
                        </section>
                    </div>
                </div>
            )}

            {tab === 'koppelingen' && task && (
                <TaskLinks
                    taskId={task.id}
                    links={task.link_cards}
                    objects={task.objects}
                    showObjects={can.assets}
                    canWrite={!readOnly}
                />
            )}

            {tab === 'bijlagen' && task && (
                <div className="px-6 py-4">
                    <ResourceAttachments
                        base="/taken"
                        id={task.id}
                        files={task.attachments}
                        canWrite={!readOnly}
                    />
                </div>
            )}

            {tab === 'geschiedenis' && task && (
                <div className="px-6 py-4">
                    <CardHistory rows={history ?? []} />
                </div>
            )}

            {task && (
                <p className="px-6 pt-2 pb-6 text-center text-[12px] text-gray-500">
                    {t('Created on :created | Modified on :updated', {
                        created: task.created,
                        updated: task.updated,
                    })}
                </p>
            )}
        </>
    );
}

// [sleutel, label, resource, titel van de koppeldialoog]
const linkTabs = (): [LinkKey, string, string, string][] => [
    ['meldingen', t('Tickets'), 'meldingen', t('Link tickets to this task')],
    ['vestigingen', t('Sites'), 'vestigingen', t('Link sites to this task')],
    ['locaties', t('Locations'), 'locaties', t('Link locations to this task')],
];

/** Tabblad Koppelingen: meldingen, vestigingen en locaties (en objecten), koppelen en ontkoppelen. */
function TaskLinks({
    taskId,
    links,
    objects,
    showObjects,
    canWrite,
}: {
    taskId: number;
    links: Record<LinkKey, LinkRow[]>;
    objects: LinkedObject[];
    showObjects: boolean;
    canWrite: boolean;
}) {
    const [sub, setSub] = useState<LinkKey | 'objecten'>('meldingen');
    const [dialog, setDialog] = useState(false);
    const tabs = linkTabs();
    const current = tabs.find((x) => x[0] === sub) ?? tabs[0];
    const rows = sub === 'objecten' ? [] : (links[sub] ?? []);
    const tabBtn = (active: boolean) =>
        cn(
            '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
            active
                ? 'border-primary text-primary'
                : 'border-transparent text-gray-600',
        );
    return (
        <div className="px-6 py-3 text-[13px]">
            <nav className="mb-3 flex items-center gap-1 border-b border-gray-200 dark:border-slate-700">
                {tabs.map(([k, label]) => (
                    <button
                        key={k}
                        type="button"
                        onClick={() => setSub(k)}
                        className={tabBtn(sub === k)}
                    >
                        {label} ({links[k]?.length ?? 0})
                    </button>
                ))}
                {showObjects && (
                    <button
                        type="button"
                        onClick={() => setSub('objecten')}
                        className={tabBtn(sub === 'objecten')}
                    >
                        {t('Objects (:count)', { count: objects.length })}
                    </button>
                )}
                {canWrite && sub !== 'objecten' && (
                    <Button
                        size="sm"
                        className="mb-1 ml-auto"
                        onClick={() => setDialog(true)}
                    >
                        <Link2 /> {t('Link wizard')}
                    </Button>
                )}
            </nav>
            {sub === 'objecten' ? (
                <ObjectLinks
                    base={`/taken/${taskId}`}
                    objects={objects}
                    canWrite={canWrite}
                />
            ) : (
                <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                    {rows.length === 0 && (
                        <li className="px-3 py-3 text-gray-500">
                            {t('Nothing linked yet.')}
                        </li>
                    )}
                    {rows.map((r) => (
                        <li
                            key={r.id}
                            className="flex items-center gap-3 px-3 py-1.5"
                        >
                            {r.line && (
                                <OperatorIcon
                                    name={ticketIconName(r.line, r.done)}
                                    className="size-4 text-primary"
                                />
                            )}
                            <button
                                type="button"
                                className="shrink-0 text-primary hover:underline"
                                onClick={() => open(r.url)}
                            >
                                {r.number ?? r.title}
                            </button>
                            {r.number && (
                                <span className="truncate">{r.title}</span>
                            )}
                            {r.sub && (
                                <span className="truncate text-gray-500">
                                    {r.sub}
                                </span>
                            )}
                            {canWrite && (
                                <button
                                    type="button"
                                    title={t('Unlink')}
                                    className="ml-auto rounded p-1 text-gray-500 hover:bg-gray-200 dark:hover:bg-slate-800"
                                    onClick={() =>
                                        router.delete(
                                            `/taken/${taskId}/koppelingen/${sub}/${r.id}`,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Unlink className="size-3.5" />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            <LinkDialog
                open={dialog}
                onOpenChange={setDialog}
                title={current[3]}
                resource={current[2]}
                exclude={rows.map((r) => r.id)}
                onLink={(ids) => {
                    setDialog(false);
                    router.post(
                        `/taken/${taskId}/koppelingen/${sub}`,
                        { ids },
                        { preserveScroll: true },
                    );
                }}
            />
        </div>
    );
}
