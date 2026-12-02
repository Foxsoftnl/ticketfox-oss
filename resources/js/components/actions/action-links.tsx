import { router } from '@inertiajs/react';
import { GripVertical, Link2, Search, Settings2, Unlink } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConditionsEditor } from '@/components/actions/conditions-editor';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import type {
    Cond,
    ConditionEditorData,
} from '@/components/actions/conditions-editor';
import { useConfirm } from '@/components/confirm-dialog';
import { LinkDialog } from '@/components/link-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

import { t, tc } from '@/lib/i18n';
export type ActionLinkRow = {
    id: number;
    name: string;
    active: boolean;
    lines: number[];
    /** Onderwerp (mailactie) of soort (gebeurtenis) */
    detail: string;
    event_id: number;
    action_id: number;
    match: string;
    conditions: Cond[];
    summary: string | null;
    /** Onderwerp van de gebeurtenis: melding of asset (bepaalt de kenmerken in de voorwaarde) */
    subject?: string;
    /** Door een behandelaar: review (tabblad) | ask (eerst vragen) | send (direct) | skip (niet) */
    operator_mode: string;
    /** Automatisch (portaal, mailimport, planner): send | skip */
    auto_mode: string;
};

const OPERATOR_MODES = () => [
    {
        value: 'review',
        label: t('Open tab to check and send'),
        short: t('Tab'),
    },
    {
        value: 'ask',
        label: t('First ask whether the email should be sent'),
        short: t('Ask first'),
    },
    { value: 'send', label: t('Send immediately'), short: t('Immediately') },
    { value: 'skip', label: t('Do not send'), short: t('Not') },
];
const AUTO_MODES = () => [
    { value: 'send', label: t('Send immediately'), short: t('Immediately') },
    { value: 'skip', label: t('Do not send'), short: t('Not') },
];
const short = (list: ReturnType<typeof AUTO_MODES>, v: string) =>
    list.find((m) => m.value === v)?.short ?? v;

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/**
 * Koppelingen gebeurtenis ↔ mailactie als tabblad (in plaats van vinkjes): zoeken in de lijst, koppelen via het
 * koppelvenster, per koppeling een ALS-voorwaarde ("alleen als prioriteit P1 is"), ontkoppelen en (bij een
 * gebeurtenis) de volgorde slepen. Wordt direct opgeslagen.
 */
export function ActionLinks({
    kind,
    ownerId,
    rows,
    editors,
    canWrite,
}: {
    /** 'actions' = mailacties van een gebeurtenis; 'events' = gebeurtenissen van een mailactie */
    kind: 'actions' | 'events';
    ownerId: number;
    rows: ActionLinkRow[];
    /** Voorwaarden-editor per onderwerp (ticket/asset) */
    editors: Record<string, ConditionEditorData>;
    canWrite: boolean;
}) {
    const { ask, dialog } = useConfirm();
    const [q, setQ] = useState('');
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<ActionLinkRow | null>(null);
    const [list, setList] = useState(rows);
    const [drag, setDrag] = useState<number | null>(null);
    useEffect(() => setList(rows), [rows]);
    const isActions = kind === 'actions';
    const shown = list.filter((r) =>
        `${r.name} ${r.detail} ${r.summary ?? ''}`
            .toLowerCase()
            .includes(q.trim().toLowerCase()),
    );
    const url = (r: ActionLinkRow) =>
        `/actiebeheer/gebeurtenissen/${r.event_id}/mailacties/${r.action_id}`;

    const drop = () => {
        setDrag(null);
        if (!isActions) return;
        const ids = list.map((r) => r.id);
        if (ids.join() !== rows.map((r) => r.id).join())
            router.post(
                `/actiebeheer/gebeurtenissen/${ownerId}/mailacties/volgorde`,
                { ids },
                { preserveScroll: true, preserveState: true },
            );
    };

    return (
        <div className="space-y-3">
            {dialog}
            <div className="flex flex-wrap items-center gap-2">
                <div className="relative w-72">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-gray-400" />
                    <input
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder={
                            isActions
                                ? t('Search linked mail actions')
                                : t('Search linked triggers')
                        }
                        className="h-8 w-full rounded border border-gray-300 bg-white pr-2 pl-8 text-[13px] dark:border-slate-600 dark:bg-slate-900"
                    />
                </div>
                <span className="text-gray-500">
                    {isActions
                        ? tc(':count mail action|:count mail actions', list.length)
                        : tc(':count trigger|:count triggers', list.length)}
                </span>
                {canWrite && (
                    <Button
                        size="sm"
                        className="ml-auto"
                        onClick={() => setAdding(true)}
                    >
                        <Link2 /> {t('Link')}
                    </Button>
                )}
            </div>

            {list.length === 0 ? (
                <p className="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500 dark:border-slate-700">
                    {isActions
                        ? t('No mail actions yet. Click Link to attach emails to this trigger.')
                        : t('This mail action is not attached to any trigger yet.')}
                </p>
            ) : (
                <table className="w-full border-collapse text-[13px]">
                    <thead>
                        <tr className="border-b border-gray-300 text-left text-[12px] text-gray-500 dark:border-slate-700">
                            {isActions && canWrite && <th className="w-6" />}
                            <th className="py-1.5 pr-3 font-medium">{t('Name')}</th>
                            <th className="py-1.5 pr-3 font-medium">
                                {isActions ? t('Subject') : t('Type')}
                            </th>
                            <th className="py-1.5 pr-3 font-medium">{t('Line')}</th>
                            <th className="py-1.5 pr-3 font-medium">
                                {t('Only if (IF)')}
                            </th>
                            <th className="py-1.5 pr-3 font-medium">
                                {t('Send')}
                            </th>
                            <th className="w-40" />
                        </tr>
                    </thead>
                    <tbody>
                        {shown.map((r) => (
                            <tr
                                key={r.id}
                                draggable={isActions && canWrite && !q}
                                onDragStart={() => setDrag(r.id)}
                                onDragOver={(e) => {
                                    e.preventDefault();
                                    if (drag === null || drag === r.id) return;
                                    const from = list.findIndex(
                                        (x) => x.id === drag,
                                    );
                                    const to = list.findIndex(
                                        (x) => x.id === r.id,
                                    );
                                    const next = [...list];
                                    next.splice(to, 0, next.splice(from, 1)[0]);
                                    setList(next);
                                }}
                                onDragEnd={drop}
                                className={cn(
                                    'group border-b border-gray-200 dark:border-slate-800',
                                    !r.active && 'text-gray-400',
                                    drag === r.id && 'opacity-40',
                                )}
                            >
                                {isActions && canWrite && (
                                    <td className="cursor-grab text-gray-400">
                                        <GripVertical className="size-3.5" />
                                    </td>
                                )}
                                <td className="py-1.5 pr-3">
                                    <button
                                        type="button"
                                        className="text-left font-medium text-primary hover:underline"
                                        onClick={() =>
                                            open(
                                                isActions
                                                    ? `/actiebeheer/acties/${r.id}`
                                                    : `/actiebeheer/gebeurtenissen/${r.id}`,
                                            )
                                        }
                                    >
                                        {r.name}
                                    </button>
                                    {!r.active && (
                                        <span className="ml-1 text-[11px]">
                                            {t('(not active)')}
                                        </span>
                                    )}
                                </td>
                                <td className="max-w-64 truncate py-1.5 pr-3 text-gray-600 dark:text-slate-400">
                                    {r.detail}
                                </td>
                                <td className="py-1.5 pr-3 whitespace-nowrap">
                                    {r.lines
                                        .map((l) => (l === 2 ? t('2nd') : t('1st')))
                                        .join(' + ')}
                                </td>
                                <td className="py-1.5 pr-3">
                                    {r.summary ? (
                                        <span className="rounded bg-amber-50 px-1.5 py-0.5 text-[12px] text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                                            {r.summary}
                                        </span>
                                    ) : (
                                        <span className="text-gray-400">
                                            {t('Always')}
                                        </span>
                                    )}
                                </td>
                                <td className="py-1.5 pr-3 whitespace-nowrap text-gray-600 dark:text-slate-400">
                                    {(r.subject ?? 'ticket') === 'asset' ? (
                                        r.auto_mode === 'skip' ? (
                                            t('Not')
                                        ) : (
                                            t('Immediately')
                                        )
                                    ) : (
                                        <>
                                            {t('Operator:')}{' '}
                                            {short(
                                                OPERATOR_MODES(),
                                                r.operator_mode,
                                            )}{' '}
                                            · {t('Automatic:')}{' '}
                                            {short(AUTO_MODES(), r.auto_mode)}
                                        </>
                                    )}
                                </td>
                                <td className="py-1.5 text-right whitespace-nowrap">
                                    {canWrite && (
                                        <span className="invisible inline-flex gap-1 group-hover:visible">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                title={t('How and when this email is sent')}
                                                onClick={() => setEditing(r)}
                                            >
                                                <Settings2 /> {t('Configure')}
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                title={t('Unlink')}
                                                onClick={async () =>
                                                    (await ask({
                                                        title: t('Delete link?'),
                                                        message:
                                                            t('The mail action and the trigger themselves remain.'),
                                                        confirmLabel:
                                                            t('Unlink'),
                                                        destructive: true,
                                                    })) &&
                                                    router.delete(url(r), {
                                                        preserveScroll: true,
                                                    })
                                                }
                                            >
                                                <Unlink />
                                            </Button>
                                        </span>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
            {isActions && list.length > 1 && canWrite && (
                <p className="text-[12px] text-gray-500">
                    {t('Drag to change the order: the emails go out in this order.')}
                </p>
            )}

            <LinkDialog
                open={adding}
                onOpenChange={setAdding}
                title={
                    isActions
                        ? t('Link mail actions')
                        : t('Link triggers')
                }
                resource={isActions ? 'acties' : 'gebeurtenissen'}
                endpoint={`/actiebeheer/zoek/${isActions ? 'acties' : 'gebeurtenissen'}`}
                exclude={list.map((r) => r.id)}
                onLink={(ids) =>
                    router.post(
                        isActions
                            ? `/actiebeheer/gebeurtenissen/${ownerId}/mailacties`
                            : `/actiebeheer/acties/${ownerId}/gebeurtenissen`,
                        { ids },
                        {
                            preserveScroll: true,
                            onSuccess: () => setAdding(false),
                        },
                    )
                }
            />
            {editing && (
                <LinkConditionDialog
                    row={editing}
                    editor={
                        editors[editing.subject ?? 'ticket'] ?? editors.ticket
                    }
                    canWrite={canWrite}
                    onClose={() => setEditing(null)}
                    onSave={(data) =>
                        router.put(url(editing), data, {
                            preserveScroll: true,
                            onSuccess: () => setEditing(null),
                        })
                    }
                />
            )}
        </div>
    );
}

type LinkSettings = {
    match: string;
    conditions: Cond[];
    operator_mode: string;
    auto_mode: string;
};

function LinkConditionDialog({
    row,
    editor,
    canWrite,
    onClose,
    onSave,
}: {
    row: ActionLinkRow;
    editor: ConditionEditorData;
    canWrite: boolean;
    onClose: () => void;
    onSave: (data: LinkSettings) => void;
}) {
    const [data, setData] = useState<LinkSettings>({
        match: row.match,
        conditions: row.conditions,
        operator_mode: row.operator_mode,
        auto_mode: row.auto_mode,
    });
    const isAsset = (row.subject ?? 'ticket') === 'asset';
    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>{row.name}</DialogTitle>
                </DialogHeader>
                <fieldset
                    disabled={!canWrite}
                    className="space-y-5 text-[13px]"
                >
                    <section className="space-y-2">
                        <h3 className="font-bold">{t('Send')}</h3>
                        <div className="grid grid-cols-[200px_minmax(0,1fr)] items-center gap-2">
                            {!isAsset && (
                                <>
                                    <span>{t('By an operator')}</span>
                                    <ValueOptionComplete
                                        value={data.operator_mode}
                                        options={OPERATOR_MODES()}
                                        onChange={(v) =>
                                            setData({
                                                ...data,
                                                operator_mode: v ?? 'review',
                                            })
                                        }
                                    />
                                </>
                            )}
                            <span>
                                {isAsset
                                    ? t('On this trigger')
                                    : t('Automatic (portal, mail import, scheduler)')}
                            </span>
                            <ValueOptionComplete
                                value={data.auto_mode}
                                options={AUTO_MODES()}
                                onChange={(v) =>
                                    setData({ ...data, auto_mode: v ?? 'send' })
                                }
                            />
                        </div>
                    </section>
                    <section className="space-y-2">
                        <h3 className="font-bold">
                            {t('Only if (IF condition)')}
                        </h3>
                        <ConditionsEditor
                            match={data.match}
                            conditions={data.conditions}
                            onChange={(match, conditions) =>
                                setData({ ...data, match, conditions })
                            }
                            editor={editor}
                            canWrite={canWrite}
                            intro={t('Send this email if')}
                            empty={t('No condition: this email always goes with the trigger.')}
                        />
                    </section>
                </fieldset>
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    {canWrite && (
                        <Button onClick={() => onSave(data)}>{t('Save')}</Button>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
