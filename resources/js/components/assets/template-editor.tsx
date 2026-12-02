import { router, useForm } from '@inertiajs/react';
import {
    Asterisk,
    Check,
    GripVertical,
    History,
    Link2,
    Pencil,
    Plus,
    Search,
    Table2,
    Ticket,
    Trash2,
    UserRound,
} from 'lucide-react';
import React, { useEffect, useMemo, useState } from 'react';
import { ASSET_ICON_GROUPS, AssetIcon } from '@/components/asset-icon';
import { DatasetTable } from '@/components/assets/dataset-table';
import type { Dataset, DatasetColumn } from '@/components/assets/dataset-table';
import { TextOptionComplete } from '@/components/fields/inline-complete';
import { useIsActiveTab, useTab, useTabSave } from '@/components/operator/tabs';
import { UnsavedDialog } from '@/components/unsaved-dialog';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type LibField = {
    key: string;
    label: string;
    type: string;
    options: string[];
    max_length: number | null;
    /** null = niet uniek, 'type' = binnen dit sjabloon, 'all' = over alle sjablonen */
    unique: 'type' | 'all' | null;
    used_in: string[];
};
type BlockField = { key: string; required: boolean };
type Kind =
    | 'fields'
    | 'general'
    | 'notes'
    | 'assignments'
    | 'relations'
    | 'history'
    | 'dataset';
type Column = 'left' | 'right';
type Block = {
    kind?: Kind;
    column?: Column;
    title: string;
    fields: BlockField[];
    /** Alleen bij kind 'dataset': de (herbruikbare) dataset; negatief = nieuw, nog niet gepubliceerd */
    dataset_id?: number | null;
};
/** Blokken die meerdere keren op een kaart kunnen; de rest (Toewijzingen, Relaties, …) maar één keer. */
const REPEATABLE: Kind[] = ['fields', 'dataset'];
export type LayoutColumns = 'single' | 'wide-narrow' | 'equal' | 'narrow-wide';
const kindOf = (b: Block): Kind => b.kind ?? 'fields';
const colOf = (b: Block): Column => b.column ?? 'left';
/** Widgets die je in de ontwerpmodus kunt verwijderen en weer toevoegen (Algemeen blijft altijd). */
export const WIDGETS = (): Record<
    Exclude<Kind, 'fields' | 'dataset'>,
    { title: string; text: string; icon: typeof UserRound }
> => ({
    general: { title: t('General'), text: '', icon: UserRound },
    assignments: {
        title: t('Assignments'),
        text: t('Assignments appear here.'),
        icon: UserRound,
    },
    relations: {
        title: t('Relations'),
        text: t('Linked assets appear here.'),
        icon: Link2,
    },
    history: {
        title: t('History'),
        text: t('Tickets and history records appear here.'),
        icon: History,
    },
    notes: {
        title: t('Asset notes'),
        text: t('Free text field for notes.'),
        icon: Pencil,
    },
});
export const COLUMN_CLASSES: Record<LayoutColumns, string> = {
    single: 'grid-cols-1',
    'wide-narrow': 'xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]',
    equal: 'xl:grid-cols-2',
    'narrow-wide': 'xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]',
};
export type DesignerData = {
    type: {
        id: number;
        name: string;
        icon: string;
        archived: boolean;
        number_prefix: string;
        number_length: number;
        number_next: number;
        auto_number: boolean;
        summary_fields: string[];
        /** Samenvatting als tekst met {veld}-codes, bv. "SN: {serienummer} - {model}" */
        summary_template: string;
        /** Omschrijving in de selfserviceportal (Mijn objecten), ook met {veld}-codes */
        portal_template?: string;
        /** Dit assettype niet weergeven in de selfserviceportal */
        portal_hidden?: boolean;
        layout: Block[];
        layout_columns: LayoutColumns;
    };
    fields: LibField[];
    fieldTypes: { value: string; label: string }[];
    datasets: (Dataset & { used_in: string[] })[];
    columnTypes: { value: string; label: string }[];
};

const input =
    'h-7 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900';
/** Waarden van een opzoeklijst: één per regel, lege regels weg. */
const splitOptions = (text: string) =>
    text
        .split('\n')
        .map((o) => o.trim())
        .filter(Boolean);

const DRAG_FIELD = 'application/x-tf-tplfield';
const DRAG_BLOCK = 'application/x-tf-tplblock';

export function numberExample(prefix: string, length: number, next: number) {
    const d = new Date();
    const p = prefix
        .replace('{YYYY}', String(d.getFullYear()))
        .replace('{YY}', String(d.getFullYear()).slice(2))
        .replace('{MM}', String(d.getMonth() + 1).padStart(2, '0'));
    return p + String(next).padStart(length, '0');
}

/** Witte kaart: kop met titel + acties, inhoud eronder. */
export function Card({
    title,
    actions,
    right,
    children,
    className,
}: {
    title: React.ReactNode;
    actions?: React.ReactNode;
    right?: React.ReactNode;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <section
            className={cn(
                'rounded-sm bg-white shadow-[0_1px_3px_rgba(0,0,0,0.12)] dark:bg-slate-900 dark:shadow-none dark:ring-1 dark:ring-slate-700',
                className,
            )}
        >
            <header className="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-200 px-5 py-2.5 dark:border-slate-700">
                <h2 className="text-[14px] font-bold">{title}</h2>
                {actions && (
                    <div className="flex flex-wrap items-center gap-x-4 border-l border-gray-300 pl-4 text-[13px] dark:border-slate-600">
                        {actions}
                    </div>
                )}
                {right && (
                    <div className="ml-auto flex items-center gap-2">
                        {right}
                    </div>
                )}
            </header>
            <div className="px-5 py-4">{children}</div>
        </section>
    );
}

export function LinkBtn({
    children,
    onClick,
    disabled,
}: {
    children: React.ReactNode;
    onClick?: () => void;
    disabled?: boolean;
}) {
    return (
        <button
            type="button"
            disabled={disabled}
            onClick={onClick}
            className={cn(
                'text-primary hover:underline disabled:cursor-default disabled:text-gray-300 disabled:no-underline dark:disabled:text-slate-600',
            )}
        >
            {children}
        </button>
    );
}

/**
 * Ontwerpmodus: het sjabloon van een middelsoort bewerken in de vorm van de assetkaart.
 * Blokken en velden slepen, ✱ = verplicht, veld toevoegen (bestaand of nieuw), icoon/nummering/samenvatting, publiceren.
 */
export function TemplateEditor({
    data,
    canWrite,
    onClose,
    onDirtyChange,
    saveRef,
}: {
    data: DesignerData;
    canWrite: boolean;
    onClose?: () => void;
    onDirtyChange?: (dirty: boolean) => void;
    /** Ouder kan via deze ref opslaan (bv. bij wisselen van middelsoort). */
    saveRef?: React.MutableRefObject<(() => Promise<boolean>) | null>;
}) {
    const active = useIsActiveTab();
    const [confirmClose, setConfirmClose] = useState(false);
    const tpl = data.type;
    const initial = {
        name: tpl.name,
        icon: tpl.icon,
        number_prefix: tpl.number_prefix,
        number_length: tpl.number_length,
        number_next: tpl.number_next,
        auto_number: tpl.auto_number,
        summary_fields: tpl.summary_fields,
        summary_template:
            tpl.summary_template ??
            tpl.summary_fields.map((k) => `{${k}}`).join(' '),
        portal_template: tpl.portal_template ?? '',
        portal_hidden: tpl.portal_hidden ?? false,
        layout: tpl.layout,
        layout_columns: tpl.layout_columns ?? 'equal',
        // Datasets op deze kaart (kolommen bewerk je hier; gelden voor alle sjablonen met die dataset)
        datasets: (data.datasets ?? [])
            .filter((d) =>
                tpl.layout.some(
                    (b) => b.kind === 'dataset' && b.dataset_id === d.id,
                ),
            )
            .map(({ id, name, columns }) => ({ id, name, columns })),
    };
    const form = useForm(initial);
    const [summaryOpen, setSummaryOpen] = useState(false);
    const [portalOpen, setPortalOpen] = useState(false);
    const [colEdit, setColEdit] = useState<{
        ds: number;
        index: number | null;
    } | null>(null);
    const datasetOf = (id: number | null | undefined) =>
        form.data.datasets.find((d) => d.id === id);
    const setDataset = (id: number, next: Dataset | null) =>
        form.setData(
            'datasets',
            next
                ? form.data.datasets.map((d) => (d.id === id ? next : d))
                : form.data.datasets.filter((d) => d.id !== id),
        );
    /** Blok toevoegen vanuit het menu (nieuw of bestaande dataset). */
    const addBlock = (kind: Kind, col: Column, reuse?: Dataset) => {
        if (kind === 'dataset') {
            const ds: Dataset = reuse ?? {
                id: Math.min(0, ...form.data.datasets.map((d) => d.id)) - 1,
                name: t('Dataset'),
                columns: [],
            };
            form.setData({
                ...form.data,
                datasets: [...form.data.datasets, ds],
                layout: [
                    ...form.data.layout,
                    {
                        kind: 'dataset',
                        column: col,
                        title: ds.name,
                        fields: [],
                        dataset_id: ds.id,
                    },
                ],
            });
            return;
        }
        setLayout([
            ...form.data.layout,
            {
                kind,
                column: col,
                title:
                    kind === 'fields'
                        ? t('New block')
                        : WIDGETS()[kind as Exclude<Kind, 'fields' | 'dataset'>]
                              .title,
                fields: [],
            },
        ]);
    };
    const changes = useRealDirty(form.data, initial);
    // Tab sluiten met wijzigingen → Opslaan / Weggooien / Annuleren
    useTab({ dirty: changes.dirty });
    useEffect(
        () => onDirtyChange?.(changes.dirty),
        [changes.dirty, onDirtyChange],
    );
    const byKey = useMemo(
        () => Object.fromEntries(data.fields.map((f) => [f.key, f])),
        [data.fields],
    );
    const usedKeys = form.data.layout.flatMap((b) =>
        b.fields.map((f) => f.key),
    );
    const [selected, setSelected] = useState<{
        block: number;
        field: number;
    } | null>(null);
    const [renaming, setRenaming] = useState<number | 'type' | null>(null);
    const [dialog, setDialog] = useState<
        null | 'icon' | 'number' | { addTo: number } | { edit: LibField }
    >(null);

    const publish = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (!canWrite) return resolve(false);
            form.put(`/assets/sjablonen/${tpl.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    changes.markSaved();
                    resolve(true);
                },
                onError: () => resolve(false),
            });
        });
    useShortcut('ctrl+s', () => void publish(), { enabled: active });
    if (saveRef) saveRef.current = publish;
    useTabSave(publish);

    const setLayout = (layout: Block[]) => form.setData('layout', layout);
    const move = <T,>(arr: T[], from: number, to: number) => {
        const next = [...arr];
        const [x] = next.splice(from, 1);
        next.splice(Math.max(0, Math.min(to, next.length)), 0, x);
        return next;
    };
    /** Blok/widget verslepen: neemt de kolom over van het item waarop je loslaat (of de kolom zelf). */
    const moveBlock = (from: number, to: number, column: Column) => {
        const next = [...form.data.layout];
        const [x] = next.splice(from, 1);
        const at = from < to ? to - 1 : to;
        next.splice(Math.max(0, Math.min(at, next.length)), 0, {
            ...x,
            // Eén kolom: de kolomkeuze bewaren voor als je later weer twee kolommen kiest
            column: form.data.layout_columns === 'single' ? colOf(x) : column,
        });
        // Algemeen staat altijd linksboven
        const g = next.findIndex((b) => kindOf(b) === 'general');
        if (g > 0) next.unshift({ ...next.splice(g, 1)[0], column: 'left' });
        setLayout(next);
        setSelected(null);
    };
    // Live slepen: opgepakt blok half doorzichtig, lijn waar het terechtkomt (boven/onder een blok of onderaan een kolom)
    const [dragging, setDragging] = useState<number | null>(null);
    const [over, setOver] = useState<{
        anchor: number;
        pos: 'before' | 'after' | 'end';
        column: Column;
    } | null>(null);
    const endDrag = () => {
        setDragging(null);
        setOver(null);
    };
    const finishDrop = (e: React.DragEvent) => {
        if (!e.dataTransfer.types.includes(DRAG_BLOCK)) return false;
        e.preventDefault();
        e.stopPropagation();
        const from = dragging ?? Number(e.dataTransfer.getData(DRAG_BLOCK));
        if (over && !Number.isNaN(from)) {
            const to =
                over.pos === 'end'
                    ? form.data.layout.length
                    : over.pos === 'before'
                      ? over.anchor
                      : over.anchor + 1;
            moveBlock(from, to, over.column);
        }
        endDrag();
        return true;
    };
    const shell = (bi: number, col: Column) => ({
        onDragOver: (e: React.DragEvent<HTMLDivElement>) => {
            if (!e.dataTransfer.types.includes(DRAG_BLOCK)) return;
            e.preventDefault();
            e.stopPropagation();
            const r = e.currentTarget.getBoundingClientRect();
            const pos = e.clientY < r.top + r.height / 2 ? 'before' : 'after';
            if (over?.anchor !== bi || over.pos !== pos || over.column !== col)
                setOver({ anchor: bi, pos, column: col });
        },
        onDrop: (e: React.DragEvent) => void finishDrop(e),
        className: cn(
            'relative transition-opacity',
            dragging === bi && 'opacity-40',
        ),
        'data-tpl-item': '',
    });
    const marker = (bi: number) =>
        over?.anchor === bi &&
        dragging !== null && (
            <div
                className={cn(
                    'pointer-events-none absolute right-0 left-0 z-10 h-1 rounded-full bg-primary',
                    over.pos === 'before' ? '-top-3.5' : '-bottom-3.5',
                )}
            />
        );
    const grip = (bi: number) =>
        canWrite && (
            <span
                draggable
                onDragStart={(e) => {
                    e.dataTransfer.setData(DRAG_BLOCK, String(bi));
                    e.dataTransfer.effectAllowed = 'move';
                    const card = e.currentTarget.closest('section');
                    if (card) e.dataTransfer.setDragImage(card, 24, 20);
                    setDragging(bi);
                }}
                onDragEnd={endDrag}
                title={t('Drag (also to the other column)')}
                className="cursor-grab p-1 text-gray-500"
            >
                <GripVertical className="size-4" />
            </span>
        );
    const moveField = (
        from: { block: number; field: number },
        toBlock: number,
        toIndex: number,
    ) => {
        const layout = form.data.layout.map((b) => ({
            ...b,
            fields: [...b.fields],
        }));
        const [f] = layout[from.block].fields.splice(from.field, 1);
        const idx =
            from.block === toBlock && from.field < toIndex
                ? toIndex - 1
                : toIndex;
        layout[toBlock].fields.splice(
            Math.max(0, Math.min(idx, layout[toBlock].fields.length)),
            0,
            f,
        );
        setLayout(layout);
        setSelected(null);
    };
    const dropOn = (e: React.DragEvent, block: number, index: number) => {
        const f = e.dataTransfer.getData(DRAG_FIELD);
        if (f) {
            e.preventDefault();
            e.stopPropagation();
            moveField(JSON.parse(f), block, index);
        }
    };
    const sel = selected
        ? form.data.layout[selected.block]?.fields[selected.field]
        : null;

    return (
        <div className="px-6 pt-4 pb-6">
            {/* Kop */}
            <div className="mb-4 flex flex-wrap items-center gap-3">
                <h1 className="flex items-center gap-2 text-[26px]">
                    {renaming === 'type' ? (
                        <input
                            autoFocus
                            className={cn(input, 'h-9 w-72 text-[20px]')}
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            onBlur={() => setRenaming(null)}
                            onKeyDown={(e) =>
                                e.key === 'Enter' && setRenaming(null)
                            }
                        />
                    ) : (
                        <span>{form.data.name}</span>
                    )}
                    {canWrite && renaming !== 'type' && (
                        <button
                            type="button"
                            title={t('Change name')}
                            onClick={() => setRenaming('type')}
                            className="rounded-full border border-gray-400 p-0.5 text-gray-500 hover:text-primary"
                        >
                            <Pencil className="size-3" />
                        </button>
                    )}
                    <span className="font-semibold">{t('Template')}</span>
                </h1>
                <div className="ml-auto flex items-center gap-2">
                    {canWrite && (
                        <div
                            className="tf-button-group flex"
                            role="group"
                            aria-label={t('Column ratio')}
                        >
                            {(
                                [
                                    ['single', t('One column'), 'w-full', 'hidden'],
                                    [
                                        'wide-narrow',
                                        t('Wide left, narrow right'),
                                        'w-[70%]',
                                        'w-[30%]',
                                    ],
                                    [
                                        'equal',
                                        t('Two equal columns'),
                                        'w-1/2',
                                        'w-1/2',
                                    ],
                                    [
                                        'narrow-wide',
                                        t('Narrow left, wide right'),
                                        'w-[30%]',
                                        'w-[70%]',
                                    ],
                                ] as const
                            ).map(([value, title, l, r]) => (
                                <button
                                    key={value}
                                    type="button"
                                    title={title}
                                    onClick={() =>
                                        form.setData('layout_columns', value)
                                    }
                                    className={cn(
                                        'flex h-9 w-10 items-center justify-center border border-gray-300 first:rounded-l-md last:rounded-r-md dark:border-slate-600',
                                        form.data.layout_columns === value
                                            ? 'bg-gray-200 dark:bg-slate-700'
                                            : 'bg-white hover:bg-gray-50 dark:bg-slate-900',
                                    )}
                                >
                                    <span className="flex h-4 w-5 gap-0.5">
                                        <span
                                            className={cn(
                                                'h-full rounded-[1px] bg-gray-600 dark:bg-slate-300',
                                                l,
                                            )}
                                        />
                                        <span
                                            className={cn(
                                                'h-full rounded-[1px] bg-gray-600 dark:bg-slate-300',
                                                r,
                                            )}
                                        />
                                    </span>
                                </button>
                            ))}
                        </div>
                    )}
                    {onClose && (
                        <Button
                            onClick={() =>
                                changes.dirty
                                    ? setConfirmClose(true)
                                    : onClose()
                            }
                            className="bg-teal-600 text-white hover:bg-teal-700"
                        >
                            {t('Close design mode')}
                        </Button>
                    )}
                    {canWrite && (
                        <SaveButton
                            dirty={changes.dirty}
                            processing={form.processing}
                            onClick={() => void publish()}
                        />
                    )}
                </div>
            </div>
            {Object.values(form.errors).length > 0 && (
                <div className="mb-3 rounded border border-red-300 bg-red-50 px-3 py-2 text-[13px] text-red-700">
                    {Object.values(form.errors)[0]}
                </div>
            )}

            <div
                className={cn(
                    'grid items-start gap-6',
                    COLUMN_CLASSES[form.data.layout_columns],
                )}
            >
                {(form.data.layout_columns === 'single'
                    ? (['left'] as const)
                    : (['left', 'right'] as const)
                ).map((col) => (
                    <div
                        key={col}
                        className={cn(
                            'min-h-32 space-y-6 rounded-md',
                            over?.pos === 'end' &&
                                over.column === col &&
                                'outline-2 outline-offset-4 outline-primary outline-dashed',
                        )}
                        onDragOver={(e) => {
                            if (!e.dataTransfer.types.includes(DRAG_BLOCK))
                                return;
                            e.preventDefault();
                            // Alleen "onderaan de kolom" als je onder het laatste blok bent (niet in een gat ertussen)
                            const items = e.currentTarget.querySelectorAll(
                                ':scope > [data-tpl-item]',
                            );
                            const last =
                                items[
                                    items.length - 1
                                ]?.getBoundingClientRect();
                            if (last && e.clientY < last.bottom) return;
                            if (over?.pos !== 'end' || over.column !== col)
                                setOver({
                                    anchor: -1,
                                    pos: 'end',
                                    column: col,
                                });
                        }}
                        onDrop={(e) => void finishDrop(e)}
                    >
                        {form.data.layout.map((block, bi) => {
                            if (
                                form.data.layout_columns !== 'single' &&
                                colOf(block) !== col
                            )
                                return null;
                            const kind = kindOf(block);
                            if (kind === 'general')
                                return (
                                    <div key={bi} {...shell(bi, col)}>
                                        {marker(bi)}
                                        <Card
                                            title={
                                                form.data.layout[bi]?.title ||
                                                t('General')
                                            }

                                            actions={
                                                canWrite && (
                                                    <>
                                                        <LinkBtn
                                                            onClick={() =>
                                                                setDialog(
                                                                    'icon',
                                                                )
                                                            }
                                                        >
                                                            {t('Change icon')}
                                                        </LinkBtn>
                                                        <LinkBtn
                                                            onClick={() =>
                                                                setDialog(
                                                                    'number',
                                                                )
                                                            }
                                                        >
                                                            {t('Set up numbering')}
                                                        </LinkBtn>
                                                        <LinkBtn
                                                            onClick={() =>
                                                                setSummaryOpen(
                                                                    true,
                                                                )
                                                            }
                                                        >
                                                            {t('Set up summary')}
                                                        </LinkBtn>
                                                        <LinkBtn
                                                            onClick={() =>
                                                                setPortalOpen(
                                                                    true,
                                                                )
                                                            }
                                                        >
                                                            {t('Set up SSP description')}
                                                        </LinkBtn>
                                                        <LinkBtn
                                                            onClick={() =>
                                                                void publish()
                                                            }
                                                        >
                                                            {t('Publish')}
                                                        </LinkBtn>
                                                    </>
                                                )
                                            }
                                        >
                                            {summaryOpen && (
                                                <SummaryPanel
                                                    value={
                                                        form.data
                                                            .summary_template
                                                    }
                                                    fields={usedKeys.map(
                                                        (k) => ({
                                                            key: k,
                                                            label:
                                                                byKey[k]
                                                                    ?.label ??
                                                                k,
                                                        }),
                                                    )}
                                                    onApply={(v) => {
                                                        form.setData({
                                                            ...form.data,
                                                            summary_template: v,
                                                            summary_fields:
                                                                templateKeys(v),
                                                        });
                                                        setSummaryOpen(false);
                                                    }}
                                                    onClose={() =>
                                                        setSummaryOpen(false)
                                                    }
                                                />
                                            )}
                                            {portalOpen && (
                                                <SummaryPanel
                                                    title={t('Description in the self-service portal')}
                                                    applyLabel={t('Set description')}
                                                    help={t('In My objects the asset ID is shown in bold, with this text below it. Empty = the summary.')}
                                                    extra={
                                                        <label className="flex items-center gap-2 text-[13px]">
                                                            <Checkbox
                                                                checked={
                                                                    !!form.data
                                                                        .portal_hidden
                                                                }
                                                                onCheckedChange={(
                                                                    v,
                                                                ) =>
                                                                    form.setData(
                                                                        'portal_hidden',
                                                                        v ===
                                                                            true,
                                                                    )
                                                                }
                                                            />
                                                            {t('Do not show this asset type in the self-service portal')}
                                                        </label>
                                                    }
                                                    value={
                                                        form.data
                                                            .portal_template ??
                                                        ''
                                                    }
                                                    fields={usedKeys.map(
                                                        (k) => ({
                                                            key: k,
                                                            label:
                                                                byKey[k]
                                                                    ?.label ??
                                                                k,
                                                        }),
                                                    )}
                                                    onApply={(v) => {
                                                        form.setData(
                                                            'portal_template',
                                                            v,
                                                        );
                                                        setPortalOpen(false);
                                                    }}
                                                    onClose={() =>
                                                        setPortalOpen(false)
                                                    }
                                                />
                                            )}
                                            <div className="flex items-center gap-4">
                                                <div className="min-w-0 flex-1 text-gray-500 italic">
                                                    <div className="font-semibold">
                                                        {form.data.auto_number
                                                            ? numberExample(
                                                                  form.data
                                                                      .number_prefix,
                                                                  form.data
                                                                      .number_length,
                                                                  form.data
                                                                      .number_next,
                                                              )
                                                            : t('Asset ID manual')}
                                                    </div>
                                                    <div className="text-[13px]">
                                                        {withLabels(
                                                            form.data
                                                                .summary_template,
                                                            (k) =>
                                                                byKey[k]
                                                                    ?.label ??
                                                                k,
                                                        ) || t('Summary')}
                                                    </div>
                                                    {form.data
                                                        .portal_hidden && (
                                                        <div className="text-[12px]">
                                                            {t('SSP: not shown')}
                                                        </div>
                                                    )}
                                                    {!form.data.portal_hidden &&
                                                        form.data
                                                            .portal_template && (
                                                            <div className="text-[12px]">
                                                                {t('SSP:')}{' '}
                                                                {withLabels(
                                                                    form.data
                                                                        .portal_template,
                                                                    (k) =>
                                                                        byKey[k]
                                                                            ?.label ??
                                                                        k,
                                                                )}
                                                            </div>
                                                        )}
                                                </div>
                                                <div className="border-l border-gray-200 pl-5 dark:border-slate-700">
                                                    <AssetIcon
                                                        name={form.data.icon}
                                                        className="size-11 text-primary"
                                                        strokeWidth={1.6}
                                                    />
                                                </div>
                                            </div>
                                        </Card>
                                    </div>
                                );
                            if (kind === 'dataset') {
                                const ds = datasetOf(block.dataset_id);
                                const shared =
                                    data.datasets
                                        .find((d) => d.id === ds?.id)
                                        ?.used_in.filter(
                                            (n) => n !== form.data.name,
                                        ) ?? [];
                                return (
                                    <div key={bi} {...shell(bi, col)}>
                                        {marker(bi)}
                                        <Card
                                            title={
                                                <span className="flex items-center gap-2">
                                                    {renaming === bi ? (
                                                        <input
                                                            autoFocus
                                                            className={cn(
                                                                input,
                                                                'w-56 font-bold',
                                                            )}
                                                            value={block.title}
                                                            onChange={(e) => {
                                                                const title =
                                                                    e.target
                                                                        .value;
                                                                form.setData({
                                                                    ...form.data,
                                                                    layout: form.data.layout.map(
                                                                        (
                                                                            b,
                                                                            j,
                                                                        ) =>
                                                                            j ===
                                                                            bi
                                                                                ? {
                                                                                      ...b,
                                                                                      title,
                                                                                  }
                                                                                : b,
                                                                    ),
                                                                    datasets:
                                                                        form.data.datasets.map(
                                                                            (
                                                                                d,
                                                                            ) =>
                                                                                d.id ===
                                                                                ds?.id
                                                                                    ? {
                                                                                          ...d,
                                                                                          name: title,
                                                                                      }
                                                                                    : d,
                                                                        ),
                                                                });
                                                            }}
                                                            onBlur={() =>
                                                                setRenaming(
                                                                    null,
                                                                )
                                                            }
                                                            onKeyDown={(e) =>
                                                                e.key ===
                                                                    'Enter' &&
                                                                setRenaming(
                                                                    null,
                                                                )
                                                            }
                                                        />
                                                    ) : (
                                                        block.title
                                                    )}
                                                    {canWrite &&
                                                        renaming !== bi && (
                                                            <button
                                                                type="button"
                                                                title={t('Rename dataset')}
                                                                onClick={() =>
                                                                    setRenaming(
                                                                        bi,
                                                                    )
                                                                }
                                                                className="rounded-full border border-gray-400 p-0.5 text-gray-500 hover:text-primary"
                                                            >
                                                                <Pencil className="size-2.5" />
                                                            </button>
                                                        )}
                                                </span>
                                            }
                                            actions={
                                                canWrite &&
                                                ds && (
                                                    <LinkBtn
                                                        onClick={() =>
                                                            setColEdit({
                                                                ds: ds.id,
                                                                index: null,
                                                            })
                                                        }
                                                    >
                                                        {t('Add column')}
                                                    </LinkBtn>
                                                )
                                            }
                                            right={
                                                canWrite && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            title={t('Remove dataset from this card (the dataset itself remains)')}
                                                            onClick={() =>
                                                                form.setData({
                                                                    ...form.data,
                                                                    layout: form.data.layout.filter(
                                                                        (
                                                                            _,
                                                                            j,
                                                                        ) =>
                                                                            j !==
                                                                            bi,
                                                                    ),
                                                                    datasets:
                                                                        form.data.datasets.filter(
                                                                            (
                                                                                d,
                                                                            ) =>
                                                                                d.id !==
                                                                                ds?.id,
                                                                        ),
                                                                })
                                                            }
                                                            className="rounded p-1 text-gray-600 hover:text-red-600 dark:text-slate-400"
                                                        >
                                                            <Trash2 className="size-4" />
                                                        </button>
                                                        {grip(bi)}
                                                    </>
                                                )
                                            }
                                        >
                                            {!ds ? (
                                                <p className="text-[13px] text-gray-500 italic">
                                                    {t('This dataset no longer exists.')}
                                                </p>
                                            ) : (
                                                <>
                                                    {ds.columns.length > 0 && (
                                                        <div className="mb-2 flex flex-wrap gap-1.5">
                                                            {ds.columns.map(
                                                                (c, ci) => (
                                                                    <button
                                                                        key={
                                                                            c.key
                                                                        }
                                                                        type="button"
                                                                        disabled={
                                                                            !canWrite
                                                                        }
                                                                        title={t('Edit column')}
                                                                        onClick={() =>
                                                                            setColEdit(
                                                                                {
                                                                                    ds: ds.id,
                                                                                    index: ci,
                                                                                },
                                                                            )
                                                                        }
                                                                        className="inline-flex items-center gap-1 rounded-md border border-gray-300 px-2 py-0.5 text-[12px] hover:border-primary hover:text-primary dark:border-slate-600"
                                                                    >
                                                                        {
                                                                            c.label
                                                                        }
                                                                        <span className="text-gray-400">
                                                                            ·{' '}
                                                                            {data.columnTypes.find(
                                                                                (
                                                                                    t,
                                                                                ) =>
                                                                                    t.value ===
                                                                                    c.type,
                                                                            )
                                                                                ?.label ??
                                                                                c.type}
                                                                        </span>
                                                                    </button>
                                                                ),
                                                            )}
                                                        </div>
                                                    )}
                                                    <DatasetTable
                                                        dataset={ds}
                                                        rows={[]}
                                                    />
                                                    {shared.length > 0 && (
                                                        <p className="mt-2 text-[12px] text-gray-500">
                                                            {t('Also used in: :list. Changing columns applies there too.', { list: shared.join(', ') })}
                                                        </p>
                                                    )}
                                                </>
                                            )}
                                        </Card>
                                    </div>
                                );
                            }
                            if (kind !== 'fields') {
                                const w = WIDGETS()[kind];
                                return (
                                    <div key={bi} {...shell(bi, col)}>
                                        {marker(bi)}
                                        <Card
                                            title={w.title}
                                            right={
                                                canWrite && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            title={t('Delete widget')}
                                                            onClick={() =>
                                                                setLayout(
                                                                    form.data.layout.filter(
                                                                        (
                                                                            _,
                                                                            j,
                                                                        ) =>
                                                                            j !==
                                                                            bi,
                                                                    ),
                                                                )
                                                            }
                                                            className="rounded p-1 text-gray-600 hover:text-red-600 dark:text-slate-400"
                                                        >
                                                            <Trash2 className="size-4" />
                                                        </button>
                                                        {grip(bi)}
                                                    </>
                                                )
                                            }
                                        >
                                            <p className="flex items-center gap-3 text-[13px] text-gray-500 italic">
                                                <w.icon className="size-6 text-gray-600 dark:text-slate-400" />{' '}
                                                {w.text}
                                            </p>
                                        </Card>
                                    </div>
                                );
                            }
                            return (
                                <div
                                    key={bi}
                                    className={shell(bi, col).className}
                                    data-tpl-item=""
                                    onDragOver={(e) => {
                                        if (
                                            e.dataTransfer.types.includes(
                                                DRAG_BLOCK,
                                            )
                                        )
                                            return shell(bi, col).onDragOver(e);
                                        if (
                                            e.dataTransfer.types.includes(
                                                DRAG_FIELD,
                                            )
                                        )
                                            e.preventDefault();
                                    }}
                                    onDrop={(e) => {
                                        if (finishDrop(e)) return;
                                        dropOn(e, bi, block.fields.length);
                                    }}
                                >
                                    {marker(bi)}
                                    <Card
                                        title={
                                            <span className="flex items-center gap-2">
                                                {renaming === bi ? (
                                                    <input
                                                        autoFocus
                                                        className={cn(
                                                            input,
                                                            'w-56 font-bold',
                                                        )}
                                                        value={block.title}
                                                        onChange={(e) =>
                                                            setLayout(
                                                                form.data.layout.map(
                                                                    (b, j) =>
                                                                        j === bi
                                                                            ? {
                                                                                  ...b,
                                                                                  title: e
                                                                                      .target
                                                                                      .value,
                                                                              }
                                                                            : b,
                                                                ),
                                                            )
                                                        }
                                                        onBlur={() =>
                                                            setRenaming(null)
                                                        }
                                                        onKeyDown={(e) =>
                                                            e.key === 'Enter' &&
                                                            setRenaming(null)
                                                        }
                                                    />
                                                ) : (
                                                    block.title
                                                )}
                                                {canWrite &&
                                                    renaming !== bi && (
                                                        <button
                                                            type="button"
                                                            title={t('Rename block')}
                                                            onClick={() =>
                                                                setRenaming(bi)
                                                            }
                                                            className="rounded-full border border-gray-400 p-0.5 text-gray-500 hover:text-primary"
                                                        >
                                                            <Pencil className="size-2.5" />
                                                        </button>
                                                    )}
                                            </span>
                                        }
                                        actions={
                                            canWrite && (
                                                <>
                                                    <LinkBtn
                                                        onClick={() =>
                                                            setDialog({
                                                                addTo: bi,
                                                            })
                                                        }
                                                    >
                                                        {t('Add field')}
                                                    </LinkBtn>
                                                    <LinkBtn
                                                        disabled={
                                                            selected?.block !==
                                                            bi
                                                        }
                                                        onClick={() =>
                                                            sel &&
                                                            byKey[sel.key] &&
                                                            setDialog({
                                                                edit: byKey[
                                                                    sel.key
                                                                ],
                                                            })
                                                        }
                                                    >
                                                        {t('Edit')}
                                                    </LinkBtn>
                                                    <LinkBtn
                                                        disabled={
                                                            selected?.block !==
                                                            bi
                                                        }
                                                        onClick={() => {
                                                            if (!selected)
                                                                return;
                                                            setLayout(
                                                                form.data.layout.map(
                                                                    (b, j) =>
                                                                        j === bi
                                                                            ? {
                                                                                  ...b,
                                                                                  fields: b.fields.filter(
                                                                                      (
                                                                                          _,
                                                                                          k,
                                                                                      ) =>
                                                                                          k !==
                                                                                          selected.field,
                                                                                  ),
                                                                              }
                                                                            : b,
                                                                ),
                                                            );
                                                            form.setData(
                                                                'summary_fields',
                                                                form.data.summary_fields.filter(
                                                                    (k) =>
                                                                        k !==
                                                                        sel?.key,
                                                                ),
                                                            );
                                                            setSelected(null);
                                                        }}
                                                    >
                                                        {t('Delete')}
                                                    </LinkBtn>
                                                </>
                                            )
                                        }
                                        right={
                                            canWrite && (
                                                <>
                                                    <button
                                                        type="button"
                                                        title={t('Delete block')}
                                                        onClick={() =>
                                                            setLayout(
                                                                form.data.layout.filter(
                                                                    (_, j) =>
                                                                        j !==
                                                                        bi,
                                                                ),
                                                            )
                                                        }
                                                        className="rounded p-1 text-gray-600 hover:text-red-600 dark:text-slate-400"
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </button>
                                                    {grip(bi)}
                                                </>
                                            )
                                        }
                                    >
                                        <div className="space-y-1.5">
                                            {block.fields.map((bf, fi) => {
                                                const f = byKey[bf.key];
                                                const isSel =
                                                    selected?.block === bi &&
                                                    selected.field === fi;
                                                return (
                                                    <div
                                                        key={bf.key}
                                                        onClick={() =>
                                                            setSelected(
                                                                isSel
                                                                    ? null
                                                                    : {
                                                                          block: bi,
                                                                          field: fi,
                                                                      },
                                                            )
                                                        }
                                                        onDragOver={(e) =>
                                                            e.dataTransfer.types.includes(
                                                                DRAG_FIELD,
                                                            ) &&
                                                            e.preventDefault()
                                                        }
                                                        onDrop={(e) =>
                                                            dropOn(e, bi, fi)
                                                        }
                                                        className={cn(
                                                            'grid cursor-pointer grid-cols-[40%_28px_minmax(0,1fr)_24px] items-center gap-2 rounded px-1 py-0.5',
                                                            isSel
                                                                ? 'bg-brand-soft ring-1 ring-primary'
                                                                : 'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                                        )}
                                                    >
                                                        <span className="truncate text-[13px]">
                                                            {f?.label ?? bf.key}
                                                        </span>
                                                        <button
                                                            type="button"
                                                            disabled={!canWrite}
                                                            title={
                                                                bf.required
                                                                    ? t('Required – click to make optional')
                                                                    : t('Optional – click to make required')
                                                            }
                                                            onClick={(e) => {
                                                                e.stopPropagation();
                                                                setLayout(
                                                                    form.data.layout.map(
                                                                        (
                                                                            b,
                                                                            j,
                                                                        ) =>
                                                                            j ===
                                                                            bi
                                                                                ? {
                                                                                      ...b,
                                                                                      fields: b.fields.map(
                                                                                          (
                                                                                              x,
                                                                                              k,
                                                                                          ) =>
                                                                                              k ===
                                                                                              fi
                                                                                                  ? {
                                                                                                        ...x,
                                                                                                        required:
                                                                                                            !x.required,
                                                                                                    }
                                                                                                  : x,
                                                                                      ),
                                                                                  }
                                                                                : b,
                                                                    ),
                                                                );
                                                            }}
                                                            className={cn(
                                                                'flex size-6 items-center justify-center rounded-full border',
                                                                bf.required
                                                                    ? 'border-red-500 bg-red-500 text-white'
                                                                    : 'border-gray-400 text-gray-500',
                                                            )}
                                                        >
                                                            <Asterisk className="size-3.5" />
                                                        </button>
                                                        <span
                                                            className={cn(
                                                                'flex h-7 items-center rounded border border-gray-300 bg-gray-100 px-2 text-[12px] text-gray-400 dark:border-slate-700 dark:bg-slate-800',
                                                                f?.type ===
                                                                    'textarea' &&
                                                                    'h-12',
                                                            )}
                                                        >
                                                            {
                                                                data.fieldTypes.find(
                                                                    (x) =>
                                                                        x.value ===
                                                                        f?.type,
                                                                )?.label
                                                            }
                                                            {f?.type ===
                                                                'lookup' &&
                                                                ` · ${t(':count values', { count: f.options.length })}`}
                                                        </span>
                                                        <span
                                                            draggable={canWrite}
                                                            onDragStart={(
                                                                e,
                                                            ) => {
                                                                e.stopPropagation();
                                                                e.dataTransfer.setData(
                                                                    DRAG_FIELD,
                                                                    JSON.stringify(
                                                                        {
                                                                            block: bi,
                                                                            field: fi,
                                                                        },
                                                                    ),
                                                                );
                                                            }}
                                                            title={t('Drag field (also to another block)')}
                                                            className="cursor-grab text-gray-500"
                                                        >
                                                            <GripVertical className="size-4" />
                                                        </span>
                                                    </div>
                                                );
                                            })}
                                            {block.fields.length === 0 && (
                                                <p className="py-2 text-[13px] text-gray-500 italic">
                                                    {t('No fields yet. Click "Add field" or drag a field here.')}
                                                </p>
                                            )}
                                        </div>
                                    </Card>
                                </div>
                            );
                        })}
                        {canWrite && (
                            <div className="flex justify-center">
                                <AddBlockMenu
                                    layout={form.data.layout}
                                    datasets={data.datasets.filter(
                                        (d) =>
                                            !form.data.datasets.some(
                                                (x) => x.id === d.id,
                                            ),
                                    )}
                                    onAdd={(kind, reuse) =>
                                        addBlock(kind, col, reuse)
                                    }
                                />
                            </div>
                        )}
                    </div>
                ))}
            </div>

            {onClose && (
                <UnsavedDialog
                    open={confirmClose}
                    title={t('Close design mode')}
                    onSave={
                        canWrite
                            ? () =>
                                  publish().then((ok) => (ok && onClose(), ok))
                            : undefined
                    }
                    onDiscard={() => {
                        setConfirmClose(false);
                        onClose();
                    }}
                    onCancel={() => setConfirmClose(false)}
                />
            )}

            {/* Dialogen */}
            <Dialog
                open={dialog === 'icon'}
                onOpenChange={(o) => !o && setDialog(null)}
            >
                <IconPicker
                    value={form.data.icon}
                    onPick={(k) => {
                        form.setData('icon', k);
                        setDialog(null);
                    }}
                />
            </Dialog>

            <Dialog
                open={dialog === 'number'}
                onOpenChange={(o) => !o && setDialog(null)}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{t('Set up numbering')}</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-2.5 text-[13px]">
                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={form.data.auto_number}
                                onCheckedChange={(v) =>
                                    form.setData('auto_number', v === true)
                                }
                            />{' '}
                            {t('Assign asset ID automatically')}
                        </label>
                        <fieldset
                            disabled={!form.data.auto_number}
                            className="space-y-2.5 disabled:opacity-50"
                        >
                            <label className="block">
                                {t('Number prefix')}
                                <input
                                    className={input}
                                    value={form.data.number_prefix}
                                    onChange={(e) =>
                                        form.setData(
                                            'number_prefix',
                                            e.target.value,
                                        )
                                    }
                                />
                                <span className="text-[11px] text-gray-500">
                                    {t(':yy, :yyyy or :mm: year and month update automatically.', { yy: '{YY}', yyyy: '{YYYY}', mm: '{MM}' })}
                                </span>
                            </label>
                            <div className="grid grid-cols-2 gap-3">
                                <label className="block">
                                    {t('Sequence number length')}
                                    <input
                                        type="number"
                                        min={1}
                                        max={12}
                                        className={input}
                                        value={form.data.number_length}
                                        onChange={(e) =>
                                            form.setData(
                                                'number_length',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </label>
                                <label className="block">
                                    {t('Start value')}
                                    <input
                                        type="number"
                                        min={1}
                                        className={input}
                                        value={form.data.number_next}
                                        onChange={(e) =>
                                            form.setData(
                                                'number_next',
                                                Number(e.target.value),
                                            )
                                        }
                                    />
                                </label>
                            </div>
                            <div>
                                {t('Example:')}{' '}
                                <b className="font-mono">
                                    {numberExample(
                                        form.data.number_prefix,
                                        form.data.number_length,
                                        form.data.number_next,
                                    )}
                                </b>
                            </div>
                        </fieldset>
                    </div>
                    <DialogFooter>
                        <Button onClick={() => setDialog(null)}>
                            <Check /> OK
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <ColumnDialog
                open={!!colEdit}
                columnTypes={data.columnTypes}
                column={
                    colEdit && colEdit.index !== null
                        ? (datasetOf(colEdit.ds)?.columns[colEdit.index] ??
                          null)
                        : null
                }
                onClose={() => setColEdit(null)}
                onSave={(c) => {
                    const ds = colEdit && datasetOf(colEdit.ds);
                    if (!ds || !colEdit) return;
                    const cols = [...ds.columns];
                    if (colEdit.index === null) {
                        // Sleutel uit de naam, uniek binnen de dataset
                        const base =
                            c.label
                                .toLowerCase()
                                .normalize('NFD')
                                .replace(/[^a-z0-9]+/g, '_')
                                .replace(/^_|_$/g, '')
                                .slice(0, 30) || 'kolom';
                        let key = base;
                        for (let n = 2; cols.some((x) => x.key === key); n++)
                            key = `${base}_${n}`;
                        cols.push({ ...c, key });
                    } else
                        cols[colEdit.index] = { ...cols[colEdit.index], ...c };
                    setDataset(ds.id, { ...ds, columns: cols });
                    setColEdit(null);
                }}
                onDelete={
                    colEdit && colEdit.index !== null
                        ? () => {
                              const ds = datasetOf(colEdit.ds);
                              if (!ds) return;
                              setDataset(ds.id, {
                                  ...ds,
                                  columns: ds.columns.filter(
                                      (_, i) => i !== colEdit.index,
                                  ),
                              });
                              setColEdit(null);
                          }
                        : undefined
                }
            />

            <AddFieldDialog
                open={
                    !!dialog && typeof dialog === 'object' && 'addTo' in dialog
                }
                library={data.fields.filter((f) => !usedKeys.includes(f.key))}
                fieldTypes={data.fieldTypes}
                onClose={() => setDialog(null)}
                onPick={(key) => {
                    if (
                        !dialog ||
                        typeof dialog !== 'object' ||
                        !('addTo' in dialog)
                    )
                        return;
                    const bi = dialog.addTo;
                    setLayout(
                        form.data.layout.map((b, j) =>
                            j === bi
                                ? {
                                      ...b,
                                      fields: [
                                          ...b.fields,
                                          { key, required: false },
                                      ],
                                  }
                                : b,
                        ),
                    );
                    setDialog(null);
                }}
            />
            <FieldDialog
                field={
                    dialog && typeof dialog === 'object' && 'edit' in dialog
                        ? dialog.edit
                        : null
                }
                fieldTypes={data.fieldTypes}
                onClose={() => setDialog(null)}
            />
        </div>
    );
}

/** Veld toevoegen: bestaand veld hergebruiken of een nieuw veld aanmaken. */
function AddFieldDialog({
    open,
    library,
    fieldTypes,
    onClose,
    onPick,
}: {
    open: boolean;
    library: LibField[];
    fieldTypes: DesignerData['fieldTypes'];
    onClose: () => void;
    onPick: (key: string) => void;
}) {
    const [mode, setMode] = useState<'existing' | 'new'>('existing');
    const [q, setQ] = useState('');
    const [label, setLabel] = useState('');
    const [type, setType] = useState('text');
    const [options, setOptions] = useState('');
    const [error, setError] = useState('');
    const [pendingLabel, setPendingLabel] = useState<string | null>(null);
    useEffect(() => {
        if (open) {
            setMode('existing');
            setQ('');
            setLabel('');
            setType('text');
            setOptions('');
            setError('');
        }
    }, [open]);
    // Nieuw veld is aangemaakt → zodra het in de bibliotheek staat, toevoegen aan het blok
    useEffect(() => {
        if (!pendingLabel) return;
        const f = library.find((x) => x.label === pendingLabel);
        if (f) {
            setPendingLabel(null);
            onPick(f.key);
        }
    }, [library, pendingLabel, onPick]);
    const list = library.filter((f) =>
        `${f.label} ${f.key}`.toLowerCase().includes(q.toLowerCase()),
    );
    const create = () =>
        router.post(
            '/assets/velden',
            {
                label,
                type,
                options: type === 'lookup' ? splitOptions(options) : [],
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => setPendingLabel(label.trim()),
                onError: (e) =>
                    setError(Object.values(e)[0] ?? t('Save failed.')),
            },
        );

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('Add field')}</DialogTitle>
                </DialogHeader>
                <div className="flex gap-1 border-b border-gray-200 dark:border-slate-700">
                    {(
                        [
                            ['existing', t('Reuse existing field')],
                            ['new', t('Create new field')],
                        ] as const
                    ).map(([k, l]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => setMode(k)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-1.5 text-[13px] font-semibold',
                                mode === k
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-gray-600',
                            )}
                        >
                            {l}
                        </button>
                    ))}
                </div>
                {mode === 'existing' ? (
                    <div>
                        <div className="relative mb-2">
                            <Search className="pointer-events-none absolute top-1/2 left-2 size-3.5 -translate-y-1/2 text-gray-400" />
                            <input
                                autoFocus
                                className={cn(input, 'pl-7')}
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder={t('Search the field library…')}
                            />
                        </div>
                        <ul className="max-h-72 overflow-auto rounded border border-gray-200 dark:border-slate-700">
                            {list.map((f) => (
                                <li key={f.key}>
                                    <button
                                        type="button"
                                        onClick={() => onPick(f.key)}
                                        className="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[13px] hover:bg-brand-soft"
                                    >
                                        <span className="flex-1 font-medium">
                                            {f.label}
                                        </span>
                                        <span className="text-[11px] text-gray-500">
                                            {
                                                fieldTypes.find(
                                                    (t) => t.value === f.type,
                                                )?.label
                                            }{' '}
                                            ·{' '}
                                            {f.used_in.length
                                                ? f.used_in.join(', ')
                                                : t('unused')}
                                        </span>
                                    </button>
                                </li>
                            ))}
                            {list.length === 0 && (
                                <li className="px-3 py-3 text-[13px] text-gray-500 italic">
                                    {t('No fields found.')}
                                </li>
                            )}
                        </ul>
                    </div>
                ) : (
                    <div className="space-y-2 text-[13px]">
                        <label className="block">
                            {t('Label')}
                            <input
                                autoFocus
                                className={input}
                                value={label}
                                onChange={(e) => setLabel(e.target.value)}
                            />
                        </label>
                        <label className="block">
                            {t('Type')}
                            <select
                                className={input}
                                value={type}
                                onChange={(e) => setType(e.target.value)}
                            >
                                {fieldTypes.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        {type === 'lookup' && (
                            <label className="block">
                                {t('Values (one per line)')}
                                <textarea
                                    className={cn(input, 'h-auto py-1')}
                                    rows={5}
                                    value={options}
                                    onChange={(e) => setOptions(e.target.value)}
                                />
                            </label>
                        )}
                        {error && <p className="text-red-600">{error}</p>}
                    </div>
                )}
                {mode === 'new' && (
                    <DialogFooter>
                        <Button variant="outline" onClick={onClose}>
                            {t('Cancel')}
                        </Button>
                        <Button disabled={!label.trim()} onClick={create}>
                            <Plus /> {t('Create and add')}
                        </Button>
                    </DialogFooter>
                )}
            </DialogContent>
        </Dialog>
    );
}

/** Bestaand veld uit de bibliotheek bewerken (label, waarden). */
function FieldDialog({
    field,
    fieldTypes,
    onClose,
}: {
    field: LibField | null;
    fieldTypes: DesignerData['fieldTypes'];
    onClose: () => void;
}) {
    const [label, setLabel] = useState('');
    const [options, setOptions] = useState('');
    const [unique, setUnique] = useState<LibField['unique']>(null);
    useEffect(() => {
        setLabel(field?.label ?? '');
        setOptions((field?.options ?? []).join('\n'));
        setUnique(field?.unique ?? null);
    }, [field]);
    if (!field) return null;
    const save = () =>
        router.post(
            '/assets/velden',
            {
                key: field.key,
                label,
                type: field.type,
                options: field.type === 'lookup' ? splitOptions(options) : [],
                unique,
                existing: true,
            },
            { preserveScroll: true, preserveState: true, onSuccess: onClose },
        );
    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{t('Edit field')}</DialogTitle>
                </DialogHeader>
                <div className="space-y-2 text-[13px]">
                    <label className="block">
                        {t('Label')}
                        <input
                            autoFocus
                            className={input}
                            value={label}
                            onChange={(e) => setLabel(e.target.value)}
                        />
                    </label>
                    <p className="text-gray-500">
                        {t('Type:')}{' '}
                        {fieldTypes.find((x) => x.value === field.type)?.label}{' '}
                        · {t('field ID:')}{' '}
                        <span className="font-mono">{field.key}</span>
                    </p>
                    {field.type === 'lookup' && (
                        <label className="block">
                            {t('Values (one per line)')}
                            <textarea
                                className={cn(input, 'h-auto py-1')}
                                rows={6}
                                value={options}
                                onChange={(e) => setOptions(e.target.value)}
                            />
                        </label>
                    )}
                    {field.type !== 'checkbox' && (
                        <UniqueChoice value={unique} onChange={setUnique} />
                    )}
                    {field.used_in.length > 1 && (
                        <p className="text-amber-700">
                            {t('Note: this field is also used in :list.', { list: field.used_in.join(', ') })}
                        </p>
                    )}
                </div>
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button disabled={!label.trim()} onClick={save}>
                        {t('Save')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Uniek: niet / binnen dit sjabloon / over alle sjablonen (bv. serienummer). */
function UniqueChoice({
    value,
    onChange,
}: {
    value: 'type' | 'all' | null;
    onChange: (v: 'type' | 'all' | null) => void;
}) {
    const opts: [typeof value, string][] = [
        [null, t('Not unique')],
        ['type', t('Unique in this template')],
        ['all', t('Unique across all templates')],
    ];
    return (
        <div className="block">
            {t('Unique')}
            <div className="mt-1 flex flex-wrap gap-1.5">
                {opts.map(([v, l]) => (
                    <button
                        key={String(v)}
                        type="button"
                        onClick={() => onChange(v)}
                        className={cn(
                            'rounded-md border px-2.5 py-1',
                            value === v
                                ? 'border-primary bg-brand-soft font-medium text-primary'
                                : 'border-gray-300 hover:bg-gray-50 dark:border-slate-600 dark:hover:bg-slate-800',
                        )}
                    >
                        {l}
                    </button>
                ))}
            </div>
            <p className="mt-1 text-gray-500">
                {t('When saving, TicketFox checks whether the value is already on another asset (including archived ones).')}
            </p>
        </div>
    );
}

/** Icoon kiezen: zoeken op naam, iconen per groep. Enter kiest het eerste resultaat. */
function IconPicker({
    value,
    onPick,
}: {
    value: string;
    onPick: (key: string) => void;
}) {
    const [q, setQ] = useState('');
    const term = q.trim().toLowerCase();
    const groups = ASSET_ICON_GROUPS().map((g) => ({
        ...g,
        icons: g.icons.filter(
            (i) =>
                !term ||
                i.label.toLowerCase().includes(term) ||
                g.label.toLowerCase().includes(term),
        ),
    })).filter((g) => g.icons.length > 0);

    return (
        <DialogContent className="flex h-[min(680px,85vh)] flex-col gap-0 p-0 sm:max-w-3xl">
            <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                <DialogTitle className="text-base">{t('Change icon')}</DialogTitle>
            </DialogHeader>
            <div className="border-b border-gray-200 px-5 py-2.5 dark:border-slate-700">
                <input
                    autoFocus
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' && groups[0])
                            onPick(groups[0].icons[0].key);
                    }}
                    placeholder={t('Search, e.g. printer, car, licence…')}
                    className="h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                />
            </div>
            <div className="min-h-0 flex-1 overflow-y-auto px-5 py-3">
                {groups.length === 0 && (
                    <p className="text-sm text-gray-500">
                        {t('No icons found.')}
                    </p>
                )}
                {groups.map((g) => (
                    <section key={g.label} className="mb-4">
                        <h3 className="mb-1.5 text-xs font-semibold tracking-wide text-gray-500 uppercase">
                            {g.label}
                        </h3>
                        <div className="grid grid-cols-[repeat(auto-fill,minmax(88px,1fr))] gap-1.5">
                            {g.icons.map(({ key, label, icon: Icon }) => (
                                <button
                                    key={key}
                                    type="button"
                                    title={label}
                                    onClick={() => onPick(key)}
                                    className={cn(
                                        'flex flex-col items-center gap-1 rounded-md border p-2 text-[11px] hover:border-primary',
                                        value === key
                                            ? 'border-primary bg-brand-soft'
                                            : 'border-gray-200 dark:border-slate-700',
                                    )}
                                >
                                    <Icon
                                        className="size-7 text-primary"
                                        strokeWidth={1.5}
                                    />
                                    <span className="w-full truncate text-center">
                                        {label}
                                    </span>
                                </button>
                            ))}
                        </div>
                    </section>
                ))}
            </div>
        </DialogContent>
    );
}

/** Alle soorten blokken, in de volgorde van het menu ("Widget toevoegen"). */
const BLOCK_CHOICES = (): { kind: Kind; label: string; text: string }[] => [
    { kind: 'fields', label: t('Fields'), text: t('Block with fields (field set)') },
    {
        kind: 'dataset',
        label: t('Dataset'),
        text: t('Table with its own columns, multiple rows per asset'),
    },
    {
        kind: 'assignments',
        label: t('Assignments'),
        text: t('Persons and sites'),
    },
    { kind: 'relations', label: t('Relations'), text: t('Linked assets') },
    {
        kind: 'history',
        label: t('History'),
        text: t('Tickets and changes of the asset'),
    },
    { kind: 'notes', label: t('Asset notes'), text: t('Free text field') },
];

/**
 * "Blok toevoegen": zoekbare lijst met alle soorten blokken; Toewijzingen, Relaties, Geschiedenis en Aantekeningen
 * kunnen maar één keer (staan ze er al, dan grijs). Onderaan: bestaande dataset hergebruiken.
 */
function AddBlockMenu({
    layout,
    datasets,
    onAdd,
}: {
    layout: Block[];
    datasets: (Dataset & { used_in: string[] })[];
    onAdd: (kind: Kind, reuse?: Dataset) => void;
}) {
    const [open, setOpen] = useState(false);
    const [q, setQ] = useState('');
    const ref = React.useRef<HTMLDivElement>(null);
    // Openen naar de kant met de meeste ruimte (boven of onder de knop), en niet hoger dan wat er past
    const [place, setPlace] = useState<{ up: boolean; max: number }>({
        up: true,
        max: 384,
    });
    const toggle = () => {
        if (!open && ref.current) {
            const r = ref.current.getBoundingClientRect();
            const above = r.top - 16;
            const below = window.innerHeight - r.bottom - 16;
            const up = above >= below;
            // Zoekveld (± 56 px) gaat van de beschikbare ruimte af
            setPlace({
                up,
                max: Math.max(160, Math.min(384, (up ? above : below) - 60)),
            });
        }
        setOpen((o) => !o);
    };
    useEffect(() => {
        if (!open) return;
        const close = (e: MouseEvent) =>
            !ref.current?.contains(e.target as Node) && setOpen(false);
        document.addEventListener('mousedown', close);
        return () => document.removeEventListener('mousedown', close);
    }, [open]);
    const match = (t: string) => t.toLowerCase().includes(q.toLowerCase());
    const has = (k: Kind) => layout.some((b) => kindOf(b) === k);
    const pick = (kind: Kind, reuse?: Dataset) => {
        onAdd(kind, reuse);
        setOpen(false);
        setQ('');
    };
    const choices = BLOCK_CHOICES().filter((c) => match(c.label));
    const reuse = datasets.filter((d) => match(d.name));

    return (
        <div ref={ref} className="relative">
            <Button
                variant="outline"
                className="border-teal-600 text-teal-700"
                onClick={toggle}
            >
                <Plus /> {t('Add block')}
            </Button>
            {open && (
                <div
                    className={cn(
                        'absolute left-1/2 z-30 w-80 -translate-x-1/2 overflow-hidden rounded-md border border-gray-300 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-900',
                        place.up ? 'bottom-full mb-1' : 'top-full mt-1',
                    )}
                >
                    <div className="border-b border-gray-200 p-2 dark:border-slate-700">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2 size-4 -translate-y-1/2 text-gray-400" />
                            <input
                                autoFocus
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Escape') setOpen(false);
                                    if (e.key === 'Enter') {
                                        const first = choices.find(
                                            (c) =>
                                                REPEATABLE.includes(c.kind) ||
                                                !has(c.kind),
                                        );
                                        if (first) pick(first.kind);
                                    }
                                }}
                                placeholder={t('Search blocks')}
                                className={cn(input, 'pl-8')}
                            />
                        </div>
                    </div>
                    <div
                        className="overflow-auto p-1"
                        style={{ maxHeight: place.max }}
                    >
                        {choices.length > 0 && (
                            <div className="px-2 pt-1 pb-0.5 text-[11px] font-semibold text-gray-500 uppercase">
                                {t('New block')}
                            </div>
                        )}
                        {choices.map((c) => {
                            const taken =
                                !REPEATABLE.includes(c.kind) && has(c.kind);
                            return (
                                <button
                                    key={c.kind}
                                    type="button"
                                    disabled={taken}
                                    onClick={() => pick(c.kind)}
                                    className="flex w-full flex-col rounded px-2 py-1.5 text-left hover:bg-brand-soft disabled:cursor-default disabled:opacity-45 disabled:hover:bg-transparent"
                                >
                                    <span className="text-[13px] font-medium">
                                        {c.label}
                                    </span>
                                    <span className="text-[11px] text-gray-500">
                                        {taken
                                            ? t('Already on the card (only allowed once)')
                                            : c.text}
                                    </span>
                                </button>
                            );
                        })}
                        {reuse.length > 0 && (
                            <div className="mt-1 border-t border-gray-200 px-2 pt-2 pb-0.5 text-[11px] font-semibold text-gray-500 uppercase dark:border-slate-700">
                                {t('Reuse existing dataset')}
                            </div>
                        )}
                        {reuse.map((d) => (
                            <button
                                key={d.id}
                                type="button"
                                onClick={() =>
                                    pick('dataset', {
                                        id: d.id,
                                        name: d.name,
                                        columns: d.columns,
                                    })
                                }
                                className="flex w-full flex-col rounded px-2 py-1.5 text-left hover:bg-brand-soft"
                            >
                                <span className="flex items-center gap-1.5 text-[13px] font-medium">
                                    <Table2 className="size-3.5 text-gray-500" />{' '}
                                    {d.name}
                                </span>
                                <span className="truncate text-[11px] text-gray-500">
                                    {d.columns.map((c) => c.label).join(', ') ||
                                        t('No columns yet')}
                                    {d.used_in.length > 0 &&
                                        ` · ${t('in :list', { list: d.used_in.join(', ') })}`}
                                </span>
                            </button>
                        ))}
                        {choices.length === 0 && reuse.length === 0 && (
                            <p className="px-2 py-2 text-[13px] text-gray-500">
                                {t('No blocks found.')}
                            </p>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}

/** Velden in een samenvattingstekst ({serienummer}). */
const templateKeys = (t: string) => [
    ...new Set([...t.matchAll(/\{([a-z0-9_]+)\}/g)].map((m) => m[1])),
];
/** {serienummer} → {Serienummer} (leesbaar), of met een eigen vervanging. */
const withLabels = (t: string, label: (key: string) => string) =>
    t.replace(/\{([a-z0-9_]+)\}/g, (_, k: string) => `{${label(k)}}`);

/**
 * Samenvatting instellen (met eigen tekst): paneel in het blok Algemeen.
 * Vrij typen, velden invoegen op de plek van de cursor, bv. "SN: {Serienummer} - {Model}".
 * Lege velden vallen in de samenvatting weg, samen met de tekst ervoor.
 */
function SummaryPanel({
    value,
    fields,
    onApply,
    onClose,
    title = t('Summary'),
    applyLabel = t('Set up summary'),
    help,
    extra,
}: {
    /** Extra instelling onder het voorbeeld (bv. niet tonen in de SSP) */
    extra?: React.ReactNode;
    title?: string;
    applyLabel?: string;
    help?: string;
    value: string;
    fields: { key: string; label: string }[];
    onApply: (template: string) => void;
    onClose: () => void;
}) {
    const label = (k: string) => fields.find((f) => f.key === k)?.label ?? k;
    // Bewerken met namen (leesbaar); bij overnemen terug naar sleutels
    const [text, setText] = useState(() => withLabels(value, label));
    const box = React.useRef<HTMLInputElement>(null);
    const caret = React.useRef<number | null>(null);
    const [picker, setPicker] = useState(0);
    const [chosen, setChosen] = useState<string | null>(null);
    const toKeys = (t: string) =>
        t.replace(/\{([^{}]+)\}/g, (all, name: string) => {
            const f =
                fields.find((x) => x.label === name) ??
                fields.find((x) => x.key === name);
            return f ? `{${f.key}}` : all;
        });
    const unknown = [...text.matchAll(/\{([^{}]+)\}/g)]
        .map((m) => m[1])
        .filter((n) => !fields.some((f) => f.label === n || f.key === n));
    const insert = (name: string) => {
        const at = caret.current ?? text.length;
        const token = `{${name}}`;
        const before = text.slice(0, at);
        const pad = before && !/\s$/.test(before) ? ' ' : '';
        const next = before + pad + token + text.slice(at);
        setText(next);
        caret.current = at + pad.length + token.length;
        setPicker((n) => n + 1);
        setChosen(null);
        requestAnimationFrame(() => {
            box.current?.focus();
            box.current?.setSelectionRange(caret.current!, caret.current!);
        });
    };
    const example = withLabels(toKeys(text), (k) => `‹${label(k)}›`).replace(
        /[{}]/g,
        '',
    );

    return (
        <div className="-mx-5 -mt-4 mb-4 space-y-2 border-b border-gray-200 bg-gray-50 px-5 py-3 dark:border-slate-700 dark:bg-slate-800/50">
            <label className="block text-[13px]">
                <span className="mb-1 block">{title}</span>
                {help && (
                    <span className="mb-1 block text-[12px] text-gray-500">
                        {help}
                    </span>
                )}
                <input
                    ref={box}
                    autoFocus
                    value={text}
                    onChange={(e) => {
                        setText(e.target.value);
                        caret.current = e.target.selectionStart;
                    }}
                    onSelect={(e) =>
                        (caret.current = e.currentTarget.selectionStart)
                    }
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') onClose();
                        if (e.key === 'Enter' && !unknown.length)
                            onApply(toKeys(text).trim());
                    }}
                    placeholder={t('For example SN: {Serial number} - {Model}')}
                    className={cn(input, 'font-mono text-[12px]')}
                />
            </label>
            <div className="grid items-center gap-2 sm:grid-cols-[auto_minmax(0,16rem)_auto_1fr]">
                <span className="text-[13px]">{t('Insert field')}</span>
                <div
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' && chosen) {
                            e.preventDefault();
                            insert(chosen);
                        }
                    }}
                >
                    <TextOptionComplete
                        key={picker}
                        value={chosen}
                        options={fields.map((f) => f.label)}
                        onChange={setChosen}
                    />
                </div>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={!chosen}
                    onClick={() => chosen && insert(chosen)}
                >
                    <Plus /> {t('Insert')}
                </Button>
                <span className="text-[12px] text-gray-500">
                    {fields.length === 0
                        ? t('First add fields to the template.')
                        : t('At the cursor position; just type text around it.')}
                </span>
            </div>
            {unknown.length > 0 ? (
                <p className="text-[12px] text-red-600">
                    {t('Unknown field: :fields. Choose fields via "Insert field".', { fields: unknown.map((u) => `{${u}}`).join(', ') })}
                </p>
            ) : (
                <p className="text-[12px] text-gray-500">
                    Voorbeeld: <span className="italic">{example || '—'}</span>.
                    {t('If a field is empty, it is left out together with the text before it.')}
                </p>
            )}
            {extra}
            <div className="flex justify-end gap-2">
                <Button
                    size="sm"
                    disabled={unknown.length > 0}
                    onClick={() => onApply(toKeys(text).trim())}
                >
                    {applyLabel}
                </Button>
                <Button size="sm" variant="outline" onClick={onClose}>
                    {t('Close')}
                </Button>
            </div>
        </div>
    );
}

/** Kolom van een dataset toevoegen of bewerken (naam, soort, keuzes). */
function ColumnDialog({
    open,
    column,
    columnTypes,
    onSave,
    onDelete,
    onClose,
}: {
    open: boolean;
    column: DatasetColumn | null;
    columnTypes: { value: string; label: string }[];
    onSave: (c: Omit<DatasetColumn, 'key'>) => void;
    onDelete?: () => void;
    onClose: () => void;
}) {
    const [label, setLabel] = useState('');
    const [type, setType] = useState<DatasetColumn['type']>('text');
    const [options, setOptions] = useState('');
    useEffect(() => {
        if (!open) return;
        setLabel(column?.label ?? '');
        setType(column?.type ?? 'text');
        setOptions((column?.options ?? []).join('\n'));
    }, [open, column]);
    const save = () =>
        label.trim() &&
        onSave({
            label: label.trim(),
            type,
            options: type === 'lookup' ? splitOptions(options) : [],
        });

    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {column ? t('Edit column') : t('Add column')}
                    </DialogTitle>
                </DialogHeader>
                <div className="space-y-3 text-[13px]">
                    <label className="block">
                        <span className="mb-1 block">{t('Name')}</span>
                        <input
                            autoFocus
                            className={input}
                            value={label}
                            onChange={(e) => setLabel(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && save()}
                            placeholder={t('For example Software')}
                        />
                    </label>
                    <div>
                        <span className="mb-1 block">{t('Type')}</span>
                        <TextOptionComplete
                            value={
                                columnTypes.find((t) => t.value === type)
                                    ?.label ?? null
                            }
                            options={columnTypes.map((t) => t.label)}
                            onChange={(v) =>
                                setType(
                                    (columnTypes.find((t) => t.label === v)
                                        ?.value ??
                                        'text') as DatasetColumn['type'],
                                )
                            }
                        />
                    </div>
                    {type === 'lookup' && (
                        <label className="block">
                            <span className="mb-1 block">
                                {t('Choices (one per line)')}
                            </span>
                            <textarea
                                className={cn(input, 'h-auto py-1')}
                                rows={5}
                                value={options}
                                onChange={(e) => setOptions(e.target.value)}
                            />
                        </label>
                    )}
                    {column && (
                        <p className="text-[12px] text-gray-500">
                            {t('Changes apply to all assets and templates with this dataset. Filled-in values are kept.')}
                        </p>
                    )}
                </div>
                <DialogFooter className="gap-2">
                    {onDelete && (
                        <Button
                            variant="outline"
                            className="mr-auto text-red-600"
                            onClick={onDelete}
                        >
                            <Trash2 /> {t('Delete column')}
                        </Button>
                    )}
                    <Button variant="outline" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button disabled={!label.trim()} onClick={save}>
                        <Check /> OK
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
