import type { LinkedAppointment } from '@/components/linked-appointments';
import { ActivityLinks } from '@/components/changes/activity-links';
import type { ActivityLinkSets } from '@/components/changes/activity-links';
import { ObjectLinks } from '@/components/object-links';
import type { LinkedObject } from '@/components/object-links';
import { useConfirm } from '@/components/confirm-dialog';
import { CopyText } from '@/components/copy-text';
import { Head, router, useForm } from '@inertiajs/react';
import { RefreshButton } from '@/components/refresh-button';
import { ChevronDown, ThumbsDown, ThumbsUp, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { CardTimeline } from '@/components/card-timeline';
import type { CardTimelineEntry } from '@/components/card-timeline';
import { Block, MinutesInput, Row, input } from '@/components/card/form-bits';
import { OptionComplete } from '@/components/fields/inline-complete';
import {
    ApproversEditor,
    ApproversStatus,
} from '@/components/changes/approvers';
import type { ApproverPick, ApproverRow } from '@/components/changes/approvers';
import { AsapDate } from '@/components/fields/asap-date';
import { PickMenu, applyPick } from '@/components/fields/pick-menu';
import {
    OperatorIcon,
    cardIconName,
    IconBadge,
} from '@/components/operator/icons';
import {
    useIsActiveTab,
    useTab,
    useTabSave,
    useDraft,
} from '@/components/operator/tabs';
import { RequestBubble } from '@/components/card/request-bubble';
import { RichEditor } from '@/components/rich-editor';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { ActivityIcon } from './card';
import type { ActivityRow } from './card';

type Opt = { value: number; label: string; meta?: Record<string, unknown> };
type Props = {
    activity: {
        id: number;
        number: string;
        done: boolean;
        timeline: CardTimelineEntry[];
        /** Nummers in de tijdlijn aanklikbaar */
        links?: Record<string, string>;
        /** Gekoppelde objecten (assets) */
        objects?: LinkedObject[];
        /** Koppelingen met meldingen, problemen, wijzigingen, kennisitems en personen */
        links_cards?: ActivityLinkSets;
        /** Gekoppelde afspraken */
        appointments?: LinkedAppointment[];
        created: string;
        updated: string;
        approvers?: ApproverRow[];
    } | null;
    change: {
        id: number;
        number: string;
        subject: string;
        kind: 'simple' | 'extended';
        phase: string;
        phase_keys: string[];
        caller: string | null;
        type: string | null;
        category: string;
        object: string | null;
        priority: string | null;
        impact: string | null;
        coordinator: string | null;
        activities: ActivityRow[];
    };
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    values: Record<string, any>;
    phases: Record<string, string>;
    options: {
        activity_statuses: Opt[];
        groups: (Opt & { operators: Opt[] })[];
        operators: Opt[];
    };
    can: { write: boolean; delete: boolean };
    /** Wijzigingsbeheer → Velden (Activiteiten): zichtbaar en verplicht per veld */
    fields: Record<string, { visible: boolean; required: string }>;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
const PHASES = [
    'request',
    'acceptance',
    'acc_eval',
    'progress',
    'evaluation',
] as const;

/** Wijzigingsactiviteit (A2611 001): samenvatting van de wijziging, planning per fase, afhandeling of autorisatie. */
export default function ActivityCard({
    activity,
    change,
    values,
    phases,
    options,
    can,
    fields,
}: Props) {
    const { ask, dialog } = useConfirm();
    const isNew = !activity;
    const active = useIsActiveTab();
    const form = useForm(values);
    const changes = useRealDirty(form.data, values);
    // Niet-opgeslagen invoer bewaren bij F5 (velden met een eigen weergave niet)
    useDraft(
        form.data,
        values,
        (c) => form.setData((v: typeof form.data) => ({ ...v, ...c })),
        [],
    );
    const d = form.data;
    const err = form.errors as Record<string, string>;
    // Verborgen velden niet tonen; verplicht bij afronden: sterretje zodra je afrondt of akkoord geeft
    const show = (k: string) => fields?.[k]?.visible !== false;
    const req = (k: string) =>
        fields?.[k]?.required === 'always' ||
        (fields?.[k]?.required === 'closed' &&
            (!!d.completed || d.approval === 'approved'));
    const readOnly = !can.write;
    const auth = d.kind === 'authorization';
    const [tab, setTab] = useState<'algemeen' | 'koppelingen' | 'overzicht'>(
        'algemeen',
    );
    const linkCount = activity?.links_cards
        ? Object.values(activity.links_cards).reduce(
              (n, l) => n + l.length,
              0,
          ) + (activity.appointments?.length ?? 0)
        : 0;
    const phaseStarted =
        PHASES.indexOf(d.phase) <=
        PHASES.indexOf(change.phase as (typeof PHASES)[number]);

    const activityIcon = cardIconName(
        'change_activity',
        values.approval === 'rejected'
            ? 'rejected'
            : activity?.done
              ? 'done'
              : 'open',
    );
    useTab({
        title: isNew
            ? d.subject ||
              (auth ? t('New authorisation activity') : t('New activity'))
            : `${activity.number} ${d.subject}`,
        subtitle: auth ? t('Authorisation activity') : t('Change activity'),
        icon: activityIcon,
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (readOnly) return resolve(false);
            const opts = {
                preserveScroll: true,
                onSuccess: () => {
                    const next = { ...form.data, action: '' };
                    form.setData(next);
                    form.setDefaults(next);
                    changes.reset(next);
                    resolve(true);
                },
                onError: () => resolve(false),
            };
            if (isNew)
                form.post(`/wijzigingen/${change.id}/activiteiten`, opts);
            else form.put(`/activiteiten/${activity.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active,
    });
    useTabSave(save);

    const set = (k: string, v: unknown) => form.setData(k, v);
    const opsOf = (group: number | null) =>
        group
            ? (options.groups.find((g) => g.value === group)?.operators ?? [])
            : options.operators;
    const others = change.activities.filter((a) => a.id !== activity?.id);
    const error = err.phase ?? err.depends_on_id ?? err.description;

    return (
        <>
            {dialog}
            <Head
                title={
                    isNew
                        ? t('New activity')
                        : `${activity.number} ${d.subject}`
                }
            />
            {/* Kop met nummer, knoppen en tabbladen blijft in beeld bij scrollen */}
            <div className="sticky top-0 z-20 bg-background">
                <div className="flex h-[52px] items-center gap-3 px-6 pt-2">
                    <h1 className="flex min-w-0 items-center gap-3 text-xl">
                        <IconBadge name={activityIcon} />
                        {isNew ? (
                            <span className="text-gray-600 dark:text-slate-400">
                                {t('Activity')}
                            </span>
                        ) : (
                            <CopyText
                                text={activity.number}
                                title={t('Click to copy the activity number')}
                                className="text-gray-600 tabular-nums dark:text-slate-400"
                            />
                        )}
                        <span className="truncate font-bold">
                            {d.subject || t('(new)')}
                        </span>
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
                        {!isNew && <RefreshButton />}
                        {!isNew && can.write && (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    open(
                                        `/wijzigingen/${change.id}/activiteiten/nieuw?fase=${d.phase}`,
                                    )
                                }
                            >
                                {t('New activity')}
                            </Button>
                        )}
                        {!isNew && (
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
                                        onSelect={() =>
                                            open(`/wijzigingen/${change.id}`)
                                        }
                                    >
                                        <OperatorIcon name="change" />{' '}
                                        {t('Open change')}
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        disabled={!can.delete || activity.done}
                                        onSelect={async () =>
                                            (await ask({
                                                title: t('Delete activity?'),
                                                confirmLabel: t('Delete'),
                                                destructive: true,
                                            })) &&
                                            router.delete(
                                                `/activiteiten/${activity.id}`,
                                            )
                                        }
                                    >
                                        <Trash2 /> {t('Delete')}
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </div>
                </div>

                <nav className="mt-3 flex gap-1 border-b border-gray-200 px-6 dark:border-slate-800">
                    {(
                        [
                            ['algemeen', t('General')],
                            ...(activity
                                ? ([
                                      [
                                          'koppelingen',
                                          t('Links (:count)', {
                                              count: linkCount,
                                          }),
                                      ],
                                  ] as const)
                                : []),
                            [
                                'overzicht',
                                t('Activity overview (:count)', {
                                    count: change.activities.length,
                                }),
                            ],
                        ] as const
                    ).map(([k, label]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => setTab(k)}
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

            {tab === 'algemeen' && (
                <div className="grid gap-8 px-6 py-4 text-[13px] lg:grid-cols-[minmax(380px,520px)_minmax(0,1fr)]">
                    <fieldset disabled={readOnly} className="space-y-4">
                        <div className="rounded bg-gray-100 px-3 py-1.5 dark:bg-slate-800">
                            <span className="text-gray-600 dark:text-slate-400">
                                {auth
                                    ? t('Authorisation activity')
                                    : t('Activity')}
                            </span>{' '}
                            :{' '}
                            <b>
                                {d.skipped
                                    ? t('Skipped')
                                    : auth
                                      ? d.approval === 'approved'
                                          ? t('Approved')
                                          : d.approval === 'rejected'
                                            ? t('Not approved')
                                            : t('Awaiting approval')
                                      : d.completed
                                        ? t('Completed')
                                        : phaseStarted
                                          ? t('To do')
                                          : t('Planned')}
                            </b>
                        </div>
                        {/* Samenvatting van de wijziging (grijs blok) */}
                        <button
                            type="button"
                            onClick={() => open(`/wijzigingen/${change.id}`)}
                            className="block w-full rounded bg-gray-100 px-3 py-2 text-left hover:bg-gray-200 dark:bg-slate-800 dark:hover:bg-slate-700"
                        >
                            <div className="font-bold">
                                {change.number} {change.subject}
                            </div>
                            <div className="text-gray-600 dark:text-slate-400">
                                {change.caller}
                            </div>
                            <dl className="mt-2 grid grid-cols-[110px_minmax(0,1fr)] gap-y-0.5 text-[12px]">
                                <dt className="text-gray-500">{t('Phase')}</dt>
                                <dd>{phases[change.phase]}</dd>
                                <dt className="text-gray-500">{t('Type')}</dt>
                                <dd>{change.type ?? '—'}</dd>
                                <dt className="text-gray-500">
                                    {t('Categorisation')}
                                </dt>
                                <dd>{change.category || '—'}</dd>
                                <dt className="text-gray-500">{t('Object')}</dt>
                                <dd>{change.object ?? '—'}</dd>
                                <dt className="text-gray-500">
                                    {t('Planning')}
                                </dt>
                                <dd>
                                    {[change.impact, change.priority]
                                        .filter(Boolean)
                                        .join(' · ') || '—'}
                                </dd>
                                <dt className="text-gray-500">
                                    {t('Coordinator')}
                                </dt>
                                <dd>{change.coordinator ?? '—'}</dd>
                            </dl>
                        </button>
                        <Block title={t('Activity')}>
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
                            <Row label={t('Type')}>
                                <span className="flex min-h-7 items-center gap-4">
                                    {(['normal', 'authorization'] as const).map(
                                        (k) => (
                                            <label
                                                key={k}
                                                className="flex items-center gap-1.5"
                                            >
                                                <input
                                                    type="radio"
                                                    checked={d.kind === k}
                                                    disabled={!isNew}
                                                    onChange={() =>
                                                        // Autorisatie: akkoord vóór uitvoering → aanvraagfase (als die nog loopt)
                                                        form.setData({
                                                            ...d,
                                                            kind: k,
                                                            phase:
                                                                k ===
                                                                    'authorization' &&
                                                                change.phase ===
                                                                    'request'
                                                                    ? 'request'
                                                                    : d.phase,
                                                        })
                                                    }
                                                />
                                                {k === 'normal'
                                                    ? t('Activity')
                                                    : t('Authorisation')}
                                            </label>
                                        ),
                                    )}
                                </span>
                            </Row>
                        </Block>
                        <Block title={t('Planning')}>
                            <Row label={t('Planned for phase')}>
                                {change.kind === 'simple' && !auth ? (
                                    <span className="block pt-1">
                                        {phases.progress}
                                    </span>
                                ) : (
                                    <span className="flex min-h-7 items-center gap-1">
                                        {PHASES.filter(
                                            (p) =>
                                                change.phase_keys.includes(p) ||
                                                d.phase === p,
                                        ).map((p, i) => (
                                            <span
                                                key={p}
                                                className="flex items-center gap-1"
                                            >
                                                {i > 0 && (
                                                    <span className="text-gray-300">
                                                        |
                                                    </span>
                                                )}
                                                <button
                                                    type="button"
                                                    disabled={readOnly}
                                                    onClick={() =>
                                                        set('phase', p)
                                                    }
                                                    className={cn(
                                                        'rounded px-1.5',
                                                        d.phase === p
                                                            ? 'font-bold text-primary'
                                                            : 'text-gray-600 hover:text-gray-900',
                                                    )}
                                                >
                                                    {p === 'request'
                                                        ? t('Request phase')
                                                        : phases[p]}
                                                </button>
                                            </span>
                                        ))}
                                    </span>
                                )}
                            </Row>
                            <Row
                                label={t('After activity')}
                                error={err.depends_on_id}
                            >
                                <OptionComplete
                                    value={d.depends_on_id ?? null}
                                    options={others.map((a) => ({
                                        value: a.id,
                                        label: `${a.number} ${a.subject}`,
                                    }))}
                                    onChange={(v) => set('depends_on_id', v)}
                                    disabled={readOnly}
                                    empty={t(
                                        'None: can start as soon as the phase is running',
                                    )}
                                />
                            </Row>
                            <Row label={t('Planning')}>
                                <label className="flex min-h-7 items-center gap-2">
                                    <Checkbox
                                        checked={!!d.fixed_planning}
                                        disabled={readOnly}
                                        onCheckedChange={(v) =>
                                            set('fixed_planning', v === true)
                                        }
                                    />
                                    {t('Fixed (do not adjust automatically)')}
                                </label>
                            </Row>
                            {show('planned_start_at') && (
                                <Row
                                    label={t('Planned start date')}
                                    required={req('planned_start_at')}
                                    error={err.planned_start_at}
                                >
                                    <AsapDate
                                        value={d.planned_start_at ?? ''}
                                        asap={!!d.asap}
                                        disabled={readOnly}
                                        onChange={(v) =>
                                            set('planned_start_at', v)
                                        }
                                        onAsap={(on) => set('asap', on)}
                                    />
                                </Row>
                            )}
                            {show('planned_end_at') && (
                                <Row
                                    required={req('planned_end_at')}
                                    label={t('Planned end date')}
                                    error={err.planned_end_at}
                                >
                                    <AsapDate
                                        value={d.planned_end_at ?? ''}
                                        asap={!!d.asap}
                                        disabled={readOnly}
                                        onChange={(v) =>
                                            set('planned_end_at', v)
                                        }
                                        onAsap={(on) => set('asap', on)}
                                    />
                                </Row>
                            )}
                        </Block>
                        {activity && (
                            <Block
                                id="objecten"
                                title={t('Objects (:count)', {
                                    count: activity.objects?.length ?? 0,
                                })}
                            >
                                <ObjectLinks
                                    bare
                                    base={`/activiteiten/${activity.id}`}
                                    objects={activity.objects ?? []}
                                    canWrite={!readOnly}
                                />
                            </Block>
                        )}
                        <Block
                            title={auth ? t('Authorisation') : t('Handling')}
                        >
                            {show('operator_group_id') && (
                                <Row
                                    label={t('Operator group')}
                                    required={req('operator_group_id')}
                                    error={err.operator_group_id}
                                >
                                    <div className="flex items-center gap-1">
                                        <div className="min-w-0 flex-1">
                                            <OptionComplete
                                                value={d.operator_group_id}
                                                options={options.groups}
                                                disabled={readOnly}
                                                onChange={(v) =>
                                                    form.setData({
                                                        ...d,
                                                        operator_group_id: v,
                                                        operator_id: opsOf(
                                                            v,
                                                        ).some(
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
                                            onPick={(p) => {
                                                const r = applyPick(
                                                    p,
                                                    options.groups,
                                                    {
                                                        group:
                                                            d.operator_group_id ??
                                                            null,
                                                        operator:
                                                            d.operator_id ??
                                                            null,
                                                    },
                                                );
                                                form.setData({
                                                    ...d,
                                                    operator_group_id: r.group,
                                                    operator_id: r.operator,
                                                });
                                            }}
                                        />
                                    </div>
                                </Row>
                            )}
                            {show('operator_id') && (
                                <Row
                                    label={t('Operator')}
                                    required={req('operator_id')}
                                    error={err.operator_id}
                                >
                                    <div className="flex items-center gap-1">
                                        <div className="min-w-0 flex-1">
                                            <OptionComplete
                                                value={d.operator_id ?? null}
                                                options={opsOf(
                                                    d.operator_group_id,
                                                )}
                                                disabled={readOnly}
                                                onChange={(v) =>
                                                    set('operator_id', v)
                                                }
                                            />
                                        </div>
                                        <PickMenu
                                            kinds={['user', 'group']}
                                            groups={options.groups}
                                            mailUserId={d.operator_id ?? null}
                                            disabled={readOnly}
                                            onPick={(p) => {
                                                const r = applyPick(
                                                    p,
                                                    options.groups,
                                                    {
                                                        group:
                                                            d.operator_group_id ??
                                                            null,
                                                        operator:
                                                            d.operator_id ??
                                                            null,
                                                    },
                                                );
                                                form.setData({
                                                    ...d,
                                                    operator_group_id: r.group,
                                                    operator_id: r.operator,
                                                });
                                            }}
                                        />
                                    </div>
                                </Row>
                            )}
                            {auth && (
                                <Row label={t('Approval needed from')}>
                                    <ApproversEditor
                                        value={
                                            (d.approvers as ApproverPick[]) ??
                                            []
                                        }
                                        mode={
                                            (d.approval_mode as
                                                'all' | 'any') ?? 'all'
                                        }
                                        onChange={(v) => set('approvers', v)}
                                        onMode={(m) => set('approval_mode', m)}
                                        operators={options.operators}
                                        groups={options.groups}
                                        disabled={
                                            readOnly || d.approval != null
                                        }
                                    />
                                    {activity && (
                                        <div className="mt-2">
                                            <ApproversStatus
                                                activityId={activity.id}
                                                rows={activity.approvers ?? []}
                                                phaseStarted={phaseStarted}
                                            />
                                        </div>
                                    )}
                                </Row>
                            )}
                            {auth &&
                            ((d.approvers as ApproverPick[]) ?? []).length >
                                0 ? null : auth ? (
                                <Row label={t('Decision')}>
                                    <span className="flex min-h-7 items-center gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={
                                                d.approval === 'approved'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            disabled={readOnly || !phaseStarted}
                                            onClick={() =>
                                                set(
                                                    'approval',
                                                    d.approval === 'approved'
                                                        ? null
                                                        : 'approved',
                                                )
                                            }
                                        >
                                            <ThumbsUp /> {t('Approved')}
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant={
                                                d.approval === 'rejected'
                                                    ? 'destructive'
                                                    : 'outline'
                                            }
                                            disabled={readOnly || !phaseStarted}
                                            onClick={() =>
                                                set(
                                                    'approval',
                                                    d.approval === 'rejected'
                                                        ? null
                                                        : 'rejected',
                                                )
                                            }
                                        >
                                            <ThumbsDown /> {t('Rejected')}
                                        </Button>
                                    </span>
                                    {!phaseStarted && !readOnly && (
                                        <p className="mt-0.5 text-[11px] text-gray-500">
                                            {t(
                                                'Only possible once the phase ":phase" has started: first approve the phase ":current" on the change, or plan this activity in the current phase.',
                                                {
                                                    phase: phases[d.phase],
                                                    current:
                                                        phases[change.phase],
                                                },
                                            )}
                                        </p>
                                    )}
                                </Row>
                            ) : (
                                <>
                                    {show('status_id') && (
                                        <Row
                                            label={t('Status')}
                                            required={req('status_id')}
                                            error={err.status_id}
                                        >
                                            <OptionComplete
                                                value={d.status_id ?? null}
                                                options={
                                                    options.activity_statuses
                                                }
                                                disabled={readOnly}
                                                onChange={(v) =>
                                                    set('status_id', v)
                                                }
                                            />
                                        </Row>
                                    )}
                                    <Row label={t('Started')}>
                                        <label className="flex min-h-7 items-center">
                                            <Checkbox
                                                checked={!!d.started}
                                                disabled={
                                                    readOnly || !phaseStarted
                                                }
                                                onCheckedChange={(v) =>
                                                    set('started', v === true)
                                                }
                                            />
                                        </label>
                                    </Row>
                                    <Row label={t('Completed')}>
                                        <label className="flex min-h-7 items-center">
                                            <Checkbox
                                                checked={!!d.completed}
                                                disabled={
                                                    readOnly || !phaseStarted
                                                }
                                                onCheckedChange={(v) =>
                                                    set('completed', v === true)
                                                }
                                            />
                                        </label>
                                    </Row>
                                </>
                            )}
                            <Row label={t('Skipped')}>
                                <span className="flex min-h-7 items-center gap-2">
                                    <Checkbox
                                        checked={!!d.skipped}
                                        disabled={readOnly || !phaseStarted}
                                        onCheckedChange={(v) =>
                                            set('skipped', v === true)
                                        }
                                    />
                                    {d.skipped && (
                                        <input
                                            className={input}
                                            placeholder={t(
                                                'Reason for skipping',
                                            )}
                                            value={d.skip_reason ?? ''}
                                            onChange={(e) =>
                                                set(
                                                    'skip_reason',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    )}
                                </span>
                            </Row>
                            {show('time_spent_minutes') && (
                                <Row
                                    label={t('Time spent')}
                                    required={req('time_spent_minutes')}
                                    error={err.time_spent_minutes}
                                >
                                    <MinutesInput
                                        value={d.time_spent_minutes ?? 0}
                                        onChange={(v) =>
                                            set('time_spent_minutes', v)
                                        }
                                        disabled={readOnly}
                                    />
                                </Row>
                            )}
                            {!phaseStarted && !isNew && (
                                <p className="text-[12px] text-gray-500">
                                    {t(
                                        'Can be completed once the phase ":phase" of the change is running.',
                                        { phase: phases[d.phase] },
                                    )}
                                </p>
                            )}
                            {error && (
                                <p className="text-[12px] text-red-600">
                                    {error}
                                </p>
                            )}
                        </Block>
                    </fieldset>

                    <div className="min-w-0 space-y-4">
                        {show('description') && (
                            <RequestBubble
                                kind="change"
                                isNew={isNew}
                                readOnly={readOnly}
                                value={d.description ?? ''}
                                onChange={(v) => set('description', v)}
                                minHeight={110}
                                savedKey={form.recentlySuccessful}
                                placeholder={
                                    auth
                                        ? t(
                                              'What needs to be assessed and by whom?',
                                          )
                                        : t('What needs to be done?')
                                }
                            />
                        )}
                        <section>
                            <CardTimeline
                                value={d.action ?? ''}
                                entries={activity?.timeline ?? []}
                                links={activity?.links}
                                disabled={readOnly}
                                onChange={(v) => set('action', v)}
                            />
                        </section>
                    </div>
                </div>
            )}

            {tab === 'koppelingen' && activity && (
                <ActivityLinks
                    activityId={activity.id}
                    appointments={activity.appointments ?? []}
                    links={
                        activity.links_cards ?? {
                            meldingen: [],
                            problemen: [],
                            wijzigingen: [],
                            kennis: [],
                            personen: [],
                        }
                    }
                    canWrite={!readOnly}
                />
            )}

            {tab === 'overzicht' && (
                <ul className="mx-6 my-4 divide-y divide-gray-200 rounded border border-gray-300 bg-white text-[13px] dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                    {change.activities.map((a) => (
                        <li key={a.id}>
                            <button
                                type="button"
                                onClick={() => open(`/activiteiten/${a.id}`)}
                                className={cn(
                                    'flex w-full items-center gap-3 px-3 py-1.5 text-left hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                    a.id === activity?.id && 'bg-brand-soft',
                                )}
                            >
                                <ActivityIcon a={a} />
                                <span className="w-24 shrink-0 text-primary">
                                    {a.number}
                                </span>
                                <span className="truncate">{a.subject}</span>
                                <span className="ml-auto shrink-0 text-gray-500">
                                    {phases[a.phase]}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            {activity && (
                <p className="px-6 pt-2 pb-6 text-center text-[12px] text-gray-500">
                    {t('Created on :created | Modified on :updated', {
                        created: activity.created,
                        updated: activity.updated,
                    })}
                </p>
            )}
        </>
    );
}
