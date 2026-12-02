import { LinkedAppointments } from '@/components/linked-appointments';
import { ContractLinks } from '@/components/contract-links';
import type { ContractData } from '@/components/contract-links';
import type { LinkedAppointment } from '@/components/linked-appointments';
import { LinkedActivities } from '@/components/changes/linked-activities';
import type { LinkedActivity } from '@/components/changes/linked-activities';
import { useArchive, ArchivedBadge } from '@/components/archive';
import { useConfirm } from '@/components/confirm-dialog';
import { CopyText } from '@/components/copy-text';
import { Head, router, useForm } from '@inertiajs/react';
import { BookmarkButton } from '@/components/bookmark-button';
import { RefreshButton } from '@/components/refresh-button';
import {
    Archive,
    Check,
    ChevronDown,
    Clock,
    Link2,
    Pencil,
    Undo2,
    RotateCcw,
    SkipForward,
    ThumbsDown,
    ThumbsUp,
    Unlink,
} from 'lucide-react';
import { useState } from 'react';
import { CardTimeline } from '@/components/card-timeline';
import type { CardTimelineEntry } from '@/components/card-timeline';
import { Block, MinutesInput, Row, input } from '@/components/card/form-bits';
import { CallerBlock } from '@/components/card/caller-block';
import { RequestBubble } from '@/components/card/request-bubble';
import { OptionComplete } from '@/components/fields/inline-complete';
import { RelationSelect } from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';
import { AsapDate } from '@/components/fields/asap-date';
import { PickMenu, applyPick } from '@/components/fields/pick-menu';
import { DateTimeInput } from '@/components/fields/time-input';
import { LinkDialog } from '@/components/link-dialog';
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
import { RichEditor, RichText } from '@/components/rich-editor';
import { SaveButton } from '@/components/save-button';
import { ObjectPicker } from '@/components/tickets/object-picker';
import type { ObjectOption } from '@/components/tickets/object-picker';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { intlLocale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Opt = { value: number; label: string; meta?: Record<string, unknown> };
export type ActivityRow = {
    id: number;
    number: string;
    subject: string;
    kind: 'normal' | 'authorization';
    phase: 'request' | 'acceptance' | 'acc_eval' | 'progress' | 'evaluation';
    operator: string | null;
    group: string | null;
    status: string | null;
    planned_start: string | null;
    planned_end: string | null;
    started: boolean;
    completed: boolean;
    skipped: boolean;
    skip_reason: string | null;
    approval: 'approved' | 'rejected' | null;
    done: boolean;
    depends_on: { id: number; number: string } | null;
    updated: string | null;
};
type Props = {
    change: {
        bookmarked?: boolean;
        id: number;
        number: string;
        kind: 'simple' | 'extended';
        phase: string;
        archived: boolean;
        archive_reason?: string | null;
        created: string;
        updated: string;
        dates: Record<string, string | null>;
        next_phase: string | null;
        blockers: { id: number; text: string }[];
        can_approve: boolean;
        can_reopen: boolean;
        can_forward?: boolean;
        forwarded?: {
            from: string | null;
            by: string | null;
            at: string | null;
            reason: string | null;
        } | null;
        timeline: CardTimelineEntry[];
        /** Nummers in de tijdlijn aanklikbaar */
        links?: Record<string, string>;
        activities: ActivityRow[];
        phase_logs: {
            from: string | null;
            to: string;
            decision: string;
            user: string | null;
            as: string | null;
            note: string | null;
            at: string;
        }[];
        tickets: {
            id: number;
            number: string;
            line: number;
            subject: string;
            caller: string | null;
            status: string | null;
            relation: string;
            closed: boolean;
        }[];
        problems: {
            id: number;
            number: string;
            subject: string;
            status: string | null;
            relation: string;
            known_error: boolean;
        }[];
        /** Activiteiten (ook van andere wijzigingen) die aan deze wijziging gekoppeld zijn */
        linked_activities?: LinkedActivity[];
        /** Gekoppelde afspraken */
        appointments?: LinkedAppointment[];
        /** Contractbeheer: gekoppelde contracten (null = functie uit of geen recht) */
        contracts?: ContractData | null;
        /** Gekoppelde kennisitems (bv. de handleiding van een nieuwe functie) */
        knowledge?: { id: number; number: string; title: string }[];
    } | null;
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    values: Record<string, any>;
    labels: Record<string, Option | null>;
    asset: ObjectOption | null;
    phases: Record<string, string>;
    kinds: Record<string, string>;
    options: {
        change_types: Opt[];
        change_reasons: Opt[];
        statuses: Opt[];
        impacts: Opt[];
        urgencies: Opt[];
        priorities: Opt[];
        categories: (Opt & { children: Opt[] })[];
        groups: (Opt & { operators: Opt[] })[];
        operators: Opt[];
        templates: (Opt & { kind: string })[];
    };
    can: { write: boolean; archive: boolean; activities: boolean };
    /** Wijzigingsbeheer → Velden (+ Algemeen): zichtbaar en verplicht per veld */
    fields: Record<
        string,
        Record<string, { visible: boolean; required: string }>
    >;
    evaluationDefault: boolean;
};

/** Velden zonder eigen regel met foutmelding: fouten worden bij het verzoek getoond. */
const TEXT_FIELDS = [
    'request',
    'remarks',
    'involved_internal',
    'involved_external',
    'risks',
    'communication',
    'fallback',
    'test_notes',
];

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
const PHASE_ORDER = [
    'request',
    'acceptance',
    'acc_eval',
    'progress',
    'evaluation',
] as const;
const ACCEPTANCE_PHASES: string[] = ['acceptance', 'acc_eval'];
const PHASE_RANK: Record<string, number> = {
    request: 1,
    acceptance: 2,
    acc_eval: 3,
    progress: 4,
    evaluation: 5,
    closed: 6,
};
const phaseShort = (): Record<string, string> => ({
    request: t('Request phase'),
    acceptance: t('Acceptance'),
    acc_eval: t('Acceptance evaluation'),
    progress: t('Execution'),
    evaluation: t('Evaluation'),
});

/** Statusicoon van een activiteit (vinkje, duim, overgeslagen, wacht). */
export function ActivityIcon({ a }: { a: ActivityRow }) {
    if (a.skipped)
        return (
            <SkipForward
                className="size-4 text-gray-400"
                aria-label={t('Skipped')}
            />
        );
    if (a.kind === 'authorization')
        return a.approval === 'approved' ? (
            <ThumbsUp
                className="size-4 text-green-600"
                aria-label={t('Approved')}
            />
        ) : a.approval === 'rejected' ? (
            <ThumbsDown
                className="size-4 text-red-600"
                aria-label={t('Not approved')}
            />
        ) : (
            <ThumbsUp
                className="size-4 text-gray-300"
                aria-label={t('Awaiting approval')}
            />
        );
    return a.completed ? (
        <Check className="size-4 text-green-600" aria-label={t('Completed')} />
    ) : (
        <Clock
            className="size-4 text-gray-400"
            aria-label={t('Open (status)')}
        />
    );
}

type Tab =
    | 'algemeen'
    | 'activiteiten'
    | 'planner'
    | 'beheer'
    | 'traject'
    | 'koppelingen'
    | 'impact'
    | 'test';

/**
 * Wijzigingskaart: links Aanvrager · Details · Object/locatie · Planning · Afhandeling, rechts het verzoek
 * en Actie met tijdlijn; uitgebreid: Activiteiten, Planner, fasen met goedkeuring (Traject).
 */
export default function ChangeCard({
    change,
    values,
    labels: initialLabels,
    asset,
    phases,
    kinds,
    options,
    can,
    fields,
    evaluationDefault,
}: Props) {
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const isNew = !change;
    const active = useIsActiveTab();
    const form = useForm(values);
    const changes = useRealDirty(form.data, values);
    // Niet-opgeslagen invoer bewaren bij F5 (velden met een eigen weergave niet)
    useDraft(
        form.data,
        values,
        (c) => form.setData((v: typeof form.data) => ({ ...v, ...c })),
        ['asset_id', 'caller_id', 'location_id'],
    );
    const d = form.data;
    const err = form.errors as Record<string, string>;
    const readOnly = !can.write;
    const extended = d.kind === 'extended';
    // Verborgen velden niet tonen; verplichte velden met een sterretje (bij sluiten: zodra je gaat sluiten)
    const cfg = fields?.[d.kind as string] ?? {};
    const show = (k: string) => cfg[k]?.visible !== false;
    const req = (k: string) =>
        cfg[k]?.required === 'always' ||
        (cfg[k]?.required === 'closed' &&
            (!!d.closed || change?.next_phase === 'closed'));
    const [tab, setTab] = useState<Tab>('algemeen');
    const [labels, setLabels] = useState(initialLabels);
    const [object, setObject] = useState<ObjectOption | null>(asset);
    const [decide, setDecide] = useState(false);
    const [cancelOpen, setCancelOpen] = useState(false);
    const [reopen, setReopen] = useState(false);

    const changeIcon = cardIconName(
        'change',
        change?.phase === 'closed'
            ? 'done'
            : change?.phase === 'rejected'
              ? 'rejected'
              : 'open',
    );
    useTab({
        title: isNew
            ? d.subject || t('New :kind', { kind: kinds[d.kind].toLowerCase() })
            : `${change.number} ${d.subject}`,
        subtitle: kinds[d.kind],
        icon: changeIcon,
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
            if (isNew) form.post('/wijzigingen', opts);
            else form.put(`/wijzigingen/${change.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active,
    });
    useTabSave(save);

    const set = (k: string, v: unknown) => form.setData(k, v);
    const lookup = (k: string, opts: Opt[], disabled = false) => (
        <OptionComplete
            value={d[k] ?? null}
            options={opts}
            onChange={(v) => set(k, v)}
            disabled={readOnly || disabled}
            invalid={!!err[k]}
        />
    );
    const relation = (
        k: string,
        resource: string,
        where?: Record<string, unknown>,
    ) => (
        <RelationSelect
            resource={resource}
            where={where}
            value={labels[k] ?? null}
            disabled={readOnly}
            onChange={(o) => {
                setLabels({ ...labels, [k]: o });
                set(k, o?.id ?? null);
            }}
        />
    );
    const subs = (cat: number | null) =>
        options.categories.find((c) => c.value === cat)?.children ?? [];
    const opsOf = (group: number | null) =>
        group
            ? (options.groups.find((g) => g.value === group)?.operators ?? [])
            : options.operators;
    const setGroup = (gk: string, ok: string, v: number | null) =>
        form.setData({
            ...d,
            [gk]: v,
            [ok]: opsOf(v).some((o) => o.value === d[ok]) ? d[ok] : null,
        });
    const check = (k: string, label?: string, disabled = false) => (
        <label className="flex min-h-7 items-center gap-2 text-[13px]">
            <Checkbox
                checked={!!d[k]}
                disabled={readOnly || disabled}
                onCheckedChange={(v) => set(k, v === true)}
            />
            {label}
        </label>
    );
    const date = (k: string) =>
        k.startsWith('planned_') ? (
            <AsapDate
                value={d[k] ?? ''}
                asap={!!d.asap}
                disabled={readOnly}
                onChange={(v) => set(k, v)}
                onAsap={(on) => set('asap', on)}
            />
        ) : (
            <DateTimeInput
                value={d[k] ?? ''}
                onChange={(v) => set(k, v)}
                disabled={readOnly}
            />
        );
    const shown = (v: string | null | undefined) => (
        <span className="block pt-1 text-gray-700 dark:text-slate-300">
            {v || '—'}
        </span>
    );
    const text = (k: string, max = 150) => (
        <input
            className={input}
            value={d[k] ?? ''}
            maxLength={max}
            disabled={readOnly}
            onChange={(e) => set(k, e.target.value)}
        />
    );

    const acts = change?.activities ?? [];
    const tabs: [Tab, string][] = [
        ['algemeen', t('General')],
        ...(change && extended
            ? ([
                  [
                      'activiteiten',
                      t('Activities (:count)', { count: acts.length }),
                  ],
                  ['planner', t('Gantt chart')],
              ] as [Tab, string][])
            : change
              ? ([
                    [
                        'activiteiten',
                        t('Activities (:count)', { count: acts.length }),
                    ],
                ] as [Tab, string][])
              : []),
        ['beheer', t('Management')],
        ...(change
            ? ([
                  [
                      'traject',
                      t('Phase history (:count)', {
                          count: change.phase_logs.length,
                      }),
                  ],
                  [
                      'koppelingen',
                      t('Links (:count)', {
                          count:
                              change.tickets.length +
                              change.problems.length +
                              (change.knowledge?.length ?? 0),
                      }),
                  ],
              ] as [Tab, string][])
            : []),
        ['impact', t('Impact/Risk/Communication')],
        ['test', t('Test and acceptance')],
    ];

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head
                title={isNew ? kinds[d.kind] : `${change.number} ${d.subject}`}
            />
            {/* Kop met nummer, knoppen en tabbladen blijft in beeld bij scrollen */}
            <div className="sticky top-0 z-20 bg-background">
                <div className="flex h-[52px] items-center gap-3 px-6 pt-2">
                    <h1 className="flex min-w-0 items-center gap-3 text-xl">
                        <IconBadge name={changeIcon} />
                        {isNew ? (
                            <span className="text-gray-600 dark:text-slate-400">
                                {kinds[d.kind]}
                            </span>
                        ) : (
                            <CopyText
                                text={change.number}
                                title={t('Click to copy the change number')}
                                className="text-gray-600 tabular-nums dark:text-slate-400"
                            />
                        )}
                        <span className="truncate font-bold">
                            {d.subject || t('(new)')}
                        </span>
                        {d.emergency && (
                            <span className="shrink-0 rounded bg-red-600 px-2 py-0.5 text-xs font-semibold text-white">
                                {t('Emergency change')}
                            </span>
                        )}
                        {change?.archived && (
                            <ArchivedBadge reason={change.archive_reason} />
                        )}
                    </h1>
                    <div className="ml-auto flex shrink-0 items-center gap-2">
                        {change?.can_approve && change.next_phase && (
                            <Button
                                variant="outline"
                                onClick={() => setDecide(true)}
                            >
                                <ThumbsUp /> {t('Approve phase')}
                            </Button>
                        )}
                        {change?.can_reopen && (
                            <Button
                                variant="outline"
                                onClick={() => setReopen(true)}
                            >
                                <RotateCcw /> {t('Reopen')}
                            </Button>
                        )}
                        {!readOnly && (
                            <SaveButton
                                dirty={changes.dirty}
                                processing={form.processing}
                                isNew={isNew}
                                onClick={() => void save()}
                            />
                        )}
                        <div className="tf-button-group">
                            {!isNew && (
                                <BookmarkButton
                                    url={`/wijzigingen/${change.id}`}
                                    bookmarked={!!change.bookmarked}
                                />
                            )}
                            {!isNew && <RefreshButton />}
                            {!isNew && (
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button variant="outline">
                                            {t('Create')} <ChevronDown />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        align="end"
                                        className="w-60"
                                    >
                                        <DropdownMenuItem
                                            disabled={
                                                !can.activities || readOnly
                                            }
                                            onSelect={() =>
                                                open(
                                                    `/wijzigingen/${change.id}/activiteiten/nieuw`,
                                                )
                                            }
                                        >
                                            <OperatorIcon name="change" />{' '}
                                            {t('Activity')}
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            disabled={
                                                !can.activities || readOnly
                                            }
                                            onSelect={() =>
                                                open(
                                                    `/wijzigingen/${change.id}/activiteiten/nieuw?soort=autorisatie`,
                                                )
                                            }
                                        >
                                            <ThumbsUp />{' '}
                                            {t('Authorisation activity')}
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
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
                                        className="w-56"
                                    >
                                        {change.can_approve && (
                                            <DropdownMenuItem
                                                onSelect={() => setDecide(true)}
                                            >
                                                {t('Approve / reject phase…')}
                                            </DropdownMenuItem>
                                        )}
                                        {change.can_forward && (
                                            <DropdownMenuItem
                                                onSelect={() =>
                                                    setCancelOpen(true)
                                                }
                                            >
                                                {t(
                                                    'Close without implementation…',
                                                )}
                                            </DropdownMenuItem>
                                        )}
                                        <DropdownMenuSeparator />
                                        {change.archived ? (
                                            <DropdownMenuItem
                                                disabled={!can.archive}
                                                onSelect={() =>
                                                    router.post(
                                                        `/wijzigingen/${change.id}/herstellen`,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <RotateCcw /> {t('Unarchive')}
                                            </DropdownMenuItem>
                                        ) : (
                                            <DropdownMenuItem
                                                disabled={!can.archive}
                                                onSelect={() =>
                                                    void archiveCard({
                                                        title: t(
                                                            'Archive change',
                                                        ),
                                                        url: `/wijzigingen/${change.id}/archiveren`,
                                                    })
                                                }
                                            >
                                                <Archive /> {t('Archive')}
                                            </DropdownMenuItem>
                                        )}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            )}
                        </div>
                    </div>
                </div>

                <nav className="mt-3 flex gap-1 overflow-x-auto border-b border-gray-200 px-6 dark:border-slate-800">
                    {tabs.map(([k, label]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => setTab(k)}
                            className={cn(
                                '-mb-px shrink-0 border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide whitespace-nowrap uppercase',
                                tab === k
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-400',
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
                        {/* Balk: "Uitgebreide wijziging : In uitvoering" */}
                        <div className="rounded bg-gray-100 px-3 py-1.5 text-[13px] dark:bg-slate-800">
                            {isNew ? (
                                <span className="flex items-center gap-3">
                                    {(['simple', 'extended'] as const).map(
                                        (k) => (
                                            <label
                                                key={k}
                                                className="flex items-center gap-1.5"
                                            >
                                                <input
                                                    type="radio"
                                                    checked={d.kind === k}
                                                    onChange={() =>
                                                        form.setData({
                                                            ...d,
                                                            kind: k,
                                                            evaluation:
                                                                k ===
                                                                    'extended' &&
                                                                evaluationDefault,
                                                        })
                                                    }
                                                />
                                                {kinds[k]}
                                            </label>
                                        ),
                                    )}
                                </span>
                            ) : (
                                <>
                                    <span className="text-gray-600 dark:text-slate-400">
                                        {kinds[change.kind]}
                                    </span>{' '}
                                    : <b>{phases[change.phase]}</b>
                                </>
                            )}
                        </div>
                        <PhaseBar
                            kind={d.kind}
                            evaluation={!!d.evaluation}
                            acceptance={!!d.acceptance}
                            phase={change?.phase ?? 'request'}
                            phases={phases}
                        />
                        {show('caller_id') && (
                            <CallerBlock
                                value={(d.caller_id as number | null) ?? null}
                                onChange={(id) => set('caller_id', id)}
                                disabled={readOnly}
                            />
                        )}
                        <Block title={t('Change details')}>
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
                            <Row label={t('Template')}>
                                {isNew ? (
                                    <OptionComplete
                                        value={d.template_id ?? null}
                                        options={options.templates.filter(
                                            (t) => t.kind === d.kind,
                                        )}
                                        onChange={(v) =>
                                            v
                                                ? router.visit(
                                                      `/wijzigingen/nieuw?sjabloon=${v}${d._ticket ? `&melding=${d._ticket}` : ''}${d._problem ? `&probleem=${d._problem}` : ''}`,
                                                  )
                                                : set('template_id', null)
                                        }
                                    />
                                ) : (
                                    shown(
                                        options.templates.find(
                                            (t) => t.value === d.template_id,
                                        )?.label,
                                    )
                                )}
                            </Row>
                            {show('change_type_id') && (
                                <Row
                                    label={t('Type')}
                                    required={req('change_type_id')}
                                    error={err.change_type_id}
                                >
                                    {lookup(
                                        'change_type_id',
                                        options.change_types,
                                    )}
                                </Row>
                            )}
                            {show('change_reason_id') && (
                                <Row
                                    label={t('Reason')}
                                    required={req('change_reason_id')}
                                    error={err.change_reason_id}
                                >
                                    {lookup(
                                        'change_reason_id',
                                        options.change_reasons,
                                    )}
                                </Row>
                            )}
                            {show('category_id') && (
                                <Row
                                    label={t('Category')}
                                    required={req('category_id')}
                                    error={err.category_id}
                                >
                                    <OptionComplete
                                        value={d.category_id}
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
                            )}
                            {show('subcategory_id') && (
                                <Row
                                    label={t('Subcategory')}
                                    required={req('subcategory_id')}
                                    error={err.subcategory_id}
                                >
                                    {/* Zonder categorie: alle subcategorieën; kiezen vult de categorie in */}
                                    <OptionComplete
                                        value={d.subcategory_id ?? null}
                                        options={
                                            d.category_id
                                                ? subs(d.category_id)
                                                : options.categories.flatMap(
                                                      (c) =>
                                                          c.children.map(
                                                              (sc) => ({
                                                                  ...sc,
                                                                  label: `${sc.label} (${c.label})`,
                                                              }),
                                                          ),
                                                  )
                                        }
                                        disabled={readOnly}
                                        invalid={!!err.subcategory_id}
                                        onChange={(v) =>
                                            form.setData({
                                                ...d,
                                                subcategory_id: v,
                                                category_id:
                                                    d.category_id ??
                                                    options.categories.find(
                                                        (c) =>
                                                            c.children.some(
                                                                (sc) =>
                                                                    sc.value ===
                                                                    v,
                                                            ),
                                                    )?.value ??
                                                    null,
                                            })
                                        }
                                    />
                                </Row>
                            )}
                            {extended && (
                                <Row label={t('Acceptance')}>
                                    {check(
                                        'acceptance',
                                        t('With acceptance phase'),
                                        // Al in of voorbij de acceptatie: niet meer uit te zetten
                                        !!change &&
                                            !!values.acceptance &&
                                            (PHASE_RANK[change.phase] ?? 0) >=
                                                PHASE_RANK.acceptance,
                                    )}
                                </Row>
                            )}
                            {extended && (
                                <Row label={t('Evaluation')}>
                                    {check(
                                        'evaluation',
                                        t('With evaluation phase'),
                                        // In de evaluatie (of gesloten na evaluatie): niet meer uit te zetten
                                        !!change &&
                                            !!values.evaluation &&
                                            (PHASE_RANK[change.phase] ?? 0) >=
                                                PHASE_RANK.evaluation,
                                    )}
                                </Row>
                            )}
                            {show('external_number') && (
                                <Row
                                    label={t('External number')}
                                    required={req('external_number')}
                                    error={err.external_number}
                                >
                                    {text('external_number', 100)}
                                </Row>
                            )}
                        </Block>
                        {show('object') && (
                            <Block title={t('Object/location')}>
                                <Row
                                    label={t('Object')}
                                    required={req('object')}
                                    error={err.asset_id}
                                >
                                    <ObjectPicker
                                        value={object}
                                        disabled={readOnly}
                                        onChange={(o) => {
                                            setObject(o);
                                            set('asset_id', o?.id ?? null);
                                        }}
                                    />
                                </Row>
                                <Row label={t('Site')}>
                                    {relation('location_id', 'vestigingen')}
                                </Row>
                            </Block>
                        )}
                        <Block title={t('Planning')}>
                            <Row label={t('Emergency change')}>
                                {check('emergency')}
                            </Row>
                            {show('impact_id') && (
                                <Row
                                    label={t('Impact')}
                                    required={req('impact_id')}
                                    error={err.impact_id}
                                >
                                    {lookup('impact_id', options.impacts)}
                                </Row>
                            )}
                            {show('urgency_id') && (
                                <Row
                                    label={t('Urgency')}
                                    required={req('urgency_id')}
                                    error={err.urgency_id}
                                >
                                    {lookup('urgency_id', options.urgencies)}
                                </Row>
                            )}
                            {show('priority_id') && (
                                <Row
                                    label={t('Priority')}
                                    required={req('priority_id')}
                                    error={err.priority_id}
                                >
                                    {lookup('priority_id', options.priorities)}
                                </Row>
                            )}
                            {show('coordinator_id') && (
                                <Row
                                    label={t('Coordinator')}
                                    required={req('coordinator_id')}
                                    error={err.coordinator_id}
                                >
                                    {lookup(
                                        'coordinator_id',
                                        options.operators,
                                    )}
                                </Row>
                            )}
                            {!extended && (
                                <>
                                    {show('planned_start_at') && (
                                        <Row
                                            label={t('Planned start date')}
                                            required={req('planned_start_at')}
                                            error={err.planned_start_at}
                                        >
                                            {date('planned_start_at')}
                                        </Row>
                                    )}
                                    {show('planned_implementation_at') && (
                                        <Row
                                            label={t(
                                                'Planned implementation date',
                                            )}
                                            required={req(
                                                'planned_implementation_at',
                                            )}
                                            error={
                                                err.planned_implementation_at
                                            }
                                        >
                                            {date('planned_implementation_at')}
                                        </Row>
                                    )}
                                </>
                            )}
                        </Block>
                        <Block title={t('Handling')}>
                            {extended ? (
                                <>
                                    <Row label={t('Request date')}>
                                        {shown(change?.dates.requested_at)}
                                    </Row>
                                    <Row label={t('Date submitted')}>
                                        {shown(change?.dates.submitted_at)}
                                    </Row>
                                    <Row label={t('Authorisation date')}>
                                        {shown(change?.dates.authorized_at)}
                                    </Row>
                                    <Row label={t('Implementation date')}>
                                        {shown(change?.dates.implemented_at)}
                                    </Row>
                                    {show('status_id') && (
                                        <Row
                                            label={t('Status')}
                                            required={req('status_id')}
                                            error={err.status_id}
                                        >
                                            {lookup(
                                                'status_id',
                                                options.statuses,
                                            )}
                                        </Row>
                                    )}
                                    <Row label={t('Concluded')}>
                                        {shown(change?.dates.closed_at)}
                                    </Row>
                                </>
                            ) : (
                                <>
                                    {show('operator_group_id') && (
                                        <Row
                                            label={t('Operator group')}
                                            required={req('operator_group_id')}
                                            error={err.operator_group_id}
                                        >
                                            <div className="flex items-center gap-1">
                                                <div className="min-w-0 flex-1">
                                                    <OptionComplete
                                                        value={
                                                            d.operator_group_id
                                                        }
                                                        options={options.groups}
                                                        disabled={readOnly}
                                                        onChange={(v) =>
                                                            setGroup(
                                                                'operator_group_id',
                                                                'operator_id',
                                                                v,
                                                            )
                                                        }
                                                    />
                                                </div>
                                                <PickMenu
                                                    kinds={['user', 'group']}
                                                    groups={options.groups}
                                                    mailUserId={
                                                        d.operator_id as
                                                            number | null
                                                    }
                                                    disabled={readOnly}
                                                    onPick={(p) => {
                                                        const r = applyPick(
                                                            p,
                                                            options.groups,
                                                            {
                                                                group: d.operator_group_id as
                                                                    | number
                                                                    | null,
                                                                operator:
                                                                    d.operator_id as
                                                                        | number
                                                                        | null,
                                                            },
                                                        );
                                                        form.setData({
                                                            ...d,
                                                            operator_group_id:
                                                                r.group,
                                                            operator_id:
                                                                r.operator,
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
                                                    {lookup(
                                                        'operator_id',
                                                        opsOf(
                                                            d.operator_group_id,
                                                        ),
                                                    )}
                                                </div>
                                                <PickMenu
                                                    kinds={['user', 'group']}
                                                    groups={options.groups}
                                                    mailUserId={
                                                        d.operator_id as
                                                            number | null
                                                    }
                                                    disabled={readOnly}
                                                    onPick={(p) => {
                                                        const r = applyPick(
                                                            p,
                                                            options.groups,
                                                            {
                                                                group: d.operator_group_id as
                                                                    | number
                                                                    | null,
                                                                operator:
                                                                    d.operator_id as
                                                                        | number
                                                                        | null,
                                                            },
                                                        );
                                                        form.setData({
                                                            ...d,
                                                            operator_group_id:
                                                                r.group,
                                                            operator_id:
                                                                r.operator,
                                                        });
                                                    }}
                                                />
                                            </div>
                                        </Row>
                                    )}
                                    {show('supplier_id') && (
                                        <Row
                                            label={t('Supplier')}
                                            required={req('supplier_id')}
                                            error={err.supplier_id}
                                        >
                                            {/* Alleen leveranciers met "Leverancier wijzigingen" aan (leverancierskaart → blok Taken) */}
                                            {relation(
                                                'supplier_id',
                                                'leveranciers',
                                                { for_changes: 1 },
                                            )}
                                        </Row>
                                    )}
                                    {show('status_id') && (
                                        <Row
                                            label={t('Status')}
                                            required={req('status_id')}
                                            error={err.status_id}
                                        >
                                            {lookup(
                                                'status_id',
                                                options.statuses,
                                            )}
                                        </Row>
                                    )}
                                    <Row label={t('Started')}>
                                        {check(
                                            'started',
                                            change?.dates.started_at ??
                                                undefined,
                                        )}
                                    </Row>
                                    <Row label={t('Implemented')}>
                                        {check(
                                            'implemented',
                                            change?.dates.implemented_at ??
                                                undefined,
                                        )}
                                    </Row>
                                    <Row label={t('Concluded')}>
                                        <span className="flex items-center gap-3">
                                            {check(
                                                'closed',
                                                change?.dates.closed_at ??
                                                    undefined,
                                                isNew || !d.implemented,
                                            )}
                                            {change?.can_forward &&
                                                !d.implemented && (
                                                    <button
                                                        type="button"
                                                        className="text-[12px] text-primary hover:underline"
                                                        onClick={() =>
                                                            setCancelOpen(true)
                                                        }
                                                    >
                                                        {t('Do not carry out…')}
                                                    </button>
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
                                                value={
                                                    d.time_spent_minutes ?? 0
                                                }
                                                onChange={(v) =>
                                                    set('time_spent_minutes', v)
                                                }
                                                disabled={readOnly}
                                            />
                                        </Row>
                                    )}
                                </>
                            )}
                        </Block>
                    </fieldset>

                    <div className="min-w-0 space-y-4">
                        {show('request') && (
                            <section>
                                <RequestBubble
                                    kind="change"
                                    isNew={isNew}
                                    readOnly={readOnly}
                                    value={d.request ?? ''}
                                    onChange={(v) => set('request', v)}
                                    minHeight={130}
                                    savedKey={form.recentlySuccessful}
                                    placeholder={t('Requested change')}
                                />
                            </section>
                        )}
                        {/* Verplichte velden zonder eigen regel (tekstvelden, ook op andere tabbladen) */}
                        {TEXT_FIELDS.some((k) => err[k]) && (
                            <ul className="rounded border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300">
                                {TEXT_FIELDS.filter((k) => err[k]).map((k) => (
                                    <li key={k}>{err[k]}</li>
                                ))}
                            </ul>
                        )}
                        {change &&
                            change.blockers.length > 0 &&
                            change.can_approve && (
                                <div className="rounded border border-amber-200 bg-amber-50 px-3 py-2 text-[12px] text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                                    <b>
                                        {t(
                                            'Still open before this phase can be approved:',
                                        )}
                                    </b>
                                    <ul className="mt-0.5 list-disc pl-5">
                                        {change.blockers.map((b) => (
                                            <li key={b.id}>
                                                <button
                                                    type="button"
                                                    className="text-left hover:underline"
                                                    onClick={() =>
                                                        open(
                                                            `/activiteiten/${b.id}`,
                                                        )
                                                    }
                                                >
                                                    {b.text}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        <section className="pt-4">
                            <CardTimeline
                                value={d.action ?? ''}
                                entries={change?.timeline ?? []}
                                links={change?.links}
                                disabled={readOnly}
                                onChange={(v) => set('action', v)}
                            />
                        </section>
                    </div>
                </div>
            )}

            {tab === 'activiteiten' && change && (
                <ActivitiesTab
                    changeId={change.id}
                    activities={acts}
                    extended={extended}
                    acceptance={!!d.acceptance}
                    phase={change.phase}
                    canCreate={can.activities && !readOnly}
                />
            )}

            {tab === 'planner' && change && (
                <Planner
                    activities={acts}
                    phase={change.phase}
                    evaluation={!!d.evaluation}
                    acceptance={!!d.acceptance}
                    canWrite={can.activities && !readOnly}
                />
            )}

            {tab === 'beheer' && (
                <fieldset
                    disabled={readOnly}
                    className="grid gap-8 px-6 py-4 text-[13px] lg:grid-cols-2"
                >
                    <div className="space-y-4">
                        <Block title={t('Change request')}>
                            <Row label={t('Request date')}>
                                {shown(change?.dates.requested_at)}
                            </Row>
                            {show('submitted_at') && (
                                <Row
                                    label={t('Submitted on')}
                                    required={req('submitted_at')}
                                    error={err.submitted_at}
                                >
                                    {date('submitted_at')}
                                </Row>
                            )}
                            {show('planned_authorization_at') && (
                                <Row
                                    label={t('Planned authorisation date')}
                                    required={req('planned_authorization_at')}
                                    error={err.planned_authorization_at}
                                >
                                    {date('planned_authorization_at')}
                                </Row>
                            )}
                            <Row label={t('Approved on')}>
                                {shown(change?.dates.authorized_at)}
                            </Row>
                        </Block>
                        <Block title={t('Authorisation by')}>
                            <p className="mb-1 text-[12px] text-gray-500">
                                {t(
                                    'Who approves the phases. The coordinator and change coordinators can also approve.',
                                )}
                            </p>
                            {show('approver_group_id') && (
                                <Row
                                    label={t('Operator group')}
                                    required={req('approver_group_id')}
                                    error={err.approver_group_id}
                                >
                                    <div className="flex items-center gap-1">
                                        <div className="min-w-0 flex-1">
                                            <OptionComplete
                                                value={d.approver_group_id}
                                                options={options.groups}
                                                disabled={readOnly}
                                                onChange={(v) =>
                                                    setGroup(
                                                        'approver_group_id',
                                                        'approver_id',
                                                        v,
                                                    )
                                                }
                                            />
                                        </div>
                                        <PickMenu
                                            kinds={['user', 'group']}
                                            groups={options.groups}
                                            mailUserId={
                                                d.approver_id as number | null
                                            }
                                            disabled={readOnly}
                                            onPick={(p) => {
                                                const r = applyPick(
                                                    p,
                                                    options.groups,
                                                    {
                                                        group: d.approver_group_id as
                                                            number | null,
                                                        operator:
                                                            d.approver_id as
                                                                number | null,
                                                    },
                                                );
                                                form.setData({
                                                    ...d,
                                                    approver_group_id: r.group,
                                                    approver_id: r.operator,
                                                });
                                            }}
                                        />
                                    </div>
                                </Row>
                            )}
                            {show('approver_id') && (
                                <Row
                                    label={t('Operator')}
                                    required={req('approver_id')}
                                    error={err.approver_id}
                                >
                                    <div className="flex items-center gap-1">
                                        <div className="min-w-0 flex-1">
                                            {lookup(
                                                'approver_id',
                                                opsOf(d.approver_group_id),
                                            )}
                                        </div>
                                        <PickMenu
                                            kinds={['user', 'group']}
                                            groups={options.groups}
                                            mailUserId={
                                                d.approver_id as number | null
                                            }
                                            disabled={readOnly}
                                            onPick={(p) => {
                                                const r = applyPick(
                                                    p,
                                                    options.groups,
                                                    {
                                                        group: d.approver_group_id as
                                                            number | null,
                                                        operator:
                                                            d.approver_id as
                                                                number | null,
                                                    },
                                                );
                                                form.setData({
                                                    ...d,
                                                    approver_group_id: r.group,
                                                    approver_id: r.operator,
                                                });
                                            }}
                                        />
                                    </div>
                                </Row>
                            )}
                        </Block>
                    </div>
                    <div className="space-y-4">
                        <Block
                            title={
                                extended
                                    ? t('Execution')
                                    : t('Simple change (planned / realised)')
                            }
                        >
                            {extended && show('planned_implementation_at') && (
                                <Row
                                    label={t('Planned implementation')}
                                    required={req('planned_implementation_at')}
                                    error={err.planned_implementation_at}
                                >
                                    {date('planned_implementation_at')}
                                </Row>
                            )}
                            <Row label={t('Started')}>
                                {shown(change?.dates.started_at)}
                            </Row>
                            <Row label={t('Implemented')}>
                                {shown(change?.dates.implemented_at)}
                            </Row>
                        </Block>
                        {extended && (
                            <Block title={t('Evaluation')}>
                                {show('planned_end_at') && (
                                    <Row
                                        label={t('Planned end date')}
                                        required={req('planned_end_at')}
                                        error={err.planned_end_at}
                                    >
                                        {date('planned_end_at')}
                                    </Row>
                                )}
                                <Row label={t('Concluded')}>
                                    {shown(change?.dates.closed_at)}
                                </Row>
                            </Block>
                        )}
                        {[
                            'budget_minutes',
                            'time_spent_minutes',
                            'budget_costs',
                            'costs',
                        ].some(show) && (
                            <Block title={t('Time spent and costs')}>
                                {show('budget_minutes') && (
                                    <Row
                                        label={t('Budgeted time')}
                                        required={req('budget_minutes')}
                                        error={err.budget_minutes}
                                    >
                                        <MinutesInput
                                            value={d.budget_minutes ?? 0}
                                            onChange={(v) =>
                                                set('budget_minutes', v)
                                            }
                                            disabled={readOnly}
                                        />
                                    </Row>
                                )}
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
                                {show('budget_costs') && (
                                    <Row
                                        label={t('Budgeted costs')}
                                        required={req('budget_costs')}
                                        error={err.budget_costs}
                                    >
                                        <input
                                            className={cn(
                                                input,
                                                'w-32 text-right',
                                            )}
                                            inputMode="decimal"
                                            value={String(
                                                d.budget_costs ?? 0,
                                            ).replace('.', ',')}
                                            onChange={(e) =>
                                                set(
                                                    'budget_costs',
                                                    Number(
                                                        e.target.value.replace(
                                                            ',',
                                                            '.',
                                                        ),
                                                    ) || 0,
                                                )
                                            }
                                        />
                                    </Row>
                                )}
                                {show('costs') && (
                                    <Row
                                        label={t('Costs')}
                                        required={req('costs')}
                                        error={err.costs}
                                    >
                                        <input
                                            className={cn(
                                                input,
                                                'w-32 text-right',
                                            )}
                                            inputMode="decimal"
                                            value={String(d.costs ?? 0).replace(
                                                '.',
                                                ',',
                                            )}
                                            onChange={(e) =>
                                                set(
                                                    'costs',
                                                    Number(
                                                        e.target.value.replace(
                                                            ',',
                                                            '.',
                                                        ),
                                                    ) || 0,
                                                )
                                            }
                                        />
                                    </Row>
                                )}
                            </Block>
                        )}
                    </div>
                    {show('remarks') && (
                        <section className="lg:col-span-2">
                            <h2 className="mb-2 text-sm font-bold">
                                {t('Remarks')}
                            </h2>
                            <RichEditor
                                value={d.remarks ?? ''}
                                onChange={(v) => set('remarks', v)}
                                minHeight={90}
                                disabled={readOnly}
                            />
                        </section>
                    )}
                </fieldset>
            )}

            {tab === 'traject' && change && (
                <div className="px-6 py-4 text-[13px]">
                    {change.phase_logs.length === 0 && (
                        <p className="text-gray-500">
                            {t(
                                'No phase transitions yet. The change is in the phase :phase.',
                                { phase: phases[change.phase] },
                            )}
                        </p>
                    )}
                    {change.phase_logs.map((l, i) => (
                        <div
                            key={i}
                            className="border-b border-gray-200 py-3 dark:border-slate-800"
                        >
                            <h3 className="font-bold">
                                {l.decision === 'rejected'
                                    ? t(':kind rejected', {
                                          kind: kinds[change.kind],
                                      })
                                    : l.decision === 'reopened'
                                      ? t(':kind reopened → :phase', {
                                            kind: kinds[change.kind],
                                            phase: l.to.toLowerCase(),
                                        })
                                      : `${kinds[change.kind]} ${l.to.toLowerCase()}`}
                            </h3>
                            <p className="mt-0.5 text-gray-600 dark:text-slate-400">
                                {l.from} ·{' '}
                                <i>
                                    {l.decision === 'rejected'
                                        ? t('Rejected by:')
                                        : l.decision === 'reopened'
                                          ? t('Reopened by:')
                                          : t('Approved by:')}
                                </i>{' '}
                                {l.user}
                                {l.as && ` (${l.as})`} · <i>{t('on:')}</i>{' '}
                                {l.at}
                            </p>
                            {l.note && <p className="mt-1">{l.note}</p>}
                        </div>
                    ))}
                </div>
            )}

            {tab === 'koppelingen' && change && (
                <ChangeLinks change={change} canWrite={!readOnly} />
            )}

            {tab === 'impact' && (
                <fieldset
                    disabled={readOnly}
                    className="space-y-4 px-6 py-4 text-[13px]"
                >
                    <div className="grid gap-8 lg:grid-cols-2">
                        {show('involved_internal') && (
                            <Block title={t('Internal stakeholders')}>
                                <textarea
                                    rows={3}
                                    className={cn(input, 'h-auto py-1')}
                                    value={d.involved_internal ?? ''}
                                    onChange={(e) =>
                                        set('involved_internal', e.target.value)
                                    }
                                    placeholder={t(
                                        'People/departments within the organisation',
                                    )}
                                />
                            </Block>
                        )}
                        {show('involved_external') && (
                            <Block title={t('External stakeholders')}>
                                <textarea
                                    rows={3}
                                    className={cn(input, 'h-auto py-1')}
                                    value={d.involved_external ?? ''}
                                    onChange={(e) =>
                                        set('involved_external', e.target.value)
                                    }
                                    placeholder={t(
                                        'Suppliers, external parties',
                                    )}
                                />
                            </Block>
                        )}
                    </div>
                    <Row label={t('New application')}>
                        {check(
                            'new_application',
                            t('This change introduces a new application'),
                        )}
                    </Row>
                    {show('risks') && (
                        <section>
                            <h2 className="mb-1 text-sm font-bold">
                                {t('Risks')}
                            </h2>
                            <p className="mb-2 text-[12px] text-gray-500">
                                {t(
                                    'Per risk: likelihood and consequence (small, medium, large) and what you do if it goes wrong.',
                                )}
                            </p>
                            <RichEditor
                                value={d.risks ?? ''}
                                onChange={(v) => set('risks', v)}
                                minHeight={110}
                                disabled={readOnly}
                            />
                        </section>
                    )}
                    {show('communication') && (
                        <section>
                            <h2 className="mb-2 text-sm font-bold">
                                {t('Communication (how and to whom?)')}
                            </h2>
                            <RichEditor
                                value={d.communication ?? ''}
                                onChange={(v) => set('communication', v)}
                                minHeight={90}
                                disabled={readOnly}
                            />
                        </section>
                    )}
                    {show('fallback') && (
                        <section>
                            <h2 className="mb-2 text-sm font-bold">
                                {t('Fallback scenario')}
                            </h2>
                            <RichEditor
                                value={d.fallback ?? ''}
                                onChange={(v) => set('fallback', v)}
                                minHeight={90}
                                disabled={readOnly}
                            />
                        </section>
                    )}
                </fieldset>
            )}

            {tab === 'test' && (
                <fieldset
                    disabled={readOnly}
                    className="space-y-4 px-6 py-4 text-[13px]"
                >
                    <div className="grid gap-8 lg:grid-cols-2">
                        <Block title={t('Testing')}>
                            {show('test_method') && (
                                <Row
                                    label={t('Method followed')}
                                    required={req('test_method')}
                                    error={err.test_method}
                                >
                                    {text('test_method')}
                                </Row>
                            )}
                            {show('tested_by') && (
                                <Row
                                    label={t('Tested by')}
                                    required={req('tested_by')}
                                    error={err.tested_by}
                                >
                                    {text('tested_by')}
                                </Row>
                            )}
                        </Block>
                        <Block title={t('Acceptance')}>
                            {show('acceptance_method') && (
                                <Row
                                    label={t('Acceptance via')}
                                    required={req('acceptance_method')}
                                    error={err.acceptance_method}
                                >
                                    {text('acceptance_method')}
                                </Row>
                            )}
                            {show('acceptant') && (
                                <Row
                                    label={t('Acceptor')}
                                    required={req('acceptant')}
                                    error={err.acceptant}
                                >
                                    {text('acceptant')}
                                </Row>
                            )}
                            <Row label={t('Known errors present')}>
                                {check(
                                    'known_errors',
                                    t(
                                        'There are known errors (explain in the test notes)',
                                    ),
                                )}
                            </Row>
                        </Block>
                    </div>
                    {show('test_notes') && (
                        <section>
                            <h2 className="mb-2 text-sm font-bold">
                                {t(
                                    'Test process notes and location of test file',
                                )}
                            </h2>
                            <RichEditor
                                value={d.test_notes ?? ''}
                                onChange={(v) => set('test_notes', v)}
                                minHeight={110}
                                disabled={readOnly}
                            />
                        </section>
                    )}
                </fieldset>
            )}

            {change && (
                <p className="px-6 pt-2 pb-6 text-center text-[12px] text-gray-500">
                    {t('Created on :created | Modified on :updated', {
                        created: change.created,
                        updated: change.updated,
                    })}
                </p>
            )}

            {change && (
                <>
                    <CancelDialog
                        open={cancelOpen}
                        onOpenChange={setCancelOpen}
                        changeId={change.id}
                    />
                    <ReopenDialog
                        open={reopen}
                        onOpenChange={setReopen}
                        changeId={change.id}
                        kind={change.kind}
                        evaluation={!!d.evaluation}
                        acceptance={!!d.acceptance}
                        phases={phases}
                        fallback={d.fallback}
                    />
                </>
            )}
            {change && (
                <DecideDialog
                    open={decide}
                    onOpenChange={setDecide}
                    changeId={change.id}
                    from={phases[change.phase]}
                    to={change.next_phase ? phases[change.next_phase] : ''}
                    closing={change.next_phase === 'closed'}
                    blockers={change.blockers}
                    dirty={changes.dirty}
                />
            )}
        </>
    );
}

/** Heropenen: terug naar een fase (bv. "In uitvoering" om terug te draaien en opnieuw te implementeren), met reden. */
/** Afsluiten zonder implementatie: overbodig, geen akkoord of eigen reden. */
function CancelDialog({
    open: isOpen,
    onOpenChange,
    changeId,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    changeId: number;
}) {
    const reasons = [
        t('Redundant'),
        t('No approval'),
        t('Duplicate request'),
        t('Withdrawn by the requester'),
    ];
    const [reason, setReason] = useState(reasons[0]);
    const [other, setOther] = useState('');
    const [busy, setBusy] = useState(false);
    const text =
        reason === 'anders'
            ? other.trim()
            : reason + (other.trim() ? `: ${other.trim()}` : '');
    return (
        <Dialog open={isOpen} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {t('Close without implementation')}
                    </DialogTitle>
                </DialogHeader>
                <div className="space-y-2 text-[13px]">
                    <p>{t('The change will not go ahead. Why?')}</p>
                    {[...reasons, 'anders'].map((r) => (
                        <label key={r} className="flex items-center gap-2">
                            <input
                                type="radio"
                                checked={reason === r}
                                onChange={() => setReason(r)}
                            />
                            {r === 'anders' ? t('Other reason') : r}
                        </label>
                    ))}
                    <textarea
                        rows={2}
                        className={cn(input, 'h-auto py-1')}
                        placeholder={
                            reason === 'anders'
                                ? t('Reason')
                                : t('Explanation (optional)')
                        }
                        value={other}
                        onChange={(e) => setOther(e.target.value)}
                    />
                </div>
                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Annuleren
                    </Button>
                    <Button
                        disabled={busy || !text}
                        onClick={() => {
                            setBusy(true);
                            router.post(
                                `/wijzigingen/${changeId}/vervallen`,
                                { reason: text },
                                {
                                    preserveScroll: true,
                                    onSuccess: () => onOpenChange(false),
                                    onFinish: () => setBusy(false),
                                },
                            );
                        }}
                    >
                        {t('Close change')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function ReopenDialog({
    open: isOpen,
    onOpenChange,
    changeId,
    kind,
    evaluation,
    acceptance,
    phases,
    fallback,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    changeId: number;
    kind: string;
    evaluation: boolean;
    acceptance: boolean;
    phases: Record<string, string>;
    fallback: string | null;
}) {
    const [phase, setPhase] = useState('progress');
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);
    const options = [
        ...(kind === 'extended'
            ? [['request', t('Reassess and approve')]]
            : []),
        ...(kind === 'extended' && acceptance
            ? [['acceptance', t('Reinstall and test on acceptance')]]
            : []),
        ['progress', t('Roll back and reimplement')],
        ...(kind === 'extended' && evaluation
            ? [['evaluation', t('Re-evaluate')]]
            : []),
    ] as [string, string][];
    return (
        <Dialog open={isOpen} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('Reopen change')}</DialogTitle>
                </DialogHeader>
                <div className="space-y-3 text-[13px]">
                    <p>{t('Which phase does the change go back to?')}</p>
                    <div className="space-y-1.5">
                        {options.map(([p, help]) => (
                            <label key={p} className="flex items-start gap-2">
                                <input
                                    type="radio"
                                    className="mt-0.5"
                                    checked={phase === p}
                                    onChange={() => setPhase(p)}
                                />
                                <span>
                                    <b>{phases[p]}</b>{' '}
                                    <span className="text-gray-500">
                                        · {help}
                                    </span>
                                </span>
                            </label>
                        ))}
                    </div>
                    {fallback && (
                        <div className="rounded border border-gray-200 bg-gray-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-900">
                            <div className="mb-0.5 text-[12px] font-semibold text-gray-600">
                                {t('Fallback scenario')}
                            </div>
                            <RichText html={fallback} />
                        </div>
                    )}
                    <textarea
                        rows={3}
                        className={cn(input, 'h-auto py-1')}
                        placeholder={t('Reason')}
                        value={note}
                        onChange={(e) => setNote(e.target.value)}
                    />
                </div>
                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Annuleren
                    </Button>
                    <Button
                        disabled={busy || !note.trim()}
                        onClick={() => {
                            setBusy(true);
                            router.post(
                                `/wijzigingen/${changeId}/fase`,
                                { decision: 'reopen', phase, note },
                                {
                                    preserveScroll: true,
                                    onSuccess: () => (
                                        setNote(''),
                                        onOpenChange(false)
                                    ),
                                    onFinish: () => setBusy(false),
                                },
                            );
                        }}
                    >
                        <RotateCcw /> {t('Reopen')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Fasebalk: Aanvraag → (Acceptatie → Evaluatie acceptatie) → In uitvoering → (Evaluatie) → Gesloten. */
function PhaseBar({
    kind,
    evaluation,
    acceptance,
    phase,
    phases,
}: {
    kind: string;
    evaluation: boolean;
    acceptance: boolean;
    phase: string;
    phases: Record<string, string>;
}) {
    // Een fase waar de wijziging in zit, blijft altijd in de balk staan
    const steps = [
        'request',
        ...(kind === 'extended' &&
        (acceptance || ACCEPTANCE_PHASES.some((p) => p === phase))
            ? ACCEPTANCE_PHASES
            : []),
        'progress',
        ...(kind === 'extended' && (evaluation || phase === 'evaluation')
            ? ['evaluation']
            : []),
        'closed',
    ];
    const at = phase === 'rejected' ? -1 : steps.indexOf(phase);
    return (
        <ol className="flex text-[11px]">
            {steps.map((s, i) => (
                <li
                    key={s}
                    className={cn(
                        'flex-1 border-b-4 pb-0.5 text-center',
                        phase === 'rejected'
                            ? 'border-red-300 text-red-700'
                            : i < at || (s === 'closed' && phase === 'closed')
                              ? 'border-green-500 text-green-700'
                              : i === at
                                ? 'border-primary font-semibold text-primary'
                                : 'border-gray-200 text-gray-400 dark:border-slate-700',
                    )}
                >
                    {s === 'request' ? t('Request phase') : phases[s]}
                </li>
            ))}
        </ol>
    );
}

function DecideDialog({
    open: isOpen,
    onOpenChange,
    changeId,
    from,
    to,
    closing,
    blockers,
    dirty,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    changeId: number;
    from: string;
    to: string;
    closing: boolean;
    blockers: { id: number; text: string }[];
    dirty: boolean;
}) {
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const send = (decision: 'approve' | 'reject') => {
        setBusy(true);
        setError(null);
        router.post(
            `/wijzigingen/${changeId}/fase`,
            { decision, note },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setNote('');
                    onOpenChange(false);
                },
                onError: (e) => setError(Object.values(e)[0] ?? t('Failed.')),
                onFinish: () => setBusy(false),
            },
        );
    };
    // Fasenaam vet in de zin: zin vertalen en splitsen op :phase
    const afterApproval = (
        closing
            ? t('After approval the change moves to :phase.')
            : t(
                  'After approval the change moves to :phase and the activities of that phase can start.',
              )
    ).split(':phase');
    return (
        <Dialog open={isOpen} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {t('Approve phase :phase', { phase: from })}
                    </DialogTitle>
                </DialogHeader>
                <div className="space-y-3 text-[13px]">
                    <p>
                        {afterApproval[0]}
                        <b>{to}</b>
                        {afterApproval[1]}
                    </p>
                    {dirty && (
                        <p className="text-amber-700">
                            {t('Note: save your changes on the card first.')}
                        </p>
                    )}
                    {blockers.length > 0 && (
                        <div className="rounded border border-amber-200 bg-amber-50 px-3 py-2 text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                            {t('Still open in this phase:')}
                            <ul className="list-disc pl-5">
                                {blockers.map((b) => (
                                    <li key={b.id}>
                                        <button
                                            type="button"
                                            className="text-left hover:underline"
                                            onClick={() =>
                                                open(`/activiteiten/${b.id}`)
                                            }
                                        >
                                            {b.text}
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                    <textarea
                        rows={3}
                        className={cn(input, 'h-auto py-1')}
                        placeholder={t('Explanation (required when rejecting)')}
                        value={note}
                        onChange={(e) => setNote(e.target.value)}
                    />
                    {error && <p className="text-red-600">{error}</p>}
                </div>
                <DialogFooter>
                    <Button
                        variant="outline"
                        disabled={busy}
                        onClick={() => send('reject')}
                    >
                        <ThumbsDown /> {t('Reject')}
                    </Button>
                    <Button
                        disabled={busy || blockers.length > 0}
                        onClick={() => send('approve')}
                    >
                        <ThumbsUp /> {t('Approve')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Activiteiten per fase, met nieuwe activiteit / autorisatie. */
function ActivitiesTab({
    changeId,
    activities,
    extended,
    acceptance,
    phase,
    canCreate,
}: {
    changeId: number;
    activities: ActivityRow[];
    extended: boolean;
    acceptance: boolean;
    phase: string;
    canCreate: boolean;
}) {
    const th = 'px-2 py-1.5 text-left font-semibold';
    const td = 'truncate px-2 py-1';
    // Acceptatiefasen alleen met het vinkje (of als er al activiteiten in staan)
    const groups = extended
        ? PHASE_ORDER.filter(
              (p) =>
                  !ACCEPTANCE_PHASES.includes(p) ||
                  acceptance ||
                  activities.some((a) => a.phase === p),
          )
        : (['progress'] as const);
    return (
        <div className="px-6 py-3 text-[13px]">
            <div className="mb-2 flex gap-2">
                {canCreate && (
                    <>
                        <Button
                            size="sm"
                            onClick={() =>
                                open(
                                    `/wijzigingen/${changeId}/activiteiten/nieuw`,
                                )
                            }
                        >
                            {t('New activity')}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() =>
                                open(
                                    `/wijzigingen/${changeId}/activiteiten/nieuw?soort=autorisatie`,
                                )
                            }
                        >
                            <ThumbsUp /> {t('New authorisation activity')}
                        </Button>
                    </>
                )}
            </div>
            <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                <table className="tf-grid w-full table-fixed">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <th className={cn(th, 'w-10')} />
                            <th className={cn(th, 'w-28')}>{t('Number')}</th>
                            <th className={th}>{t('Brief description')}</th>
                            <th className={cn(th, 'w-40')}>{t('Operator')}</th>
                            <th className={cn(th, 'w-32')}>{t('Status')}</th>
                            <th className={cn(th, 'w-28')}>{t('After')}</th>
                            <th className={cn(th, 'w-36')}>
                                {t('Planned end date')}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {groups.map((p) => {
                            const rows = activities.filter(
                                (a) => a.phase === p,
                            );
                            return [
                                extended && (
                                    <tr
                                        key={`h-${p}`}
                                        className="bg-gray-50 dark:bg-slate-800/60"
                                    >
                                        <td
                                            colSpan={7}
                                            className="px-2 py-1 text-[12px] font-bold tracking-wide uppercase"
                                        >
                                            {phaseShort()[p]} ({rows.length})
                                            {p === phase && (
                                                <span className="ml-2 font-normal text-primary normal-case">
                                                    {t('← current phase')}
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ),
                                ...rows.map((a) => (
                                    <tr
                                        key={a.id}
                                        className="cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60"
                                        onClick={() =>
                                            open(`/activiteiten/${a.id}`)
                                        }
                                    >
                                        <td className="px-2 py-1">
                                            <ActivityIcon a={a} />
                                        </td>
                                        <td className={cn(td, 'text-primary')}>
                                            {a.number}
                                        </td>
                                        <td className={td}>{a.subject}</td>
                                        <td className={td}>
                                            {a.operator ?? a.group}
                                        </td>
                                        <td className={td}>
                                            {a.skipped
                                                ? t('Skipped')
                                                : a.kind === 'authorization'
                                                  ? a.approval === 'approved'
                                                      ? t('Approved')
                                                      : a.approval ===
                                                          'rejected'
                                                        ? t('Not approved')
                                                        : t('Awaiting approval')
                                                  : a.status}
                                        </td>
                                        <td className={td}>
                                            {a.depends_on?.number}
                                        </td>
                                        <td className={td}>
                                            {a.planned_end
                                                ?.replace('T', ' ')
                                                .split(' ')[0]
                                                .split('-')
                                                .reverse()
                                                .join('-')}
                                        </td>
                                    </tr>
                                )),
                            ];
                        })}
                        {activities.length === 0 && (
                            <tr>
                                <td
                                    colSpan={7}
                                    className="px-2 py-3 text-gray-500"
                                >
                                    {t('No activities yet.')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

/** Planner: Gantt per fase. Balk slepen = verplaatsen, rechterrand = duur, Ctrl+klik op twee balken = afhankelijkheid. */
function Planner({
    activities,
    phase,
    evaluation,
    acceptance,
    canWrite,
}: {
    activities: ActivityRow[];
    phase: string;
    evaluation: boolean;
    acceptance: boolean;
    canWrite: boolean;
}) {
    const [over, setOver] = useState<
        Record<number, { start: number; end: number }>
    >({});
    const [linkFrom, setLinkFrom] = useState<ActivityRow | null>(null);
    const [drag, setDrag] = useState<{
        id: number;
        mode: 'move' | 'resize';
        x: number;
        width: number;
        start: number;
        end: number;
        moved: boolean;
    } | null>(null);
    const dated = activities.filter((a) => a.planned_start && a.planned_end);
    if (dated.length === 0)
        return (
            <p className="px-6 py-4 text-[13px] text-gray-500">
                {t('No activities with a schedule yet.')}
            </p>
        );
    const ts = (s: string) => new Date(s).getTime();
    const DAY = 86400000;
    const min =
        Math.min(...dated.map((a) => ts(a.planned_start!)), Date.now()) - DAY;
    const max =
        Math.max(...dated.map((a) => ts(a.planned_end!)), Date.now()) + 3 * DAY;
    const pct = (t: number) => ((t - min) / (max - min)) * 100;
    const days = Math.ceil((max - min) / DAY);
    const step = days > 120 ? 30 : days > 40 ? 7 : 1;
    const snap = days > 60 ? DAY : 3600000; // per dag of per uur
    const ticks = Array.from(
        { length: Math.floor(days / step) + 1 },
        (_, i) => min + i * step * DAY,
    );
    const phasesShown = PHASE_ORDER.filter(
        (p) =>
            (p !== 'evaluation' || evaluation) &&
            (!ACCEPTANCE_PHASES.includes(p) || acceptance),
    );
    const iso = (t: number) => {
        const d = new Date(t);
        const p2 = (n: number) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p2(d.getMonth() + 1)}-${p2(d.getDate())}T${p2(d.getHours())}:${p2(d.getMinutes())}`;
    };
    const span = (a: ActivityRow) =>
        over[a.id] ?? { start: ts(a.planned_start!), end: ts(a.planned_end!) };

    const onDown = (
        e: React.PointerEvent,
        a: ActivityRow,
        mode: 'move' | 'resize',
    ) => {
        if (e.ctrlKey || e.metaKey || !canWrite || a.done) return;
        e.preventDefault();
        e.stopPropagation();
        (e.currentTarget as HTMLElement).setPointerCapture(e.pointerId);
        const row = (e.currentTarget as HTMLElement).closest(
            '[data-row]',
        ) as HTMLElement;
        const { start, end } = span(a);
        setDrag({
            id: a.id,
            mode,
            x: e.clientX,
            width: row.getBoundingClientRect().width,
            start,
            end,
            moved: false,
        });
    };
    const onMove = (e: React.PointerEvent) => {
        if (!drag) return;
        const delta =
            Math.round(
                (((e.clientX - drag.x) / drag.width) * (max - min)) / snap,
            ) * snap;
        if (delta === 0 && !drag.moved) return;
        const next =
            drag.mode === 'move'
                ? { start: drag.start + delta, end: drag.end + delta }
                : {
                      start: drag.start,
                      end: Math.max(drag.start + snap, drag.end + delta),
                  };
        setOver((o) => ({ ...o, [drag.id]: next }));
        if (!drag.moved) setDrag({ ...drag, moved: true });
    };
    const onUp = (a: ActivityRow) => {
        if (!drag) return;
        const d = drag;
        setDrag(null);
        if (!d.moved) {
            open(`/activiteiten/${a.id}`);
            return;
        }
        const s2 = over[a.id];
        if (!s2) return;
        router.patch(
            `/activiteiten/${a.id}/planning`,
            { planned_start_at: iso(s2.start), planned_end_at: iso(s2.end) },
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () =>
                    setOver((o) => {
                        const n = { ...o };
                        delete n[a.id];
                        return n;
                    }),
            },
        );
    };
    const onCtrlClick = (e: React.MouseEvent, a: ActivityRow) => {
        if (!(e.ctrlKey || e.metaKey) || !canWrite) return;
        e.preventDefault();
        e.stopPropagation();
        if (!linkFrom || linkFrom.id === a.id) {
            setLinkFrom(linkFrom?.id === a.id ? null : a);
            return;
        }
        router.patch(
            `/activiteiten/${a.id}/planning`,
            { depends_on_id: linkFrom.id },
            { preserveScroll: true, preserveState: true },
        );
        setLinkFrom(null);
    };

    return (
        <div className="px-6 py-4 text-[12px]" onPointerMove={onMove}>
            <p className="mb-2 text-gray-500">
                {canWrite
                    ? t(
                          'Drag a bar to move it, drag the right edge to change the duration. Ctrl+click the activity that comes first, then the activity that comes after = dependency.',
                      )
                    : t('Read only.')}
                {linkFrom && (
                    <b className="ml-2 text-primary">
                        {t(
                            ':number selected: now Ctrl+click the activity that comes after it (Esc = cancel)',
                            { number: linkFrom.number },
                        )}
                    </b>
                )}
            </p>
            <div
                className="grid grid-cols-[260px_minmax(0,1fr)] border border-gray-300 select-none dark:border-slate-700"
                onKeyDown={(e) => e.key === 'Escape' && setLinkFrom(null)}
                tabIndex={-1}
            >
                <div className="border-r border-gray-300 bg-gray-50 px-2 py-1 font-semibold dark:border-slate-700 dark:bg-slate-800">
                    {t('Activity')}
                </div>
                <div className="relative h-7 bg-gray-50 dark:bg-slate-800">
                    {ticks
                        .filter((t) => pct(t) < 96)
                        .map((t) => (
                            <span
                                key={t}
                                className="absolute top-1 -translate-x-1/2 text-[10px] whitespace-nowrap text-gray-500"
                                style={{ left: `${pct(t)}%` }}
                            >
                                {new Date(t).toLocaleDateString(intlLocale(), {
                                    day: 'numeric',
                                    month: 'short',
                                })}
                            </span>
                        ))}
                </div>
                {phasesShown.map((p) => {
                    const rows = dated.filter((a) => a.phase === p);
                    return [
                        <div
                            key={`l-${p}`}
                            className="col-span-2 border-t border-gray-300 bg-gray-100 px-2 py-0.5 font-bold tracking-wide uppercase dark:border-slate-700 dark:bg-slate-800/80"
                        >
                            {phaseShort()[p]} ({rows.length})
                            {p === phase && (
                                <span className="ml-2 font-normal text-primary normal-case">
                                    {t('current phase')}
                                </span>
                            )}
                        </div>,
                        ...rows.flatMap((a) => {
                            const { start, end } = span(a);
                            const left = pct(start);
                            const width = Math.max(0.6, pct(end) - pct(start));
                            return [
                                <button
                                    key={`n-${a.id}`}
                                    type="button"
                                    onClick={() =>
                                        open(`/activiteiten/${a.id}`)
                                    }
                                    className="flex items-center gap-1.5 border-t border-r border-gray-200 px-2 py-1 text-left hover:bg-gray-50 dark:border-slate-800"
                                >
                                    <ActivityIcon a={a} />
                                    <span className="truncate">
                                        {a.subject}
                                    </span>
                                    <span className="ml-auto shrink-0 text-gray-400">
                                        {a.number}
                                    </span>
                                </button>,
                                <div
                                    key={`b-${a.id}`}
                                    data-row
                                    className="relative h-8 border-t border-gray-200 dark:border-slate-800"
                                >
                                    <div
                                        className="absolute inset-y-0 w-px bg-red-400"
                                        style={{ left: `${pct(Date.now())}%` }}
                                        title={t('Today')}
                                    />
                                    {/* eslint-disable-next-line jsx-a11y/no-static-element-interactions */}
                                    <div
                                        title={`${a.number} ${a.subject}\n${new Date(start).toLocaleString(intlLocale())} → ${new Date(end).toLocaleString(intlLocale())}${a.depends_on ? `\n${t('After :number', { number: a.depends_on.number })}` : ''}`}
                                        onPointerDown={(e) =>
                                            onDown(e, a, 'move')
                                        }
                                        onPointerUp={() => onUp(a)}
                                        onClickCapture={(e) =>
                                            onCtrlClick(e, a)
                                        }
                                        className={cn(
                                            'absolute top-1.5 h-4 rounded-sm',
                                            a.done
                                                ? 'bg-green-600'
                                                : a.kind === 'authorization'
                                                  ? 'bg-amber-500'
                                                  : 'bg-primary',
                                            canWrite &&
                                                !a.done &&
                                                'cursor-grab active:cursor-grabbing',
                                            linkFrom?.id === a.id &&
                                                'ring-2 ring-sky-500 ring-offset-1',
                                            drag?.id === a.id &&
                                                'opacity-80 shadow',
                                        )}
                                        style={{
                                            left: `${left}%`,
                                            width: `${width}%`,
                                        }}
                                    >
                                        {canWrite && !a.done && (
                                            // eslint-disable-next-line jsx-a11y/no-static-element-interactions
                                            <span
                                                onPointerDown={(e) =>
                                                    onDown(e, a, 'resize')
                                                }
                                                onPointerUp={() => onUp(a)}
                                                className="absolute inset-y-0 right-0 w-2 cursor-ew-resize rounded-r-sm bg-black/20"
                                                title={t(
                                                    'Drag to change the duration',
                                                )}
                                            />
                                        )}
                                    </div>
                                    {a.depends_on && (
                                        <span
                                            className="absolute top-1 text-[10px] whitespace-nowrap text-gray-500"
                                            style={{
                                                left: `calc(${left + width}% + 6px)`,
                                            }}
                                        >
                                            {t('after :number', {
                                                number: a.depends_on.number,
                                            })}
                                        </span>
                                    )}
                                </div>,
                            ];
                        }),
                    ];
                })}
            </div>
            <p className="mt-2 text-gray-500">
                {t(
                    'Green = completed, orange = authorisation, brand colour = open. Red line = today.',
                )}
            </p>
        </div>
    );
}

/** Koppelingen: meldingen en problemen die deze wijziging oplost of heeft veroorzaakt, en kennisitems. */
function ChangeLinks({
    change,
    canWrite,
}: {
    change: NonNullable<Props['change']>;
    canWrite: boolean;
}) {
    const [sub, setSub] = useState<
        | 'meldingen'
        | 'problemen'
        | 'kennis'
        | 'activiteiten'
        | 'afspraken'
        | 'contracten'
    >('meldingen');
    const knowledge = change.knowledge ?? [];
    const [relation, setRelation] = useState<'solves' | 'caused'>('solves');
    const [dialog, setDialog] = useState(false);
    const rows =
        sub === 'meldingen'
            ? change.tickets
            : sub === 'problemen'
              ? change.problems
              : [];
    return (
        <div className="px-6 py-3 text-[13px]">
            <nav className="mb-3 flex items-center gap-1 border-b border-gray-200 dark:border-slate-700">
                {(
                    [
                        'meldingen',
                        'problemen',
                        'kennis',
                        'activiteiten',
                        'afspraken',
                        ...(change.contracts ? (['contracten'] as const) : []),
                    ] as const
                ).map((k) => (
                    <button
                        key={k}
                        type="button"
                        onClick={() => setSub(k)}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
                            sub === k
                                ? 'border-primary text-primary'
                                : 'border-transparent text-gray-600',
                        )}
                    >
                        {k === 'meldingen'
                            ? t('Tickets (:count)', {
                                  count: change.tickets.length,
                              })
                            : k === 'problemen'
                              ? t('Problems and known errors (:count)', {
                                    count: change.problems.length,
                                })
                              : k === 'kennis'
                                ? t('Knowledge articles (:count)', {
                                      count: knowledge.length,
                                  })
                                : k === 'activiteiten'
                                  ? t('Activities (:count)', {
                                        count:
                                            change.linked_activities?.length ??
                                            0,
                                    })
                                  : k === 'afspraken'
                                    ? t('Appointments (:count)', {
                                          count:
                                              change.appointments?.length ?? 0,
                                      })
                                    : t('Contracts (:count)', {
                                          count:
                                              change.contracts?.linked.length ??
                                              0,
                                      })}
                    </button>
                ))}
                {canWrite &&
                    sub !== 'activiteiten' &&
                    sub !== 'afspraken' &&
                    sub !== 'contracten' && (
                        <span className="mb-1 ml-auto flex items-center gap-2">
                            {sub !== 'kennis' && (
                                <select
                                    className="h-8 rounded border border-gray-300 bg-white px-2 dark:border-slate-600 dark:bg-slate-900"
                                    value={relation}
                                    onChange={(e) =>
                                        setRelation(
                                            e.target.value as
                                                'solves' | 'caused',
                                        )
                                    }
                                >
                                    <option value="solves">
                                        {t('Solved by this change')}
                                    </option>
                                    <option value="caused">
                                        {t('Caused by this change')}
                                    </option>
                                </select>
                            )}
                            <Button size="sm" onClick={() => setDialog(true)}>
                                <Link2 /> {t('Link wizard')}
                            </Button>
                        </span>
                    )}
            </nav>
            {sub === 'activiteiten' && (
                <LinkedActivities rows={change.linked_activities ?? []} />
            )}
            {sub === 'afspraken' && (
                <LinkedAppointments rows={change.appointments ?? []} />
            )}
            {sub === 'contracten' && change.contracts && (
                <ContractLinks
                    base={`/wijzigingen/${change.id}`}
                    data={change.contracts}
                    canWrite={canWrite}
                />
            )}
            {sub === 'kennis' && (
                <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                    {knowledge.length === 0 && (
                        <li className="px-3 py-3 text-gray-500">
                            {t('No knowledge articles linked yet.')}
                        </li>
                    )}
                    {knowledge.map((k) => (
                        <li
                            key={k.id}
                            className="flex items-center gap-3 px-3 py-1.5"
                        >
                            <button
                                type="button"
                                className="shrink-0 text-primary hover:underline"
                                onClick={() => open(`/kennis/${k.id}`)}
                            >
                                {k.number}
                            </button>
                            <span className="truncate">{k.title}</span>
                            {canWrite && (
                                <button
                                    type="button"
                                    title={t('Unlink')}
                                    className="ml-auto rounded p-1 text-gray-500 hover:bg-gray-200"
                                    onClick={() =>
                                        router.delete(
                                            `/wijzigingen/${change.id}/kennis/${k.id}`,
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
            <ul
                className={cn(
                    'divide-y divide-gray-200 rounded border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900',
                    (sub === 'kennis' ||
                        sub === 'activiteiten' ||
                        sub === 'afspraken' ||
                        sub === 'contracten') &&
                        'hidden',
                )}
            >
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
                        <button
                            type="button"
                            className="shrink-0 text-primary hover:underline"
                            onClick={() =>
                                open(
                                    sub === 'meldingen'
                                        ? `/meldingen/${r.id}`
                                        : `/problemen/${r.id}`,
                                )
                            }
                        >
                            {r.number}
                        </button>
                        <span className="truncate">{r.subject}</span>
                        <span className="ml-auto shrink-0 text-gray-500">
                            {r.status}
                        </span>
                        <span
                            className={cn(
                                'shrink-0 rounded px-1.5 text-[11px]',
                                r.relation === 'caused'
                                    ? 'bg-red-50 text-red-700'
                                    : 'bg-green-50 text-green-700',
                            )}
                        >
                            {r.relation === 'caused'
                                ? t('Caused')
                                : t('Solved')}
                        </span>
                        {canWrite && (
                            <button
                                type="button"
                                title={t('Unlink')}
                                className="rounded p-1 text-gray-500 hover:bg-gray-200"
                                onClick={() =>
                                    router.delete(
                                        `/wijzigingen/${change.id}/koppelen/${sub}/${r.id}`,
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
            <LinkDialog
                open={dialog}
                onOpenChange={setDialog}
                title={
                    sub === 'meldingen'
                        ? t('Link tickets')
                        : sub === 'problemen'
                          ? t('Link problems')
                          : t('Link knowledge articles to this change')
                }
                resource={
                    sub === 'meldingen'
                        ? 'meldingen'
                        : sub === 'problemen'
                          ? 'problemen'
                          : 'kennisitems'
                }
                endpoint={sub === 'kennis' ? '/kennis/suggesties' : undefined}
                exclude={
                    sub === 'kennis'
                        ? knowledge.map((k) => k.id)
                        : rows.map((r) => r.id)
                }
                onLink={(ids) =>
                    sub === 'kennis'
                        ? router.post(
                              `/wijzigingen/${change.id}/kennis`,
                              { ids },
                              { preserveScroll: true },
                          )
                        : router.post(
                              `/wijzigingen/${change.id}/koppelen`,
                              {
                                  type:
                                      sub === 'meldingen'
                                          ? 'tickets'
                                          : 'problems',
                                  relation,
                                  ids,
                              },
                              { preserveScroll: true },
                          )
                }
            />
        </div>
    );
}
