import { AudienceRows, audiencePayload } from '@/components/portal-audience';
import type { Audience } from '@/components/portal-audience';
import { LinkedActivities } from '@/components/changes/linked-activities';
import type { LinkedActivity } from '@/components/changes/linked-activities';
import { ObjectLinks } from '@/components/object-links';
import type { LinkedObject } from '@/components/object-links';
import { useArchive, ArchivedBadge } from '@/components/archive';
import { CopyText } from '@/components/copy-text';
import { Head, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ArchiveRestore,
    ChevronDown,
    Paperclip,
    ThumbsDown,
    ThumbsUp,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import {
    OptionComplete,
    ValueOptionComplete,
} from '@/components/fields/inline-complete';
import { useConfirm } from '@/components/confirm-dialog';
import { RelationSelect } from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';
import { DateInput } from '@/components/fields/time-input';
import { OperatorIcon } from '@/components/operator/icons';
import {
    useIsActiveTab,
    useTab,
    useTabs,
    useTabSave,
    useDraft,
} from '@/components/operator/tabs';
import { RichEditor } from '@/components/rich-editor';
import { RefreshButton } from '@/components/refresh-button';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { useModules } from '@/lib/modules';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Attachment = {
    id: number;
    name: string;
    size: number | null;
    url: string;
    viewable: boolean;
};
type Values = {
    title: string;
    folder_id: number | null;
    description: string | null;
    content: string | null;
    operator_note: string | null;
    keywords: string | null;
    status: string;
    manager_id: number | null;
    ssp: string;
    ssp_from: string | null;
    ssp_until: string | null;
    is_news: boolean;
    news_from: string | null;
    news_until: string | null;
    /** Beschikbaar voor (selfserviceportal) */
    audience: Audience;
};
type Props = {
    item: {
        id: number;
        number: string;
        archived: boolean;
        archive_reason?: string | null;
        created_at: string;
        updated_at: string;
        created_by: string | null;
        updated_by: string | null;
        views: {
            week: number;
            last_week: number;
            month: number;
            total: number;
        };
        feedback: { helpful: number; not_helpful: number };
        attachments: Attachment[];
        /** Gekoppelde objecten (assets) */
        objects?: LinkedObject[];
        /** Gekoppelde wijzigingsactiviteiten */
        activities?: LinkedActivity[];
        tickets: {
            id: number;
            number: string;
            subject: string;
            line: number;
        }[];
    } | null;
    values: Values;
    number: string | null;
    folders: { value: number; label: string }[];
    statuses: { value: string; label: string }[];
    sspOptions: { value: string; label: string }[];
    managerLabel: string | null;
    can: { write: boolean; archive: boolean; delete: boolean };
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Kennisitemkaart: Algemeen (titel, map, omschrijving, inhoud, toelichting, steekwoorden), Publiceren, Informatie. */
export default function KnowledgeCard({
    item,
    values,
    folders,
    statuses,
    sspOptions,
    managerLabel,
    can,
}: Props) {
    const isNew = !item;
    const active = useIsActiveTab();
    const { close } = useTabs();
    const form = useForm<Values>(values);
    const changes = useRealDirty(form.data, values);
    // Niet-opgeslagen invoer bewaren bij F5 (velden met een eigen weergave niet)
    useDraft(
        form.data,
        values,
        (c) => form.setData((v: typeof form.data) => ({ ...v, ...c })),
        ['manager_id'],
    );
    const [tab, setTab] = useState<
        'algemeen' | 'publiceren' | 'nieuws' | 'informatie'
    >('algemeen');
    const [manager, setManager] = useState<Option | null>(
        values.manager_id
            ? { id: values.manager_id, label: managerLabel ?? '' }
            : null,
    );
    const d = form.data;
    const err = form.errors as Record<string, string>;
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const features = useModules();

    useTab({
        title: isNew ? t('New knowledge article') : `${item.number} ${d.title}`,
        subtitle: t('Knowledge article'),
        icon: 'knowledge',
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (!can.write) return resolve(false);
            const opts = {
                preserveScroll: true,
                onSuccess: () => {
                    changes.markSaved();
                    resolve(true);
                },
                onError: () => resolve(false),
            };
            form.transform((x) => ({ ...x, ...audiencePayload(x.audience) }));
            if (isNew) form.post('/kennis', opts);
            else form.put(`/kennis/${item.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active,
    });
    useTabSave(save);

    const label = 'mb-1 text-[15px] text-gray-700 dark:text-slate-300';

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head
                title={
                    isNew
                        ? t('New knowledge article')
                        : `${item.number} ${d.title}`
                }
            />
            {/* Kop met nummer, knoppen en tabbladen blijft in beeld bij scrollen */}
            <div className="sticky top-0 z-20 bg-background">
                <div className="flex flex-wrap items-center gap-3 px-6 pt-4">
                    <OperatorIcon
                        name="knowledge"
                        className="size-8 text-primary"
                    />
                    <h1 className="text-xl">
                        {item?.number ? (
                            <CopyText
                                text={item.number}
                                title={t('Click to copy the number')}
                                className="mr-3 text-gray-600 tabular-nums dark:text-slate-300"
                            />
                        ) : (
                            <span className="mr-3 text-gray-600 tabular-nums dark:text-slate-300">
                                {t('KA (new)')}
                            </span>
                        )}
                        <span className="font-bold">
                            {d.title || t('New knowledge article')}
                        </span>
                    </h1>
                    {item?.archived && (
                        <ArchivedBadge reason={item.archive_reason} />
                    )}
                    <div className="ml-auto flex items-center gap-2">
                        {can.write && (
                            <SaveButton
                                dirty={changes.dirty}
                                processing={form.processing}
                                isNew={isNew}
                                onClick={() => void save()}
                            />
                        )}
                        {isNew && (
                            <Button
                                variant="outline"
                                onClick={() => close('/kennis/nieuw', true)}
                            >
                                <X /> {t('Cancel')}
                            </Button>
                        )}
                        {!isNew && (
                            <div className="tf-button-group">
                                <RefreshButton />
                                {(can.archive || can.delete) && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="outline">
                                                {t('More')} <ChevronDown />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            {can.archive && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        item.archived
                                                            ? router.post(
                                                                  `/kennis/${item.id}/archiveren`,
                                                                  {},
                                                                  {
                                                                      preserveScroll: true,
                                                                  },
                                                              )
                                                            : void archiveCard({
                                                                  title: t('Archive knowledge article'),
                                                                  url: `/kennis/${item.id}/archiveren`,
                                                              })
                                                    }
                                                >
                                                    {item.archived ? (
                                                        <ArchiveRestore />
                                                    ) : (
                                                        <Archive />
                                                    )}{' '}
                                                    {item.archived
                                                        ? t('Unarchive')
                                                        : t('Archive')}
                                                </DropdownMenuItem>
                                            )}
                                            {can.delete && (
                                                <DropdownMenuItem
                                                    className="text-red-600 focus:text-red-700"
                                                    onSelect={async () =>
                                                        (await ask({
                                                            title: t(
                                                                'Permanently delete knowledge article :number?',
                                                                {
                                                                    number: item.number,
                                                                },
                                                            ),
                                                            message: t(
                                                                'Links to tickets and problems will also be deleted. This cannot be undone.',
                                                            ),
                                                            confirmLabel:
                                                                t('Delete'),
                                                            destructive: true,
                                                        })) &&
                                                        router.delete(
                                                            `/kennis/${item.id}`,
                                                        )
                                                    }
                                                >
                                                    <Trash2 /> {t('Delete')}
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                <nav className="mt-2 flex gap-1 border-b border-gray-300 px-6 dark:border-slate-700">
                    {(
                        [
                            'algemeen',
                            // Publiceren = in de selfserviceportal tonen (Instellingen → Functies)
                            ...(features.portal
                                ? (['publiceren'] as const)
                                : []),
                            'nieuws',
                            'informatie',
                        ] as const
                    ).map((key) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setTab(key)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
                                tab === key
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-400',
                                key === 'algemeen' &&
                                    (err.title || err.folder_id) &&
                                    'text-red-600',
                            )}
                        >
                            {key === 'algemeen'
                                ? t('General')
                                : key === 'publiceren'
                                  ? t('Publish')
                                  : key === 'nieuws'
                                    ? `${t('News')}${d.is_news ? ' ●' : ''}`
                                    : t('Information')}
                        </button>
                    ))}
                </nav>
            </div>

            <fieldset disabled={!can.write} className="px-6 py-5">
                {tab === 'algemeen' && (
                    <div className="max-w-5xl space-y-5">
                        <div>
                            <input
                                autoFocus={isNew}
                                value={d.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                                placeholder={t('Title')}
                                className={cn(
                                    'h-10 w-full rounded border border-gray-300 bg-white px-3 text-[17px] dark:border-slate-600 dark:bg-slate-900',
                                    err.title && 'border-red-400 bg-red-50',
                                )}
                            />
                            {err.title && (
                                <p className="mt-0.5 text-xs text-red-600">
                                    {err.title}
                                </p>
                            )}
                            {features.portal && (
                                <p className="mt-1.5 text-xs text-gray-500">
                                    {
                                        sspOptions.find(
                                            (o) => o.value === d.ssp,
                                        )?.label
                                    }
                                </p>
                            )}
                        </div>
                        <div className="max-w-md">
                            <div className="mb-1 text-[13px] font-semibold">
                                {t('Parent folder')}
                            </div>
                            <OptionComplete
                                value={d.folder_id}
                                options={folders}
                                invalid={!!err.folder_id}
                                onChange={(v) => form.setData('folder_id', v)}
                            />
                            {err.folder_id && (
                                <p className="mt-0.5 text-xs text-red-600">
                                    {err.folder_id}
                                </p>
                            )}
                        </div>
                        <div>
                            <div className={label}>{t('Description')}</div>
                            <RichEditor
                                className="tf-article"
                                tables
                                value={d.description ?? ''}
                                onChange={(v) => form.setData('description', v)}
                                placeholder={t('The problem or question, as a requester would describe it…')}
                                minHeight={90}
                                disabled={!can.write}
                            />
                        </div>
                        <div>
                            <div className={label}>{t('Content')}</div>
                            <RichEditor
                                className="tf-article"
                                tables
                                value={d.content ?? ''}
                                onChange={(v) => form.setData('content', v)}
                                placeholder={t('The solution or answer…')}
                                minHeight={150}
                                disabled={!can.write}
                            />
                        </div>
                        <div>
                            <div className={label}>
                                {t('Note for operators')}
                            </div>
                            <RichEditor
                                className="tf-article"
                                tables
                                value={d.operator_note ?? ''}
                                onChange={(v) =>
                                    form.setData('operator_note', v)
                                }
                                placeholder={t('Only visible to operators (never in the self-service portal)…')}
                                minHeight={90}
                                disabled={!can.write}
                            />
                        </div>
                        <div>
                            <div className={label}>{t('Keywords')}</div>
                            <textarea
                                value={d.keywords ?? ''}
                                onChange={(e) =>
                                    form.setData('keywords', e.target.value)
                                }
                                rows={2}
                                placeholder={t(
                                    'Separated by commas, e.g. printer, paper jam, HP',
                                )}
                                className="w-full rounded border border-gray-300 bg-white px-3 py-2 text-[13px] dark:border-slate-600 dark:bg-slate-900"
                            />
                            <p className="mt-0.5 text-xs text-gray-500">
                                {t(
                                    'Keywords carry a lot of weight in the suggestions in tickets.',
                                )}
                            </p>
                        </div>
                        {item && (
                            <Attachments
                                itemId={item.id}
                                files={item.attachments}
                                canWrite={can.write}
                                ask={ask}
                            />
                        )}
                        {item && (
                            <ObjectLinks
                                base={`/kennis/${item.id}`}
                                objects={item.objects ?? []}
                                canWrite={can.write}
                            />
                        )}
                        {item && (item.activities?.length ?? 0) > 0 && (
                            <div>
                                <div className="mb-2 text-xs font-semibold tracking-wide text-gray-600 uppercase dark:text-slate-400">
                                    {t('Activities (:count)', {
                                        count: item.activities!.length,
                                    })}
                                </div>
                                <LinkedActivities rows={item.activities!} />
                            </div>
                        )}
                    </div>
                )}

                {tab === 'publiceren' && (
                    <div className="max-w-2xl space-y-2 text-[13px]">
                        <div className="mb-1 text-[15px] font-bold">
                            {t('Self-service portal')}
                        </div>
                        {sspOptions.map((o) => (
                            <label
                                key={o.value}
                                className="flex items-center gap-2"
                            >
                                <input
                                    type="radio"
                                    checked={d.ssp === o.value}
                                    onChange={() =>
                                        form.setData('ssp', o.value)
                                    }
                                />{' '}
                                {o.label}
                            </label>
                        ))}
                        {d.ssp === 'period' && (
                            <div className="mt-2 flex items-center gap-2 pl-6">
                                <span>{t('From')}</span>
                                <DateInput
                                    value={d.ssp_from}
                                    invalid={!!err.ssp_from}
                                    onChange={(v) =>
                                        form.setData('ssp_from', v || null)
                                    }
                                    className="w-40"
                                />
                                <span>{t('up to and including')}</span>
                                <DateInput
                                    value={d.ssp_until}
                                    invalid={!!err.ssp_until}
                                    onChange={(v) =>
                                        form.setData('ssp_until', v || null)
                                    }
                                    className="w-40"
                                />
                            </div>
                        )}
                        {d.ssp !== 'hidden' && (
                            <div className="pt-4">
                                <div className="mb-1 text-[15px] font-bold">
                                    {t('Available to')}
                                </div>
                                <p className="mb-2 text-gray-600 dark:text-slate-400">
                                    {t(
                                        'Who sees this knowledge article (or news item) in the self-service portal.',
                                    )}
                                </p>
                                <div className="space-y-1">
                                    <AudienceRows
                                        value={d.audience}
                                        disabled={!can.write}
                                        onChange={(v) =>
                                            form.setData('audience', v)
                                        }
                                    />
                                </div>
                            </div>
                        )}
                    </div>
                )}

                {tab === 'nieuws' && (
                    <div className="max-w-2xl space-y-2 text-[13px]">
                        <div className="mb-1 text-[15px] font-bold">
                            {t('News item')}
                        </div>
                        <label className="flex items-center gap-2">
                            <input
                                type="checkbox"
                                checked={d.is_news}
                                onChange={(e) =>
                                    form.setData('is_news', e.target.checked)
                                }
                            />{' '}
                            {t(
                                'Show as news item ("Latest news" widget on the dashboard)',
                            )}
                        </label>
                        {d.is_news && (
                            <div className="flex flex-wrap items-center gap-2 pl-6">
                                <span>{t('Show from')}</span>
                                <DateInput
                                    value={d.news_from}
                                    invalid={!!err.news_from}
                                    onChange={(v) =>
                                        form.setData('news_from', v || null)
                                    }
                                    className="w-40"
                                />
                                <span>{t('up to and including')}</span>
                                <DateInput
                                    value={d.news_until}
                                    invalid={!!err.news_until}
                                    onChange={(v) =>
                                        form.setData('news_until', v || null)
                                    }
                                    className="w-40"
                                />
                                <span className="text-xs text-gray-500">
                                    {t('(empty = always)')}
                                </span>
                            </div>
                        )}
                    </div>
                )}

                {tab === 'informatie' && (
                    <div className="grid max-w-5xl gap-8 text-[13px] lg:grid-cols-2">
                        <section className="space-y-2">
                            <h2 className="text-[15px] font-bold">
                                {t('Handling')}
                            </h2>
                            <div className="grid grid-cols-[120px_minmax(0,1fr)] items-center gap-2">
                                <span>{t('Maintainer')}</span>
                                <RelationSelect
                                    resource="behandelaars"
                                    value={manager}
                                    onChange={(o) => {
                                        setManager(o);
                                        form.setData(
                                            'manager_id',
                                            o?.id ?? null,
                                        );
                                    }}
                                />
                                <span>{t('Status')}</span>
                                <ValueOptionComplete
                                    value={d.status}
                                    options={statuses}
                                    onChange={(v) =>
                                        form.setData('status', v ?? 'in_use')
                                    }
                                />
                            </div>
                        </section>
                        {item && (
                            <>
                                <section className="space-y-1">
                                    <h2 className="text-[15px] font-bold">
                                        {t('Viewed in the operator section')}
                                    </h2>
                                    {(
                                        [
                                            [t('This week'), item.views.week],
                                            [
                                                t('Last week'),
                                                item.views.last_week,
                                            ],
                                            [
                                                t('Last 30 days'),
                                                item.views.month,
                                            ],
                                            [t('Total'), item.views.total],
                                        ] as const
                                    ).map(([k, v]) => (
                                        <div
                                            key={k}
                                            className="grid grid-cols-[160px_minmax(0,1fr)]"
                                        >
                                            <span className="text-gray-600 dark:text-slate-400">
                                                {k}
                                            </span>
                                            <span className="tabular-nums">
                                                {v}
                                            </span>
                                        </div>
                                    ))}
                                </section>
                                <section className="space-y-1">
                                    <h2 className="text-[15px] font-bold">
                                        {t('Feedback')}
                                    </h2>
                                    <div className="flex items-center gap-4">
                                        <span className="inline-flex items-center gap-1 text-green-700">
                                            <ThumbsUp className="size-4" />{' '}
                                            {t(':count helpful', { count: item.feedback.helpful })}
                                        </span>
                                        <span className="inline-flex items-center gap-1 text-red-700">
                                            <ThumbsDown className="size-4" />{' '}
                                            {t(':count not helpful', {
                                                count: item.feedback.not_helpful,
                                            })}
                                        </span>
                                    </div>
                                </section>
                                <section className="space-y-1">
                                    <h2 className="text-[15px] font-bold">
                                        {t('Linked tickets (:count)', {
                                            count: item.tickets.length,
                                        })}
                                    </h2>
                                    {item.tickets.length === 0 && (
                                        <p className="text-gray-500">
                                            {t('Not used in a ticket yet.')}
                                        </p>
                                    )}
                                    {item.tickets.map((tk) => (
                                        <button
                                            key={tk.id}
                                            type="button"
                                            onClick={() =>
                                                open(`/meldingen/${tk.id}`)
                                            }
                                            className="flex w-full items-center gap-2 text-left hover:underline"
                                        >
                                            <OperatorIcon
                                                name={
                                                    tk.line === 2
                                                        ? 'ticket2'
                                                        : 'ticket1'
                                                }
                                                className="size-4 text-primary"
                                            />
                                            <span className="text-primary tabular-nums">
                                                {tk.number}
                                            </span>
                                            <span className="truncate">
                                                {tk.subject}
                                            </span>
                                        </button>
                                    ))}
                                </section>
                            </>
                        )}
                    </div>
                )}
            </fieldset>

            {item && (
                <footer className="border-t border-gray-200 px-6 py-2 text-center text-xs text-gray-500 dark:border-slate-800">
                    {t('Created on :date (:name)', {
                        date: item.created_at,
                        name: item.created_by,
                    })}{' '}
                    |{' '}
                    {t('Modified on :date (:name)', {
                        date: item.updated_at,
                        name: item.updated_by,
                    })}
                </footer>
            )}
        </>
    );
}

/** Bijlagen (bv. een pdf-handleiding): ook te downloaden in het portaal als het kennisitem daar staat. */
function Attachments({
    itemId,
    files,
    canWrite,
    ask,
}: {
    itemId: number;
    files: Attachment[];
    canWrite: boolean;
    ask: ReturnType<typeof useConfirm>['ask'];
}) {
    const [busy, setBusy] = useState(false);
    const kb = (n: number | null) =>
        n === null
            ? ''
            : n > 1024 * 1024
              ? `${(n / 1024 / 1024).toFixed(1)} MB`
              : `${Math.max(1, Math.round(n / 1024))} kB`;
    return (
        <div>
            <div className="mb-1 flex items-center gap-3">
                <span className="text-[13px] font-semibold">
                    {files.length
                        ? t('Attachments (:count)', { count: files.length })
                        : t('Attachments')}
                </span>
                {canWrite && (
                    <label className="cursor-pointer text-[13px] text-primary hover:underline">
                        {busy ? t('Uploading…') : t('Add attachment')}
                        <input
                            type="file"
                            multiple
                            className="hidden"
                            disabled={busy}
                            onChange={(e) => {
                                const list = Array.from(e.target.files ?? []);
                                e.target.value = '';
                                if (!list.length) return;
                                setBusy(true);
                                router.post(
                                    `/kennis/${itemId}/bijlagen`,
                                    { files: list },
                                    {
                                        forceFormData: true,
                                        preserveScroll: true,
                                        onFinish: () => setBusy(false),
                                    },
                                );
                            }}
                        />
                    </label>
                )}
            </div>
            {files.length === 0 ? (
                <p className="text-[12px] text-gray-500">
                    {t(
                        'No attachments yet. For example a PDF manual; it can be downloaded in the portal if the knowledge article is published there.',
                    )}
                </p>
            ) : (
                <ul className="divide-y divide-gray-100 rounded border border-gray-200 dark:divide-slate-800 dark:border-slate-700">
                    {files.map((f) => (
                        <li
                            key={f.id}
                            className="group flex items-center gap-2 px-2 py-1.5 text-[13px]"
                        >
                            <Paperclip className="size-3.5 shrink-0 text-gray-400" />
                            <a
                                href={
                                    f.viewable ? `${f.url}?bekijken=1` : f.url
                                }
                                target="_blank"
                                rel="noreferrer"
                                className="min-w-0 flex-1 truncate text-primary hover:underline"
                            >
                                {f.name}
                            </a>
                            <span className="shrink-0 text-[11px] text-gray-500">
                                {kb(f.size)}
                            </span>
                            {canWrite && (
                                <button
                                    type="button"
                                    title={t('Delete attachment')}
                                    className="shrink-0 rounded p-0.5 text-gray-400 opacity-0 group-hover:opacity-100 hover:text-red-600"
                                    onClick={async () => {
                                        if (
                                            await ask({
                                                title: t('Delete :name?', {
                                                    name: f.name,
                                                }),
                                                confirmLabel: t('Delete'),
                                                destructive: true,
                                            })
                                        )
                                            router.delete(
                                                `/kennis/bijlagen/${f.id}`,
                                                { preserveScroll: true },
                                            );
                                    }}
                                >
                                    <Trash2 className="size-3.5" />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
