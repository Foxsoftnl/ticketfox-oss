import { Head, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    ChevronDown,
    ChevronUp,
    Columns3,
    Eye,
    LayoutList,
    MapPin,
    RefreshCw,
    Star,
    Table2,
    Trash2,
    User,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { RelationSelect } from '@/components/fields/relation-select';
import { OperatorIcon } from '@/components/operator/icons';
import { useIsActiveTab, useTab } from '@/components/operator/tabs';
import { RichText } from '@/components/rich-editor';
import { ColResizeHandle } from '@/components/sortable-th';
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
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { intlLocale, t, tc } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Row = {
    /** Unieke sleutel over meldingen en taken heen (t12 / k12) */
    key: string;
    kind: 'ticket' | 'task';
    id: number;
    number: string;
    line: number;
    type: string;
    subject: string | null;
    location: string | null;
    caller: string | null;
    status: string | null;
    assigned: string | null;
    assigned_initials: string;
    deadline: string | null;
    on_hold: boolean;
    completed: boolean;
    bookmarked: boolean;
    /** Alleen bij taken: gegevens voor het voorbeeldpaneel */
    task?: {
        type: string | null;
        category: string | null;
        subcategory: string | null;
        start: string | null;
        operator: string;
        outcome: string | null;
        series: string | null;
        description: string | null;
    };
};
type Filters = {
    kinds: string[];
    due: string[];
    assigned: string[];
    location: number | null;
    bookmarks: boolean;
    open: boolean;
    hide_on_hold: boolean;
};
type Opt = { value: string; label: string };
type Props = {
    rows: Row[];
    filters: Filters;
    selected: string | null;
    sort: { key: string; dir: 'asc' | 'desc' };
    prefs: { view: 'table' | 'list'; columns: string[] };
    saved: { id: string; name: string }[];
    standard: { id: string; name: string }[];
    options: {
        due: Opt[];
        /** Meldingen / Taken (leeg = maar één soort zichtbaar) */
        kinds: Opt[];
        columns: Opt[];
        locations: { id: number; name: string }[];
        assigned: Opt[];
    };
};
type Preview = {
    id: number;
    number: string;
    subject: string | null;
    caller: { id: number | null; name: string | null };
    location: string | null;
    category: string | null;
    subcategory: string | null;
    deadline: string | null;
    status: string | null;
    operator: string;
    messages: {
        id: number;
        author: string;
        is_operator: boolean;
        body: string;
        internal: boolean;
        at: string;
    }[];
};

const openUrl = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
const urlOf = (r: Row) =>
    r.kind === 'task' ? `/taken/${r.id}` : `/meldingen/${r.id}`;
const fmtDate = (iso: string) =>
    new Date(iso).toLocaleString(intlLocale(), {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
const initials = (name: string) =>
    name
        .split(/[\s,]+/)
        .filter(Boolean)
        .map((p) => p[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();

/** Resterende tijd tot de streefdatum ("11d", "3u", rood als verlopen). */
function remaining(iso: string | null) {
    if (!iso) return null;
    const ms = new Date(iso).getTime() - Date.now();
    const abs = Math.abs(ms);
    const label =
        abs >= 86400000
            ? `${Math.floor(abs / 86400000)}d`
            : abs >= 3600000
              ? t(':hoursh', { hours: Math.floor(abs / 3600000) })
              : `${Math.max(1, Math.floor(abs / 60000))}m`;
    return { label: ms < 0 ? `-${label}` : label, overdue: ms < 0 };
}

export default function Takenbord({
    rows,
    filters,
    selected,
    sort,
    prefs,
    saved,
    standard,
    options,
}: Props) {
    useTab({ title: t('Task board'), icon: 'taskboard' });
    const active = useIsActiveTab();
    const [showFilters, setShowFilters] = useState(true);
    // Sleutel van de rij in het voorbeeldpaneel (t12 = melding, k12 = taak)
    const [preview, setPreview] = useState<string | null>(null);
    const previewRow = rows.find((r) => r.key === preview) ?? null;
    const [saveOpen, setSaveOpen] = useState(false);

    const go = (params: Record<string, unknown>) =>
        router.get('/takenbord', params as never, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    const apply = (patch: Partial<Filters>) =>
        go({ f: { ...filters, ...patch }, sort: sort.key, dir: sort.dir });
    const savePrefs = (patch: Partial<Props['prefs']>) =>
        router.patch('/takenbord/voorkeuren', patch, {
            preserveState: true,
            preserveScroll: true,
        });

    // Elke minuut verversen zolang het tabblad actief is
    useEffect(() => {
        if (!active) return;
        const timer = setInterval(
            () =>
                document.visibilityState === 'visible' &&
                router.reload({ only: ['rows'] }),
            60000,
        );
        return () => clearInterval(timer);
    }, [active]);

    const activeFilterCount =
        (options.kinds.length && filters.kinds.length < options.kinds.length
            ? 1
            : 0) +
        (filters.due.length < options.due.length ? 1 : 0) +
        (filters.assigned.length ? 1 : 0) +
        (filters.location ? 1 : 0) +
        (filters.bookmarks ? 1 : 0) +
        (filters.open ? 1 : 0) +
        (filters.hide_on_hold ? 1 : 0);

    return (
        <>
            <Head title={t('Task board')} />
            <div className="flex h-full min-h-0 flex-col px-6 pt-4 pb-4">
                <div className="mb-4 flex items-center">
                    <h1 className="text-2xl">{t('Task board')}</h1>
                    <button
                        type="button"
                        onClick={() => router.reload({ only: ['rows'] })}
                        className="ml-auto inline-flex h-8 items-center rounded-md border border-gray-300 bg-white px-2.5 hover:bg-gray-50 dark:border-slate-700 dark:bg-slate-900"
                        title={t('Refresh')}
                    >
                        <RefreshCw className="size-4" />
                    </button>
                </div>

                <div className="flex min-h-0 flex-1 gap-4">
                    {/* Filterpaneel */}
                    <aside
                        className={cn(
                            'shrink-0 overflow-auto rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900',
                            showFilters ? 'w-72' : 'w-auto self-start',
                        )}
                    >
                        <button
                            type="button"
                            onClick={() => setShowFilters(!showFilters)}
                            className="flex w-full items-center gap-2 border-b border-gray-200 px-4 py-3 text-left text-primary dark:border-slate-700"
                        >
                            {showFilters ? (
                                <ChevronUp className="size-4" />
                            ) : (
                                <ChevronDown className="size-4" />
                            )}
                            {showFilters
                                ? t('Hide filters')
                                : t('Show filters')}
                            {activeFilterCount > 0 && (
                                <span className="rounded-full bg-brand-soft px-2 text-[12px] font-semibold">
                                    {activeFilterCount}
                                </span>
                            )}
                        </button>
                        {showFilters && (
                            <FilterPanel
                                filters={filters}
                                selected={selected}
                                saved={saved}
                                standard={standard}
                                options={options}
                                onApply={apply}
                                onSelect={(id) => go({ opgeslagen: id })}
                                onSave={() => setSaveOpen(true)}
                            />
                        )}
                    </aside>

                    {/* Resultaten */}
                    <section className="flex min-w-0 flex-1 flex-col">
                        <div className="mb-2 flex items-center gap-4">
                            <span className="text-[14px]">
                                {tc(':count task|:count tasks', rows.length)}
                            </span>
                            {prefs.view === 'table' && (
                                <ColumnSettings
                                    columns={options.columns}
                                    visible={prefs.columns}
                                    onChange={(columns) =>
                                        savePrefs({ columns })
                                    }
                                />
                            )}
                            <span
                                className={cn(
                                    'text-[14px]',
                                    prefs.view === 'list' && 'ml-auto',
                                )}
                            >
                                {t('View (layout)')}
                            </span>
                            <div className="flex overflow-hidden rounded-md border border-gray-300 dark:border-slate-700">
                                <ViewButton
                                    active={prefs.view === 'list'}
                                    title={t('List view')}
                                    onClick={() => savePrefs({ view: 'list' })}
                                >
                                    <LayoutList className="size-4" />
                                </ViewButton>
                                <ViewButton
                                    active={prefs.view === 'table'}
                                    title={t('Table view')}
                                    onClick={() => savePrefs({ view: 'table' })}
                                >
                                    <Table2 className="size-4" />
                                </ViewButton>
                            </div>
                        </div>

                        <div className="min-h-0 flex-1 overflow-auto rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                            {rows.length === 0 ? (
                                <p className="px-4 py-12 text-center text-gray-500">
                                    {t('Nothing matches these filters.')}
                                </p>
                            ) : prefs.view === 'table' ? (
                                <TaskTable
                                    rows={rows}
                                    columns={prefs.columns}
                                    labels={options.columns}
                                    sort={sort}
                                    preview={preview}
                                    onSort={(key) =>
                                        go({
                                            f: filters,
                                            sort: key,
                                            dir:
                                                sort.key === key &&
                                                sort.dir === 'asc'
                                                    ? 'desc'
                                                    : 'asc',
                                        })
                                    }
                                    onPreview={setPreview}
                                />
                            ) : (
                                <TaskList
                                    rows={rows}
                                    onPreview={setPreview}
                                    preview={preview}
                                />
                            )}
                        </div>
                    </section>

                    {previewRow?.kind === 'task' ? (
                        <TaskPreviewPanel
                            row={previewRow}
                            onClose={() => setPreview(null)}
                        />
                    ) : (
                        previewRow && (
                            <PreviewPanel
                                id={previewRow.id}
                                onClose={() => setPreview(null)}
                            />
                        )
                    )}
                </div>
            </div>

            <SaveFilterDialog
                open={saveOpen}
                onClose={() => setSaveOpen(false)}
                filters={filters}
            />
        </>
    );
}

function ViewButton({
    active,
    title,
    onClick,
    children,
}: {
    active: boolean;
    title: string;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            title={title}
            onClick={onClick}
            className={cn(
                'flex h-8 w-9 items-center justify-center',
                active
                    ? 'bg-brand-soft text-primary'
                    : 'text-gray-600 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800',
            )}
        >
            {children}
        </button>
    );
}

/* ------------------------------------------------------------------ Filters */

function FilterSection({
    title,
    summary,
    children,
    defaultOpen = false,
}: {
    title: string;
    summary: string;
    children: React.ReactNode;
    defaultOpen?: boolean;
}) {
    const [open, setOpen] = useState(defaultOpen);
    return (
        <div className="border-b border-gray-200 dark:border-slate-700">
            <button
                type="button"
                onClick={() => setOpen(!open)}
                className={cn(
                    'flex w-full items-start gap-2 px-4 py-3 text-left',
                    open && 'bg-gray-50 dark:bg-slate-800/50',
                )}
            >
                <span className="flex-1">
                    <span className="block font-semibold">{title}</span>
                    {!open && (
                        <span className="block text-[13px] text-gray-600 dark:text-slate-400">
                            {summary}
                        </span>
                    )}
                </span>
                {open ? (
                    <ChevronUp className="mt-0.5 size-4" />
                ) : (
                    <ChevronDown className="mt-0.5 size-4" />
                )}
            </button>
            {open && <div className="space-y-2 px-4 pb-3">{children}</div>}
        </div>
    );
}

function Toggle({
    checked,
    onChange,
    label,
}: {
    checked: boolean;
    onChange: (v: boolean) => void;
    label: string;
}) {
    return (
        <label className="flex cursor-pointer items-center gap-3 text-[13px]">
            <span className="flex-1">{label}</span>
            <button
                type="button"
                role="switch"
                aria-checked={checked}
                onClick={() => onChange(!checked)}
                className={cn(
                    'relative h-5 w-9 shrink-0 rounded-full transition-colors',
                    checked ? 'bg-primary' : 'bg-gray-300 dark:bg-slate-600',
                )}
            >
                <span
                    className={cn(
                        'absolute top-0.5 size-4 rounded-full bg-white transition-all',
                        checked ? 'left-[18px]' : 'left-0.5',
                    )}
                />
            </button>
        </label>
    );
}

function FilterPanel({
    filters,
    selected,
    saved,
    standard,
    options,
    onApply,
    onSelect,
    onSave,
}: {
    filters: Filters;
    selected: string | null;
    saved: { id: string; name: string }[];
    standard: { id: string; name: string }[];
    options: Props['options'];
    onApply: (p: Partial<Filters>) => void;
    onSelect: (id: string) => void;
    onSave: () => void;
}) {
    const allDue = filters.due.length === options.due.length;
    const dueSummary = allDue
        ? t('All')
        : filters.due.length === 0
          ? t('None')
          : options.due
                .filter((o) => filters.due.includes(o.value))
                .map((o) => o.label)
                .join(', ');
    const assignedSummary =
        options.assigned.map((a) => a.label).join(', ') || t('Everyone');
    const other =
        [
            filters.bookmarks && t('Bookmarks only'),
            filters.open && t('Only show open tasks'),
            filters.hide_on_hold && t("Hide 'on hold'"),
        ]
            .filter(Boolean)
            .join(', ') || t('None');
    const isSaved = saved.some((s) => s.id === selected);
    const sel =
        'h-8 w-full rounded-md border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-700 dark:bg-slate-900';

    return (
        <div className="text-[13px]">
            <div className="border-b border-gray-200 px-4 py-3 dark:border-slate-700">
                <label className="mb-1 block font-semibold">
                    {t('Saved filters')}
                </label>
                <div className="flex gap-1">
                    <select
                        value={selected ?? ''}
                        onChange={(e) =>
                            e.target.value && onSelect(e.target.value)
                        }
                        className={sel}
                    >
                        <option value="">{t('--- Not selected ---')}</option>
                        <optgroup label={t('Standard filters')}>
                            {standard.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {s.name}
                                </option>
                            ))}
                        </optgroup>
                        {saved.length > 0 && (
                            <optgroup label={t('My filters')}>
                                {saved.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                    </option>
                                ))}
                            </optgroup>
                        )}
                    </select>
                    {isSaved && (
                        <button
                            type="button"
                            title={t('Delete filter')}
                            onClick={() =>
                                router.delete(`/takenbord/filters/${selected}`)
                            }
                            className="rounded-md border border-gray-300 px-2 text-gray-500 hover:text-red-600 dark:border-slate-700"
                        >
                            <Trash2 className="size-4" />
                        </button>
                    )}
                </div>
            </div>

            {options.kinds.length > 0 && (
                <FilterSection
                    title={t('Kind')}
                    summary={
                        options.kinds
                            .filter((o) => filters.kinds.includes(o.value))
                            .map((o) => o.label)
                            .join(', ') || t('None')
                    }
                >
                    {options.kinds.map((o) => (
                        <label
                            key={o.value}
                            className="flex items-center gap-2"
                        >
                            <Checkbox
                                checked={filters.kinds.includes(o.value)}
                                onCheckedChange={(v) =>
                                    onApply({
                                        kinds:
                                            v === true
                                                ? [...filters.kinds, o.value]
                                                : filters.kinds.filter(
                                                      (k) => k !== o.value,
                                                  ),
                                    })
                                }
                            />
                            {o.label}
                        </label>
                    ))}
                </FilterSection>
            )}

            <FilterSection title={t('Target date')} summary={dueSummary}>
                <label className="flex items-center gap-2">
                    <Checkbox
                        checked={allDue}
                        onCheckedChange={(v) =>
                            onApply({
                                due:
                                    v === true
                                        ? options.due.map((o) => o.value)
                                        : [],
                            })
                        }
                    />{' '}
                    {t('All')}
                </label>
                <div className="space-y-1.5 pl-6">
                    {options.due.map((o) => (
                        <label
                            key={o.value}
                            className="flex items-center gap-2"
                        >
                            <Checkbox
                                checked={filters.due.includes(o.value)}
                                onCheckedChange={(v) =>
                                    onApply({
                                        due:
                                            v === true
                                                ? [...filters.due, o.value]
                                                : filters.due.filter(
                                                      (d) => d !== o.value,
                                                  ),
                                    })
                                }
                            />
                            {o.label}
                        </label>
                    ))}
                </div>
            </FilterSection>

            <FilterSection title={t('Assigned to')} summary={assignedSummary}>
                <div className="flex flex-wrap gap-1">
                    {(['me', 'groups'] as const).map((k) => {
                        const on = filters.assigned.includes(k);
                        return (
                            <button
                                key={k}
                                type="button"
                                onClick={() =>
                                    onApply({
                                        assigned: on
                                            ? filters.assigned.filter(
                                                  (a) => a !== k,
                                              )
                                            : [...filters.assigned, k],
                                    })
                                }
                                className={cn(
                                    'rounded-full border px-2.5 py-0.5',
                                    on
                                        ? 'border-primary bg-brand-soft text-primary'
                                        : 'border-gray-300 dark:border-slate-700',
                                )}
                            >
                                {k === 'me' ? t('Me') : t('My groups')}
                            </button>
                        );
                    })}
                    {options.assigned
                        .filter((a) => a.value !== 'me' && a.value !== 'groups')
                        .map((a) => (
                            <span
                                key={a.value}
                                className="inline-flex items-center gap-1 rounded-full border border-primary bg-brand-soft px-2.5 py-0.5 text-primary"
                            >
                                {a.label}
                                <button
                                    type="button"
                                    onClick={() =>
                                        onApply({
                                            assigned: filters.assigned.filter(
                                                (x) => x !== a.value,
                                            ),
                                        })
                                    }
                                    title={t('Remove from list')}
                                >
                                    <X className="size-3" />
                                </button>
                            </span>
                        ))}
                </div>
                <RelationSelect
                    resource="behandelaars"
                    value={null}
                    placeholder={t('Add operator…')}
                    onChange={(o) =>
                        o &&
                        onApply({
                            assigned: [
                                ...new Set([...filters.assigned, `u:${o.id}`]),
                            ],
                        })
                    }
                />
                <RelationSelect
                    resource="behandelaarsgroepen"
                    value={null}
                    placeholder={t('Add operator group…')}
                    onChange={(o) =>
                        o &&
                        onApply({
                            assigned: [
                                ...new Set([...filters.assigned, `g:${o.id}`]),
                            ],
                        })
                    }
                />
            </FilterSection>

            <FilterSection
                title={t('Relevant location')}
                summary={
                    options.locations.find((l) => l.id === filters.location)
                        ?.name ?? t('All')
                }
            >
                <select
                    value={filters.location ?? ''}
                    onChange={(e) =>
                        onApply({
                            location: e.target.value
                                ? Number(e.target.value)
                                : null,
                        })
                    }
                    className={sel}
                >
                    <option value="">{t('All')}</option>
                    {options.locations.map((l) => (
                        <option key={l.id} value={l.id}>
                            {l.name}
                        </option>
                    ))}
                </select>
            </FilterSection>

            <FilterSection title={t('Other')} summary={other}>
                <Toggle
                    checked={filters.bookmarks}
                    onChange={(v) => onApply({ bookmarks: v })}
                    label={t('Only show tasks with bookmarks')}
                />
                <Toggle
                    checked={filters.open}
                    onChange={(v) => onApply({ open: v })}
                    label={t('Only show open tasks')}
                />
                <Toggle
                    checked={filters.hide_on_hold}
                    onChange={(v) => onApply({ hide_on_hold: v })}
                    label={t("Hide 'on hold' tickets")}
                />
            </FilterSection>

            <div className="p-4">
                <Button variant="outline" className="w-full" onClick={onSave}>
                    {t('Save as new')}
                </Button>
            </div>
        </div>
    );
}

function SaveFilterDialog({
    open,
    onClose,
    filters,
}: {
    open: boolean;
    onClose: () => void;
    filters: Filters;
}) {
    const [name, setName] = useState('');
    useEffect(() => setName(''), [open]);
    const submit = () =>
        name.trim() &&
        router.post(
            '/takenbord/filters',
            { name: name.trim(), f: filters },
            { onSuccess: onClose },
        );
    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{t('Save filter')}</DialogTitle>
                </DialogHeader>
                <input
                    autoFocus
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    onKeyDown={(e) => e.key === 'Enter' && submit()}
                    placeholder={t('Filter name')}
                    className="h-9 w-full rounded-md border border-gray-300 px-3 text-[14px] dark:border-slate-700 dark:bg-slate-900"
                />
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button disabled={!name.trim()} onClick={submit}>
                        {t('Save')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function ColumnSettings({
    columns,
    visible,
    onChange,
}: {
    columns: Opt[];
    visible: string[];
    onChange: (v: string[]) => void;
}) {
    return (
        <Popover>
            <PopoverTrigger asChild>
                <button
                    type="button"
                    className="ml-auto inline-flex items-center gap-1.5 text-[14px] text-primary hover:underline"
                >
                    <Columns3 className="size-4" /> {t('Column settings')}
                </button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-60 space-y-1.5">
                {columns.map((c) => (
                    <label
                        key={c.value}
                        className="flex items-center gap-2 text-[13px]"
                    >
                        <Checkbox
                            checked={visible.includes(c.value)}
                            disabled={
                                visible.length === 1 &&
                                visible.includes(c.value)
                            }
                            onCheckedChange={(v) =>
                                onChange(
                                    v === true
                                        ? columns
                                              .map((x) => x.value)
                                              .filter(
                                                  (x) =>
                                                      x === c.value ||
                                                      visible.includes(x),
                                              )
                                        : visible.filter((x) => x !== c.value),
                                )
                            }
                        />
                        {c.label}
                    </label>
                ))}
            </PopoverContent>
        </Popover>
    );
}

/* ------------------------------------------------------------------ Weergaven */

function BookmarkStar({ row }: { row: Row }) {
    return (
        <button
            type="button"
            title={row.bookmarked ? t('Remove bookmark') : t('Add bookmark')}
            onClick={(e) => {
                e.stopPropagation();
                router.post(
                    `/meldingen/${row.id}/bladwijzer`,
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        only: ['rows'],
                    },
                );
            }}
            className={cn(
                'rounded p-0.5',
                row.bookmarked
                    ? 'text-amber-500'
                    : 'text-gray-400 hover:text-gray-700',
            )}
        >
            <Star className={cn('size-4', row.bookmarked && 'fill-current')} />
        </button>
    );
}

function LineIcon({ line, kind }: { line: number; kind?: Row['kind'] }) {
    if (kind === 'task')
        return (
            <OperatorIcon
                name="task"
                className="size-4 shrink-0 text-primary"
            />
        );
    return (
        <span
            className={cn(
                'inline-flex h-4 w-3.5 shrink-0 items-center justify-center rounded-[2px] text-[9px] font-bold text-white',
                line === 2 ? 'bg-slate-600' : 'bg-primary',
            )}
        >
            {line}
        </span>
    );
}

function cell(row: Row, key: string) {
    switch (key) {
        case 'number':
            return (
                <span className="inline-flex items-center gap-1.5">
                    <LineIcon line={row.line} kind={row.kind} />
                    {row.number}
                </span>
            );
        case 'location':
            return row.location ? (
                <span className="inline-flex items-center gap-1">
                    <User className="size-3.5 text-gray-500" />
                    {row.location}
                </span>
            ) : null;
        case 'deadline':
            return row.deadline ? (
                <span
                    className={cn(
                        remaining(row.deadline)?.overdue &&
                            !row.completed &&
                            'font-semibold text-red-600',
                    )}
                >
                    {fmtDate(row.deadline)}
                </span>
            ) : null;
        case 'status':
            return (
                <>
                    {row.status}
                    {row.on_hold && (
                        <span className="ml-1 text-[11px] text-amber-600">
                            {t('(on hold)')}
                        </span>
                    )}
                </>
            );
        default:
            return (row as unknown as Record<string, string | null>)[key];
    }
}

function TaskTable({
    rows,
    columns,
    labels,
    sort,
    preview,
    onSort,
    onPreview,
}: {
    rows: Row[];
    columns: string[];
    labels: Opt[];
    sort: Props['sort'];
    preview: string | null;
    onSort: (k: string) => void;
    onPreview: (key: string) => void;
}) {
    return (
        <table className="tf-grid w-full text-[13px]">
            <thead className="sticky top-0 z-10 bg-gray-100 dark:bg-slate-800">
                <tr>
                    <th className="w-9" />
                    {columns.map((k) => {
                        const activeSort = sort.key === k;
                        const Icon = activeSort
                            ? sort.dir === 'asc'
                                ? ArrowUp
                                : ArrowDown
                            : ArrowUpDown;
                        return (
                            <th key={k} className="px-3 py-2 text-left">
                                <button
                                    type="button"
                                    onClick={() => onSort(k)}
                                    className={cn(
                                        'inline-flex items-center gap-1 font-semibold hover:text-primary',
                                        activeSort && 'text-primary',
                                    )}
                                >
                                    {labels.find((l) => l.value === k)?.label}
                                    <Icon
                                        className={cn(
                                            'size-3.5',
                                            !activeSort && 'opacity-40',
                                        )}
                                    />
                                </button>
                                <ColResizeHandle />
                            </th>
                        );
                    })}
                    <th className="w-14" />
                </tr>
            </thead>
            <tbody>
                {rows.map((r) => (
                    <tr
                        key={r.key}
                        onDoubleClick={() => openUrl(urlOf(r))}
                        className={cn(
                            'cursor-default',
                            preview === r.key
                                ? 'bg-brand-soft'
                                : 'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                            r.completed && 'text-gray-400',
                        )}
                    >
                        <td className="px-2 py-1.5 text-center">
                            {r.kind === 'ticket' && <BookmarkStar row={r} />}
                        </td>
                        {columns.map((k) => (
                            <td
                                key={k}
                                className="max-w-72 truncate px-3 py-1.5"
                            >
                                {k === 'number' ? (
                                    <button
                                        type="button"
                                        className="hover:text-primary hover:underline"
                                        onClick={() => openUrl(urlOf(r))}
                                    >
                                        {cell(r, k)}
                                    </button>
                                ) : (
                                    cell(r, k)
                                )}
                            </td>
                        ))}
                        <td className="px-2 py-1 text-center">
                            <button
                                type="button"
                                title={t('Preview (show)')}
                                onClick={() => onPreview(r.key)}
                                className={cn(
                                    'rounded-md border px-2 py-0.5',
                                    preview === r.key
                                        ? 'border-primary text-primary'
                                        : 'border-gray-300 text-gray-600 hover:border-primary dark:border-slate-600',
                                )}
                            >
                                <Eye className="size-4" />
                            </button>
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

function TaskList({
    rows,
    preview,
    onPreview,
}: {
    rows: Row[];
    preview: string | null;
    onPreview: (key: string) => void;
}) {
    return (
        <ul className="divide-y divide-gray-200 dark:divide-slate-700">
            {rows.map((r) => {
                const rest = remaining(r.deadline);
                return (
                    <li
                        key={r.key}
                        onClick={() => onPreview(r.key)}
                        onDoubleClick={() => openUrl(urlOf(r))}
                        className={cn(
                            'flex cursor-default gap-3 px-4 py-3',
                            preview === r.key
                                ? 'bg-brand-soft'
                                : 'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                        )}
                    >
                        {r.kind === 'ticket' ? (
                            <BookmarkStar row={r} />
                        ) : (
                            <span className="w-5 shrink-0" />
                        )}
                        <div className="min-w-0 flex-1 space-y-1">
                            <div className="truncate text-[15px] font-semibold">
                                {r.subject || r.number}
                            </div>
                            <div className="flex items-center gap-1.5 text-[13px]">
                                <LineIcon line={r.line} kind={r.kind} />
                                <button
                                    type="button"
                                    className="text-primary underline"
                                    onClick={(e) => {
                                        e.stopPropagation();
                                        openUrl(urlOf(r));
                                    }}
                                >
                                    {r.number}
                                </button>
                            </div>
                            {r.location && (
                                <div className="flex items-center gap-1.5 text-[13px] text-gray-600 dark:text-slate-400">
                                    <MapPin className="size-3.5" />
                                    {r.location}
                                </div>
                            )}
                            <div className="text-[13px] text-gray-600 italic dark:text-slate-400">
                                {r.status}
                                {r.on_hold && ` · ${t('on hold')}`}
                            </div>
                        </div>
                        <div className="flex flex-col items-end justify-between">
                            {r.assigned && (
                                <span
                                    className="flex size-9 items-center justify-center rounded-full bg-slate-700 text-[12px] font-semibold text-white"
                                    title={r.assigned}
                                >
                                    {r.assigned_initials.toUpperCase()}
                                </span>
                            )}
                            {rest && (
                                <span
                                    className={cn(
                                        'rounded-full px-2 py-0.5 text-[12px] font-semibold',
                                        rest.overdue
                                            ? 'bg-red-100 text-red-700'
                                            : 'bg-brand-soft text-primary',
                                    )}
                                >
                                    {rest.label}
                                </span>
                            )}
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}

/* ------------------------------------------------------------------ Voorbeeldpaneel */

function PreviewPanel({ id, onClose }: { id: number; onClose: () => void }) {
    const [data, setData] = useState<Preview | null>(null);
    const [tab, setTab] = useState<'general' | 'chat'>('general');

    useEffect(() => {
        let cancelled = false;
        setData(null);
        fetch(`/takenbord/${id}/voorbeeld`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((r) => (r.ok ? r.json() : null))
            .then((d) => !cancelled && setData(d));
        return () => {
            cancelled = true;
        };
    }, [id]);

    const rows = useMemo(
        () =>
            data
                ? ([
                      [t('Category'), data.category],
                      [t('Subcategory'), data.subcategory],
                      [
                          t('Target date'),
                          data.deadline ? fmtDate(data.deadline) : null,
                      ],
                      [t('Status'), data.status],
                      [t('Operator'), data.operator],
                  ] as const)
                : [],
        [data],
    );

    return (
        <aside className="flex w-96 shrink-0 flex-col overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <div className="flex items-start gap-2 px-4 pt-3">
                <div className="min-w-0 flex-1">
                    {data && (
                        <button
                            type="button"
                            className="text-primary underline"
                            onClick={() => openUrl(`/meldingen/${data.id}`)}
                        >
                            {data.number}
                        </button>
                    )}
                    <h2 className="truncate text-lg font-semibold">
                        {data?.subject ?? '…'}
                    </h2>
                </div>
                <button
                    type="button"
                    onClick={onClose}
                    className="rounded p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-slate-800"
                    title={t('Close')}
                >
                    <X className="size-4" />
                </button>
            </div>
            <div className="mt-2 flex border-b border-gray-200 dark:border-slate-700">
                {(
                    [
                        ['general', t('General')],
                        ['chat', t('Conversation')],
                    ] as const
                ).map(([k, l]) => (
                    <button
                        key={k}
                        type="button"
                        onClick={() => setTab(k)}
                        className={cn(
                            '-mb-px flex-1 border-b-2 py-2 text-[14px]',
                            tab === k
                                ? 'border-primary text-primary'
                                : 'border-transparent text-gray-600 dark:text-slate-400',
                        )}
                    >
                        {l}
                    </button>
                ))}
            </div>
            <div className="min-h-0 flex-1 overflow-auto p-4 text-[13px]">
                {!data ? (
                    <div className="flex h-40 items-center justify-center">
                        <RefreshCw className="size-6 animate-spin text-gray-400" />
                    </div>
                ) : tab === 'general' ? (
                    <div className="space-y-4">
                        <div>
                            <div className="flex items-center gap-1.5">
                                <User className="size-4 text-gray-500" />
                                {data.caller.id ? (
                                    <button
                                        type="button"
                                        className="text-primary underline"
                                        onClick={() =>
                                            openUrl(
                                                `/personen/${data.caller.id}`,
                                            )
                                        }
                                    >
                                        {data.caller.name}
                                    </button>
                                ) : (
                                    <span>{data.caller.name ?? '—'}</span>
                                )}
                            </div>
                            {data.location && (
                                <div className="mt-1 flex items-center gap-1.5 pl-4 text-gray-600 dark:text-slate-400">
                                    <MapPin className="size-3.5" />{' '}
                                    {data.location}
                                </div>
                            )}
                        </div>
                        {rows.map(([label, value]) => (
                            <div key={label}>
                                <div className="font-semibold">{label}</div>
                                <div className="text-gray-700 dark:text-slate-300">
                                    {value || '—'}
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="space-y-3">
                        {data.messages.length === 0 && (
                            <p className="text-center text-gray-500">
                                {t('No messages yet.')}
                            </p>
                        )}
                        {data.messages.map((m) => (
                            <div
                                key={m.id}
                                className={cn(
                                    'flex gap-2',
                                    m.is_operator ? 'flex-row-reverse' : '',
                                )}
                            >
                                <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-gray-200 text-[11px] font-semibold text-gray-700 dark:bg-slate-700 dark:text-slate-200">
                                    {initials(m.author)}
                                </span>
                                <div
                                    className={cn(
                                        'max-w-[85%] rounded-md px-3 py-2',
                                        m.internal
                                            ? 'bg-amber-50 dark:bg-amber-950/30'
                                            : m.is_operator
                                              ? 'bg-brand-soft'
                                              : 'bg-gray-100 dark:bg-slate-800',
                                    )}
                                >
                                    <div className="mb-0.5 font-semibold">
                                        {m.author}
                                    </div>
                                    <RichText html={m.body} />
                                    <div className="mt-1 text-right text-[11px] text-gray-500">
                                        {(() => {
                                            const at = new Date(
                                                m.at,
                                            ).toLocaleString(intlLocale(), {
                                                dateStyle: 'medium',
                                                timeStyle: 'short',
                                            });
                                            return m.internal
                                                ? t(
                                                      'Not visible to requester · :date',
                                                      { date: at },
                                                  )
                                                : at;
                                        })()}
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </aside>
    );
}

/** Voorbeeld van een taak: de gegevens komen mee met de rij. */
function TaskPreviewPanel({ row, onClose }: { row: Row; onClose: () => void }) {
    const task = row.task;
    const fields: [string, string | null | undefined][] = [
        [t('Type of task'), task?.type],
        [t('Category'), task?.category],
        [t('Subcategory'), task?.subcategory],
        [t('Start date'), task?.start ? fmtDate(task.start) : null],
        [t('End date'), row.deadline ? fmtDate(row.deadline) : null],
        [t('Status'), row.status],
        [t('Operator'), task?.operator],
        [t('Completed (outcome)'), task?.outcome],
        [t('Series'), task?.series],
    ];
    return (
        <aside className="flex w-96 shrink-0 flex-col overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <div className="flex items-start gap-2 px-4 pt-3">
                <div className="min-w-0 flex-1">
                    <button
                        type="button"
                        className="inline-flex items-center gap-1.5 text-primary underline"
                        onClick={() => openUrl(urlOf(row))}
                    >
                        <OperatorIcon name="task" className="size-4" />
                        {row.number}
                    </button>
                    <h2 className="truncate text-lg font-semibold">
                        {row.subject}
                    </h2>
                </div>
                <button
                    type="button"
                    onClick={onClose}
                    className="rounded p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-slate-800"
                    title={t('Close')}
                >
                    <X className="size-4" />
                </button>
            </div>
            <div className="mt-2 border-b border-gray-200 dark:border-slate-700" />
            <div className="min-h-0 flex-1 space-y-4 overflow-auto p-4 text-[13px]">
                {fields
                    .filter(([, v]) => v)
                    .map(([label, value]) => (
                        <div key={label}>
                            <div className="font-semibold">{label}</div>
                            <div className="text-gray-700 dark:text-slate-300">
                                {value}
                            </div>
                        </div>
                    ))}
                {task?.description && (
                    <div>
                        <div className="font-semibold">{t('Task description')}</div>
                        <RichText html={task.description} />
                    </div>
                )}
            </div>
        </aside>
    );
}
