import { useConfirm } from '@/components/confirm-dialog';
import { Head, router, useForm } from '@inertiajs/react';
import { Archive, ChevronDown, ChevronRight, Lightbulb } from 'lucide-react';
import { useState } from 'react';
import { OptionComplete } from '@/components/fields/inline-complete';
import { ArchivedBanner, useArchive } from '@/components/archive';
import {
    useIsActiveTab,
    useTab,
    useTabSave,
    useDraft,
} from '@/components/operator/tabs';
import { RichEditor } from '@/components/rich-editor';
import { RefreshButton } from '@/components/refresh-button';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { ObjectPicker } from '@/components/tickets/object-picker';
import type { ObjectOption } from '@/components/tickets/object-picker';

type Opt = { value: number; label: string };
type Fields = Partial<
    Record<
        | 'ticket_type_id'
        | 'entry_type_id'
        | 'impact_id'
        | 'urgency_id'
        | 'priority_id'
        | 'duration_id'
        | 'operator_group_id'
        | 'operator_id'
        | 'status_id'
        | 'closure_code_id'
        | 'asset_id',
        number | null
    >
> & { subject?: string | null };
type Values = {
    name: string;
    description: string | null;
    category_id: number | null;
    subcategory_id: number | null;
    lines: number[];
    fields: Fields;
    request: string | null;
    action: string | null;
    action_internal: boolean;
};
type Props = {
    solution: {
        id: number;
        used: number;
        archived_at: string | null;
        archive_reason?: string | null;
    } | null;
    values: Values;
    asset: { id: number; label: string; sub: string | null } | null;
    options: {
        ticket_types: Opt[];
        entry_types: Opt[];
        impacts: Opt[];
        urgencies: Opt[];
        priorities: Opt[];
        durations: Opt[];
        statuses: Opt[];
        closure_codes: Opt[];
        categories: (Opt & { children: Opt[] })[];
        groups: (Opt & { operators: Opt[] })[];
    };
    canWrite: boolean;
    canRestore: boolean;
};

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';

/**
 * Standaardoplossing: geldt voor een categorie/subcategorie en vult bij toepassen
 * de ingevulde velden van de melding in (leeg = niet aanraken); verzoek en actie worden aangevuld.
 */
export default function StandardSolutionCard({
    solution,
    values,
    asset,
    options,
    canWrite,
    canRestore,
}: Props) {
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const isNew = !solution;
    const active = useIsActiveTab();
    const form = useForm<Values>(values);
    const changes = useRealDirty(form.data, values);
    // Niet-opgeslagen invoer bewaren bij F5 (velden met een eigen weergave niet)
    useDraft(
        form.data,
        values,
        (c) => form.setData((v: typeof form.data) => ({ ...v, ...c })),
        ['asset_id'],
    );
    const d = form.data;
    const err = form.errors as Record<string, string>;
    const [object, setObject] = useState<ObjectOption | null>(
        asset
            ? {
                  id: asset.id,
                  number: asset.label,
                  type: null,
                  summary: asset.sub,
              }
            : null,
    );

    useTab({
        title: isNew ? t('New standard solution') : d.name,
        subtitle: t('Standard solution'),
        icon: 'ticket1',
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            const opts = {
                preserveScroll: true,
                onSuccess: () => (changes.markSaved(), resolve(true)),
                onError: () => resolve(false),
            };
            if (isNew) form.post('/standaardoplossingen', opts);
            else form.put(`/standaardoplossingen/${solution.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active && canWrite,
    });
    useTabSave(save);

    const setField = (k: keyof Fields, v: number | string | null) =>
        form.setData('fields', { ...d.fields, [k]: v });
    const subs =
        options.categories.find((c) => c.value === d.category_id)?.children ??
        [];
    const operators = d.fields.operator_group_id
        ? (options.groups.find((g) => g.value === d.fields.operator_group_id)
              ?.operators ?? [])
        : options.groups
              .flatMap((g) => g.operators)
              .filter(
                  (o, i, a) => a.findIndex((x) => x.value === o.value) === i,
              );

    const row = (label: string, el: React.ReactNode, error?: string) => (
        <div className="grid grid-cols-[130px_minmax(0,1fr)] items-start gap-2">
            <span
                className={cn(
                    'pt-1.5 text-gray-600 dark:text-slate-400',
                    error && 'text-red-600',
                )}
            >
                {label}
            </span>
            <div>
                {el}
                {error && <p className="text-xs text-red-600">{error}</p>}
            </div>
        </div>
    );
    const pick = (label: string, k: keyof Fields, opts: Opt[]) =>
        row(
            label,
            <OptionComplete
                value={(d.fields[k] as number | null) ?? null}
                options={opts}
                onChange={(v) => setField(k, v)}
                disabled={!canWrite}
            />,
            err[`fields.${k}`],
        );
    // Secties inklapbaar zoals op de melding
    const [open, setOpen] = useState({
        main: true,
        details: true,
        object: true,
        planning: true,
        handling: true,
    });
    const toggle = (k: keyof typeof open) =>
        setOpen((o) => ({ ...o, [k]: !o[k] }));
    const allSubs = options.categories.flatMap((c) =>
        c.children.map((x) => ({ ...x, label: `${x.label} (${c.label})` })),
    );

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head title={d.name || t('New standard solution')} />
            <div className="flex flex-wrap items-center gap-3 px-6 pt-4">
                <h1 className="flex items-center text-xl">
                    <Lightbulb className="mr-2 size-5 text-amber-500" />
                    <span className="text-gray-600">
                        {t('Standard solution')}
                    </span>{' '}
                    <span className="ml-3 font-bold">
                        {d.name || t('(new)')}
                    </span>
                </h1>
                <div className="ml-auto flex gap-2">
                    {canWrite && (
                        <SaveButton
                            dirty={changes.dirty}
                            processing={form.processing}
                            isNew={isNew}
                            onClick={() => void save()}
                        />
                    )}
                    {!isNew && <RefreshButton />}
                    {!isNew && canWrite && !solution.archived_at && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                void archiveCard({
                                    title: t('Archive standard solution'),
                                    url: `/standaardoplossingen/${solution.id}/archiveren`,
                                })
                            }
                        >
                            <Archive /> {t('Archive')}
                        </Button>
                    )}
                </div>
            </div>
            <ArchivedBanner
                date={solution?.archived_at ?? null}
                reason={solution?.archive_reason}
                restoreUrl={`/standaardoplossingen/${solution?.id}/herstellen`}
                canRestore={canRestore}
                what={t('This standard solution')}
            />
            {/* Opbouw zoals de meldingkaart: links de velden in secties, rechts verzoek en actie */}
            <fieldset
                disabled={!canWrite}
                className="grid gap-x-8 px-6 py-4 text-[13px] lg:grid-cols-[minmax(440px,30%)_minmax(0,1fr)]"
            >
                <div className="space-y-3">
                    <Section
                        title={t('Standard solution')}
                        open={open.main}
                        onToggle={() => toggle('main')}
                    >
                        {row(
                            t('Name'),
                            <input
                                className={cn(
                                    input,
                                    err.name && 'border-red-400',
                                )}
                                value={d.name}
                                autoFocus={isNew}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />,
                            err.name,
                        )}
                        {row(
                            t('Description'),
                            <textarea
                                rows={2}
                                className={cn(input, 'h-auto py-1')}
                                value={d.description ?? ''}
                                placeholder={t('When do you use this solution?')}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />,
                        )}
                        {row(
                            t('Line'),
                            <div className="flex items-center gap-4 pt-1.5">
                                {[1, 2].map((l) => (
                                    <label
                                        key={l}
                                        className="flex items-center gap-1.5"
                                    >
                                        <Checkbox
                                            checked={d.lines.includes(l)}
                                            onCheckedChange={(v) =>
                                                form.setData(
                                                    'lines',
                                                    v === true
                                                        ? [...d.lines, l].sort()
                                                        : d.lines.filter(
                                                              (x) => x !== l,
                                                          ),
                                                )
                                            }
                                        />
                                        {l === 1
                                            ? t('First-line')
                                            : t('Second-line')}
                                    </label>
                                ))}
                            </div>,
                            err.lines,
                        )}
                        {row(
                            t('Applies to category'),
                            <OptionComplete
                                value={d.category_id}
                                options={options.categories}
                                onChange={(v) =>
                                    form.setData({
                                        ...d,
                                        category_id: v,
                                        subcategory_id: null,
                                    })
                                }
                                disabled={!canWrite}
                            />,
                            err.category_id,
                        )}
                        {row(
                            t('Subcategory'),
                            <OptionComplete
                                value={d.subcategory_id}
                                options={d.category_id ? subs : allSubs}
                                onChange={(v) =>
                                    form.setData({
                                        ...d,
                                        subcategory_id: v,
                                        // Zonder categorie: de categorie van de gekozen subcategorie
                                        category_id:
                                            d.category_id ??
                                            options.categories.find((c) =>
                                                c.children.some(
                                                    (x) => x.value === v,
                                                ),
                                            )?.value ??
                                            null,
                                    })
                                }
                                disabled={!canWrite}
                            />,
                            err.subcategory_id,
                        )}
                        <p className="pl-[142px] text-[12px] text-gray-500">
                            {t(
                                'The light bulb at Details on the ticket shows this solution for this category. Empty = always.',
                            )}
                        </p>
                    </Section>
                    <Section
                        title={t('Ticket details')}
                        open={open.details}
                        onToggle={() => toggle('details')}
                    >
                        <p className="pb-1 text-[12px] text-gray-500">
                            {t(
                                'Only filled-in fields are set on the ticket when applied.',
                            )}
                        </p>
                        {row(
                            t('Brief description'),
                            <input
                                className={input}
                                value={d.fields.subject ?? ''}
                                onChange={(e) =>
                                    setField('subject', e.target.value || null)
                                }
                            />,
                        )}
                        {pick(
                            t('Entry type'),
                            'entry_type_id',
                            options.entry_types,
                        )}
                        {pick(
                            t('Ticket type'),
                            'ticket_type_id',
                            options.ticket_types,
                        )}
                    </Section>
                    <Section
                        title={t('Object')}
                        open={open.object}
                        onToggle={() => toggle('object')}
                    >
                        {row(
                            t('Object'),
                            <ObjectPicker
                                value={object}
                                disabled={!canWrite}
                                onChange={(o) => {
                                    setObject(o);
                                    setField('asset_id', o?.id ?? null);
                                }}
                            />,
                        )}
                    </Section>
                    <Section
                        title={t('Planning')}
                        open={open.planning}
                        onToggle={() => toggle('planning')}
                    >
                        {pick(t('Impact'), 'impact_id', options.impacts)}
                        {pick(t('Urgency'), 'urgency_id', options.urgencies)}
                        {pick(t('Priority'), 'priority_id', options.priorities)}
                        {pick(t('Duration'), 'duration_id', options.durations)}
                    </Section>
                    <Section
                        title={t('Handling')}
                        open={open.handling}
                        onToggle={() => toggle('handling')}
                    >
                        {row(
                            t('Operator group'),
                            <OptionComplete
                                value={d.fields.operator_group_id ?? null}
                                options={options.groups}
                                onChange={(v) => {
                                    const ok =
                                        !v ||
                                        !d.fields.operator_id ||
                                        options.groups
                                            .find((g) => g.value === v)
                                            ?.operators.some(
                                                (o) =>
                                                    o.value ===
                                                    d.fields.operator_id,
                                            );
                                    form.setData('fields', {
                                        ...d.fields,
                                        operator_group_id: v,
                                        operator_id: ok
                                            ? d.fields.operator_id
                                            : null,
                                    });
                                }}
                                disabled={!canWrite}
                            />,
                        )}
                        {pick(t('Operator'), 'operator_id', operators)}
                        {pick(t('Status'), 'status_id', options.statuses)}
                        {pick(
                            t('Closure code'),
                            'closure_code_id',
                            options.closure_codes,
                        )}
                    </Section>
                </div>

                {/* Rechts: verzoek (zelfde ballon als op de melding) en actie */}
                <div className="min-w-0 space-y-3 pt-3 lg:pt-0">
                    <div>
                        <div className="tf-request tf-request-ticket rounded-md p-2">
                            <RichEditor
                                value={d.request ?? ''}
                                onChange={(v) => form.setData('request', v)}
                                placeholder={t('Request')}
                                minHeight={140}
                                disabled={!canWrite}
                            />
                        </div>
                        <p className="mt-1 text-[12px] text-gray-500">
                            {t('Added to the request of a new ticket.')}
                        </p>
                    </div>
                    <div>
                        <label className="mb-1.5 flex items-center gap-2">
                            <Checkbox
                                checked={d.action_internal}
                                onCheckedChange={(v) =>
                                    form.setData('action_internal', v === true)
                                }
                            />
                            {t('Make invisible to requester')}
                        </label>
                        <RichEditor
                            className={cn(
                                d.action_internal &&
                                    'border-dashed border-gray-400 bg-gray-50 dark:bg-slate-800/40',
                            )}
                            value={d.action ?? ''}
                            onChange={(v) => form.setData('action', v)}
                            placeholder={t('Action')}
                            minHeight={200}
                            disabled={!canWrite}
                        />
                        <p className="mt-1 text-[12px] text-gray-500">
                            {t(
                                'Goes into the action field of the ticket, for example the standard reply to the requester.',
                            )}
                        </p>
                    </div>
                </div>
            </fieldset>
        </>
    );
}

/** Sectie zoals op de meldingkaart: kop met pijltje, inklapbaar. */
function Section({
    title,
    open,
    onToggle,
    children,
}: {
    title: string;
    open: boolean;
    onToggle: () => void;
    children: React.ReactNode;
}) {
    return (
        <section className="border-b border-gray-200 pb-3 dark:border-slate-800">
            <button
                type="button"
                tabIndex={-1}
                onClick={onToggle}
                className="mb-1.5 flex w-full items-center gap-1.5 text-left"
            >
                {open ? (
                    <ChevronDown className="size-4 text-gray-500" />
                ) : (
                    <ChevronRight className="size-4 text-gray-500" />
                )}
                <h2 className="text-sm font-bold">{title}</h2>
            </button>
            {open && <div className="space-y-1.5">{children}</div>}
        </section>
    );
}
