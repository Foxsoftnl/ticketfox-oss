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
import { Archive, ChevronDown, Link2, RotateCcw, Unlink } from 'lucide-react';
import { useState } from 'react';
import { CardTimeline } from '@/components/card-timeline';
import type { CardTimelineEntry } from '@/components/card-timeline';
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
    useIsActiveTab,
    useTab,
    useTabSave,
    useDraft,
} from '@/components/operator/tabs';
import { RequestBubble } from '@/components/card/request-bubble';
import { RichEditor, RichText } from '@/components/rich-editor';
import { SaveButton } from '@/components/save-button';
import { AskCloseLinkedDialog, CloseWizard } from '@/components/tickets/major';
import { RelationSelect } from '@/components/fields/relation-select';
import { ObjectPicker } from '@/components/tickets/object-picker';
import type { ObjectOption } from '@/components/tickets/object-picker';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Block,
    MinutesInput,
    Row,
    fmtMinutes,
    input,
} from '@/components/card/form-bits';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { useCurrency } from '@/hooks/use-currency';
import { cn } from '@/lib/utils';
import { t, tc } from '@/lib/i18n';

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

type Opt = { value: number; label: string; meta?: Record<string, unknown> };
type TicketRow = {
    id: number;
    number: string;
    line: number;
    caller: string | null;
    subject: string;
    type: string | null;
    status: string | null;
    operator: string | null;
    group: string | null;
    category: string | null;
    subcategory: string | null;
    completed: boolean;
    closed: boolean;
    deadline: string | null;
};
type Props = {
    problem: {
        bookmarked?: boolean;
        id: number;
        number: string;
        archived: boolean;
        archive_reason?: string | null;
        created: string;
        updated: string;
        known_error_at: string | null;
        timeline: CardTimelineEntry[];
        /** Nummers in de tijdlijn aanklikbaar */
        links?: Record<string, string>;
        tickets: TicketRow[];
        knowledge: { id: number; number: string; title: string }[];
        /** Gekoppelde objecten (assets) */
        objects?: LinkedObject[];
        /** Contractbeheer: gekoppelde contracten (null = functie uit of geen recht) */
        contracts?: ContractData | null;
        /** Gekoppelde wijzigingsactiviteiten */
        activities?: LinkedActivity[];
        /** Gekoppelde afspraken */
        appointments?: LinkedAppointment[];
        changes: {
            id: number;
            number: string;
            subject: string;
            relation: string;
        }[];
    } | null;
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    values: Record<string, any>;
    asset: ObjectOption | null;
    location: { id: number; label: string } | null;
    options: {
        problem_types: Opt[];
        statuses: Opt[];
        impacts: Opt[];
        urgencies: Opt[];
        priorities: Opt[];
        durations: Opt[];
        closure_codes: Opt[];
        ke_causes: Opt[];
        ke_statuses: Opt[];
        ticket_statuses: Opt[];
        categories: (Opt & { children: Opt[] })[];
        groups: (Opt & { operators: Opt[] })[];
        operators: Opt[];
    };
    can: {
        write: boolean;
        archive: boolean;
        knowledge: boolean;
        create_change: boolean;
        create_ticket1: boolean;
        create_ticket2: boolean;
        mail: boolean;
    };
};

type Tab =
    | 'algemeen'
    | 'bekend'
    | 'koppelingen'
    | 'beheer'
    | 'aantekeningen'
    | 'extra';

/**
 * Probleemkaart: links Details · Planning · Afhandeling, rechts de omschrijving (gekleurd blok) en Actie
 * met de tijdlijn; tabbladen Bekende fout (eigen fase met eigen velden), Koppelingen, Beheer, Aantekeningen, Extra informatie.
 */
export default function ProblemCard({
    problem,
    values,
    asset,
    location,
    options,
    can,
}: Props) {
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const isNew = !problem;
    const currency = useCurrency();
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
    const readOnly = !can.write || !!problem?.archived;
    const [tab, setTab] = useState<Tab>('algemeen');
    const [object, setObject] = useState<ObjectOption | null>(asset);
    const [locationLabel, setLocationLabel] = useState(location);
    // Na gereedmelden: aanbieden de open gekoppelde meldingen af te melden (Afmeldmagiër)
    const [askClose, setAskClose] = useState(false);
    const [closeWizard, setCloseWizard] = useState(false);
    const openTickets = problem?.tickets.filter((x) => !x.closed) ?? [];

    const problemIcon = cardIconName(
        'problem',
        !isNew && values.completed ? 'done' : 'open',
    );
    useTab({
        title: isNew
            ? d.subject || t('New problem')
            : `${problem.number} ${d.subject}`,
        subtitle: t('Problem'),
        icon: problemIcon,
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (readOnly) return resolve(false);
            const opts = {
                preserveScroll: true,
                onSuccess: () => {
                    const justDone =
                        (form.data.ke_completed && !values.ke_completed) ||
                        (form.data.completed && !values.completed);
                    if (!isNew && justDone && openTickets.length)
                        setAskClose(true);
                    const next = { ...form.data, action: '' };
                    form.setData(next);
                    form.setDefaults(next);
                    changes.reset(next);
                    resolve(true);
                },
                onError: () => resolve(false),
            };
            if (isNew) form.post('/problemen', opts);
            else form.put(`/problemen/${problem.id}`, opts);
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
    const subs = (cat: number | null) =>
        options.categories.find((c) => c.value === cat)?.children ?? [];
    const opsOf = (group: number | null) =>
        group
            ? (options.groups.find((g) => g.value === group)?.operators ?? [])
            : options.operators;
    const setGroup = (gk: string, ok: string, v: number | null) => {
        const ops = opsOf(v);
        form.setData({
            ...d,
            [gk]: v,
            [ok]: ops.some((o) => o.value === d[ok]) ? d[ok] : null,
        });
    };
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
    const date = (k: string, disabled = false) => (
        <DateTimeInput
            value={d[k] ?? ''}
            onChange={(v) => set(k, v)}
            disabled={readOnly || disabled}
        />
    );
    const money = (k: string, disabled = false) => (
        <div className="flex items-center gap-1.5">
            <input
                className={cn(input, 'w-32 text-right tabular-nums')}
                inputMode="decimal"
                disabled={readOnly || disabled}
                value={String(d[k] ?? 0).replace('.', ',')}
                onChange={(e) =>
                    set(k, Number(e.target.value.replace(',', '.')) || 0)
                }
            />
            <span className="text-[12px] text-gray-500">{currency.symbol}</span>
        </div>
    );
    const minutes = (k: string, disabled = false) => (
        <MinutesInput
            value={d[k] ?? 0}
            onChange={(v) => set(k, v)}
            disabled={readOnly || disabled}
        />
    );

    const ke = !!d.known_error;
    const tabs: [Tab, string][] = [
        ['algemeen', t('General')],
        ['bekend', t('Known error')],
        ...(problem
            ? ([
                  [
                      'koppelingen',
                      t('Links (:count)', {
                          count:
                              problem.tickets.length +
                              problem.knowledge.length +
                              problem.changes.length +
                              (problem.objects?.length ?? 0) +
                              (problem.activities?.length ?? 0),
                      }),
                  ],
              ] as [Tab, string][])
            : []),
        ['beheer', t('Management')],
        ['aantekeningen', t('Notes (annotations)')],
        ['extra', t('Additional information')],
    ];

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head
                title={
                    isNew ? t('New problem') : `${problem.number} ${d.subject}`
                }
            />
            {/* Kop met nummer, knoppen en tabbladen blijft in beeld bij scrollen */}
            <div className="sticky top-0 z-20 bg-background">
                <div className="flex h-[52px] items-center gap-3 px-6 pt-2">
                    <h1 className="flex min-w-0 items-center gap-3 text-xl">
                        <IconBadge name={problemIcon} />
                        {isNew ? (
                            <span className="text-gray-600 dark:text-slate-400">
                                {t('Problem')}
                            </span>
                        ) : (
                            <CopyText
                                text={problem.number}
                                title={t('Click to copy the problem number')}
                                className="text-gray-600 tabular-nums dark:text-slate-400"
                            />
                        )}
                        <span className="truncate font-bold">
                            {d.subject || t('(new)')}
                        </span>
                        {ke && (
                            <span className="rounded bg-amber-100 px-1.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                {t('Known error')}
                            </span>
                        )}
                        {problem?.archived && (
                            <ArchivedBadge reason={problem.archive_reason} />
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
                        <div className="tf-button-group">
                            {!isNew && (
                                <BookmarkButton
                                    url={`/problemen/${problem.id}`}
                                    bookmarked={!!problem.bookmarked}
                                />
                            )}
                            {!isNew && <RefreshButton />}
                            {!isNew &&
                                (can.create_change ||
                                    can.create_ticket1 ||
                                    can.create_ticket2) && (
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
                                            {/* Melding bij dit probleem: vooraf ingevuld, bij opslaan gekoppeld */}
                                            {can.create_ticket1 && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        open(
                                                            `/meldingen/nieuw?lijn=1&probleem=${problem.id}`,
                                                        )
                                                    }
                                                >
                                                    <OperatorIcon name="ticket1" />{' '}
                                                    {t('First-line ticket')}
                                                </DropdownMenuItem>
                                            )}
                                            {can.create_ticket2 && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        open(
                                                            `/meldingen/nieuw?lijn=2&probleem=${problem.id}`,
                                                        )
                                                    }
                                                >
                                                    <OperatorIcon name="ticket2" />{' '}
                                                    {t('Second-line ticket')}
                                                </DropdownMenuItem>
                                            )}
                                            {can.create_change && (
                                                <>
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            open(
                                                                `/wijzigingen/nieuw?probleem=${problem.id}`,
                                                            )
                                                        }
                                                    >
                                                        <OperatorIcon name="change" />{' '}
                                                        {t('Simple change')}
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            open(
                                                                `/wijzigingen/nieuw?probleem=${problem.id}&soort=uitgebreid`,
                                                            )
                                                        }
                                                    >
                                                        <OperatorIcon name="change" />{' '}
                                                        {t('Extended change')}
                                                    </DropdownMenuItem>
                                                </>
                                            )}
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
                                        className="w-60"
                                    >
                                        <DropdownMenuItem
                                            disabled={readOnly}
                                            onSelect={() => {
                                                set('known_error', !ke);
                                                setTab('bekend');
                                            }}
                                        >
                                            {ke
                                                ? t('Withdraw known error')
                                                : t('Register known error')}
                                        </DropdownMenuItem>
                                        <DropdownMenuSeparator />
                                        {problem.archived ? (
                                            <DropdownMenuItem
                                                disabled={!can.archive}
                                                onSelect={() =>
                                                    router.post(
                                                        `/problemen/${problem.id}/herstellen`,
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
                                                        title: t('Archive problem'),
                                                        url: `/problemen/${problem.id}/archiveren`,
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

                <nav className="mt-3 flex gap-1 border-b border-gray-200 px-6 dark:border-slate-800">
                    {tabs.map(([k, label]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => setTab(k)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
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
                        <Block title={t('Details (section)')}>
                            <Row
                                label={t('Short description')}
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
                                {lookup(
                                    'problem_type_id',
                                    options.problem_types,
                                )}
                            </Row>
                            <Row label={t('Category')}>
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
                            <Row label={t('Subcategory')}>
                                {lookup(
                                    'subcategory_id',
                                    subs(d.category_id),
                                    !d.category_id,
                                )}
                            </Row>
                        </Block>
                        <Block title={t('Object/location')}>
                            <Row label={t('Object')}>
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
                                <RelationSelect
                                    resource="vestigingen"
                                    value={locationLabel}
                                    disabled={readOnly}
                                    onChange={(o) => {
                                        setLocationLabel(o);
                                        set('location_id', o?.id ?? null);
                                    }}
                                />
                            </Row>
                        </Block>
                        <Block title={t('Planning')}>
                            <Row label={t('Impact')}>
                                {lookup('impact_id', options.impacts)}
                            </Row>
                            <Row label={t('Urgency')}>
                                {lookup('urgency_id', options.urgencies)}
                            </Row>
                            <Row label={t('Priority')}>
                                {lookup('priority_id', options.priorities)}
                            </Row>
                            <Row label={t('Problem manager')}>
                                {lookup('manager_id', options.operators)}
                            </Row>
                            <Row label={t('Duration')}>
                                {lookup('duration_id', options.durations)}
                            </Row>
                            <Row label={t('Target date')}>{date('deadline_at')}</Row>
                        </Block>
                        <Block title={t('Handling')}>
                            <Row label={t('Operator group')}>
                                <div className="flex items-center gap-1">
                                    <div className="min-w-0 flex-1">
                                        <OptionComplete
                                            value={d.operator_group_id}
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
                                            d.operator_id as number | null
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
                                                    operator: d.operator_id as
                                                        | number
                                                        | null,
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
                            <Row label={t('Operator')}>
                                <div className="flex items-center gap-1">
                                    <div className="min-w-0 flex-1">
                                        {lookup(
                                            'operator_id',
                                            opsOf(d.operator_group_id),
                                        )}
                                    </div>
                                    <PickMenu
                                        kinds={['user', 'group']}
                                        groups={options.groups}
                                        mailUserId={
                                            d.operator_id as number | null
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
                                                    operator: d.operator_id as
                                                        | number
                                                        | null,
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
                            <Row label={t('Status')}>
                                {lookup('status_id', options.statuses)}
                            </Row>
                            <Row label={t('Resolved')}>{check('completed')}</Row>
                            <Row label={t('Closed')}>
                                {check('closed', undefined, !d.completed)}
                            </Row>
                            <Row label={t('Time spent')}>
                                {minutes('time_spent_minutes')}
                            </Row>
                            <Row label={t('Expenses')}>{money('costs')}</Row>
                        </Block>
                    </fieldset>

                    <div className="min-w-0 space-y-4">
                        <RequestBubble
                            kind="problem"
                            isNew={isNew}
                            readOnly={readOnly}
                            value={d.description ?? ''}
                            onChange={(v) => set('description', v)}
                            minHeight={110}
                            savedKey={form.recentlySuccessful}
                            placeholder={t('Problem description')}
                        />
                        {ke && d.workaround && (
                            <section className="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-900 dark:bg-amber-950/30">
                                <div className="mb-0.5 text-[12px] font-semibold text-amber-800 dark:text-amber-300">
                                    {t('Workaround (known error)')}
                                </div>
                                <RichText html={d.workaround} />
                            </section>
                        )}
                        <section className="pt-4">
                            <CardTimeline
                                value={d.action ?? ''}
                                entries={problem?.timeline ?? []}
                                links={problem?.links}
                                disabled={readOnly}
                                onChange={(v) => set('action', v)}
                            />
                        </section>
                    </div>
                </div>
            )}

            {tab === 'bekend' && (
                <div className="px-6 py-4 text-[13px]">
                    {!ke && (
                        <div className="mb-4 flex items-center gap-3 rounded-md border border-gray-300 bg-gray-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-900">
                            <span className="text-gray-600 dark:text-slate-400">
                                {t(
                                    'This problem is not yet a known error. Register it as a known error once the cause and a workaround are known; linked tickets then show the workaround.',
                                )}
                            </span>
                            {!readOnly && (
                                <Button
                                    size="sm"
                                    className="ml-auto shrink-0"
                                    onClick={() => set('known_error', true)}
                                >
                                    {t('Register known error')}
                                </Button>
                            )}
                        </div>
                    )}
                    <div
                        className={cn(
                            'grid gap-8 lg:grid-cols-[minmax(380px,520px)_minmax(0,1fr)]',
                            !ke && 'pointer-events-none opacity-50',
                        )}
                    >
                        <fieldset
                            disabled={readOnly || !ke}
                            className="space-y-4"
                        >
                            <Block title={t('Details (section)')}>
                                <Row label={t('Short description')}>
                                    <input
                                        className={input}
                                        value={d.ke_subject ?? ''}
                                        maxLength={255}
                                        onChange={(e) =>
                                            set('ke_subject', e.target.value)
                                        }
                                    />
                                </Row>
                                <Row label={t('Category')}>
                                    <OptionComplete
                                        value={d.ke_category_id}
                                        options={options.categories}
                                        disabled={readOnly || !ke}
                                        onChange={(v) =>
                                            form.setData({
                                                ...d,
                                                ke_category_id: v,
                                                ke_subcategory_id: null,
                                            })
                                        }
                                    />
                                </Row>
                                <Row label={t('Subcategory')}>
                                    {lookup(
                                        'ke_subcategory_id',
                                        subs(d.ke_category_id),
                                        !ke || !d.ke_category_id,
                                    )}
                                </Row>
                                <Row label={t('Cause')}>
                                    {lookup(
                                        'ke_cause_id',
                                        options.ke_causes,
                                        !ke,
                                    )}
                                </Row>
                            </Block>
                            <Block title={t('Planning')}>
                                <Row label={t('Impact')}>
                                    {lookup(
                                        'ke_impact_id',
                                        options.impacts,
                                        !ke,
                                    )}
                                </Row>
                                <Row label={t('Manager (problem)')}>
                                    {lookup(
                                        'ke_manager_id',
                                        options.operators,
                                        !ke,
                                    )}
                                </Row>
                                <Row label={t('Duration')}>
                                    {lookup(
                                        'ke_duration_id',
                                        options.durations,
                                        !ke,
                                    )}
                                </Row>
                                <Row label={t('Target date')}>
                                    {date('ke_deadline_at', !ke)}
                                </Row>
                            </Block>
                            <Block title={t('Handling')}>
                                <Row label={t('Operator group')}>
                                    <div className="flex items-center gap-1">
                                        <div className="min-w-0 flex-1">
                                            <OptionComplete
                                                value={d.ke_operator_group_id}
                                                options={options.groups}
                                                disabled={readOnly || !ke}
                                                onChange={(v) =>
                                                    setGroup(
                                                        'ke_operator_group_id',
                                                        'ke_operator_id',
                                                        v,
                                                    )
                                                }
                                            />
                                        </div>
                                        <PickMenu
                                            kinds={['user', 'group']}
                                            groups={options.groups}
                                            mailUserId={
                                                d.ke_operator_id as
                                                    | number
                                                    | null
                                            }
                                            disabled={readOnly}
                                            onPick={(p) => {
                                                const r = applyPick(
                                                    p,
                                                    options.groups,
                                                    {
                                                        group: d.ke_operator_group_id as
                                                            | number
                                                            | null,
                                                        operator:
                                                            d.ke_operator_id as
                                                                | number
                                                                | null,
                                                    },
                                                );
                                                form.setData({
                                                    ...d,
                                                    ke_operator_group_id:
                                                        r.group,
                                                    ke_operator_id: r.operator,
                                                });
                                            }}
                                        />
                                    </div>
                                </Row>
                                <Row label={t('Operator')}>
                                    <div className="flex items-center gap-1">
                                        <div className="min-w-0 flex-1">
                                            {lookup(
                                                'ke_operator_id',
                                                opsOf(d.ke_operator_group_id),
                                                !ke,
                                            )}
                                        </div>
                                        <PickMenu
                                            kinds={['user', 'group']}
                                            groups={options.groups}
                                            mailUserId={
                                                d.ke_operator_id as
                                                    | number
                                                    | null
                                            }
                                            disabled={readOnly}
                                            onPick={(p) => {
                                                const r = applyPick(
                                                    p,
                                                    options.groups,
                                                    {
                                                        group: d.ke_operator_group_id as
                                                            | number
                                                            | null,
                                                        operator:
                                                            d.ke_operator_id as
                                                                | number
                                                                | null,
                                                    },
                                                );
                                                form.setData({
                                                    ...d,
                                                    ke_operator_group_id:
                                                        r.group,
                                                    ke_operator_id: r.operator,
                                                });
                                            }}
                                        />
                                    </div>
                                </Row>
                                <Row label={t('Status')}>
                                    {lookup(
                                        'ke_status_id',
                                        options.ke_statuses,
                                        !ke,
                                    )}
                                </Row>
                                <Row label={t('Resolved')}>
                                    {check('ke_completed', undefined, !ke)}
                                </Row>
                                <Row label={t('Closed')}>
                                    {check(
                                        'ke_closed',
                                        undefined,
                                        !ke || !d.ke_completed,
                                    )}
                                </Row>
                                <Row label={t('Time spent')}>
                                    {minutes('ke_time_spent_minutes', !ke)}
                                </Row>
                                <Row label={t('Expenses')}>
                                    {money('ke_costs', !ke)}
                                </Row>
                            </Block>
                        </fieldset>
                        <div className="min-w-0 space-y-4">
                            <section>
                                <h2 className="mb-2 text-sm font-bold">
                                    {t('Description')}
                                </h2>
                                <div className="min-h-16 rounded-md bg-gray-100 px-3 py-2 dark:bg-slate-800">
                                    <RichText html={d.description ?? ''} />
                                </div>
                            </section>
                            <section>
                                <h2 className="mb-2 text-sm font-bold">
                                    {t('Workaround')}
                                </h2>
                                <RichEditor
                                    value={d.workaround ?? ''}
                                    onChange={(v) => set('workaround', v)}
                                    minHeight={110}
                                    disabled={readOnly || !ke}
                                    placeholder={t('Workaround')}
                                />
                            </section>
                            <section>
                                <h2 className="mb-2 text-sm font-bold">
                                    {t('Solution')}
                                </h2>
                                <RichEditor
                                    value={d.ke_solution ?? ''}
                                    onChange={(v) => set('ke_solution', v)}
                                    minHeight={110}
                                    disabled={readOnly || !ke}
                                />
                            </section>
                        </div>
                    </div>
                </div>
            )}

            {tab === 'koppelingen' && problem && (
                <LinksTab
                    problemId={problem.id}
                    problem={problem}
                    canWrite={!readOnly}
                    onCloseWizard={() => setCloseWizard(true)}
                />
            )}

            {tab === 'beheer' && (
                <fieldset
                    disabled={readOnly}
                    className="grid gap-8 px-6 py-4 text-[13px] lg:grid-cols-2"
                >
                    <div className="space-y-4">
                        <Block title={t('Problem')}>
                            <Row label={t('Created')}>
                                <span className="block pt-1">
                                    {problem?.created ?? '—'}
                                </span>
                            </Row>
                        </Block>
                        <Block title={t('Time spent')}>
                            <Row label={t('Budgeted')}>
                                {minutes('budget_minutes')}
                            </Row>
                            <Row label={t('Realised')}>
                                <span className="block pt-1 tabular-nums">
                                    {fmtMinutes(
                                        (d.time_spent_minutes ?? 0) +
                                            (d.ke_time_spent_minutes ?? 0),
                                    )}
                                </span>
                            </Row>
                            <Row label={t('Difference')}>
                                <span className="block pt-1 tabular-nums">
                                    {fmtMinutes(
                                        Math.abs(
                                            (d.budget_minutes ?? 0) -
                                                (d.time_spent_minutes ?? 0) -
                                                (d.ke_time_spent_minutes ?? 0),
                                        ),
                                    )}
                                </span>
                            </Row>
                            <Row label={t('Still expected')}>
                                {minutes('expected_minutes')}
                            </Row>
                        </Block>
                        <Block title={t('Notes on time spent')}>
                            <RichEditor
                                value={d.time_notes ?? ''}
                                onChange={(v) => set('time_notes', v)}
                                minHeight={90}
                                disabled={readOnly}
                            />
                        </Block>
                    </div>
                    <div className="space-y-4">
                        <Block title={t('Totals')}>
                            <Row label={t('Time spent (problem)')}>
                                <span className="block pt-1 tabular-nums">
                                    {fmtMinutes(d.time_spent_minutes)}
                                </span>
                            </Row>
                            <Row label={t('Time spent (known error)')}>
                                <span className="block pt-1 tabular-nums">
                                    {fmtMinutes(d.ke_time_spent_minutes)}
                                </span>
                            </Row>
                        </Block>
                        <Block title={t('Costs')}>
                            <Row label={t('Budgeted')}>{money('budget_costs')}</Row>
                            <Row label={t('Realised')}>
                                <span className="block pt-1 tabular-nums">
                                    {currency.format(
                                        Number(d.costs ?? 0) +
                                            Number(d.ke_costs ?? 0),
                                    )}
                                </span>
                            </Row>
                            <Row label={t('Still expected')}>
                                {money('expected_costs')}
                            </Row>
                        </Block>
                        <Block title={t('Notes on costs')}>
                            <RichEditor
                                value={d.cost_notes ?? ''}
                                onChange={(v) => set('cost_notes', v)}
                                minHeight={90}
                                disabled={readOnly}
                            />
                        </Block>
                    </div>
                </fieldset>
            )}

            {tab === 'aantekeningen' && (
                <div className="px-6 py-4 text-[13px]">
                    <h2 className="mb-2 text-sm font-bold">{t('Notes (annotations)')}</h2>
                    <div className="tf-request tf-request-problem rounded-md p-2">
                        <RichEditor
                            value={d.notes ?? ''}
                            onChange={(v) => set('notes', v)}
                            minHeight={160}
                            disabled={readOnly}
                            placeholder={t('Internal notes on this problem')}
                        />
                    </div>
                </div>
            )}

            {tab === 'extra' && (
                <fieldset
                    disabled={readOnly}
                    className="space-y-4 px-6 py-4 text-[13px]"
                >
                    <div className="max-w-xl">
                        <Block title={t('Additional information')}>
                            <Row label={t('Closure code (problem)')}>
                                {lookup(
                                    'closure_code_id',
                                    options.closure_codes,
                                )}
                            </Row>
                            <Row label={t('External number')}>
                                <input
                                    className={input}
                                    value={d.external_number ?? ''}
                                    maxLength={100}
                                    onChange={(e) =>
                                        set('external_number', e.target.value)
                                    }
                                />
                            </Row>
                        </Block>
                    </div>
                    <section>
                        <h2 className="mb-2 text-sm font-bold">{t('Workaround')}</h2>
                        <RichEditor
                            value={d.workaround ?? ''}
                            onChange={(v) => set('workaround', v)}
                            minHeight={110}
                            disabled={readOnly}
                        />
                    </section>
                    <section>
                        <h2 className="mb-2 text-sm font-bold">{t('Cause')}</h2>
                        <RichEditor
                            value={d.cause ?? ''}
                            onChange={(v) => set('cause', v)}
                            minHeight={110}
                            disabled={readOnly}
                        />
                    </section>
                </fieldset>
            )}

            {problem && (
                <>
                    <AskCloseLinkedDialog
                        open={askClose}
                        text={tc(
                            'There is still :count linked ticket open. Do you want to resolve or close it now with the closing wizard?|There are still :count linked tickets open. Do you want to resolve or close them now with the closing wizard?',
                            openTickets.length,
                        )}
                        onYes={() => (setAskClose(false), setCloseWizard(true))}
                        onNo={() => setAskClose(false)}
                    />
                    <CloseWizard
                        open={closeWizard}
                        onOpenChange={setCloseWizard}
                        selected={[]}
                        statuses={options.ticket_statuses}
                        lastAction={d.ke_solution || ''}
                        endpoint={`/problemen/${problem.id}/meldingen/afmelden`}
                        composeUrl={
                            can.mail
                                ? (ids) =>
                                      `/meldingen/${ids[0]}/mail/opstellen?probleem=${problem.id}&gekoppeld=${ids.join(',')}`
                                : undefined
                        }
                        reloadOnly={['problem']}
                        intro={t(
                            'Which linked tickets of :number do you want to resolve or close?',
                            { number: problem.number },
                        )}
                    />
                </>
            )}
            {problem && (
                <p className="px-6 pt-2 pb-6 text-center text-[12px] text-gray-500">
                    {t('Created on :created | Modified on :updated', {
                        created: problem.created,
                        updated: problem.updated,
                    })}
                </p>
            )}
        </>
    );
}

/** Koppelingen: Meldingen (Koppelmagiër) · Kennisitems · Wijzigingen. */
function LinksTab({
    problemId,
    problem,
    canWrite,
    onCloseWizard,
}: {
    problemId: number;
    problem: NonNullable<Props['problem']>;
    canWrite: boolean;
    onCloseWizard: () => void;
}) {
    const [sub, setSub] = useState<
        | 'meldingen'
        | 'kennis'
        | 'wijzigingen'
        | 'objecten'
        | 'activiteiten'
        | 'afspraken'
        | 'contracten'
    >('meldingen');
    const [dialog, setDialog] = useState(false);
    const th = 'px-2 py-1.5 text-left font-semibold';
    const td = 'truncate px-2 py-1';
    return (
        <div className="px-6 py-3 text-[13px]">
            <nav className="mb-3 flex gap-1 border-b border-gray-200 dark:border-slate-700">
                {(
                    [
                        [
                            'meldingen',
                            t('Tickets (:count)', {
                                count: problem.tickets.length,
                            }),
                        ],
                        [
                            'kennis',
                            t('Knowledge articles (:count)', {
                                count: problem.knowledge.length,
                            }),
                        ],
                        [
                            'wijzigingen',
                            t('Changes (:count)', {
                                count: problem.changes.length,
                            }),
                        ],
                        [
                            'objecten',
                            t('Objects (:count)', {
                                count: problem.objects?.length ?? 0,
                            }),
                        ],
                        [
                            'activiteiten',
                            t('Activities (:count)', {
                                count: problem.activities?.length ?? 0,
                            }),
                        ],
                        [
                            'afspraken',
                            t('Appointments (:count)', {
                                count: problem.appointments?.length ?? 0,
                            }),
                        ],
                        ...(problem.contracts
                            ? ([
                                  [
                                      'contracten',
                                      t('Contracts (:count)', {
                                          count: problem.contracts.linked.length,
                                      }),
                                  ],
                              ] as const)
                            : []),
                    ] as const
                ).map(([k, label]) => (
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
                        {label}
                    </button>
                ))}
                {canWrite &&
                    sub === 'meldingen' &&
                    problem.tickets.some((t) => !t.closed) && (
                        <Button
                            size="sm"
                            variant="outline"
                            className="mb-1 ml-auto"
                            onClick={onCloseWizard}
                        >
                            {t('Closing wizard')}
                        </Button>
                    )}
                {canWrite && sub !== 'wijzigingen' && (
                    <Button
                        size="sm"
                        className={cn(
                            'mb-1',
                            !(
                                sub === 'meldingen' &&
                                problem.tickets.some((t) => !t.closed)
                            ) && 'ml-auto',
                        )}
                        onClick={() => setDialog(true)}
                    >
                        <Link2 /> {t('Link wizard')}
                    </Button>
                )}
            </nav>

            {sub === 'meldingen' && (
                <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <table className="tf-grid w-full table-fixed">
                        <thead className="bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <th className={cn(th, 'w-10')}>{t('Line')}</th>
                                <th className={cn(th, 'w-28')}>
                                    {t('Ticket number')}
                                </th>
                                <th className={cn(th, 'w-40')}>{t('Requester')}</th>
                                <th className={th}>{t('Short description')}</th>
                                <th className={cn(th, 'w-28')}>{t('Type')}</th>
                                <th className={cn(th, 'w-32')}>{t('Status')}</th>
                                <th className={cn(th, 'w-36')}>{t('Operator')}</th>
                                <th className={cn(th, 'w-14')}>{t('Resolved')}</th>
                                <th className={cn(th, 'w-14')}>{t('Closed (abbr.)')}</th>
                                <th className={cn(th, 'w-36')}>{t('Target date')}</th>
                                <th className="w-8" />
                            </tr>
                        </thead>
                        <tbody>
                            {problem.tickets.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={11}
                                        className="px-2 py-3 text-gray-500"
                                    >
                                        {t(
                                            'No tickets linked yet. Use the link wizard, or More → Link to problem on the ticket.',
                                        )}
                                    </td>
                                </tr>
                            )}
                            {problem.tickets.map((ticket) => (
                                <tr
                                    key={ticket.id}
                                    className={cn(
                                        'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                        ticket.closed && 'text-gray-500',
                                    )}
                                    onClick={() => open(`/meldingen/${ticket.id}`)}
                                >
                                    <td className={td}>
                                        <OperatorIcon
                                            name={ticketIconName(
                                                ticket.line,
                                                ticket.completed,
                                                ticket.closed,
                                            )}
                                            className="size-4 text-primary"
                                        />
                                    </td>
                                    <td className={cn(td, 'text-primary')}>
                                        {ticket.number}
                                    </td>
                                    <td className={td}>{ticket.caller}</td>
                                    <td className={td}>{ticket.subject}</td>
                                    <td className={td}>{ticket.type}</td>
                                    <td className={td}>{ticket.status}</td>
                                    <td className={td}>
                                        {ticket.operator ?? ticket.group}
                                    </td>
                                    <td className={td}>
                                        {ticket.completed ? t('Yes') : t('No')}
                                    </td>
                                    <td className={td}>
                                        {ticket.closed ? t('Yes') : t('No')}
                                    </td>
                                    <td className={td}>{ticket.deadline}</td>
                                    <td className="px-1">
                                        {canWrite && (
                                            <button
                                                type="button"
                                                title={t('Unlink')}
                                                className="rounded p-1 text-gray-500 hover:bg-gray-200 hover:text-gray-800"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    router.delete(
                                                        `/problemen/${problemId}/meldingen/${ticket.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }}
                                            >
                                                <Unlink className="size-3.5" />
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {sub === 'afspraken' && (
                <LinkedAppointments rows={problem.appointments ?? []} />
            )}

            {sub === 'activiteiten' && (
                <LinkedActivities rows={problem.activities ?? []} />
            )}

            {sub === 'contracten' && problem.contracts && (
                <ContractLinks
                    base={`/problemen/${problemId}`}
                    data={problem.contracts}
                    canWrite={canWrite}
                />
            )}

            {sub === 'objecten' && (
                <ObjectLinks
                    base={`/problemen/${problemId}`}
                    objects={problem.objects ?? []}
                    canWrite={canWrite}
                />
            )}

            {sub === 'kennis' && (
                <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                    {problem.knowledge.length === 0 && (
                        <li className="px-3 py-3 text-gray-500">
                            {t('No knowledge articles linked yet.')}
                        </li>
                    )}
                    {problem.knowledge.map((k) => (
                        <li
                            key={k.id}
                            className="flex items-center gap-2 px-3 py-1.5"
                        >
                            <button
                                type="button"
                                className="text-primary hover:underline"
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
                                            `/problemen/${problemId}/kennis/${k.id}`,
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

            {sub === 'wijzigingen' && (
                <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                    {problem.changes.length === 0 && (
                        <li className="px-3 py-3 text-gray-500">
                            {t(
                                'No changes yet. Create a change from this problem to solve it.',
                            )}
                        </li>
                    )}
                    {problem.changes.map((c) => (
                        <li
                            key={c.id}
                            className="flex items-center gap-2 px-3 py-1.5"
                        >
                            <button
                                type="button"
                                className="text-primary hover:underline"
                                onClick={() => open(`/wijzigingen/${c.id}`)}
                            >
                                {c.number}
                            </button>
                            <span className="truncate">{c.subject}</span>
                            <span className="ml-auto text-gray-500">
                                {c.relation}
                            </span>
                        </li>
                    ))}
                </ul>
            )}

            <LinkDialog
                open={dialog}
                onOpenChange={setDialog}
                title={
                    sub === 'meldingen'
                        ? t('Link tickets to this problem')
                        : t('Link knowledge articles to this problem')
                }
                resource={sub === 'meldingen' ? 'meldingen' : 'kennisitems'}
                endpoint={sub === 'kennis' ? '/kennis/suggesties' : undefined}
                exclude={
                    sub === 'meldingen'
                        ? problem.tickets.map((t) => t.id)
                        : problem.knowledge.map((k) => k.id)
                }
                onLink={(ids) =>
                    router.post(
                        `/problemen/${problemId}/${sub === 'meldingen' ? 'meldingen' : 'kennis'}`,
                        { ids },
                        { preserveScroll: true },
                    )
                }
            />
        </div>
    );
}
