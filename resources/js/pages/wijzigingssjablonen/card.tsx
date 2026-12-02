import { useConfirm } from '@/components/confirm-dialog';
import { Head, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ArrowDown,
    ArrowUp,
    Plus,
    ThumbsUp,
    Trash2,
} from 'lucide-react';
import { Block, Row, input } from '@/components/card/form-bits';
import { OptionComplete } from '@/components/fields/inline-complete';
import { ArchivedBanner, useArchive } from '@/components/archive';
import { useIsActiveTab, useTab, useTabSave } from '@/components/operator/tabs';
import { RichEditor } from '@/components/rich-editor';
import { RefreshButton } from '@/components/refresh-button';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Opt = { value: number; label: string };
type Activity = {
    subject: string;
    kind: 'normal' | 'authorization';
    phase: 'request' | 'acceptance' | 'acc_eval' | 'progress' | 'evaluation';
    operator_group_id: number | null;
    offset_days: number;
    duration_days: number;
    after_previous: boolean;
    description?: string;
};
type Values = {
    name: string;
    kind: 'simple' | 'extended';
    change_type_id: number | null;
    category_id: number | null;
    subcategory_id: number | null;
    subject: string | null;
    request: string | null;
    evaluation: boolean;
    acceptance: boolean;
    operator_group_id: number | null;
    coordinator_id: number | null;
    description: string | null;
    activities: Activity[];
};
type Props = {
    template: {
        id: number;
        archived_at: string | null;
        archive_reason?: string | null;
    } | null;
    values: Values;
    options: {
        change_types: Opt[];
        categories: (Opt & { children: Opt[] })[];
        groups: Opt[];
        operators: Opt[];
    };
    canWrite: boolean;
    canRestore: boolean;
};

const PHASES = () =>
    [
        ['request', t('Request phase')],
        ['acceptance', t('Acceptance')],
        ['acc_eval', t('Acceptance evaluation')],
        ['progress', t('Execution')],
        ['evaluation', t('Evaluation')],
    ] as const;

/** Wijzigingssjabloon met vaste activiteiten per fase. */
export default function ChangeTemplateCard({
    template,
    values,
    options,
    canWrite,
    canRestore,
}: Props) {
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const isNew = !template;
    const active = useIsActiveTab();
    const form = useForm<Values>(values);
    const changes = useRealDirty(form.data, values);
    const d = form.data;
    const err = form.errors as Record<string, string>;

    useTab({
        title: isNew ? t('New change template') : d.name,
        subtitle: t('Change template'),
        icon: 'change',
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            const opts = {
                preserveScroll: true,
                onSuccess: () => (changes.markSaved(), resolve(true)),
                onError: () => resolve(false),
            };
            if (isNew) form.post('/wijzigingssjablonen', opts);
            else form.put(`/wijzigingssjablonen/${template.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active && canWrite,
    });
    useTabSave(save);

    const setAct = (i: number, patch: Partial<Activity>) =>
        form.setData(
            'activities',
            d.activities.map((a, j) => (j === i ? { ...a, ...patch } : a)),
        );
    const move = (i: number, delta: number) => {
        const next = [...d.activities];
        const j = i + delta;
        if (j < 0 || j >= next.length) return;
        [next[i], next[j]] = [next[j], next[i]];
        form.setData('activities', next);
    };
    const add = (kind: Activity['kind']) =>
        form.setData('activities', [
            ...d.activities,
            {
                subject: '',
                kind,
                phase:
                    d.kind === 'simple'
                        ? 'progress'
                        : kind === 'authorization'
                          ? 'request'
                          : 'progress',
                operator_group_id: d.operator_group_id,
                offset_days: 0,
                duration_days: 1,
                after_previous: d.activities.length > 0,
            },
        ]);
    const subs =
        options.categories.find((c) => c.value === d.category_id)?.children ??
        [];
    const cell = 'px-1.5 py-1';

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head title={d.name || t('New change template')} />
            <div className="flex flex-wrap items-center gap-3 px-6 pt-4">
                <h1 className="text-xl">
                    <span className="text-gray-600">
                        {t('Change template')}
                    </span>{' '}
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
                    {!isNew && <RefreshButton />}
                    {!isNew && canWrite && !template.archived_at && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                void archiveCard({
                                    title: t('Archive template'),
                                    url: `/wijzigingssjablonen/${template.id}/archiveren`,
                                })
                            }
                        >
                            <Archive /> {t('Archive')}
                        </Button>
                    )}
                </div>
            </div>
            <ArchivedBanner
                date={template?.archived_at ?? null}
                reason={template?.archive_reason}
                restoreUrl={`/wijzigingssjablonen/${template?.id}/herstellen`}
                canRestore={canRestore}
                what={t('This template')}
            />
            <fieldset
                disabled={!canWrite}
                className="space-y-5 px-6 py-5 text-[13px]"
            >
                <div className="grid gap-8 lg:grid-cols-2">
                    <div className="space-y-4">
                        <Block title={t('Template')}>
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
                            <Row label={t('Change type')}>
                                <span className="flex min-h-7 items-center gap-4">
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
                                                        form.setData('kind', k)
                                                    }
                                                />
                                                {k === 'simple'
                                                    ? t('Simple')
                                                    : t('Extended')}
                                            </label>
                                        ),
                                    )}
                                </span>
                            </Row>
                            {d.kind === 'extended' && (
                                <Row label={t('Acceptance')}>
                                    <label className="flex min-h-7 items-center gap-2">
                                        <Checkbox
                                            checked={d.acceptance}
                                            onCheckedChange={(v) =>
                                                form.setData(
                                                    'acceptance',
                                                    v === true,
                                                )
                                            }
                                        />{' '}
                                        {t('With acceptance phase')}
                                    </label>
                                </Row>
                            )}
                            {d.kind === 'extended' && (
                                <Row label={t('Evaluation')}>
                                    <label className="flex min-h-7 items-center gap-2">
                                        <Checkbox
                                            checked={d.evaluation}
                                            onCheckedChange={(v) =>
                                                form.setData(
                                                    'evaluation',
                                                    v === true,
                                                )
                                            }
                                        />{' '}
                                        {t('With evaluation phase')}
                                    </label>
                                </Row>
                            )}
                            <Row label={t('Description')}>
                                <textarea
                                    rows={2}
                                    className={cn(input, 'h-auto py-1')}
                                    value={d.description ?? ''}
                                    onChange={(e) =>
                                        form.setData(
                                            'description',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Row>
                        </Block>
                    </div>
                    <div className="space-y-4">
                        <Block title={t('Fills in on the change')}>
                            <Row label={t('Brief description')}>
                                <input
                                    className={input}
                                    value={d.subject ?? ''}
                                    onChange={(e) =>
                                        form.setData('subject', e.target.value)
                                    }
                                />
                            </Row>
                            <Row label={t('Type')}>
                                <OptionComplete
                                    value={d.change_type_id}
                                    options={options.change_types}
                                    onChange={(v) =>
                                        form.setData('change_type_id', v)
                                    }
                                    disabled={!canWrite}
                                />
                            </Row>
                            <Row label={t('Category')}>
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
                                />
                            </Row>
                            <Row label={t('Subcategory')}>
                                <OptionComplete
                                    value={d.subcategory_id}
                                    options={subs}
                                    onChange={(v) =>
                                        form.setData('subcategory_id', v)
                                    }
                                    disabled={!canWrite || !d.category_id}
                                />
                            </Row>
                            <Row label={t('Operator group')}>
                                <OptionComplete
                                    value={d.operator_group_id}
                                    options={options.groups}
                                    onChange={(v) =>
                                        form.setData('operator_group_id', v)
                                    }
                                    disabled={!canWrite}
                                />
                            </Row>
                            <Row label={t('Coordinator')}>
                                <OptionComplete
                                    value={d.coordinator_id}
                                    options={options.operators}
                                    onChange={(v) =>
                                        form.setData('coordinator_id', v)
                                    }
                                    disabled={!canWrite}
                                />
                            </Row>
                        </Block>
                    </div>
                </div>
                <section>
                    <h2 className="mb-2 text-sm font-bold">
                        {t('Request (prefilled)')}
                    </h2>
                    <RichEditor
                        value={d.request ?? ''}
                        onChange={(v) => form.setData('request', v)}
                        minHeight={90}
                        disabled={!canWrite}
                    />
                </section>
                <section>
                    <div className="mb-2 flex items-center gap-2">
                        <h2 className="text-sm font-bold">
                            {t('Activities')}
                        </h2>
                        <span className="text-[12px] text-gray-500">
                            {t(
                                'Created for a new change with this template, scheduled from the creation date.',
                            )}
                        </span>
                        {canWrite && (
                            <span className="ml-auto flex gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => add('normal')}
                                >
                                    <Plus /> {t('Activity')}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => add('authorization')}
                                >
                                    <ThumbsUp /> {t('Authorisation')}
                                </Button>
                            </span>
                        )}
                    </div>
                    <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                        <table className="w-full text-[13px]">
                            <thead className="bg-gray-100 text-left dark:bg-slate-800">
                                <tr>
                                    <th className={cn(cell, 'w-8')} />
                                    <th className={cell}>{t('Brief description')}</th>
                                    <th className={cn(cell, 'w-32')}>{t('Type')}</th>
                                    {d.kind === 'extended' && (
                                        <th className={cn(cell, 'w-36')}>
                                            {t('Phase')}
                                        </th>
                                    )}
                                    <th className={cn(cell, 'w-52')}>
                                        {t('Operator group')}
                                    </th>
                                    <th className={cn(cell, 'w-24')}>
                                        {t('Start after (days)')}
                                    </th>
                                    <th className={cn(cell, 'w-20')}>
                                        {t('Duration (days)')}
                                    </th>
                                    <th className={cn(cell, 'w-24')}>
                                        {t('After previous')}
                                    </th>
                                    <th className={cn(cell, 'w-24')} />
                                </tr>
                            </thead>
                            <tbody>
                                {d.activities.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={9}
                                            className="px-2 py-3 text-gray-500"
                                        >
                                            {t('No activities yet.')}
                                        </td>
                                    </tr>
                                )}
                                {d.activities.map((a, i) => (
                                    <tr
                                        key={i}
                                        className="border-t border-gray-200 dark:border-slate-800"
                                    >
                                        <td
                                            className={cn(
                                                cell,
                                                'text-gray-400 tabular-nums',
                                            )}
                                        >
                                            {i + 1}
                                        </td>
                                        <td className={cell}>
                                            <input
                                                className={cn(
                                                    input,
                                                    err[
                                                        `activities.${i}.subject`
                                                    ] && 'border-red-400',
                                                )}
                                                value={a.subject}
                                                onChange={(e) =>
                                                    setAct(i, {
                                                        subject: e.target.value,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td className={cell}>
                                            <select
                                                className={input}
                                                value={a.kind}
                                                onChange={(e) =>
                                                    setAct(i, {
                                                        kind: e.target
                                                            .value as Activity['kind'],
                                                    })
                                                }
                                            >
                                                <option value="normal">
                                                    {t('Activity')}
                                                </option>
                                                <option value="authorization">
                                                    {t('Authorisation')}
                                                </option>
                                            </select>
                                        </td>
                                        {d.kind === 'extended' && (
                                            <td className={cell}>
                                                <select
                                                    className={input}
                                                    value={a.phase}
                                                    onChange={(e) =>
                                                        setAct(i, {
                                                            phase: e.target
                                                                .value as Activity['phase'],
                                                        })
                                                    }
                                                >
                                                    {PHASES().filter(
                                                        ([p]) =>
                                                            (p !==
                                                                'evaluation' ||
                                                                d.evaluation) &&
                                                            ((p !==
                                                                'acceptance' &&
                                                                p !==
                                                                    'acc_eval') ||
                                                                d.acceptance),
                                                    ).map(([p, l]) => (
                                                        <option
                                                            key={p}
                                                            value={p}
                                                        >
                                                            {l}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                        )}
                                        <td className={cell}>
                                            <OptionComplete
                                                value={a.operator_group_id}
                                                options={options.groups}
                                                onChange={(v) =>
                                                    setAct(i, {
                                                        operator_group_id: v,
                                                    })
                                                }
                                                disabled={!canWrite}
                                            />
                                        </td>
                                        <td className={cell}>
                                            <input
                                                type="number"
                                                min={0}
                                                className={cn(
                                                    input,
                                                    'text-right',
                                                )}
                                                value={a.offset_days}
                                                onChange={(e) =>
                                                    setAct(i, {
                                                        offset_days:
                                                            Number(
                                                                e.target.value,
                                                            ) || 0,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td className={cell}>
                                            <input
                                                type="number"
                                                min={0}
                                                className={cn(
                                                    input,
                                                    'text-right',
                                                )}
                                                value={a.duration_days}
                                                onChange={(e) =>
                                                    setAct(i, {
                                                        duration_days:
                                                            Number(
                                                                e.target.value,
                                                            ) || 0,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td className={cn(cell, 'text-center')}>
                                            <Checkbox
                                                checked={a.after_previous}
                                                disabled={i === 0}
                                                onCheckedChange={(v) =>
                                                    setAct(i, {
                                                        after_previous:
                                                            v === true,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td
                                            className={cn(
                                                cell,
                                                'whitespace-nowrap',
                                            )}
                                        >
                                            <button
                                                type="button"
                                                title={t('Move up')}
                                                className="rounded p-1 text-gray-500 hover:bg-gray-100"
                                                onClick={() => move(i, -1)}
                                            >
                                                <ArrowUp className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                title={t('Move down')}
                                                className="rounded p-1 text-gray-500 hover:bg-gray-100"
                                                onClick={() => move(i, 1)}
                                            >
                                                <ArrowDown className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                title={t('Delete')}
                                                className="rounded p-1 text-gray-500 hover:bg-gray-100"
                                                onClick={() =>
                                                    form.setData(
                                                        'activities',
                                                        d.activities.filter(
                                                            (_, j) => j !== i,
                                                        ),
                                                    )
                                                }
                                            >
                                                <Trash2 className="size-3.5" />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {Object.keys(err).some((k) =>
                        k.startsWith('activities.'),
                    ) && (
                        <p className="mt-1 text-[12px] text-red-600">
                            {t('Every activity needs a brief description.')}
                        </p>
                    )}
                </section>
            </fieldset>
        </>
    );
}
