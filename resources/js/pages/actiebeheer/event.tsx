import { useConfirm } from '@/components/confirm-dialog';
import { Head, router, useForm } from '@inertiajs/react';
import { Archive } from 'lucide-react';
import { ActionLinks } from '@/components/actions/action-links';
import type { ActionLinkRow } from '@/components/actions/action-links';
import { ConditionsEditor } from '@/components/actions/conditions-editor';
import type {
    Cond,
    ConditionEditorData,
} from '@/components/actions/conditions-editor';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import { ArchivedBanner, useArchive } from '@/components/archive';
import { useIsActiveTab, useTab, useTabSave } from '@/components/operator/tabs';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Values = {
    name: string;
    lines: number[];
    active: boolean;
    review: boolean;
    trigger: string;
    match: string;
    conditions: Cond[];
    date_field: string | null;
    date_offset: number;
    description: string | null;
    subject: string;
};
type Opt = { value: string; label: string };
type Props = {
    event: {
        id: number;
        archived_at: string | null;
        archive_reason?: string | null;
    } | null;
    values: Values;
    triggers: (Opt & { subject: string })[];
    subjects: Opt[];
    /** Voorwaarden-editor per onderwerp (ticket/asset) */
    editors: Record<string, ConditionEditorData>;
    dateFields: Opt[];
    /** Gekoppelde mailacties, met per koppeling een ALS-voorwaarde */
    links: ActionLinkRow[];
    linkEditor: Record<string, ConditionEditorData>;
    canWrite: boolean;
    canRestore: boolean;
};

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';
const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Gebeurtenis: soort (aanmaken/wijzigen/kaartdatum), voorwaarden EN/OF, gekoppelde e-mailacties. */
export default function ActionEventCard({
    event,
    values,
    triggers,
    subjects,
    editors,
    dateFields,
    links,
    linkEditor,
    canWrite,
    canRestore,
}: Props) {
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const isNew = !event;
    const active = useIsActiveTab();
    const form = useForm<Values>(values);
    const changes = useRealDirty(form.data, values);
    const d = form.data;
    const err = form.errors as Record<string, string>;

    useTab({
        title: isNew ? t('New trigger') : d.name,
        subtitle: t('Trigger'),
        icon: 'mail',
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            const opts = {
                preserveScroll: true,
                onSuccess: () => (changes.markSaved(), resolve(true)),
                onError: () => resolve(false),
            };
            if (isNew) form.post('/actiebeheer/gebeurtenissen', opts);
            else form.put(`/actiebeheer/gebeurtenissen/${event.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active && canWrite,
    });
    useTabSave(save);

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head title={d.name || t('New trigger')} />
            <div className="flex flex-wrap items-center gap-3 px-6 pt-4">
                <h1 className="text-xl">
                    <span className="text-gray-600">{t('Trigger')}</span>{' '}
                    <span className="ml-2 font-bold">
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
                    {!isNew && canWrite && !event.archived_at && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                void archiveCard({
                                    title: t('Archive trigger'),
                                    url: `/actiebeheer/gebeurtenissen/${event.id}/archiveren`,
                                })
                            }
                        >
                            <Archive /> {t('Archive')}
                        </Button>
                    )}
                </div>
            </div>
            <ArchivedBanner
                date={event?.archived_at ?? null}
                reason={event?.archive_reason}
                restoreUrl={`/actiebeheer/gebeurtenissen/${event?.id}/herstellen`}
                canRestore={canRestore}
                what={t('This trigger')}
            />
            <fieldset
                disabled={!canWrite}
                className="grid gap-8 px-6 py-5 text-[13px] xl:grid-cols-[360px_minmax(0,1fr)]"
            >
                <div className="space-y-4">
                    <section className="space-y-2">
                        <h2 className="font-bold">{t('Trigger details')}</h2>
                        <div className="grid grid-cols-[90px_minmax(0,1fr)] items-center gap-2">
                            <span>{t('Name')}</span>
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
                            />
                            <span>{t('Active')}</span>
                            <Checkbox
                                checked={d.active}
                                onCheckedChange={(v) =>
                                    form.setData('active', v === true)
                                }
                            />
                            <span>{t('Email')}</span>
                            <span className="text-[12px] text-gray-600 dark:text-slate-400">
                                {t(
                                    'Set per linked email (Configure): by an operator as a tab, ask first, immediately or not; automatically (portal, mail import) immediately or not.',
                                )}
                            </span>
                            <span>{t('Applies to')}</span>
                            <ValueOptionComplete
                                value={d.subject}
                                options={subjects}
                                onChange={(v) => {
                                    const subject = v ?? 'ticket';
                                    if (subject === d.subject) return;
                                    // Ander onderwerp: eerste soort daarvan en voorwaarden opnieuw kiezen
                                    form.setData({
                                        ...d,
                                        subject,
                                        trigger:
                                            triggers.find(
                                                (x) => x.subject === subject,
                                            )?.value ?? 'created',
                                        conditions: [],
                                    });
                                }}
                            />
                            <span>{t('Type')}</span>
                            <ValueOptionComplete
                                value={d.trigger}
                                options={triggers.filter(
                                    (x) => x.subject === d.subject,
                                )}
                                onChange={(v) =>
                                    form.setData('trigger', v ?? 'created')
                                }
                            />
                            {d.subject === 'ticket' && (
                                <span>{t('Tickets')}</span>
                            )}
                            <div
                                className={cn(
                                    'flex gap-3',
                                    d.subject !== 'ticket' && 'hidden',
                                )}
                            >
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
                            </div>
                        </div>
                        {d.trigger === 'date' && (
                            <div className="flex flex-wrap items-center gap-2 rounded border border-gray-200 bg-gray-50 p-2 dark:border-slate-700 dark:bg-slate-900">
                                <input
                                    type="number"
                                    className={cn(input, 'w-20')}
                                    value={d.date_offset}
                                    onChange={(e) =>
                                        form.setData(
                                            'date_offset',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                                <span>{t('days after')}</span>
                                <div className="w-40">
                                    <ValueOptionComplete
                                        value={d.date_field ?? 'completed_at'}
                                        options={dateFields}
                                        onChange={(v) =>
                                            form.setData('date_field', v)
                                        }
                                    />
                                </div>
                            </div>
                        )}
                    </section>
                    <section className="space-y-1">
                        <h2 className="font-bold">{t('Description')}</h2>
                        <textarea
                            rows={3}
                            className={cn(input, 'h-auto py-1')}
                            value={d.description ?? ''}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                        />
                    </section>
                </div>

                <div className="min-w-0 space-y-6">
                    <section className="space-y-2">
                        <h2 className="font-bold">{t('Conditions')}</h2>
                        <ConditionsEditor
                            match={d.match}
                            conditions={d.conditions}
                            onChange={(match, conditions) =>
                                form.setData({ ...d, match, conditions })
                            }
                            editor={editors[d.subject] ?? editors.ticket}
                            canWrite={canWrite}
                            empty={t(
                                'No conditions: the trigger always fires on :trigger.',
                                {
                                    trigger: (
                                        triggers.find(
                                            (x) => x.value === d.trigger,
                                        )?.label ?? t('the trigger')
                                    ).toLowerCase(),
                                },
                            )}
                        />
                        {Object.keys(err).some((k) =>
                            k.startsWith('conditions'),
                        ) && (
                            <p className="text-xs text-red-600">
                                {t('Check the conditions.')}
                            </p>
                        )}
                    </section>
                    <section className="space-y-2">
                        <h2 className="font-bold">
                            {links.length
                                ? t('Then send these emails (:count)', {
                                      count: links.length,
                                  })
                                : t('Then send these emails')}
                        </h2>
                        {event ? (
                            <ActionLinks
                                kind="actions"
                                ownerId={event.id}
                                rows={links}
                                editors={linkEditor}
                                canWrite={canWrite && !event.archived_at}
                            />
                        ) : (
                            <p className="text-gray-600 dark:text-slate-400">
                                {t(
                                    'Save the trigger first; then link the emails here, each with its own IF condition.',
                                )}
                            </p>
                        )}
                    </section>
                </div>
            </fieldset>
        </>
    );
}
