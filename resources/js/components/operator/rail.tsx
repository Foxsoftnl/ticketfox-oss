import { router, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    ExternalLink,
    LayoutGrid,
    Plus,
    RotateCcw,
    Trash2,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { OperatorIcon } from '@/components/operator/icons';
import type { OperatorIconName } from '@/components/operator/icons';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import type { ModuleKey, ModuleStates } from '@/lib/modules';
import { useModules } from '@/lib/modules';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/* ------------------------------------------------------------------ */
/* Catalogus van zijbalk-knoppen                                       */
/* ------------------------------------------------------------------ */

type Kind = 'tool' | 'new' | 'overview' | 'todo';
type RailItem = {
    label: string;
    short?: string;
    icon: OperatorIconName;
    kind: Kind;
    module: string;
    href?: string; // ontbreekt = module komt nog
    badge?: string;
};

export const KINDS = (): Record<Kind, string> => ({
    tool: t('Utilities'),
    new: t('New cards'),
    overview: t('Overviews'),
    todo: t('To-do'),
});

/** To do-varianten: welke meldingen (toewijzing), sleutel = waarde van filter "van". */
export const TODO_VARIANTS = (): [string, string][] => [
    ['mij', t('Own')],
    ['groepen', t('Groups')],
    ['eigen-groepen', t('Own and groups')],
    ['mijn-bakken', t('Own and everyone in groups')],
    ['niet-toegewezen', t('Not assigned')],
    ['eigen-groepen-niet', t('Own, groups and not assigned')],
    ['mijn-bakken-niet', t('Own, everyone in groups and not assigned')],
    ['alle', t('All')],
];
const TODO_LISTS = (): [string, string, OperatorIconName, string][] => [
    ['first', t('First-line tickets'), 'ticket1', '/meldingen/eerstelijns'],
    ['second', t('Second-line tickets'), 'ticket2', '/meldingen/tweedelijns'],
    ['all', t('Total tickets'), 'ticket', '/meldingen'],
];
const todoItems = (): Record<string, RailItem> =>
    Object.fromEntries(
        TODO_LISTS().flatMap(([list, label, icon, href]) =>
            TODO_VARIANTS().map(([van, vLabel]) => [
                `todo_${list}_${van.replaceAll('-', '_')}`,
                {
                    label: t(':list: :variant', { list: label, variant: vLabel.toLowerCase() }),
                    icon,
                    kind: 'todo' as Kind,
                    module: t('Tickets'),
                    href: `${href}?van=${van}`,
                },
            ]),
        ),
    );

// Pas bij het eerste gebruik opbouwen (na het laden van de vertalingen); de taal ligt per paginalading vast
let railItems: Record<string, RailItem> | null = null;
export const RAIL_ITEMS = (): Record<string, RailItem> =>
    (railItems ??= {
    bookmarks: {
        label: t('My bookmarks'),
        icon: 'bookmark',
        kind: 'tool',
        module: t('General'),
        href: '/bladwijzers',
    },
    taskboard: {
        label: t('Task board (assigned to me)'),
        icon: 'taskboard',
        kind: 'tool',
        module: t('Tickets'),
        href: '/takenbord',
    },
    planning: {
        label: t('Planner'),
        icon: 'planning',
        kind: 'tool',
        module: t('Planner'),
        href: '/planbord',
    },
    kanban: {
        label: t('Kanban board'),
        icon: 'kanban',
        kind: 'tool',
        module: t('Tickets'),
    },

    new_ticket_first: {
        label: t('New first-line ticket'),
        short: t('First-line ticket'),
        icon: 'ticket1',
        kind: 'new',
        module: t('Tickets'),
        href: '/meldingen/nieuw?lijn=1',
    },
    new_ticket_second: {
        label: t('New second-line ticket'),
        short: t('Second-line ticket'),
        icon: 'ticket2',
        kind: 'new',
        module: t('Tickets'),
        href: '/meldingen/nieuw?lijn=2',
    },
    new_major_ticket: {
        label: t('New major incident'),
        short: t('Major incident'),
        icon: 'ticket',
        kind: 'new',
        module: t('Tickets'),
        href: '/meldingen/nieuw?lijn=1&major=1',
    },
    new_person: {
        label: t('New person'),
        short: t('Person'),
        icon: 'users',
        kind: 'new',
        module: t('Relations'),
        href: '/personen/nieuw',
    },
    new_person_group: {
        label: t('New person group'),
        short: t('Person group'),
        icon: 'person_group',
        kind: 'new',
        module: t('Relations'),
        href: '/persoonsgroepen/nieuw',
    },
    new_organisation: {
        label: t('New organisation'),
        short: t('Organisation'),
        icon: 'organisation',
        kind: 'new',
        module: t('Relations'),
        href: '/organisaties/nieuw',
    },
    new_supplier: {
        label: t('New supplier'),
        short: t('Supplier'),
        icon: 'supplier',
        kind: 'new',
        module: t('Relations'),
        href: '/leveranciers/nieuw',
    },
    new_location: {
        label: t('New site'),
        short: t('Site'),
        icon: 'location',
        kind: 'new',
        module: t('Relations'),
        href: '/vestigingen/nieuw',
    },
    new_asset: {
        label: t('New asset'),
        short: t('Asset'),
        icon: 'asset',
        kind: 'new',
        module: t('Assets'),
        href: '/assets/nieuw',
    },
    new_change: {
        label: t('New change'),
        short: t('Change'),
        icon: 'change',
        kind: 'new',
        module: t('Changes'),
        href: '/wijzigingen/nieuw',
    },
    new_problem: {
        label: t('New problem'),
        short: t('Problem'),
        icon: 'problem',
        kind: 'new',
        module: t('Problems'),
        href: '/problemen/nieuw',
    },
    new_knowledge: {
        label: t('New knowledge article'),
        short: t('Knowledge article'),
        icon: 'knowledge',
        kind: 'new',
        module: t('Knowledge'),
        href: '/kennis/nieuw',
    },

    tickets_first: {
        label: t('First-line tickets'),
        icon: 'ticket1',
        kind: 'overview',
        module: t('Tickets'),
        href: '/meldingen/eerstelijns',
    },
    tickets_second: {
        label: t('Second-line tickets'),
        icon: 'ticket2',
        kind: 'overview',
        module: t('Tickets'),
        href: '/meldingen/tweedelijns',
    },
    tickets_stars: {
        label: t('Star parade'),
        icon: 'star',
        kind: 'overview',
        module: t('Tickets'),
        href: '/meldingen/sterrenparade',
    },
    persons: {
        label: t('Persons'),
        icon: 'users',
        kind: 'overview',
        module: t('Relations'),
        href: '/personen',
    },
    person_groups: {
        label: t('Person groups'),
        icon: 'person_group',
        kind: 'overview',
        module: t('Relations'),
        href: '/persoonsgroepen',
    },
    organisations: {
        label: t('Organisations'),
        icon: 'organisation',
        kind: 'overview',
        module: t('Relations'),
        href: '/organisaties',
    },
    locations: {
        label: t('Sites'),
        icon: 'location',
        kind: 'overview',
        module: t('Relations'),
        href: '/vestigingen',
    },
    suppliers: {
        label: t('Suppliers'),
        icon: 'supplier',
        kind: 'overview',
        module: t('Relations'),
        href: '/leveranciers',
    },
    assets: {
        label: t('Asset overview'),
        icon: 'asset',
        kind: 'overview',
        module: t('Assets'),
        href: '/assets',
    },
    knowledge: {
        label: t('Knowledge'),
        icon: 'knowledge',
        kind: 'overview',
        module: t('Knowledge'),
        href: '/kennis',
    },
    changes: {
        label: t('Changes'),
        icon: 'change',
        kind: 'overview',
        module: t('Changes'),
        href: '/wijzigingen',
    },
    change_calendar: {
        label: t('Change calendar'),
        icon: 'change_calendar',
        kind: 'tool',
        module: t('Changes'),
        href: '/wijzigingsagenda',
    },
    known_errors: {
        label: t('Known errors'),
        icon: 'known_error',
        kind: 'overview',
        module: t('Problems'),
        href: '/problemen?status=bekend',
    },
    change_templates: {
        label: t('Change templates'),
        icon: 'change_template',
        kind: 'overview',
        module: t('Changes'),
        href: '/wijzigingssjablonen',
    },
    change_activities: {
        label: t('Change activities'),
        icon: 'change_activity',
        kind: 'overview',
        module: t('Changes'),
        href: '/activiteiten',
    },
    portal_services: {
        label: t('Self-service portal: services'),
        icon: 'portal',
        kind: 'overview',
        module: t('Self-service portal'),
        href: '/portaaldiensten',
    },
    problems: {
        label: t('Problems'),
        icon: 'problem',
        kind: 'overview',
        module: t('Problems'),
        href: '/problemen',
    },
    reports: {
        label: t('Reports'),
        icon: 'report',
        kind: 'overview',
        module: t('Reports'),
        href: '/rapportages',
    },
    operators: {
        label: t('Operators'),
        icon: 'operator',
        kind: 'overview',
        module: t('Management'),
        href: '/behandelaars',
    },
    operator_groups: {
        label: t('Operator groups'),
        icon: 'operator_group',
        kind: 'overview',
        module: t('Management'),
        href: '/behandelaarsgroepen',
    },
    permission_groups: {
        label: t('Permission groups'),
        icon: 'permission',
        kind: 'overview',
        module: t('Management'),
        href: '/rechtengroepen',
    },
    new_operator: {
        label: t('New operator'),
        short: t('Operator'),
        icon: 'operator',
        kind: 'new',
        module: t('Management'),
        href: '/behandelaars/nieuw',
    },

    tickets_all: {
        label: t('Total tickets'),
        icon: 'ticket',
        kind: 'overview',
        module: t('Tickets'),
        href: '/meldingen',
    },
    standard_solutions: {
        label: t('Standard solutions'),
        icon: 'file',
        kind: 'overview',
        module: t('Tickets'),
        href: '/standaardoplossingen',
    },
    new_standard_solution: {
        label: t('New standard solution'),
        short: t('Standard solution'),
        icon: 'file',
        kind: 'new',
        module: t('Tickets'),
        href: '/standaardoplossingen/nieuw',
    },
    tasks: {
        label: t('Tasks'),
        icon: 'task',
        kind: 'overview',
        module: t('Tasks'),
        href: '/taken',
    },
    new_task: {
        label: t('New task'),
        short: t('Task'),
        icon: 'task',
        kind: 'new',
        module: t('Tasks'),
        href: '/taken/nieuw',
    },
    task_series: {
        label: t('Task series'),
        icon: 'task_series',
        kind: 'overview',
        module: t('Tasks'),
        href: '/takenreeksen',
    },
    new_task_series: {
        label: t('New task series'),
        short: t('Task series (new)'),
        icon: 'task_series',
        kind: 'new',
        module: t('Tasks'),
        href: '/takenreeksen/nieuw',
    },
    contracts: {
        label: t('Contracts'),
        icon: 'contract',
        kind: 'overview',
        module: t('Contracts'),
        href: '/contracten',
    },
    new_contract: {
        label: t('New contract'),
        short: t('Contract'),
        icon: 'contract',
        kind: 'new',
        module: t('Contracts'),
        href: '/contracten/nieuw',
    },
    agreements: {
        label: t('Agreements'),
        icon: 'contract',
        kind: 'overview',
        module: t('Contracts'),
        href: '/overeenkomsten',
    },
    news: {
        label: t('News items'),
        icon: 'knowledge',
        kind: 'overview',
        module: t('Knowledge'),
        href: '/kennis?nieuws=1',
    },
    new_news: {
        label: t('New news item'),
        short: t('News item'),
        icon: 'knowledge',
        kind: 'new',
        module: t('Knowledge'),
        href: '/kennis/nieuw?nieuws=1',
    },
    rooms: {
        label: t('Locations (rooms)'),
        icon: 'location',
        kind: 'overview',
        module: t('Relations'),
        href: '/locaties',
    },
    new_room: {
        label: t('New location (room)'),
        short: t('Location'),
        icon: 'location',
        kind: 'new',
        module: t('Relations'),
        href: '/locaties/nieuw',
    },
    new_portal_service: {
        label: t('New service (self-service portal)'),
        short: t('Service'),
        icon: 'portal',
        kind: 'new',
        module: t('Self-service portal'),
        href: '/portaaldiensten/nieuw',
    },
    day_schedules: {
        label: t('Day schedules'),
        icon: 'planning',
        kind: 'overview',
        module: t('Planner'),
        href: '/dagindelingen',
    },
    new_day_schedule: {
        label: t('New day schedule'),
        short: t('Day schedule'),
        icon: 'planning',
        kind: 'new',
        module: t('Planner'),
        href: '/dagindelingen/nieuw',
    },
    planning_roles: {
        label: t('Roles (planner)'),
        icon: 'planning',
        kind: 'overview',
        module: t('Planner'),
        href: '/rollen',
    },
    new_planning_role: {
        label: t('New role (planner)'),
        short: t('Role'),
        icon: 'planning',
        kind: 'new',
        module: t('Planner'),
        href: '/rollen/nieuw',
    },
    appointments: {
        label: t('Appointments'),
        icon: 'planning',
        kind: 'overview',
        module: t('Planner'),
        href: '/afspraken',
    },
    new_operator_group: {
        label: t('New operator group'),
        short: t('Operator group'),
        icon: 'operator_group',
        kind: 'new',
        module: t('Management'),
        href: '/behandelaarsgroepen/nieuw',
    },
    new_permission_group: {
        label: t('New permission group'),
        short: t('Permission group'),
        icon: 'permission',
        kind: 'new',
        module: t('Management'),
        href: '/rechtengroepen/nieuw',
    },
    actions: {
        label: t('Automations'),
        icon: 'list',
        kind: 'tool',
        module: t('Management'),
        href: '/actiebeheer',
    },
    dashboard: {
        label: t('Dashboard'),
        icon: 'home',
        kind: 'tool',
        module: t('General'),
        href: '/dashboard',
    },
    settings: {
        label: t('Settings'),
        icon: 'settings',
        kind: 'tool',
        module: t('Management'),
        href: '/instellingen',
    },
    ...todoItems(),
    });

/** Zijbalk-knoppen die bij een uit te zetten functie horen (Instellingen → Functies). */
const RAIL_FEATURE: Record<string, ModuleKey> = {
    new_asset: 'assets',
    assets: 'assets',
    new_change: 'changes',
    changes: 'changes',
    change_calendar: 'changes',
    change_templates: 'changes',
    change_activities: 'changes',
    new_problem: 'problems',
    problems: 'problems',
    known_errors: 'problems',
    new_knowledge: 'knowledge',
    knowledge: 'knowledge',
    news: 'knowledge',
    new_news: 'knowledge',
    portal_services: 'portal',
    new_portal_service: 'portal',
    contracts: 'contracts',
    new_contract: 'contracts',
    agreements: 'contracts',
};

/** Bestaat deze knop (en staat zijn functie aan)? */
export const railItemOn = (id: string, features: ModuleStates) =>
    !!RAIL_ITEMS()[id] && (!RAIL_FEATURE[id] || features[RAIL_FEATURE[id]]);

export const DEFAULT_RAIL = [
    'bookmarks',
    'taskboard',
    'planning',
    'new_ticket_first',
    'new_ticket_second',
    'knowledge',
    'assets',
    'persons',
];

type Shortcut = { title: string; url: string; internal: boolean };
type Preferences = {
    rail: string[];
    rail_expanded: boolean;
    shortcuts: Shortcut[];
};
type SharedProps = {
    preferences: Preferences | null;
    tenant: { name: string } | null;
};

const savePreferences = (data: Partial<Preferences>, onFinish?: () => void) =>
    router.patch('/settings/preferences', data, {
        preserveScroll: true,
        preserveState: true,
        onFinish,
    });

/* ------------------------------------------------------------------ */
/* Zijbalk                                                             */
/* ------------------------------------------------------------------ */

function RailEntry({
    icon,
    label,
    badge,
    isNew,
    expanded,
    disabled,
    onClick,
    hint,
}: {
    icon: OperatorIconName;
    label: string;
    badge?: string;
    isNew?: boolean;
    expanded: boolean;
    disabled?: boolean;
    onClick?: () => void;
    hint?: string;
}) {
    const button = (
        <button
            type="button"
            onClick={disabled ? undefined : onClick}
            aria-disabled={disabled}
            className={cn(
                'flex h-10 items-center gap-3 rounded-lg px-2.5 text-left text-sm text-slate-200 transition',
                expanded ? 'w-full' : 'w-10 justify-center px-0',
                disabled
                    ? 'cursor-default text-slate-400'
                    : 'hover:bg-navy-light hover:text-white',
            )}
        >
            <span className="relative shrink-0">
                <OperatorIcon
                    plain
                    name={icon}
                    className={cn(
                        'size-5',
                        // Wit zoals de rest; cijfer in de zijbalkkleur zodat het leesbaar blijft
                        icon.startsWith('ticket') &&
                            '[--tf-icon-num:var(--color-navy)]',
                        disabled && 'opacity-60',
                    )}
                />
                {badge && (
                    <span className="absolute -right-1.5 -bottom-1 flex size-3.5 items-center justify-center rounded-sm bg-primary text-[9px] leading-none font-bold text-white">
                        {badge}
                    </span>
                )}
                {isNew && (
                    <span className="absolute -top-1.5 -right-1.5 flex size-3.5 items-center justify-center rounded-full bg-emerald-500 text-white">
                        <Plus className="size-2.5" strokeWidth={4} />
                    </span>
                )}
            </span>
            {expanded && (
                <span className="min-w-0 flex-1 truncate">{label}</span>
            )}
            {expanded && disabled && (
                <span className="text-[10px] text-slate-500">{t('coming soon')}</span>
            )}
        </button>
    );

    if (expanded) return button;

    return (
        <Tooltip>
            <TooltipTrigger asChild>{button}</TooltipTrigger>
            <TooltipContent side="right">
                {label}
                {hint && <span className="ml-2 opacity-60">{hint}</span>}
                {disabled && (
                    <span className="ml-2 opacity-60">(binnenkort)</span>
                )}
            </TooltipContent>
        </Tooltip>
    );
}

type SharedPerms = { permissions: Record<string, string[]> };

/** Hoofdmenu achter het logo: Nieuw ▸, Overzicht ▸, Modules, Instellingen, … */
function MainMenu({
    expanded,
    onShowShortcuts,
}: {
    expanded: boolean;
    onShowShortcuts: () => void;
}) {
    const { props } = usePage<SharedProps & SharedPerms>();
    const can = (item: string, action = 'read') =>
        (props.permissions?.[item] ?? []).includes(action);
    const features = useModules();
    const newItems = Object.entries(RAIL_ITEMS()).filter(
        ([id, i]) => i.kind === 'new' && railItemOn(id, features),
    );
    const overviewItems = Object.entries(RAIL_ITEMS()).filter(
        ([id, i]) => i.kind === 'overview' && railItemOn(id, features),
    );
    // Instellingen tonen als je ten minste één instellingenrecht hebt
    const canSettings = [
        'admin.settings',
        'admin.branding',
        'admin.login',
        'admin.mail',
        'admin.modules',
        'admin.privacy',
        'admin.transfer',
        'admin.mobile',
        'admin.persons',
        'portal.settings',
        'tickets.settings',
        'problems.settings',
        'changes.settings',
        'assets.settings',
        'knowledge.settings',
        'planning.settings',
        'tasks.settings',
    ].some((p) => can(p));

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className={cn(
                        'mb-3 flex h-10 items-center gap-2 rounded-lg outline-none hover:bg-navy-light focus-visible:ring-2 focus-visible:ring-white/40',
                        expanded ? 'px-2.5' : 'w-10 justify-center',
                    )}
                    title={t('Menu')}
                >
                    <AppLogoIcon className="h-auto w-7 shrink-0" />
                    {expanded && (
                        <span className="truncate text-lg font-extrabold tracking-tight text-white">
                            TicketFox
                        </span>
                    )}
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                side="right"
                align="start"
                className="w-64"
                // Na sluiten geen focusrand op het logo laten staan
                onCloseAutoFocus={(e) => e.preventDefault()}
            >
                <DropdownMenuLabel className="text-xs text-gray-500">
                    {props.tenant?.name}
                </DropdownMenuLabel>
                <DropdownMenuSub>
                    <DropdownMenuSubTrigger>
                        <Plus /> {t('New (menu)')}
                    </DropdownMenuSubTrigger>
                    <DropdownMenuSubContent className="w-56">
                        <GroupedMenuItems items={newItems} short />
                    </DropdownMenuSubContent>
                </DropdownMenuSub>
                <DropdownMenuSub>
                    <DropdownMenuSubTrigger>
                        <LayoutGrid /> {t('Overview')}
                    </DropdownMenuSubTrigger>
                    <DropdownMenuSubContent className="w-56">
                        <GroupedMenuItems items={overviewItems} />
                    </DropdownMenuSubContent>
                </DropdownMenuSub>
                <DropdownMenuSeparator />
                <DropdownMenuItem onSelect={() => router.visit('/modules')}>
                    <LayoutGrid /> {t('Modules')}
                </DropdownMenuItem>
                {canSettings && (
                    <DropdownMenuItem
                        onSelect={() => router.visit('/instellingen')}
                    >
                        <OperatorIcon plain name="settings" /> {t('Settings')}
                    </DropdownMenuItem>
                )}
                {can('admin.audit') && (
                    <DropdownMenuItem
                        onSelect={() => router.visit('/auditlog')}
                    >
                        <OperatorIcon plain name="shield" /> {t('Audit log')}
                    </DropdownMenuItem>
                )}
                <DropdownMenuSeparator />
                <DropdownMenuSub>
                    <DropdownMenuSubTrigger>
                        <OperatorIcon plain name="help" className="size-4" />{' '}
                        {t('Help')}
                    </DropdownMenuSubTrigger>
                    <DropdownMenuSubContent className="w-56">
                        <DropdownMenuItem
                            onSelect={() => router.visit('/over-ticketfox')}
                        >
                            <OperatorIcon plain name="help" /> {t('About TicketFox')}
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={onShowShortcuts}>
                            <OperatorIcon plain name="keyboard" /> {t('Keyboard shortcuts')}
                        </DropdownMenuItem>
                    </DropdownMenuSubContent>
                </DropdownMenuSub>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** Volgorde en pictogram van de modules in het hoofdmenu (Nieuw ▸ / Overzicht ▸). */
const MENU_MODULES = (): [string, OperatorIconName][] => [
    [t('Tickets'), 'ticket'],
    [t('Problems'), 'problem'],
    [t('Changes'), 'change'],
    [t('Assets'), 'asset'],
    [t('Knowledge'), 'knowledge'],
    [t('Relations'), 'users'],
    [t('Planner'), 'planning'],
    [t('Self-service portal'), 'portal'],
    [t('Reports'), 'report'],
    [t('Management'), 'settings'],
    [t('General'), 'home'],
];

/** Knoppen per module als submenu (Nieuw ▸ Meldingen ▸ Eerstelijns melding …); een module met één knop staat er direct in. */
function GroupedMenuItems({
    items,
    short,
}: {
    items: [string, RailItem][];
    short?: boolean;
}) {
    const modules = [
        ...MENU_MODULES(),
        ...[...new Set(items.map(([, i]) => i.module))]
            .filter((m) => !MENU_MODULES().some(([k]) => k === m))
            .map((m): [string, OperatorIconName] => [m, 'list']),
    ];
    const entry = ([id, item]: [string, RailItem]) => (
        <DropdownMenuItem
            key={id}
            disabled={!item.href}
            onSelect={() => item.href && router.visit(item.href)}
        >
            <OperatorIcon plain name={item.icon} />{' '}
            {short ? (item.short ?? item.label) : item.label}
            {!item.href && (
                <span className="ml-auto text-[10px] text-gray-400">
                    {t('coming soon')}
                </span>
            )}
        </DropdownMenuItem>
    );
    return (
        <>
            {modules.map(([module, icon]) => {
                const list = items.filter(([, i]) => i.module === module);
                if (list.length === 0) return null;
                if (list.length === 1) return entry(list[0]);
                return (
                    <DropdownMenuSub key={module}>
                        <DropdownMenuSubTrigger>
                            <OperatorIcon
                                plain
                                name={icon}
                                className="size-4"
                            />{' '}
                            {module}
                        </DropdownMenuSubTrigger>
                        <DropdownMenuSubContent className="w-60">
                            {list.map(entry)}
                        </DropdownMenuSubContent>
                    </DropdownMenuSub>
                );
            })}
        </>
    );
}

export function OperatorRail({
    onShowShortcuts,
    onSearch,
}: {
    onShowShortcuts: () => void;
    onSearch: () => void;
}) {
    const { props } = usePage<SharedProps>();
    const prefs = props.preferences;
    const features = useModules();
    const rail = (prefs?.rail ?? DEFAULT_RAIL).filter((id) =>
        railItemOn(id, features),
    );
    const shortcuts = prefs?.shortcuts ?? [];
    const [expanded, setExpanded] = useState(prefs?.rail_expanded ?? false);
    const [editing, setEditing] = useState(false);

    // Breedte van de zijbalk beschikbaar maken voor panelen die ernaast openen (zoeken)
    useEffect(() => {
        document.documentElement.style.setProperty(
            '--rail-w',
            expanded ? '240px' : '56px',
        );
    }, [expanded]);

    const toggleExpanded = () => {
        setExpanded(!expanded);
        savePreferences({ rail_expanded: !expanded });
    };

    return (
        <aside
            className={cn(
                'flex shrink-0 flex-col bg-navy py-2 transition-[width] duration-150',
                expanded ? 'w-60 px-2' : 'w-14 items-center',
            )}
            onContextMenu={(e) => {
                e.preventDefault();
                setEditing(true);
            }}
        >
            <MainMenu expanded={expanded} onShowShortcuts={onShowShortcuts} />

            <nav
                className={cn(
                    'flex flex-1 flex-col gap-1 overflow-y-auto',
                    !expanded && 'items-center',
                )}
            >
                {/* Vaste knop, niet aanpasbaar */}
                <RailEntry
                    icon="search"
                    label={t('Search')}
                    hint={t('Ctrl+Space')}
                    expanded={expanded}
                    onClick={onSearch}
                />
                <div
                    className={cn(
                        'my-1 h-px bg-navy-light',
                        expanded ? 'mx-2' : 'w-8',
                    )}
                />
                {rail.map((id) => {
                    const item = RAIL_ITEMS()[id];
                    return (
                        <RailEntry
                            key={id}
                            icon={item.icon}
                            label={item.label}
                            badge={item.badge}
                            isNew={item.kind === 'new'}
                            expanded={expanded}
                            disabled={!item.href}
                            onClick={() => item.href && router.visit(item.href)}
                        />
                    );
                })}

                {shortcuts.length > 0 && (
                    <div
                        className={cn(
                            'my-1 h-px bg-navy-light',
                            expanded ? 'mx-2' : 'w-8',
                        )}
                    />
                )}
                {shortcuts.map((s, i) => (
                    <RailEntry
                        key={`${s.url}-${i}`}
                        icon={
                            s.internal &&
                            s.url.startsWith('/meldingen/tweedelijns')
                                ? 'ticket2'
                                : s.internal &&
                                    s.url.startsWith('/meldingen/eerstelijns')
                                  ? 'ticket1'
                                  : s.internal && s.url.startsWith('/problemen')
                                    ? 'problem'
                                    : 'link'
                        }
                        label={s.title}
                        expanded={expanded}
                        onClick={() =>
                            s.internal
                                ? router.visit(s.url)
                                : window.open(
                                      s.url,
                                      '_blank',
                                      'noopener,noreferrer',
                                  )
                        }
                        hint={s.internal ? undefined : '↗'}
                    />
                ))}
            </nav>

            <div
                className={cn(
                    'mt-2 flex flex-col gap-1 border-t border-navy-light pt-2',
                    !expanded && 'items-center',
                )}
            >
                <RailEntry
                    icon="pencil"
                    label={t('Edit')}
                    hint={t('or right-click')}
                    expanded={expanded}
                    onClick={() => setEditing(true)}
                />
                <RailEntry
                    icon={expanded ? 'collapse' : 'expand'}
                    label={expanded ? t('Collapse') : t('Expand')}
                    expanded={expanded}
                    onClick={toggleExpanded}
                />
            </div>

            {editing && (
                <EditRailDialog
                    rail={rail}
                    shortcuts={shortcuts}
                    onClose={() => setEditing(false)}
                />
            )}
        </aside>
    );
}

/* ------------------------------------------------------------------ */
/* "Zijbalk aanpassen" — twee lijsten                    */
/* ------------------------------------------------------------------ */

function ItemRow({
    id,
    selected,
    onSelect,
    onDoubleClick,
    onDragStart,
    onDragOver,
    dropBefore,
    dragging,
    onDragEnd,
}: {
    id: string;
    selected: boolean;
    onSelect: () => void;
    onDoubleClick: () => void;
    onDragStart?: () => void;
    /** Muis boven de rij tijdens slepen: true = boven de helft (ervoor invoegen), false = eronder */
    onDragOver?: (before: boolean) => void;
    /** Lijntje boven deze rij: hier komt het gesleepte item */
    dropBefore?: boolean;
    dragging?: boolean;
    onDragEnd?: () => void;
}) {
    const item = RAIL_ITEMS()[id];
    return (
        <li
            onClick={onSelect}
            onDoubleClick={onDoubleClick}
            draggable={!!onDragStart}
            onDragStart={(e) => {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', id);
                onDragStart?.();
            }}
            onDragEnd={onDragEnd}
            onDragOver={(e) => {
                if (!onDragOver) return;
                e.preventDefault();
                const r = e.currentTarget.getBoundingClientRect();
                onDragOver(e.clientY < r.top + r.height / 2);
            }}
            className={cn(
                'flex cursor-grab items-center gap-2 border-t-2 border-transparent px-2.5 py-1.5 text-sm select-none active:cursor-grabbing',
                dropBefore && 'border-t-primary',
                dragging && 'opacity-40',
                selected
                    ? 'bg-orange-100 text-orange-900 dark:bg-orange-900/40 dark:text-orange-100'
                    : 'hover:bg-slate-50 dark:hover:bg-slate-800/60',
            )}
        >
            <span
                className={cn(
                    'flex size-6 shrink-0 items-center justify-center rounded-md',
                    'bg-brand-soft text-primary',
                )}
            >
                <OperatorIcon plain name={item.icon} className="size-3.5" />
            </span>
            <span className="flex-1 truncate" title={item.label}>
                {item.label}
            </span>
            {item.badge && (
                <span className="rounded bg-slate-200 px-1 text-[10px] font-semibold dark:bg-slate-700">
                    {item.badge}
                </span>
            )}
            {!item.href && (
                <span className="text-[10px] text-slate-400">{t('coming soon')}</span>
            )}
        </li>
    );
}

function EditRailDialog({
    rail,
    shortcuts,
    onClose,
}: {
    rail: string[];
    shortcuts: Shortcut[];
    onClose: () => void;
}) {
    const [shown, setShown] = useState<string[]>(rail);
    const { props: pageProps } = usePage<SharedProps>();
    const features = useModules();
    const hiddenRail = (pageProps.preferences?.rail ?? DEFAULT_RAIL).filter(
        (id) => RAIL_ITEMS()[id] && !railItemOn(id, features),
    );
    const [kind, setKind] = useState<Kind | 'all'>('all');
    const [module, setModule] = useState('all');
    const [selAvailable, setSelAvailable] = useState<string | null>(null);
    const [selShown, setSelShown] = useState<string | null>(null);
    const [links, setLinks] = useState<Shortcut[]>(shortcuts);
    const [linkDraft, setLinkDraft] = useState<Shortcut>({
        title: '',
        url: '',
        internal: false,
    });
    const [selLink, setSelLink] = useState<number | null>(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [saving, setSaving] = useState(false);

    const modules = useMemo(
        () => [
            ...new Set(
                Object.entries(RAIL_ITEMS())
                    .filter(([id]) => railItemOn(id, features))
                    .map(([, i]) => i.module),
            ),
        ],
        [features],
    );
    const available = Object.keys(RAIL_ITEMS()).filter(
        (id) =>
            !shown.includes(id) &&
            railItemOn(id, features) &&
            (kind === 'all' || RAIL_ITEMS()[id].kind === kind) &&
            (module === 'all' || RAIL_ITEMS()[id].module === module),
    );

    const add = (id = selAvailable) => {
        if (!id) return;
        setShown([...shown, id]);
        setSelAvailable(null);
        setSelShown(id);
    };
    const remove = (id = selShown) => {
        if (!id) return;
        setShown(shown.filter((x) => x !== id));
        setSelShown(null);
        setSelAvailable(id);
    };
    // Slepen: van Beschikbaar naar Wel tonen (op de plek van loslaten), binnen Wel tonen herschikken, terug = weghalen
    const [drag, setDrag] = useState<{
        id: string;
        from: 'available' | 'shown';
    } | null>(null);
    const [dropIndex, setDropIndex] = useState<number | null>(null);
    const [overAvailable, setOverAvailable] = useState(false);
    const endDrag = () => {
        setDrag(null);
        setDropIndex(null);
        setOverAvailable(false);
    };
    const dropOnShown = () => {
        if (!drag) return;
        const at = dropIndex ?? shown.length;
        if (drag.from === 'available') {
            const next = [...shown];
            next.splice(at, 0, drag.id);
            setShown(next);
        } else {
            const from = shown.indexOf(drag.id);
            const next = shown.filter((x) => x !== drag.id);
            next.splice(at > from ? at - 1 : at, 0, drag.id);
            setShown(next);
        }
        setSelShown(drag.id);
        setSelAvailable(null);
        endDrag();
    };
    const dropOnAvailable = () => {
        if (drag?.from === 'shown') remove(drag.id);
        endDrag();
    };
    const move = (delta: number) => {
        if (!selShown) return;
        const i = shown.indexOf(selShown);
        const j = i + delta;
        if (j < 0 || j >= shown.length) return;
        const next = [...shown];
        [next[i], next[j]] = [next[j], next[i]];
        setShown(next);
    };

    const addLink = () => {
        const url = linkDraft.url.trim();
        if (!linkDraft.title.trim() || !/^(https?:\/\/|\/(?!\/))/i.test(url)) {
            setErrors({
                link: t('Enter a title and a URL starting with https:// (or / for a page in TicketFox).'),
            });
            return;
        }
        setErrors({});
        setLinks([
            ...links,
            {
                title: linkDraft.title.trim(),
                url,
                internal: linkDraft.internal || url.startsWith('/'),
            },
        ]);
        setLinkDraft({ title: '', url: '', internal: false });
    };
    const moveLink = (delta: number) => {
        if (selLink === null) return;
        const j = selLink + delta;
        if (j < 0 || j >= links.length) return;
        const next = [...links];
        [next[selLink], next[j]] = [next[j], next[selLink]];
        setLinks(next);
        setSelLink(j);
    };

    const save = () => {
        setSaving(true);
        router.patch(
            '/settings/preferences',
            // Knoppen van uitgeschakelde functies bewaren (komen terug als de functie weer aan gaat)
            { rail: [...shown, ...hiddenRail], shortcuts: links },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => onClose(),
                onError: (e) => setErrors(e as Record<string, string>),
                onFinish: () => setSaving(false),
            },
        );
    };

    const selectClass =
        'h-8 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-slate-900';
    const listClass =
        'h-64 divide-y divide-slate-100 overflow-auto rounded-md border border-slate-200 dark:divide-slate-800 dark:border-slate-700';
    const iconBtn =
        'flex size-8 items-center justify-center rounded-full border border-slate-300 text-slate-600 hover:bg-slate-100 disabled:opacity-30 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800';

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>{t('Customise sidebar')}</DialogTitle>
                    <DialogDescription>
                        {t('Choose which buttons are in your sidebar. Drag a button to the other list or to another place, or double-click. Home and Search are always fixed.')}
                    </DialogDescription>
                </DialogHeader>

                <section>
                    <h3 className="mb-2 text-sm font-semibold">
                        {t('TicketFox buttons')}
                    </h3>
                    <div className="mb-3 flex flex-wrap gap-4 text-sm">
                        <label className="flex items-center gap-2">
                            {t('Type')}
                            <select
                                className={selectClass}
                                value={kind}
                                onChange={(e) =>
                                    setKind(e.target.value as Kind | 'all')
                                }
                            >
                                <option value="all">{t('All')}</option>
                                {Object.entries(KINDS()).map(([k, l]) => (
                                    <option key={k} value={k}>
                                        {l}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="flex items-center gap-2">
                            {t('Module')}
                            <select
                                className={selectClass}
                                value={module}
                                onChange={(e) => setModule(e.target.value)}
                            >
                                <option value="all">{t('All')}</option>
                                {modules.map((m) => (
                                    <option key={m} value={m}>
                                        {m}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>

                    <div className="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)_auto] items-center gap-3">
                        <div>
                            <div className="mb-1 text-xs font-medium text-slate-500">
                                {t('Available')}
                            </div>
                            <ul
                                className={cn(
                                    listClass,
                                    overAvailable &&
                                        'ring-2 ring-primary/50 ring-inset',
                                )}
                                onDragOver={(e) => {
                                    if (drag?.from !== 'shown') return;
                                    e.preventDefault();
                                    setOverAvailable(true);
                                }}
                                onDragLeave={() => setOverAvailable(false)}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    dropOnAvailable();
                                }}
                            >
                                {available.map((id) => (
                                    <ItemRow
                                        key={id}
                                        id={id}
                                        selected={selAvailable === id}
                                        onSelect={() => setSelAvailable(id)}
                                        onDoubleClick={() => add(id)}
                                        onDragStart={() =>
                                            setDrag({ id, from: 'available' })
                                        }
                                        dragging={drag?.id === id}
                                        onDragEnd={endDrag}
                                    />
                                ))}
                                {available.length === 0 && (
                                    <li className="p-3 text-xs text-slate-400">
                                        {t('No buttons in this selection.')}
                                    </li>
                                )}
                            </ul>
                        </div>
                        <div className="flex flex-col gap-2 pt-5">
                            <button
                                type="button"
                                className={iconBtn}
                                onClick={() => add()}
                                disabled={!selAvailable}
                                title={t('Add')}
                            >
                                <ArrowRight className="size-4" />
                            </button>
                            <button
                                type="button"
                                className={iconBtn}
                                onClick={() => remove()}
                                disabled={!selShown}
                                title={t('Delete')}
                            >
                                <ArrowLeft className="size-4" />
                            </button>
                        </div>
                        <div>
                            <div className="mb-1 text-xs font-medium text-slate-500">
                                {t('Visible (sidebar)')}
                            </div>
                            <ul
                                className={listClass}
                                onDragOver={(e) => {
                                    if (!drag) return;
                                    e.preventDefault();
                                    // Onder de laatste rij: achteraan
                                    if (e.target === e.currentTarget)
                                        setDropIndex(shown.length);
                                }}
                                onDragLeave={(e) => {
                                    if (
                                        !e.currentTarget.contains(
                                            e.relatedTarget as Node,
                                        )
                                    )
                                        setDropIndex(null);
                                }}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    dropOnShown();
                                }}
                            >
                                {shown.map((id, i) => (
                                    <ItemRow
                                        key={id}
                                        id={id}
                                        selected={selShown === id}
                                        onSelect={() => setSelShown(id)}
                                        onDoubleClick={() => remove(id)}
                                        onDragStart={() =>
                                            setDrag({ id, from: 'shown' })
                                        }
                                        onDragOver={(before) =>
                                            setDropIndex(before ? i : i + 1)
                                        }
                                        dropBefore={!!drag && dropIndex === i}
                                        dragging={drag?.id === id}
                                        onDragEnd={endDrag}
                                    />
                                ))}
                                {drag && (
                                    <li
                                        className={cn(
                                            'h-8 border-t-2',
                                            dropIndex === shown.length
                                                ? 'border-t-primary'
                                                : 'border-transparent',
                                        )}
                                        onDragOver={(e) => {
                                            e.preventDefault();
                                            setDropIndex(shown.length);
                                        }}
                                    />
                                )}
                            </ul>
                        </div>
                        <div className="flex flex-col gap-2 pt-5">
                            <button
                                type="button"
                                className={iconBtn}
                                onClick={() => move(-1)}
                                disabled={!selShown}
                                title={t('Up')}
                            >
                                <ArrowUp className="size-4" />
                            </button>
                            <button
                                type="button"
                                className={iconBtn}
                                onClick={() => move(1)}
                                disabled={!selShown}
                                title={t('Down')}
                            >
                                <ArrowDown className="size-4" />
                            </button>
                        </div>
                    </div>
                </section>

                <section className="border-t border-slate-200 pt-4 dark:border-slate-700">
                    <h3 className="mb-2 text-sm font-semibold">
                        {t('Shortcuts')}
                    </h3>
                    <div className="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)_auto] items-start gap-3">
                        <div className="space-y-2">
                            <QueuePicker
                                onPick={(title, url) =>
                                    setLinkDraft({
                                        title,
                                        url,
                                        internal: true,
                                    })
                                }
                            />
                            <div className="grid gap-1">
                                <Label htmlFor="sc-title" className="text-xs">
                                    {t('Title')}
                                </Label>
                                <Input
                                    id="sc-title"
                                    value={linkDraft.title}
                                    maxLength={40}
                                    onChange={(e) =>
                                        setLinkDraft({
                                            ...linkDraft,
                                            title: e.target.value,
                                        })
                                    }
                                />
                            </div>
                            <div className="grid gap-1">
                                <Label htmlFor="sc-url" className="text-xs">
                                    {t('URL')}
                                </Label>
                                <Input
                                    id="sc-url"
                                    value={linkDraft.url}
                                    onChange={(e) =>
                                        setLinkDraft({
                                            ...linkDraft,
                                            url: e.target.value,
                                        })
                                    }
                                    placeholder="https://…"
                                />
                            </div>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={linkDraft.internal}
                                    onCheckedChange={(v) =>
                                        setLinkDraft({
                                            ...linkDraft,
                                            internal: v === true,
                                        })
                                    }
                                />
                                {t('Open within TicketFox')}
                            </label>
                            {errors.link && (
                                <p className="text-xs text-red-600">
                                    {errors.link}
                                </p>
                            )}
                        </div>
                        <div className="flex flex-col gap-2 pt-5">
                            <button
                                type="button"
                                className={iconBtn}
                                onClick={addLink}
                                title={t('Add')}
                            >
                                <ArrowRight className="size-4" />
                            </button>
                            <button
                                type="button"
                                className={iconBtn}
                                disabled={selLink === null}
                                title={t('Delete')}
                                onClick={() => {
                                    setLinks(
                                        links.filter((_, i) => i !== selLink),
                                    );
                                    setSelLink(null);
                                }}
                            >
                                <Trash2 className="size-4" />
                            </button>
                        </div>
                        <ul className={cn(listClass, 'h-40')}>
                            {links.map((l, i) => (
                                <li
                                    key={`${l.url}-${i}`}
                                    onClick={() => setSelLink(i)}
                                    className={cn(
                                        'flex cursor-pointer items-center gap-2 px-2.5 py-1.5 text-sm',
                                        selLink === i
                                            ? 'bg-orange-100 dark:bg-orange-900/40'
                                            : 'hover:bg-slate-50 dark:hover:bg-slate-800/60',
                                    )}
                                >
                                    <OperatorIcon
                                        plain
                                        name="link"
                                        className="size-4 text-slate-500"
                                    />
                                    <span className="flex-1 truncate">
                                        {l.title}
                                    </span>
                                    {!l.internal && (
                                        <ExternalLink className="size-3 text-slate-400" />
                                    )}
                                </li>
                            ))}
                            {links.length === 0 && (
                                <li className="p-3 text-xs text-slate-400">
                                    {t('No shortcuts yet.')}
                                </li>
                            )}
                        </ul>
                        <div className="flex flex-col gap-2 pt-5">
                            <button
                                type="button"
                                className={iconBtn}
                                onClick={() => moveLink(-1)}
                                disabled={selLink === null}
                                title={t('Up')}
                            >
                                <ArrowUp className="size-4" />
                            </button>
                            <button
                                type="button"
                                className={iconBtn}
                                onClick={() => moveLink(1)}
                                disabled={selLink === null}
                                title={t('Down')}
                            >
                                <ArrowDown className="size-4" />
                            </button>
                        </div>
                    </div>
                    {Object.entries(errors)
                        .filter(([k]) => k !== 'link')
                        .map(([k, v]) => (
                            <p key={k} className="mt-2 text-xs text-red-600">
                                {v}
                            </p>
                        ))}
                </section>

                <DialogFooter className="sm:justify-between">
                    <Button
                        variant="ghost"
                        onClick={() => {
                            setShown(DEFAULT_RAIL);
                            setSelShown(null);
                        }}
                    >
                        <RotateCcw /> {t('Default')}
                    </Button>
                    <div className="flex gap-2">
                        <Button variant="outline" onClick={onClose}>
                            {t('Cancel')}
                        </Button>
                        <Button onClick={save} disabled={saving}>
                            {t('Save')}
                        </Button>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Snelkoppeling naar de meldingen van één behandelaarsgroep (bak), eerste- of tweedelijns. */
function QueuePicker({
    onPick,
}: {
    onPick: (title: string, url: string) => void;
}) {
    const [groups, setGroups] = useState<{ id: number; label: string }[]>([]);
    const [line, setLine] = useState<1 | 2>(2);
    const [who, setWho] = useState<'alle' | 'mij'>('alle');
    useEffect(() => {
        fetch('/zoek/behandelaarsgroepen?limit=200', {
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : []))
            .then(setGroups)
            .catch(() => undefined);
    }, []);
    const cls =
        'h-8 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-slate-900';
    return (
        <div className="grid gap-1 rounded-md border border-dashed border-slate-300 p-2 dark:border-slate-600">
            <span className="text-xs text-slate-500">
                {t('Tickets of an operator group')}
            </span>
            <div className="flex flex-wrap gap-1.5">
                <select
                    className={cls}
                    value={line}
                    onChange={(e) => setLine(Number(e.target.value) as 1 | 2)}
                >
                    <option value={1}>{t('First-line')}</option>
                    <option value={2}>{t('Second-line')}</option>
                </select>
                <select
                    className={cls}
                    value={who}
                    onChange={(e) => setWho(e.target.value as 'alle' | 'mij')}
                >
                    <option value="alle">{t('All')}</option>
                    <option value="mij">{t('To me')}</option>
                </select>
                <select
                    className={cn(cls, 'min-w-0 flex-1')}
                    value=""
                    onChange={(e) => {
                        const g = groups.find(
                            (x) => x.id === Number(e.target.value),
                        );
                        if (!g) return;
                        onPick(
                            g.label.slice(0, 40),
                            `/meldingen/${line === 2 ? 'tweedelijns' : 'eerstelijns'}?bak=${g.id}&van=${who}`,
                        );
                    }}
                >
                    <option value="">{t('Choose a group…')}</option>
                    {groups.map((g) => (
                        <option key={g.id} value={g.id}>
                            {g.label}
                        </option>
                    ))}
                </select>
            </div>
        </div>
    );
}
