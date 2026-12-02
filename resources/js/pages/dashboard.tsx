import { MaintenanceWidget } from '@/components/operator/maintenance';
import { Head, router, usePage } from '@inertiajs/react';
import {
    BookOpen,
    ChevronDown,
    ChevronRight,
    ExternalLink,
    GripVertical,
    LayoutGrid,
    Link2,
    Megaphone,
    Pencil,
    Plus,
    RotateCcw,
    Siren,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLogo from '@/components/app-logo';
import { OperatorIcon } from '@/components/operator/icons';
import type { OperatorIconName } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { RefreshButton } from '@/components/refresh-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { ModuleKey, ModuleStates } from '@/lib/modules';
import { moduleOfUrl, useModules } from '@/lib/modules';
import { t, tc } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { RichText } from '@/components/rich-editor';
import { LinkDialog } from '@/components/link-dialog';

/* ------------------------------------------------------------------ */
/* Typen en catalogus                                                  */
/* ------------------------------------------------------------------ */

type WidgetType =
    | 'groups'
    | 'tasks'
    | 'tiles'
    | 'news'
    | 'major'
    | 'changes'
    | 'problems'
    | 'links'
    | 'web'
    | 'item';
type Widget = {
    id: string;
    type: WidgetType;
    title?: string | null;
    collapsed?: boolean;
    config?: {
        tiles?: string[];
        groups?: number[];
        links?: { title: string; url: string }[];
        url?: string;
        height?: number;
        /** Widget "Kennisitem": welk item */
        item_id?: number;
        item_label?: string;
    };
};
type Layout = { columns: [Widget[], Widget[]] };

type News = {
    id: number;
    number: string;
    title: string;
    snippet: string;
    date: string;
    /** Volledige opgemaakte tekst */
    html?: string | null;
}[];
type Counts = { mine: number; group: number };
/** Mijn taken: per eigen behandelaarsgroep de bakken die die groep heeft */
type TaskGroup = {
    id: number;
    name: string;
    rows: {
        key: string;
        label: string;
        icon: OperatorIconName;
        counts: Counts;
        mineUrl: string;
        groupUrl: string;
    }[];
};
type Props = {
    myTasks: TaskGroup[];
    layout: Layout | null;
    news: News;
    canEditNews: boolean;
    majors: Major[];
};
type SharedProps = {
    auth: { user: { name: string } };
    tenant: { name: string };
    permissions: Record<string, string[]>;
};

const CATALOG: Record<
    WidgetType,
    {
        title: string;
        description: string;
        icon: React.ComponentType<{ className?: string }>;
        editable: boolean;
    }
> = {
    groups: {
        title: t('Tickets per operator group'),
        description:
            t('Number of tickets per operator group: for you and for the group.'),
        icon: ({ className }) => (
            <OperatorIcon name="operator_group" className={className} />
        ),
        editable: true,
    },
    tasks: {
        title: t('My tasks'),
        description:
            t(
            'Per operator group, the queues of that group (tickets, changes, activities, problems, tasks): for you and not yet assigned.',
        ),
        icon: ({ className }) => (
            <OperatorIcon name="taskboard" className={className} />
        ),
        editable: true,
    },
    tiles: {
        title: t('Quick access'),
        description: t('Large tiles to overviews and new cards.'),
        icon: LayoutGrid,
        editable: true,
    },
    item: {
        title: t('Knowledge article'),
        description:
            t(
            'One knowledge article in full on your dashboard, e.g. a work instruction, incident procedure or announcement.',
        ),
        icon: BookOpen,
        editable: true,
    },
    news: {
        title: t('Latest news'),
        description:
            t(
            'News items from the knowledge base (knowledge articles shown as news).',
        ),
        icon: Megaphone,
        editable: false,
    },
    changes: {
        title: t('Upcoming changes'),
        description:
            t(
            'Ongoing changes in order of planned implementation, with phase and coordinator.',
        ),
        icon: ({ className }) => (
            <OperatorIcon name="change" className={className} />
        ),
        editable: false,
    },
    problems: {
        title: t('Current problems'),
        description:
            t(
            'Problems that are not yet resolved, with the number of linked tickets; known errors marked. Use the ticket icons to register a linked ticket directly.',
        ),
        icon: ({ className }) => (
            <OperatorIcon name="problem" className={className} />
        ),
        editable: false,
    },
    major: {
        title: t('Current major incidents'),
        description: t('Ongoing major disruptions.'),
        icon: Siren,
        editable: false,
    },
    links: {
        title: t('Shortcuts'),
        description: t('Your own links, e.g. monitoring or documentation.'),
        icon: Link2,
        editable: true,
    },
    web: {
        title: t('Web widget'),
        description:
            t('An (https) web page in a widget, e.g. a status page.'),
        icon: ExternalLink,
        editable: true,
    },
};

type TileDef = {
    label: string;
    icon: OperatorIconName;
    href?: string;
    perm?: string;
};
const TILES: Record<string, TileDef> = {
    new_ticket: {
        label: t('New ticket'),
        icon: 'ticket1',
        href: '/meldingen/nieuw?lijn=1',
        perm: 'tickets.first_line',
    },
    tickets: {
        label: t('Tickets'),
        icon: 'ticket1',
        href: '/meldingen/eerstelijns',
        perm: 'tickets.first_line',
    },
    persons: {
        label: t('Persons'),
        icon: 'users',
        href: '/personen',
        perm: 'relations.persons',
    },
    organisations: {
        label: t('Organisations'),
        icon: 'organisation',
        href: '/organisaties',
        perm: 'relations.organisations',
    },
    operators: {
        label: t('Operators'),
        icon: 'operator',
        href: '/behandelaars',
        perm: 'admin.operators',
    },
    groups: {
        label: t('Operator groups'),
        icon: 'operator_group',
        href: '/behandelaarsgroepen',
        perm: 'admin.operator_groups',
    },
    assets: {
        label: t('Assets'),
        icon: 'asset',
        href: '/assets',
        perm: 'assets.assets',
    },
    new_asset: {
        label: t('New asset'),
        icon: 'asset',
        href: '/assets/nieuw',
        perm: 'assets.assets',
    },
    knowledge: {
        label: t('Knowledge base'),
        icon: 'knowledge',
        href: '/kennis',
        perm: 'knowledge.items',
    },
    changes: {
        label: t('Changes'),
        icon: 'change',
        href: '/wijzigingen',
        perm: 'changes.changes',
    },
    change_calendar: {
        label: t('Change calendar'),
        icon: 'change_calendar',
        href: '/wijzigingsagenda',
        perm: 'changes.changes',
    },
    problems: {
        label: t('Problems'),
        icon: 'problem',
        href: '/problemen',
        perm: 'problems.problems',
    },
    planning: {
        label: t('Planner'),
        icon: 'planning',
        href: '/planbord',
        perm: 'planning.board',
    },
    taskboard: {
        label: t('Task board'),
        icon: 'taskboard',
        href: '/takenbord',
        perm: 'tickets.first_line',
    },
    modules: { label: t('Modules'), icon: 'modules', href: '/modules' },
    settings: {
        label: t('Settings'),
        icon: 'settings',
        href: '/instellingen',
    },
};

/** Widgets en tegels die bij een uit te zetten functie horen (Instellingen → Functies). */
const WIDGET_FEATURE: Partial<Record<WidgetType, ModuleKey>> = {
    news: 'knowledge',
    changes: 'changes',
    problems: 'problems',
};
const widgetOn = (type: WidgetType, f: ModuleStates) =>
    !WIDGET_FEATURE[type] || f[WIDGET_FEATURE[type]!];
const tileOn = (key: string, f: ModuleStates) => {
    const href = TILES[key]?.href;
    const m = href ? moduleOfUrl(href) : null;
    return !m || f[m];
};

const uid = () => Math.random().toString(36).slice(2, 10);

const DEFAULT_LAYOUT: Layout = {
    columns: [
        [
            { id: 'tasks', type: 'tasks' },
            {
                id: 'tiles',
                type: 'tiles',
                config: {
                    tiles: [
                        'new_ticket',
                        'tickets',
                        'persons',
                        'assets',
                        'knowledge',
                        'changes',
                        'planning',
                        'modules',
                    ],
                },
            },
        ],
        [
            { id: 'news', type: 'news' },
            { id: 'major', type: 'major' },
            { id: 'changes', type: 'changes' },
            { id: 'problems', type: 'problems' },
            { id: 'links', type: 'links', config: { links: [] } },
        ],
    ],
};

/** De oude widget "Meldingen per behandelaarsgroep" is opgegaan in Mijn taken: één overzicht, niet dubbel. */
function normalize(layout: Layout | null): Layout | null {
    if (!layout) return null;
    const hasTasks = layout.columns.flat().some((w) => w.type === 'tasks');
    let converted = hasTasks;
    return {
        columns: layout.columns.map((col) =>
            col.flatMap((w) => {
                if (w.type !== 'groups') return [w];
                if (converted) return [];
                converted = true;
                return [{ ...w, type: 'tasks' as const }];
            }),
        ) as Layout['columns'],
    };
}

const openTab = (href: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: href }));

/* ------------------------------------------------------------------ */
/* Pagina                                                              */
/* ------------------------------------------------------------------ */

export default function Dashboard({
    myTasks,
    layout: saved,
    news,
    canEditNews,
    majors,
}: Props) {
    const { auth, tenant } = usePage<SharedProps>().props;
    useTab({ title: t('Start page'), icon: 'home' });
    const features = useModules();

    const [layout, setLayout] = useState<Layout>(
        normalize(saved) ?? DEFAULT_LAYOUT,
    );
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<Widget | null>(null);
    const [drag, setDrag] = useState<{ id: string } | null>(null);
    const [dropAt, setDropAt] = useState<{ col: number; index: number } | null>(
        null,
    );

    useEffect(() => setLayout(normalize(saved) ?? DEFAULT_LAYOUT), [saved]);

    const persist = (next: Layout | null) => {
        setLayout(next ?? DEFAULT_LAYOUT);
        router.patch(
            '/settings/preferences',
            { dashboard: next },
            { preserveScroll: true, preserveState: true, only: ['layout'] },
        );
    };

    const update = (id: string, patch: Partial<Widget>) =>
        persist({
            columns: layout.columns.map((col) =>
                col.map((w) => (w.id === id ? { ...w, ...patch } : w)),
            ) as Layout['columns'],
        });

    const remove = (id: string) =>
        persist({
            columns: layout.columns.map((col) =>
                col.filter((w) => w.id !== id),
            ) as Layout['columns'],
        });

    const add = (type: WidgetType) => {
        const w: Widget = {
            id: uid(),
            type,
            config:
                type === 'tiles'
                    ? { tiles: ['persons', 'organisations', 'modules'] }
                    : type === 'links'
                      ? { links: [] }
                      : {},
        };
        const shortest =
            layout.columns[0].length <= layout.columns[1].length ? 0 : 1;
        const next = layout.columns.map((c, i) =>
            i === shortest ? [w, ...c] : c,
        ) as Layout['columns'];
        persist({ columns: next });
        setAdding(false);
        if (CATALOG[type].editable && type !== 'tasks') setEditing(w);
    };

    const drop = (col: number, index: number) => {
        if (!drag) return;
        const widget = layout.columns.flat().find((w) => w.id === drag.id);
        if (!widget) return;
        const cols = layout.columns.map((c) =>
            c.filter((w) => w.id !== drag.id),
        );
        // index corrigeren als het item in dezelfde kolom boven de drop-positie stond
        const original = layout.columns[col].findIndex((w) => w.id === drag.id);
        const at = original !== -1 && original < index ? index - 1 : index;
        cols[col].splice(at, 0, widget);
        persist({ columns: cols as Layout['columns'] });
        setDrag(null);
        setDropAt(null);
    };

    return (
        <>
            <Head title={t('Start page')} />
            <div className="min-h-full">
                <div className="mx-auto max-w-[1600px] p-6 pb-10">
                    <div className="mb-5 flex items-baseline gap-6">
                        <h1 className="text-2xl text-slate-800 dark:text-slate-100">
                            {t('Welcome :name', {
                                name: auth.first_name ?? auth.user.name,
                            })}
                        </h1>
                        <span className="text-2xl font-semibold text-slate-900 dark:text-slate-100">
                            {(tenant as { home_title?: string }).home_title ??
                                tenant.name}
                        </span>
                        <div className="ml-auto flex gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setAdding(true)}
                            >
                                <Plus /> {t('Add widget')}
                            </Button>
                            <RefreshButton label={t('Refresh')} />
                        </div>
                    </div>
                    {/* Aangekondigd onderhoud: altijd bovenaan, niet weg te klikken */}
                    <MaintenanceWidget />

                    <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                        {layout.columns.map((col, ci) => (
                            <div
                                key={ci}
                                className={cn(
                                    'min-h-24 space-y-5 rounded-md',
                                    drag &&
                                        'outline-2 outline-offset-4 outline-gray-300 outline-dashed dark:outline-slate-700',
                                )}
                                onDragOver={(e) => {
                                    e.preventDefault();
                                    if (col.length === 0 || dropAt?.col !== ci)
                                        setDropAt({
                                            col: ci,
                                            index: col.length,
                                        });
                                }}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    drop(
                                        ci,
                                        dropAt?.col === ci
                                            ? dropAt.index
                                            : col.length,
                                    );
                                }}
                            >
                                {col.map((w, wi) =>
                                    !widgetOn(w.type, features) ? null : (
                                        <div
                                            key={w.id}
                                            onDragOver={(e) => {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                const r = (
                                                    e.currentTarget as HTMLElement
                                                ).getBoundingClientRect();
                                                setDropAt({
                                                    col: ci,
                                                    index:
                                                        e.clientY <
                                                        r.top + r.height / 2
                                                            ? wi
                                                            : wi + 1,
                                                });
                                            }}
                                            onDrop={(e) => {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                drop(
                                                    ci,
                                                    dropAt?.col === ci
                                                        ? dropAt.index
                                                        : wi,
                                                );
                                            }}
                                            className="relative"
                                        >
                                            {dropAt?.col === ci &&
                                                dropAt.index === wi &&
                                                drag && (
                                                    <div className="absolute -top-3 right-0 left-0 h-1 rounded bg-primary" />
                                                )}
                                            {dropAt?.col === ci &&
                                                dropAt.index === wi + 1 &&
                                                wi === col.length - 1 &&
                                                drag && (
                                                    <div className="absolute right-0 -bottom-3 left-0 h-1 rounded bg-primary" />
                                                )}
                                            <WidgetFrame
                                                widget={w}
                                                dragging={drag?.id === w.id}
                                                onDragStart={() =>
                                                    setDrag({ id: w.id })
                                                }
                                                onDragEnd={() => {
                                                    setDrag(null);
                                                    setDropAt(null);
                                                }}
                                                onToggle={() =>
                                                    update(w.id, {
                                                        collapsed: !w.collapsed,
                                                    })
                                                }
                                                onEdit={
                                                    CATALOG[w.type].editable
                                                        ? () => setEditing(w)
                                                        : undefined
                                                }
                                                onRemove={() => remove(w.id)}
                                            >
                                                <WidgetBody
                                                    widget={w}
                                                    myTasks={myTasks}
                                                    news={news}
                                                    majors={majors}
                                                    canEditNews={canEditNews}
                                                />
                                            </WidgetFrame>
                                        </div>
                                    ),
                                )}
                                {col.length === 0 && (
                                    <div className="rounded-md border border-dashed border-gray-300 p-6 text-center text-sm text-gray-400 dark:border-slate-700">
                                        {t('Drag a widget here')}
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
                <AppLogo className="pointer-events-none fixed right-8 bottom-6 text-base opacity-50" />
            </div>

            <AddWidgetDialog
                open={adding}
                onOpenChange={setAdding}
                onAdd={add}
                onReset={() => {
                    persist(null);
                    setAdding(false);
                }}
            />
            {editing && (
                <EditWidgetDialog
                    widget={editing}
                    groups={myTasks}
                    onClose={() => setEditing(null)}
                    onSave={(patch) => {
                        update(editing.id, patch);
                        setEditing(null);
                    }}
                />
            )}
        </>
    );
}

/* ------------------------------------------------------------------ */
/* Widget-frame (kop met inklappen / bewerken / sluiten + sleepgreep)  */
/* ------------------------------------------------------------------ */

function WidgetFrame({
    widget,
    dragging,
    children,
    onDragStart,
    onDragEnd,
    onToggle,
    onEdit,
    onRemove,
}: {
    widget: Widget;
    dragging: boolean;
    children: React.ReactNode;
    onDragStart: () => void;
    onDragEnd: () => void;
    onToggle: () => void;
    onEdit?: () => void;
    onRemove: () => void;
}) {
    const title = widget.title || CATALOG[widget.type].title;
    const iconBtn =
        'flex size-6 items-center justify-center rounded text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-slate-800 dark:hover:text-slate-200';

    return (
        <section
            className={cn(
                'overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900',
                dragging && 'opacity-40',
            )}
        >
            <header
                draggable
                onDragStart={(e) => {
                    e.dataTransfer.effectAllowed = 'move';
                    onDragStart();
                }}
                onDragEnd={onDragEnd}
                className={cn(
                    'group flex cursor-grab items-center gap-2 px-4 py-2.5 active:cursor-grabbing',
                    !widget.collapsed &&
                        'border-b border-gray-300 dark:border-slate-700',
                )}
            >
                <button
                    type="button"
                    onClick={onToggle}
                    className={iconBtn}
                    title={widget.collapsed ? t('Expand') : t('Collapse')}
                >
                    {widget.collapsed ? (
                        <ChevronRight className="size-4" />
                    ) : (
                        <ChevronDown className="size-4" />
                    )}
                </button>
                <h2 className="text-[15px] font-bold text-slate-900 dark:text-slate-100">
                    {title}
                </h2>
                <GripVertical className="ml-1 size-4 text-gray-300 opacity-0 group-hover:opacity-100 dark:text-slate-600" />
                <div className="ml-auto flex items-center gap-0.5">
                    {onEdit && (
                        <button
                            type="button"
                            onClick={onEdit}
                            className={iconBtn}
                            title={t('Edit')}
                        >
                            <Pencil className="size-3.5" />
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={onRemove}
                        className={iconBtn}
                        title={t('Remove widget')}
                    >
                        <X className="size-4" />
                    </button>
                </div>
            </header>
            {!widget.collapsed && <div className="px-4 py-3">{children}</div>}
        </section>
    );
}

/* ------------------------------------------------------------------ */
/* Inhoud per widget                                                   */
/* ------------------------------------------------------------------ */

function CountRow({
    label,
    mine,
    group,
    icon,
    onClick,
    mineUrl,
    groupUrl,
}: {
    label: string;
    mine: number;
    group: number;
    icon?: OperatorIconName;
    onClick?: () => void;
    mineUrl?: string;
    groupUrl?: string;
}) {
    const num = (n: number, url?: string) => (
        <button
            type="button"
            disabled={!url}
            onClick={() => url && openTab(url)}
            className={cn(
                'w-16 rounded text-center text-primary tabular-nums',
                n ? 'font-bold' : 'opacity-70',
                url && 'hover:bg-brand-soft hover:underline',
            )}
        >
            {n}
        </button>
    );
    return (
        <div className="flex items-center border-b border-gray-200 py-1.5 text-sm last:border-0 dark:border-slate-800">
            <button
                type="button"
                onClick={onClick}
                disabled={!onClick}
                className={cn(
                    'flex flex-1 items-center gap-2 text-left font-medium text-slate-800 dark:text-slate-200',
                    onClick && 'hover:text-primary',
                )}
            >
                {icon && (
                    <OperatorIcon
                        name={icon}
                        className="size-[18px] text-primary"
                    />
                )}
                {label}
            </button>
            {num(mine, mineUrl)}
            {num(group, groupUrl)}
        </div>
    );
}

function CountHeader() {
    return (
        <div className="flex pb-1 text-xs font-medium text-slate-400">
            <span className="flex-1" />
            <span className="w-16 text-center">{t('Me')}</span>
            <span className="w-16 text-center">{t('Group')}</span>
        </div>
    );
}

function WidgetBody({
    widget,
    myTasks,
    news,
    majors,
    canEditNews,
}: {
    widget: Widget;
    myTasks: TaskGroup[];
    news: News;
    majors: Major[];
    canEditNews: boolean;
}) {
    const { permissions } = usePage<SharedProps>().props;
    const features = useModules();
    const can = (perm?: string) =>
        !perm || (permissions?.[perm] ?? []).includes('read');

    switch (widget.type) {
        case 'groups':
        case 'tasks': {
            // Oude widget "Meldingen per behandelaarsgroep" is opgegaan in Mijn taken
            const selected = widget.config?.groups;
            const shown = selected?.length
                ? myTasks.filter((g) => selected.includes(g.id))
                : myTasks;
            return (
                <>
                    <div className="flex pb-1 text-xs font-medium text-slate-400">
                        <span className="flex-1" />
                        <span className="w-16 text-center">{t('Me')}</span>
                        <span
                            className="w-16 text-center"
                            title={t(
                                'In the group, not yet assigned to an operator',
                            )}
                        >
                            {t('Group')}
                        </span>
                    </div>
                    {shown.map((g) => (
                        <div key={g.id} className="mb-2 last:mb-0">
                            <div className="border-b border-gray-300 pt-1 pb-0.5 text-[13px] font-bold text-slate-700 dark:border-slate-700 dark:text-slate-200">
                                {g.name}
                            </div>
                            {g.rows.map((r) => (
                                <CountRow
                                    key={r.key}
                                    icon={r.icon}
                                    label={r.label}
                                    mine={r.counts.mine}
                                    group={r.counts.group}
                                    mineUrl={r.mineUrl}
                                    groupUrl={r.groupUrl}
                                />
                            ))}
                        </div>
                    ))}
                    {shown.length === 0 && (
                        <p className="text-sm text-slate-500">
                            {t('You are not in an operator group yet.')}
                        </p>
                    )}
                </>
            );
        }
        case 'tiles':
            return (
                <div className="grid grid-cols-[repeat(auto-fill,minmax(110px,1fr))] gap-3">
                    {(widget.config?.tiles ?? []).map((key) => {
                        const tile = TILES[key];
                        if (!tile || !tileOn(key, features)) return null;
                        const enabled = !!tile.href && can(tile.perm);
                        return (
                            <button
                                key={key}
                                type="button"
                                disabled={!enabled}
                                onClick={() => tile.href && openTab(tile.href)}
                                title={enabled ? undefined : t('Coming soon')}
                                className={cn(
                                    'flex aspect-square flex-col items-center justify-center gap-2 rounded-lg bg-primary text-center text-xs font-medium text-white transition hover:bg-brand-strong',
                                    !enabled &&
                                        'cursor-default opacity-50 hover:bg-primary',
                                )}
                            >
                                <OperatorIcon
                                    plain
                                    name={tile.icon}
                                    className="size-7"
                                />
                                {tile.label}
                            </button>
                        );
                    })}
                    {!widget.config?.tiles?.length && (
                        <p className="text-sm text-slate-500">
                            {t(
                                'No tiles chosen. Click the pencil to choose tiles.',
                            )}
                        </p>
                    )}
                </div>
            );
        case 'news':
            return (
                <div>
                    {news.length === 0 && (
                        <p className="text-sm text-slate-500">
                            {t('No news.')}
                        </p>
                    )}
                    <ul className="divide-y divide-gray-200 dark:divide-slate-800">
                        {news.map((n, i) => (
                            <li key={n.id}>
                                <button
                                    type="button"
                                    onClick={() => openTab(`/nieuws/${n.id}`)}
                                    className="block w-full py-2 text-left hover:bg-gray-50 dark:hover:bg-slate-800/50"
                                >
                                    <div className="flex items-baseline gap-2">
                                        {/* KI-nummer, zodat je ernaar kunt verwijzen (zoals overal bij kennisitems) */}
                                        {n.number && (
                                            <span className="shrink-0 text-[11px] font-semibold text-slate-500 tabular-nums">
                                                {n.number}
                                            </span>
                                        )}
                                        <span className="text-sm font-semibold text-gray-900 dark:text-slate-100">
                                            {n.title}
                                        </span>
                                        <span className="ml-auto shrink-0 text-[11px] text-slate-400">
                                            {n.date}
                                        </span>
                                    </div>
                                    {n.snippet && !(i === 0 && n.html) && (
                                        <p className="line-clamp-2 text-[13px] text-slate-600 dark:text-slate-400">
                                            {n.snippet}
                                        </p>
                                    )}
                                </button>
                                {/* Nieuwste bericht volledig en opgemaakt */}
                                {i === 0 && n.html && (
                                    <div className="pb-3 text-[13px]">
                                        <RichText
                                            className="tf-article"
                                            html={n.html}
                                        />
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                    {canEditNews && (
                        <button
                            type="button"
                            onClick={() => openTab('/kennis/nieuw?nieuws=1')}
                            className="mt-2 text-[13px] font-medium text-primary hover:underline"
                        >
                            + {t('News item')}
                        </button>
                    )}
                </div>
            );
        case 'major':
            return <MajorList majors={majors} />;
        case 'changes':
            return <UpcomingChanges />;
        case 'problems':
            return <OpenProblems />;
        case 'links':
            return (
                <ul className="divide-y divide-gray-200 dark:divide-slate-800">
                    {(widget.config?.links ?? []).map((l, i) => (
                        <li key={i}>
                            <a
                                href={l.url}
                                target={
                                    l.url.startsWith('/') ? undefined : '_blank'
                                }
                                rel="noreferrer"
                                onClick={(e) => {
                                    if (l.url.startsWith('/')) {
                                        e.preventDefault();
                                        openTab(l.url);
                                    }
                                }}
                                className="flex items-center gap-2 py-1.5 text-sm font-medium text-primary hover:underline"
                            >
                                <Link2 className="size-4" /> {l.title}
                            </a>
                        </li>
                    ))}
                    {!widget.config?.links?.length && (
                        <li className="text-sm text-slate-500">
                            {t(
                                'No shortcuts yet. Click the pencil to add some.',
                            )}
                        </li>
                    )}
                </ul>
            );
        case 'item':
            return widget.config?.item_id ? (
                <PinnedItem id={widget.config.item_id} />
            ) : (
                <p className="text-sm text-slate-500">
                    {t(
                        'No knowledge article chosen yet. Click the pencil to choose one.',
                    )}
                </p>
            );
        case 'web':
            return widget.config?.url ? (
                <iframe
                    src={widget.config.url}
                    title={widget.title ?? t('Web widget')}
                    sandbox="allow-scripts allow-same-origin allow-popups"
                    referrerPolicy="no-referrer"
                    className="w-full rounded border-0"
                    style={{ height: widget.config.height ?? 300 }}
                />
            ) : (
                <p className="text-sm text-slate-500">
                    {t('No URL set yet.')}
                </p>
            );
    }
}

/* ------------------------------------------------------------------ */
/* Dialogen                                                            */
/* ------------------------------------------------------------------ */

function AddWidgetDialog({
    open,
    onOpenChange,
    onAdd,
    onReset,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    onAdd: (t: WidgetType) => void;
    onReset: () => void;
}) {
    const features = useModules();
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{t('Customise home')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'Choose a widget to add. You can then drag, collapse, edit and remove widgets.',
                        )}
                    </DialogDescription>
                </DialogHeader>
                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    {(Object.keys(CATALOG) as WidgetType[])
                        .filter(
                            (type) =>
                                type !== 'groups' && widgetOn(type, features),
                        )
                        .map((type) => {
                            const c = CATALOG[type];
                            return (
                                <button
                                    key={type}
                                    type="button"
                                    onClick={() => onAdd(type)}
                                    className="flex gap-3 rounded-md border border-gray-300 p-3 text-left transition hover:border-primary hover:bg-brand-soft dark:border-slate-700"
                                >
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-md bg-primary text-white">
                                        <c.icon className="size-5" />
                                    </span>
                                    <span>
                                        <span className="block text-[13px] font-semibold">
                                            {c.title}
                                        </span>
                                        <span className="block text-[11px] leading-snug text-gray-500">
                                            {c.description}
                                        </span>
                                    </span>
                                </button>
                            );
                        })}
                </div>
                <DialogFooter className="sm:justify-between">
                    <Button variant="ghost" onClick={onReset}>
                        <RotateCcw /> {t('Revert to default')}
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('Close')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 dark:border-slate-700 dark:bg-slate-900';

function EditWidgetDialog({
    widget,
    groups,
    onClose,
    onSave,
}: {
    widget: Widget;
    groups: { id: number; name: string }[];
    onClose: () => void;
    onSave: (patch: Partial<Widget>) => void;
}) {
    const features = useModules();
    const [title, setTitle] = useState(widget.title ?? '');
    const [config, setConfig] = useState(widget.config ?? {});
    const [linkDraft, setLinkDraft] = useState({ title: '', url: '' });
    const [pickItem, setPickItem] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const save = () => {
        if (
            widget.type === 'web' &&
            config.url &&
            !/^https:\/\//i.test(config.url)
        ) {
            setError(t('Use an https:// address.'));
            return;
        }
        onSave({ title: title || null, config });
    };

    const toggle = <T,>(list: T[] | undefined, item: T) =>
        (list ?? []).includes(item)
            ? (list ?? []).filter((x) => x !== item)
            : [...(list ?? []), item];

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {t('Edit :name', {
                            name: CATALOG[widget.type].title,
                        })}
                    </DialogTitle>
                </DialogHeader>

                <div className="space-y-3 text-[13px]">
                    {
                        <label className="block">
                            <span className="mb-1 block font-medium">
                                {t('Title')}
                            </span>
                            <input
                                className={input}
                                value={title}
                                placeholder={CATALOG[widget.type].title}
                                onChange={(e) => setTitle(e.target.value)}
                            />
                        </label>
                    }

                    {(widget.type === 'tasks' || widget.type === 'groups') && (
                        <div>
                            <span className="mb-1 block font-medium">
                                {t('Show operator groups')}
                            </span>
                            <p className="mb-2 text-xs text-gray-500">
                                {t('Nothing ticked = all operator groups.')}
                            </p>
                            {groups.map((g) => (
                                <label
                                    key={g.id}
                                    className="flex items-center gap-2 py-0.5"
                                >
                                    <Checkbox
                                        checked={(config.groups ?? []).includes(
                                            g.id,
                                        )}
                                        onCheckedChange={() =>
                                            setConfig({
                                                ...config,
                                                groups: toggle(
                                                    config.groups,
                                                    g.id,
                                                ),
                                            })
                                        }
                                    />{' '}
                                    {g.name}
                                </label>
                            ))}
                        </div>
                    )}

                    {widget.type === 'tiles' && (
                        <div>
                            <span className="mb-1 block font-medium">
                                {t('Tiles')}
                            </span>
                            <div className="grid grid-cols-2 gap-x-4">
                                {Object.entries(TILES)
                                    .filter(([key]) => tileOn(key, features))
                                    .map(([key, tile]) => (
                                        <label
                                            key={key}
                                            className="flex items-center gap-2 py-0.5"
                                        >
                                            <Checkbox
                                                checked={(
                                                    config.tiles ?? []
                                                ).includes(key)}
                                                onCheckedChange={() =>
                                                    setConfig({
                                                        ...config,
                                                        tiles: toggle(
                                                            config.tiles,
                                                            key,
                                                        ),
                                                    })
                                                }
                                            />
                                            <OperatorIcon
                                                name={tile.icon}
                                                className="size-4 text-primary"
                                            />{' '}
                                            {tile.label}
                                            {!tile.href && (
                                                <span className="text-[10px] text-gray-400">
                                                    {t('coming soon')}
                                                </span>
                                            )}
                                        </label>
                                    ))}
                            </div>
                        </div>
                    )}

                    {widget.type === 'links' && (
                        <div>
                            <span className="mb-1 block font-medium">
                                {t('Shortcuts')}
                            </span>
                            <ul className="mb-2 divide-y divide-gray-200 rounded border border-gray-300 dark:divide-slate-800 dark:border-slate-700">
                                {(config.links ?? []).map((l, i) => (
                                    <li
                                        key={i}
                                        className="flex items-center gap-2 px-2 py-1"
                                    >
                                        <span className="flex-1 truncate font-medium">
                                            {l.title}
                                        </span>
                                        <span className="max-w-[50%] truncate text-xs text-gray-500">
                                            {l.url}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setConfig({
                                                    ...config,
                                                    links: (
                                                        config.links ?? []
                                                    ).filter((_, j) => j !== i),
                                                })
                                            }
                                            className="rounded p-1 text-gray-400 hover:text-red-600"
                                        >
                                            <Trash2 className="size-3.5" />
                                        </button>
                                    </li>
                                ))}
                                {!config.links?.length && (
                                    <li className="px-2 py-1.5 text-xs text-gray-500">
                                        {t('No links yet.')}
                                    </li>
                                )}
                            </ul>
                            <div className="flex gap-2">
                                <input
                                    className={input}
                                    placeholder={t('Title')}
                                    value={linkDraft.title}
                                    onChange={(e) =>
                                        setLinkDraft({
                                            ...linkDraft,
                                            title: e.target.value,
                                        })
                                    }
                                />
                                <input
                                    className={input}
                                    placeholder="https://…"
                                    value={linkDraft.url}
                                    onChange={(e) =>
                                        setLinkDraft({
                                            ...linkDraft,
                                            url: e.target.value,
                                        })
                                    }
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        if (
                                            !linkDraft.title ||
                                            !/^(https?:\/\/|\/(?!\/))/i.test(
                                                linkDraft.url,
                                            )
                                        ) {
                                            setError(
                                                t(
                                                    'Enter a title and an https:// address.',
                                                ),
                                            );
                                            return;
                                        }
                                        setError(null);
                                        setConfig({
                                            ...config,
                                            links: [
                                                ...(config.links ?? []),
                                                linkDraft,
                                            ],
                                        });
                                        setLinkDraft({ title: '', url: '' });
                                    }}
                                >
                                    <Plus />
                                </Button>
                            </div>
                        </div>
                    )}

                    {widget.type === 'item' && (
                        <div>
                            <span className="mb-1 block font-medium">
                                {t('Knowledge article')}
                            </span>
                            <div className="flex items-center gap-2">
                                <span className="min-w-0 flex-1 truncate">
                                    {config.item_label ?? t('Nothing chosen yet')}
                                </span>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setPickItem(true)}
                                >
                                    {t('Choose…')}
                                </Button>
                            </div>
                            <LinkDialog
                                open={pickItem}
                                onOpenChange={setPickItem}
                                title={t('Choose knowledge article')}
                                resource="kennisitems"
                                single
                                endpoint="/kennis/suggesties"
                                exclude={[]}
                                onLink={(ids, rows) => {
                                    setPickItem(false);
                                    if (!ids[0]) return;
                                    const r = rows.find((x) => x.id === ids[0]);
                                    setConfig({
                                        ...config,
                                        item_id: ids[0],
                                        item_label: r
                                            ? `${String(r.number ?? '')} ${String(r.title ?? '')}`.trim()
                                            : `#${ids[0]}`,
                                    });
                                }}
                            />
                        </div>
                    )}

                    {widget.type === 'web' && (
                        <>
                            <label className="block">
                                <span className="mb-1 block font-medium">
                                    {t('Address (https)')}
                                </span>
                                <input
                                    className={input}
                                    placeholder={t('https://status.example.com')}
                                    value={config.url ?? ''}
                                    onChange={(e) =>
                                        setConfig({
                                            ...config,
                                            url: e.target.value,
                                        })
                                    }
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block font-medium">
                                    {t('Height (px)')}
                                </span>
                                <input
                                    type="number"
                                    min={100}
                                    max={1200}
                                    className={input}
                                    value={config.height ?? 300}
                                    onChange={(e) =>
                                        setConfig({
                                            ...config,
                                            height: Number(e.target.value),
                                        })
                                    }
                                />
                            </label>
                        </>
                    )}

                    {error && <p className="text-xs text-red-600">{error}</p>}
                </div>

                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button onClick={save}>{t('Save')}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

type Major = {
    id: number;
    number: string;
    line: number;
    subject: string | null;
    deadline: string | null;
    priority: string | null;
    status: string | null;
    linked: number;
    published: boolean;
};

/** Huidige major meldingen: nummer, omschrijving, streefdatum; uitklappen = prioriteit/status; iconen = nieuwe gekoppelde melding. */
function MajorList({ majors }: { majors: Major[] }) {
    const [open, setOpen] = useState<number | null>(null);
    if (!majors.length)
        return (
            <p className="text-sm text-slate-500">{t('No major incidents.')}</p>
        );
    const newLinked = (id: number, line: 1 | 2) =>
        openTab(
            `/meldingen/nieuw?lijn=${line}&kopie=${id}&mee=aanvraag,overig&koppel=1`,
        );
    return (
        <ul className="max-h-[420px] divide-y divide-gray-200 overflow-y-auto dark:divide-slate-800">
            {majors.map((m) => (
                <li key={m.id} className="py-1.5 text-sm">
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setOpen(open === m.id ? null : m.id)}
                            className="text-gray-400 hover:text-gray-700"
                            title={t('Show details')}
                        >
                            <ChevronDown
                                className={cn(
                                    'size-4 transition-transform',
                                    open !== m.id && '-rotate-90',
                                )}
                            />
                        </button>
                        <button
                            type="button"
                            onClick={() => openTab(`/meldingen/${m.id}`)}
                            className="min-w-0 flex-1 truncate text-left hover:underline"
                        >
                            <span className="mr-2 font-semibold text-primary tabular-nums">
                                {m.number}
                            </span>
                            {m.subject}
                        </button>
                        <span className="shrink-0 text-xs text-gray-500 tabular-nums">
                            {m.deadline}
                        </span>
                        <button
                            type="button"
                            title={t('New first-line ticket, linked to this major incident')}
                            onClick={() => newLinked(m.id, 1)}
                            className="shrink-0 rounded p-0.5 hover:bg-gray-100 dark:hover:bg-slate-800"
                        >
                            <OperatorIcon
                                name="ticket1"
                                className="size-4 text-primary"
                            />
                        </button>
                        <button
                            type="button"
                            title={t('New second-line ticket, linked to this major incident')}
                            onClick={() => newLinked(m.id, 2)}
                            className="shrink-0 rounded p-0.5 hover:bg-gray-100 dark:hover:bg-slate-800"
                        >
                            <OperatorIcon
                                name="ticket2"
                                className="size-4 text-primary"
                            />
                        </button>
                    </div>
                    {open === m.id && (
                        <dl className="mt-1 ml-6 grid grid-cols-[110px_minmax(0,1fr)] gap-x-2 text-xs text-gray-600 dark:text-slate-400">
                            <dt>{t('Priority')}</dt>
                            <dd>{m.priority ?? '–'}</dd>
                            <dt>{t('Status')}</dt>
                            <dd>{m.status ?? '–'}</dd>
                            <dt>{t('Linked')}</dt>
                            <dd>
                                {tc(':count ticket|:count tickets', m.linked)}
                            </dd>
                            <dt>{t('Self-service portal')}</dt>
                            <dd>
                                {m.published
                                    ? t('Published')
                                    : t('Not published')}
                            </dd>
                        </dl>
                    )}
                </li>
            ))}
        </ul>
    );
}

type UpcomingChange = {
    id: number;
    number: string;
    subject: string;
    kind: string;
    emergency: boolean;
    phase: string;
    coordinator: string | null;
    priority: string | null;
    planned: string | null;
};
type OpenProblem = {
    id: number;
    number: string;
    subject: string;
    known_error: boolean;
    status: string | null;
    priority: string | null;
    tickets: number;
};

/** Aankomende wijzigingen: lopend, op volgorde van geplande implementatie. */
function UpcomingChanges() {
    const rows =
        (usePage().props as { upcomingChanges?: UpcomingChange[] })
            .upcomingChanges ?? [];
    if (!rows.length)
        return (
            <p className="text-[13px] text-gray-500">
                {t('No ongoing changes.')}
            </p>
        );
    return (
        <>
            <ul className="divide-y divide-gray-200 text-[13px] dark:divide-slate-800">
                {rows.map((c) => (
                    <li key={c.id}>
                        <button
                            type="button"
                            onClick={() => openTab(`/wijzigingen/${c.id}`)}
                            className="flex w-full items-center gap-2 py-1.5 text-left hover:bg-gray-50 dark:hover:bg-slate-800/60"
                        >
                            <span className="w-24 shrink-0 font-semibold text-primary">
                                {c.number}
                            </span>
                            <span className="min-w-0 flex-1 truncate">
                                {c.subject}
                                {c.emergency && (
                                    <span className="ml-1 rounded bg-red-100 px-1 text-[11px] text-red-700">
                                        {t('emergency')}
                                    </span>
                                )}
                            </span>
                            <span className="w-28 shrink-0 truncate text-gray-500">
                                {c.phase}
                            </span>
                            <span className="w-32 shrink-0 text-right text-gray-500 tabular-nums">
                                {c.planned ?? '—'}
                            </span>
                        </button>
                    </li>
                ))}
            </ul>
            <button
                type="button"
                onClick={() => openTab('/wijzigingsagenda')}
                className="mt-2 text-[13px] font-medium text-primary hover:underline"
            >
                {t('Change calendar')} →
            </button>
        </>
    );
}

/** Huidige problemen: niet gereed, meeste gekoppelde meldingen bovenaan. */
function OpenProblems() {
    const props = usePage().props as {
        openProblems?: OpenProblem[];
        canTicketFromProblem?: Record<1 | 2, boolean>;
    };
    const rows = props.openProblems ?? [];
    if (!rows.length)
        return (
            <p className="text-[13px] text-gray-500">
                {t('No open problems.')}
            </p>
        );
    return (
        <ul className="divide-y divide-gray-200 text-[13px] dark:divide-slate-800">
            {rows.map((p) => (
                <li key={p.id} className="flex items-center gap-1">
                    <button
                        type="button"
                        onClick={() => openTab(`/problemen/${p.id}`)}
                        className="flex min-w-0 flex-1 items-center gap-2 py-1.5 text-left hover:bg-gray-50 dark:hover:bg-slate-800/60"
                    >
                        <span className="w-24 shrink-0 font-semibold text-primary">
                            {p.number}
                        </span>
                        <span className="min-w-0 flex-1 truncate">
                            {p.subject}
                            {p.known_error && (
                                <span className="ml-1 rounded bg-amber-100 px-1 text-[11px] text-amber-800">
                                    {t('known error')}
                                </span>
                            )}
                        </span>
                        <span className="w-28 shrink-0 truncate text-gray-500">
                            {p.status}
                        </span>
                        <span
                            className="w-20 shrink-0 text-right text-gray-500 tabular-nums"
                            title={t('Linked tickets')}
                        >
                            {t(':count tick.', { count: p.tickets })}
                        </span>
                    </button>
                    {([1, 2] as const).map(
                        (line) =>
                            props.canTicketFromProblem?.[line] && (
                                <button
                                    key={line}
                                    type="button"
                                    title={
                                        line === 1
                                            ? t(
                                                  'New first-line ticket, linked to :number',
                                                  { number: p.number },
                                              )
                                            : t(
                                                  'New second-line ticket, linked to :number',
                                                  { number: p.number },
                                              )
                                    }
                                    onClick={() =>
                                        openTab(
                                            `/meldingen/nieuw?lijn=${line}&probleem=${p.id}`,
                                        )
                                    }
                                    className="shrink-0 rounded p-1 hover:bg-gray-100 dark:hover:bg-slate-800"
                                >
                                    <OperatorIcon
                                        name={
                                            line === 1 ? 'ticket1' : 'ticket2'
                                        }
                                        className="size-5 text-primary"
                                    />
                                </button>
                            ),
                    )}
                </li>
            ))}
        </ul>
    );
}

/** Widget "Kennisitem": één kennisitem volledig en opgemaakt op het dashboard (titel opent het item). */
function PinnedItem({ id }: { id: number }) {
    const [item, setItem] = useState<
        | {
              id: number;
              number: string;
              title: string;
              html: string | null;
              updated_at: string | null;
          }
        | null
        | 'weg'
    >(null);
    useEffect(() => {
        let stop = false;
        fetch(`/kennis/${id}/widget`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((r) => (r.ok ? r.json() : 'weg'))
            .then((d) => !stop && setItem(d))
            .catch(() => !stop && setItem('weg'));
        return () => {
            stop = true;
        };
    }, [id]);
    if (item === null)
        return <p className="text-sm text-slate-500">{t('Loading…')}</p>;
    if (item === 'weg')
        return (
            <p className="text-sm text-slate-500">
                {t('This knowledge article is not available (any more).')}
            </p>
        );
    return (
        <div>
            <button
                type="button"
                onClick={() => openTab(`/kennis/${item.id}`)}
                className="mb-1 flex w-full items-baseline gap-2 text-left hover:underline"
            >
                <span className="shrink-0 text-[11px] font-semibold text-slate-500 tabular-nums">
                    {item.number}
                </span>
                <span className="text-sm font-semibold text-gray-900 dark:text-slate-100">
                    {item.title}
                </span>
                {item.updated_at && (
                    <span className="ml-auto shrink-0 text-[11px] text-slate-400">
                        {item.updated_at}
                    </span>
                )}
            </button>
            {item.html ? (
                <div className="text-[13px]">
                    <RichText className="tf-article" html={item.html} />
                </div>
            ) : (
                <p className="text-sm text-slate-500">{t('No text.')}</p>
            )}
        </div>
    );
}
