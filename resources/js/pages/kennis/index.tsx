import { useArchive } from '@/components/archive';
import { Head, router } from '@inertiajs/react';
import {
    Archive,
    ChevronDown,
    ChevronRight,
    Folder,
    FolderOpen,
    FolderPlus,
    Pencil,
    Plus,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { OperatorIcon } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { SortableTh, useClientSort } from '@/components/sortable-th';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type FolderNode = {
    id: number;
    name: string;
    count: number;
    archived: boolean;
    /** Geen (actieve) kennisitems of submappen: mag gearchiveerd worden */
    empty: boolean;
    children: FolderNode[];
};
type Row = {
    id: number;
    number: string;
    title: string;
    folder: string | null;
    status: string;
    review: boolean;
    ssp: boolean;
    /** Alleen voor een doelgroep in het portaal (namen), anders null */
    audience?: string | null;
    manager: string | null;
    updated_at: string;
    archived: boolean;
};
type Props = {
    items: Row[];
    folders: FolderNode[];
    filters: {
        map: number | null;
        q: string;
        gearchiveerd: boolean;
        nieuws: boolean;
        controle: boolean;
    };
    reviewCount: number;
    can: { create: boolean; folders: boolean };
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Kennissysteem: mappen links, kennisitems rechts (zoeken over titel, steekwoorden, omschrijving en inhoud). */
export default function KnowledgeIndex({
    items,
    folders,
    filters,
    reviewCount,
    can,
}: Props) {
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    useTab({
        title: t('Knowledge management'),
        subtitle: t('Knowledge articles'),
        icon: 'knowledge',
    });
    const [q, setQ] = useState(filters.q);
    const [openFolders, setOpenFolders] = useState<Set<number>>(new Set());
    const [newFolder, setNewFolder] = useState<{
        parent: number | null;
        name: string;
    } | null>(null);
    const [rename, setRename] = useState<{ id: number; name: string } | null>(
        null,
    );
    const { rows: sorted, sort, setSort } = useClientSort(items);

    const reload = (params: Partial<Props['filters']>) =>
        router.get(
            '/kennis',
            {
                ...filters,
                ...params,
                q: (params.q ?? q) || undefined,
                map:
                    (params.map !== undefined ? params.map : filters.map) ||
                    undefined,
                gearchiveerd:
                    (params.gearchiveerd ?? filters.gearchiveerd)
                        ? 1
                        : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useEffect(() => {
        if (q === filters.q) return;
        const timer = window.setTimeout(() => reload({ q }), 250);
        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const node = (f: FolderNode, depth: number): React.ReactNode => {
        const isOpen = openFolders.has(f.id);
        const active = filters.map === f.id;
        return (
            <li key={f.id}>
                <div
                    className={cn(
                        'group flex items-center gap-1 rounded py-0.5 pr-1 text-[13px]',
                        active
                            ? 'bg-brand-soft font-semibold text-primary'
                            : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                    )}
                    style={{ paddingLeft: 4 + depth * 14 }}
                >
                    <button
                        type="button"
                        className={cn(
                            'flex size-4 items-center justify-center text-gray-500',
                            !f.children.length && 'invisible',
                        )}
                        onClick={() => {
                            const n = new Set(openFolders);
                            if (isOpen) n.delete(f.id);
                            else n.add(f.id);
                            setOpenFolders(n);
                        }}
                    >
                        {isOpen ? (
                            <ChevronDown className="size-3.5" />
                        ) : (
                            <ChevronRight className="size-3.5" />
                        )}
                    </button>
                    {rename?.id === f.id ? (
                        <input
                            autoFocus
                            value={rename.name}
                            onChange={(e) =>
                                setRename({ ...rename, name: e.target.value })
                            }
                            onBlur={() => {
                                if (
                                    rename.name.trim() &&
                                    rename.name !== f.name
                                )
                                    router.put(
                                        `/kennis/mappen/${f.id}`,
                                        { name: rename.name.trim() },
                                        { preserveScroll: true },
                                    );
                                setRename(null);
                            }}
                            onKeyDown={(e) =>
                                e.key === 'Enter' &&
                                (e.target as HTMLInputElement).blur()
                            }
                            className="h-6 min-w-0 flex-1 rounded border border-gray-300 px-1"
                        />
                    ) : (
                        <button
                            type="button"
                            className="flex min-w-0 flex-1 items-center gap-1.5 text-left"
                            onClick={() =>
                                reload({ map: active ? null : f.id })
                            }
                        >
                            {active || isOpen ? (
                                <FolderOpen className="size-4 shrink-0" />
                            ) : (
                                <Folder className="size-4 shrink-0" />
                            )}
                            <span
                                className={cn(
                                    'truncate',
                                    f.archived && 'text-gray-400 italic',
                                )}
                            >
                                {f.name}
                                {f.archived && ` ${t('(archived)')}`}
                            </span>
                            <span className="ml-auto text-[11px] text-gray-400 tabular-nums">
                                {f.count || ''}
                            </span>
                        </button>
                    )}
                    {can.folders && (
                        <span className="hidden shrink-0 items-center group-hover:flex">
                            {/* Maximaal 3 lagen: map → submap → submap */}
                            {depth < 2 && (
                                <button
                                    type="button"
                                    title={t('Subfolder')}
                                    className="p-0.5 text-gray-500 hover:text-primary"
                                    onClick={() =>
                                        setNewFolder({ parent: f.id, name: '' })
                                    }
                                >
                                    <FolderPlus className="size-3.5" />
                                </button>
                            )}
                            <button
                                type="button"
                                title={t('Rename')}
                                className="p-0.5 text-gray-500 hover:text-primary"
                                onClick={() =>
                                    setRename({ id: f.id, name: f.name })
                                }
                            >
                                <Pencil className="size-3.5" />
                            </button>
                            {f.archived ? (
                                <button
                                    type="button"
                                    title={t('Restore folder')}
                                    className="p-0.5 text-gray-500 hover:text-primary"
                                    onClick={() =>
                                        router.post(
                                            `/kennis/mappen/${f.id}/herstellen`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <RotateCcw className="size-3.5" />
                                </button>
                            ) : (
                                f.empty && (
                                    <button
                                        type="button"
                                        title={t('Archive empty folder')}
                                        className="p-0.5 text-gray-500 hover:text-primary"
                                        onClick={() =>
                                            void archiveCard({
                                                title: t('Archive folder'),
                                                url: `/kennis/mappen/${f.id}/archiveren`,
                                            })
                                        }
                                    >
                                        <Archive className="size-3.5" />
                                    </button>
                                )
                            )}
                        </span>
                    )}
                </div>
                {isOpen && f.children.length > 0 && (
                    <ul>{f.children.map((c) => node(c, depth + 1))}</ul>
                )}
                {newFolder?.parent === f.id && folderInput(depth + 1)}
            </li>
        );
    };

    const folderInput = (depth: number) => (
        <div style={{ paddingLeft: 22 + depth * 14 }} className="py-0.5">
            <input
                autoFocus
                placeholder={t('Folder name')}
                value={newFolder?.name ?? ''}
                onChange={(e) =>
                    setNewFolder(
                        newFolder && { ...newFolder, name: e.target.value },
                    )
                }
                onBlur={() => {
                    if (newFolder?.name.trim())
                        router.post(
                            '/kennis/mappen',
                            {
                                name: newFolder.name.trim(),
                                parent_id: newFolder.parent,
                            },
                            { preserveScroll: true },
                        );
                    setNewFolder(null);
                }}
                onKeyDown={(e) => {
                    if (e.key === 'Enter')
                        (e.target as HTMLInputElement).blur();
                    if (e.key === 'Escape') setNewFolder(null);
                }}
                className="h-6 w-full rounded border border-gray-300 px-1 text-[13px]"
            />
        </div>
    );

    const th = 'px-2 py-1.5 text-left font-semibold';

    return (
        <>
            <Head title={t('Knowledge management')} />
            {archiveDialog}
            <div className="flex h-full">
                <aside className="w-64 shrink-0 overflow-y-auto border-r border-gray-200 bg-white py-3 pr-2 pl-3 dark:border-slate-800 dark:bg-slate-900">
                    <div className="mb-2 flex items-center">
                        <h2 className="text-sm font-bold">{t('Folders')}</h2>
                        {can.folders && (
                            <button
                                type="button"
                                title={t('New folder')}
                                className="ml-auto rounded p-1 text-primary hover:bg-brand-soft"
                                onClick={() =>
                                    setNewFolder({ parent: null, name: '' })
                                }
                            >
                                <Plus className="size-4" />
                            </button>
                        )}
                    </div>
                    <button
                        type="button"
                        onClick={() => reload({ map: null })}
                        className={cn(
                            'mb-1 flex w-full items-center gap-1.5 rounded px-2 py-0.5 text-left text-[13px]',
                            !filters.map
                                ? 'bg-brand-soft font-semibold text-primary'
                                : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                        )}
                    >
                        <OperatorIcon name="knowledge" className="size-4" />{' '}
                        {t('All knowledge articles')}
                    </button>
                    <ul>{folders.map((f) => node(f, 0))}</ul>
                    {newFolder?.parent === null && folderInput(0)}
                </aside>

                <div className="flex min-w-0 flex-1 flex-col px-6 pt-4 pb-6">
                    <div className="mb-3 flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl">{t('Knowledge articles')}</h1>
                        <span className="text-sm text-gray-500">
                            {items.length}
                        </span>
                        <div className="relative ml-auto">
                            <Search className="absolute top-2 left-2 size-4 text-gray-400" />
                            <input
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder={t('Search by words or KA number…')}
                                className="h-8 w-80 rounded border border-gray-300 bg-white pr-2 pl-8 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                            />
                        </div>
                        <label className="flex items-center gap-1.5 text-[13px]">
                            <Checkbox
                                checked={filters.nieuws}
                                onCheckedChange={(v) =>
                                    reload({ nieuws: v === true })
                                }
                            />{' '}
                            {t('News only')}
                        </label>
                        {(reviewCount > 0 || filters.controle) && (
                            <label className="flex items-center gap-1.5 text-[13px]">
                                <Checkbox
                                    checked={filters.controle}
                                    onCheckedChange={(v) =>
                                        reload({ controle: v === true })
                                    }
                                />{' '}
                                {t('Marked for review (:count)', {
                                    count: reviewCount,
                                })}
                            </label>
                        )}
                        <label className="flex items-center gap-1.5 text-[13px]">
                            <Checkbox
                                checked={filters.gearchiveerd}
                                onCheckedChange={(v) =>
                                    reload({ gearchiveerd: v === true })
                                }
                            />{' '}
                            {t('Archived')}
                        </label>
                        {can.create && (
                            <Button
                                onClick={() =>
                                    open(
                                        `/kennis/nieuw${filters.map ? `?map=${filters.map}` : ''}`,
                                    )
                                }
                            >
                                <Plus /> {t('New knowledge article')}
                            </Button>
                        )}
                    </div>
                    <div className="min-h-0 flex-1 overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                        <table className="tf-grid w-full table-fixed text-[13px]">
                            <thead className="sticky top-0 z-10 bg-gray-100 dark:bg-slate-800">
                                <tr>
                                    <SortableTh
                                        label={t('Number')}
                                        sortKey="number"
                                        sort={sort}
                                        onSort={setSort}
                                        className={cn(th, 'w-28')}
                                    />
                                    <SortableTh
                                        label={t('Title')}
                                        sortKey="title"
                                        sort={sort}
                                        onSort={setSort}
                                        className={th}
                                    />
                                    <SortableTh
                                        label={t('Folder')}
                                        sortKey="folder"
                                        sort={sort}
                                        onSort={setSort}
                                        className={cn(th, 'w-44')}
                                    />
                                    <SortableTh
                                        label={t('Status')}
                                        sortKey="status"
                                        sort={sort}
                                        onSort={setSort}
                                        className={cn(th, 'w-28')}
                                    />
                                    <SortableTh
                                        label={t('Maintainer')}
                                        sortKey="manager"
                                        sort={sort}
                                        onSort={setSort}
                                        className={cn(th, 'w-40')}
                                    />
                                    <th className={cn(th, 'w-16')}>{t('SSP')}</th>
                                    <SortableTh
                                        label={t('Modified')}
                                        sortKey="updated_at"
                                        sort={sort}
                                        onSort={setSort}
                                        className={cn(th, 'w-28')}
                                    />
                                </tr>
                            </thead>
                            <tbody>
                                {sorted.map((r) => (
                                    <tr
                                        key={r.id}
                                        onDoubleClick={() =>
                                            open(`/kennis/${r.id}`)
                                        }
                                        className={cn(
                                            'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                            (r.archived ||
                                                (r.status !== 'In gebruik' &&
                                                    !r.review)) &&
                                                'text-gray-400',
                                        )}
                                    >
                                        <td className="px-2 py-1">
                                            <button
                                                type="button"
                                                className="text-primary tabular-nums hover:underline"
                                                onClick={() =>
                                                    open(`/kennis/${r.id}`)
                                                }
                                            >
                                                {r.number}
                                            </button>
                                        </td>
                                        <td
                                            className="truncate px-2 py-1"
                                            onClick={() =>
                                                open(`/kennis/${r.id}`)
                                            }
                                        >
                                            {r.title}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {r.folder}
                                        </td>
                                        <td
                                            className={cn(
                                                'truncate px-2 py-1',
                                                r.review &&
                                                    'font-medium text-amber-700 dark:text-amber-400',
                                            )}
                                        >
                                            {r.status}
                                        </td>
                                        <td className="truncate px-2 py-1">
                                            {r.manager}
                                        </td>
                                        <td
                                            className="max-w-56 truncate px-2 py-1"
                                            title={
                                                r.audience
                                                    ? t('Only: :audience', {
                                                          audience: r.audience,
                                                      })
                                                    : undefined
                                            }
                                        >
                                            {r.ssp
                                                ? r.audience
                                                    ? t('Only: :audience', {
                                                          audience: r.audience,
                                                      })
                                                    : t('Yes')
                                                : ''}
                                        </td>
                                        <td className="px-2 py-1 tabular-nums">
                                            {r.updated_at}
                                        </td>
                                    </tr>
                                ))}
                                {sorted.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-10 text-center text-gray-500"
                                        >
                                            {filters.q
                                                ? t('Nothing found.')
                                                : t('No knowledge articles in this folder yet.')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}
