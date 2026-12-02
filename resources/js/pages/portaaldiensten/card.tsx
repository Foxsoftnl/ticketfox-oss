import { useArchive } from '@/components/archive';
import { useConfirm } from '@/components/confirm-dialog';
import { Head, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ChevronDown,
    ExternalLink,
    Plus,
    RotateCcw,
    ShieldCheck,
    Trash2,
} from 'lucide-react';
import { Block, Row, input } from '@/components/card/form-bits';
import { useIsActiveTab, useTab, useTabSave } from '@/components/operator/tabs';
import { AudienceRows, audiencePayload } from '@/components/portal-audience';
import type { Audience } from '@/components/portal-audience';
import { PortalIcon } from '@/components/portal-icons';
import { RefreshButton } from '@/components/refresh-button';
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
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Values = {
    name: string;
    description: string;
    icon: string;
    keywords: string;
    active: boolean;
    audience: Audience;
};
type FormRow = {
    id: number;
    name: string;
    result: string;
    active: boolean;
    fields: number;
    approval: boolean;
    for: string | null;
};
type Props = {
    service: {
        id: number;
        archived_at: string | null;
        archive_reason?: string | null;
        used: number;
    } | null;
    values: Values;
    forms: FormRow[];
    icons: string[];
    canWrite: boolean;
    canArchive: boolean;
    canDelete: boolean;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Dienst van de selfserviceportal: tegel (naam, pictogram, omschrijving), voor wie zichtbaar, en de formulieren. */
export default function PortalServiceCard({
    service,
    values,
    forms,
    icons,
    canWrite,
    canArchive,
    canDelete,
}: Props) {
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const isNew = !service;
    const active = useIsActiveTab();
    const form = useForm<Values>(values);
    const changes = useRealDirty(form.data, values);
    const d = form.data;
    const err = form.errors as Record<string, string>;

    useTab({
        title: isNew ? t('New service') : d.name,
        subtitle: t('Self-service portal service'),
        icon: 'portal',
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            form.transform((x) => ({ ...x, ...audiencePayload(x.audience) }));
            const opts = {
                preserveScroll: true,
                onSuccess: () => (changes.markSaved(), resolve(true)),
                onError: () => resolve(false),
            };
            if (isNew) form.post('/portaaldiensten', opts);
            else form.put(`/portaaldiensten/${service.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active && canWrite,
    });
    useTabSave(save);

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head title={d.name || t('New service')} />
            <div className="flex flex-wrap items-center gap-3 px-6 pt-4">
                <h1 className="text-xl">
                    <span className="text-gray-600">{t('Service')}</span>{' '}
                    <span className="ml-2 font-bold">
                        {d.name || t('(new)')}
                    </span>
                </h1>
                <div className="ml-auto flex gap-2">
                    {!isNew && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                window.open(
                                    `/portaal/diensten/${service.id}`,
                                    '_blank',
                                )
                            }
                        >
                            <ExternalLink /> {t('View in portal')}
                        </Button>
                    )}
                    {canWrite && (
                        <SaveButton
                            dirty={changes.dirty}
                            processing={form.processing}
                            isNew={isNew}
                            onClick={() => void save()}
                        />
                    )}
                    {!isNew && <RefreshButton />}
                    {(canArchive || canDelete) && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="outline">
                                    {t('More')} <ChevronDown />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                {canArchive &&
                                    (service!.archived_at ? (
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                router.post(
                                                    `/portaaldiensten/${service!.id}/herstellen`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <RotateCcw /> {t('Unarchive')}
                                        </DropdownMenuItem>
                                    ) : (
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                void archiveCard({
                                                    title: t('Archive service'),
                                                    message: t(
                                                        'It disappears from the portal. You can find it again under Archived services.',
                                                    ),
                                                    url: `/portaaldiensten/${service!.id}/archiveren`,
                                                })
                                            }
                                        >
                                            <Archive /> {t('Archive')}
                                        </DropdownMenuItem>
                                    ))}
                                {canDelete && (
                                    <DropdownMenuItem
                                        variant="destructive"
                                        onSelect={async () =>
                                            (await ask({
                                                title: t('Delete service?'),
                                                message: `${
                                                    forms.length === 1
                                                        ? t(
                                                              'The service and the form will be permanently deleted.',
                                                          )
                                                        : t(
                                                              'The service and the :count forms will be permanently deleted.',
                                                              {
                                                                  count: forms.length,
                                                              },
                                                          )
                                                }${
                                                    service!.used
                                                        ? ` ${t('The :count tickets/changes created with it will remain.', { count: service!.used })}`
                                                        : ''
                                                }`,
                                                confirmLabel: t('Delete'),
                                                destructive: true,
                                            })) &&
                                            router.delete(
                                                `/portaaldiensten/${service!.id}${service!.archived_at ? '?gearchiveerd=1' : ''}`,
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
            </div>
            {service?.archived_at && (
                <div className="mx-6 mt-3 rounded border border-gray-300 bg-gray-50 px-3 py-2 text-[13px] text-gray-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    {service.archive_reason
                        ? t(
                              'Archived on :date · reason: :reason. This service is not in the portal; you can restore it via More.',
                              {
                                  date: service.archived_at,
                                  reason: service.archive_reason,
                              },
                          )
                        : t(
                              'Archived on :date. This service is not in the portal; you can restore it via More.',
                              { date: service.archived_at },
                          )}
                </div>
            )}
            <fieldset
                disabled={!canWrite}
                className="grid gap-8 px-6 py-5 text-[13px] lg:grid-cols-[minmax(0,1fr)_340px]"
            >
                <div className="space-y-5">
                    <Block title={t('Tile')}>
                        <Row label={t('Name')} required error={err.name}>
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
                        </Row>
                        <Row label={t('Description')}>
                            <textarea
                                rows={3}
                                className={cn(input, 'h-auto py-1')}
                                value={d.description}
                                placeholder={t(
                                    'What can you arrange here? Shown on the tile and at the top of the service.',
                                )}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                        </Row>
                        <Row label={t('Icon')}>
                            <div className="flex flex-wrap gap-1.5">
                                {icons.map((i) => (
                                    <button
                                        key={i}
                                        type="button"
                                        title={i}
                                        onClick={() => form.setData('icon', i)}
                                        className={cn(
                                            'flex size-9 items-center justify-center rounded-md border',
                                            d.icon === i
                                                ? 'border-primary bg-primary text-white'
                                                : 'border-gray-300 text-gray-600 hover:border-primary dark:border-slate-700 dark:text-slate-300',
                                        )}
                                    >
                                        <PortalIcon
                                            name={i}
                                            className="size-5"
                                        />
                                    </button>
                                ))}
                            </div>
                        </Row>
                        <Row label={t('Search keywords')}>
                            <input
                                className={input}
                                value={d.keywords}
                                onChange={(e) =>
                                    form.setData('keywords', e.target.value)
                                }
                            />
                        </Row>
                    </Block>
                    <Block title={t('Visible to')}>
                        <Row label={t('Show in portal')}>
                            <label className="flex min-h-7 items-center gap-2">
                                <Checkbox
                                    checked={d.active}
                                    onCheckedChange={(v) =>
                                        form.setData('active', v === true)
                                    }
                                />
                                {t('Active')}
                            </label>
                        </Row>
                        <AudienceRows
                            value={d.audience}
                            disabled={!canWrite}
                            onChange={(v) => form.setData('audience', v)}
                        />
                    </Block>

                    <section>
                        <div className="mb-2 flex items-center gap-2">
                            <h2 className="text-sm font-bold">{t('Forms')}</h2>
                            <span className="text-[12px] text-gray-500">
                                {t(
                                    'What someone can do with this service ("Next steps" in the portal).',
                                )}
                            </span>
                            {canWrite && !isNew && (
                                <Button
                                    size="sm"
                                    className="ml-auto"
                                    onClick={() =>
                                        open(
                                            `/portaaldiensten/${service.id}/formulieren/nieuw`,
                                        )
                                    }
                                >
                                    <Plus /> {t('New form')}
                                </Button>
                            )}
                        </div>
                        {isNew ? (
                            <p className="rounded-md border border-dashed border-gray-300 p-4 text-gray-500 dark:border-slate-700">
                                {t('Save the service first, then add forms.')}
                            </p>
                        ) : forms.length === 0 ? (
                            <p className="rounded-md border border-dashed border-gray-300 p-4 text-gray-500 dark:border-slate-700">
                                {t(
                                    'No forms yet. Without a form the service only shows its description.',
                                )}
                            </p>
                        ) : (
                            <ul className="divide-y divide-gray-200 rounded-md border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                                {forms.map((f) => (
                                    <li key={f.id}>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                open(
                                                    `/portaaldiensten/${service.id}/formulieren/${f.id}`,
                                                )
                                            }
                                            className={cn(
                                                'flex w-full items-center gap-3 px-3 py-2 text-left hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                                !f.active && 'opacity-60',
                                            )}
                                        >
                                            <span className="flex-1 font-medium text-primary">
                                                {f.name}
                                            </span>
                                            {f.for && (
                                                <span
                                                    className="max-w-56 truncate text-[12px] text-gray-600"
                                                    title={t(
                                                        'Only for: :audience',
                                                        {
                                                            audience: f.for,
                                                        },
                                                    )}
                                                >
                                                    {t('Only for: :audience', {
                                                        audience: f.for,
                                                    })}
                                                </span>
                                            )}
                                            {f.approval && (
                                                <span className="flex items-center gap-1 text-[12px] text-gray-600">
                                                    <ShieldCheck className="size-3.5" />
                                                    {t('Manager approval')}
                                                </span>
                                            )}
                                            <span className="w-40 text-[12px] text-gray-600">
                                                {f.result}
                                            </span>
                                            <span className="w-20 text-right text-[12px] text-gray-500 tabular-nums">
                                                {t(':count questions', {
                                                    count: f.fields,
                                                })}
                                            </span>
                                            {!f.active && (
                                                <span className="rounded bg-amber-100 px-1.5 py-0.5 text-[11px] text-amber-800">
                                                    {t('Off')}
                                                </span>
                                            )}
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>

                <aside>
                    <h2 className="mb-2 text-sm font-bold">
                        {t('This is how the tile looks')}
                    </h2>
                    <div className="flex gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                        <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                            <PortalIcon name={d.icon} className="size-6" />
                        </span>
                        <span className="min-w-0">
                            <span className="block text-[15px] font-semibold">
                                {d.name || t('Name of the service')}
                            </span>
                            <span className="line-clamp-3 text-[13px] text-gray-600 dark:text-slate-400">
                                {d.description ||
                                    t('Description of the service')}
                            </span>
                        </span>
                    </div>
                </aside>
            </fieldset>
        </>
    );
}
