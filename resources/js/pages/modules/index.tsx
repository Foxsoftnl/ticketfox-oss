import { Head, router, usePage } from '@inertiajs/react';
import { ChevronDown, Clock } from 'lucide-react';
import { useState } from 'react';
import { OperatorIcon, IconBadge } from '@/components/operator/icons';
import type { OperatorIconName } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import type { ModuleKey } from '@/lib/modules';
import { moduleOfUrl, useModules } from '@/lib/modules';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Link = { label: string; href?: string; perm?: string };
type Tile = {
    label: string;
    icon: OperatorIconName;
    href?: string;
    perm?: string;
};
type Module = {
    key: string;
    label: string;
    icon: OperatorIconName;
    overview: Link[];
    create: Tile[];
    settings: Link[];
    /** Importeren (CSV/Excel) in een eigen tabblad; recht = aanmaken of wijzigen. */
    imports?: Link[];
};

const MODULE_FEATURE: Record<string, ModuleKey> = {
    assets: 'assets',
    kennis: 'knowledge',
    wijzigingen: 'changes',
    problemen: 'problems',
    selfserviceportal: 'portal',
    contracten: 'contracts',
    taken: 'tasks',
};

/** Modules-overzicht "Modules": per module overzichten, nieuwe kaarten en instellingen. */
const MODULES = (): Module[] => [
    {
        key: 'meldingen',
        label: t('Ticket management'),
        icon: 'ticket1',
        overview: [
            {
                label: t('First-line tickets'),
                href: '/meldingen/eerstelijns',
                perm: 'tickets.first_line',
            },
            {
                label: t('Second-line tickets'),
                href: '/meldingen/tweedelijns',
                perm: 'tickets.second_line',
            },
            {
                label: t('Major incidents'),
                href: '/meldingen/eerstelijns?soort=major&van=alle&status=alle',
                perm: 'tickets.first_line',
            },
            { label: t('Task board'), href: '/takenbord' },
            { label: t('My bookmarks'), href: '/bladwijzers' },
            {
                label: t('Standard solutions'),
                href: '/standaardoplossingen',
                perm: 'tickets.solutions',
            },
        ],
        create: [
            {
                label: t('First-line ticket'),
                icon: 'ticket1',
                href: '/meldingen/nieuw?lijn=1',
                perm: 'tickets.first_line',
            },
            {
                label: t('Second-line ticket'),
                icon: 'ticket2',
                href: '/meldingen/nieuw?lijn=2',
                perm: 'tickets.second_line',
            },
        ],
        settings: [
            {
                label: t('General'),
                href: '/instellingen/meldingen-algemeen',
                perm: 'tickets.settings',
            },
            {
                label: t('Numbering'),
                href: '/instellingen/meldingen-nummering',
                perm: 'tickets.settings',
            },
            {
                label: t('Priority matrix'),
                href: '/instellingen/prioriteitenmatrix',
                perm: 'tickets.settings',
            },
            {
                label: t('Categories and subcategories'),
                href: '/instellingen/categorieen',
                perm: 'tickets.settings',
            },
            {
                label: t('Mail import (mailboxes)'),
                href: '/mailboxen',
                perm: 'admin.mail_import',
            },
            {
                label: t('Lookup lists'),
                href: '/instellingen/opzoeklijst-ticket-types',
                perm: 'tickets.settings',
            },
        ],
    },
    {
        key: 'relaties',
        imports: [
            {
                label: t('Persons'),
                href: '/importeren/personen',
                perm: 'relations.persons',
            },
            {
                label: t('Organisations'),
                href: '/importeren/organisaties',
                perm: 'relations.organisations',
            },
            {
                label: t('Sites'),
                href: '/importeren/vestigingen',
                perm: 'relations.locations',
            },
            {
                label: t('Suppliers'),
                href: '/importeren/leveranciers',
                perm: 'relations.suppliers',
            },
        ],
        label: t('Supporting files'),
        icon: 'users',
        overview: [
            { label: t('Persons'), href: '/personen', perm: 'relations.persons' },
            {
                label: t('Organisations'),
                href: '/organisaties',
                perm: 'relations.organisations',
            },
            {
                label: t('Sites'),
                href: '/vestigingen',
                perm: 'relations.locations',
            },
            {
                label: t('Suppliers'),
                href: '/leveranciers',
                perm: 'relations.suppliers',
            },
            {
                label: t('Contact persons (suppliers)'),
                href: '/leverancierscontactpersonen',
                perm: 'relations.suppliers',
            },
            {
                label: t('Locations'),
                href: '/locaties',
                perm: 'relations.locations',
            },
            {
                label: t('Person groups'),
                href: '/persoonsgroepen',
                perm: 'relations.persons',
            },
            {
                label: t('Operators'),
                href: '/behandelaars',
                perm: 'admin.operators',
            },
            {
                label: t('Operator groups'),
                href: '/behandelaarsgroepen',
                perm: 'admin.operator_groups',
            },
            {
                label: t('Permission groups'),
                href: '/rechtengroepen',
                perm: 'admin.permission_groups',
            },
        ],
        create: [
            {
                label: t('Person'),
                icon: 'users',
                href: '/personen/nieuw',
                perm: 'relations.persons',
            },
            {
                label: t('Organisation'),
                icon: 'organisation',
                href: '/organisaties/nieuw',
                perm: 'relations.organisations',
            },
            {
                label: t('Site'),
                icon: 'location',
                href: '/vestigingen/nieuw',
                perm: 'relations.locations',
            },
            {
                label: t('Supplier'),
                icon: 'supplier',
                href: '/leveranciers/nieuw',
                perm: 'relations.suppliers',
            },
            {
                label: t('Supplier contact person'),
                icon: 'supplier',
                href: '/leverancierscontactpersonen/nieuw',
                perm: 'relations.suppliers',
            },
            {
                label: t('Location'),
                icon: 'location',
                href: '/locaties/nieuw',
                perm: 'relations.locations',
            },
            {
                label: t('Person group'),
                icon: 'person_group',
                href: '/persoonsgroepen/nieuw',
                perm: 'relations.persons',
            },
            {
                label: t('Operator'),
                icon: 'operator',
                href: '/behandelaars/nieuw',
                perm: 'admin.operators',
            },
            {
                label: t('Operator group'),
                icon: 'operator_group',
                href: '/behandelaarsgroepen/nieuw',
                perm: 'admin.operator_groups',
            },
            {
                label: t('Permission group'),
                icon: 'permission',
                href: '/rechtengroepen/nieuw',
                perm: 'admin.permission_groups',
            },
        ],
        settings: [
            {
                label: t('General'),
                href: '/instellingen/algemeen',
                perm: 'admin.settings',
            },
            {
                label: t('Look & feel (branding)'),
                href: '/instellingen/huisstijl',
                perm: 'admin.branding',
            },
            {
                label: t('Persons'),
                href: '/instellingen/personen',
                perm: 'admin.persons',
            },
        ],
    },
    {
        key: 'assets',
        imports: [
            {
                label: t('Assets'),
                href: '/importeren/assets',
                perm: 'assets.assets',
            },
        ],
        label: t('Asset management'),
        icon: 'asset',
        overview: [
            { label: t('Asset overview'), href: '/assets', perm: 'assets.assets' },
            {
                label: t('Template designer'),
                href: '/assets/sjablonen',
                perm: 'assets.settings',
            },
        ],
        create: [
            {
                label: t('Asset'),
                icon: 'asset',
                href: '/assets/nieuw',
                perm: 'assets.assets',
            },
        ],
        settings: [],
    },
    {
        key: 'kennis',
        label: t('Knowledge base (module)'),
        icon: 'knowledge',
        overview: [
            {
                label: t('Knowledge base explorer'),
                href: '/kennis',
                perm: 'knowledge.items',
            },
            {
                label: t('News overview'),
                href: '/kennis?nieuws=1',
                perm: 'knowledge.items',
            },
        ],
        create: [
            {
                label: t('Knowledge article'),
                icon: 'knowledge',
                href: '/kennis/nieuw',
                perm: 'knowledge.items',
            },
            {
                label: t('News item (create)'),
                icon: 'knowledge',
                href: '/kennis/nieuw?nieuws=1',
                perm: 'knowledge.items',
            },
        ],
        settings: [],
    },
    {
        key: 'wijzigingen',
        label: t('Change management'),
        icon: 'change',
        overview: [
            {
                label: t('Changes'),
                href: '/wijzigingen',
                perm: 'changes.changes',
            },
            {
                label: t('Change calendar'),
                href: '/wijzigingsagenda',
                perm: 'changes.changes',
            },
            {
                label: t('Simple changes'),
                href: '/wijzigingen?soort=eenvoudig',
                perm: 'changes.changes',
            },
            {
                label: t('Extended changes'),
                href: '/wijzigingen?soort=uitgebreid',
                perm: 'changes.changes',
            },
            {
                label: t('Change activities'),
                href: '/activiteiten',
                perm: 'changes.activities',
            },
        ],
        create: [
            {
                label: t('Simple change'),
                icon: 'change',
                href: '/wijzigingen/nieuw',
                perm: 'changes.changes',
            },
            {
                label: t('Extended change'),
                icon: 'change',
                href: '/wijzigingen/nieuw?soort=uitgebreid',
                perm: 'changes.changes',
            },
        ],
        settings: [
            {
                label: t('General'),
                href: '/instellingen/wijzigingen-algemeen',
                perm: 'changes.settings',
            },
            {
                label: t('Fields'),
                href: '/instellingen/wijzigingen-velden',
                perm: 'changes.settings',
            },
            {
                label: t('Change templates'),
                href: '/wijzigingssjablonen',
                perm: 'changes.settings',
            },
            {
                label: t('Change type'),
                href: '/instellingen/opzoeklijst-change-types',
                perm: 'changes.settings',
            },
            {
                label: t('Change status'),
                href: '/instellingen/opzoeklijst-change-statuses',
                perm: 'changes.settings',
            },
            {
                label: t('Activity status'),
                href: '/instellingen/opzoeklijst-activity-statuses',
                perm: 'changes.settings',
            },
        ],
    },
    {
        key: 'problemen',
        label: t('Problem management'),
        icon: 'problem',
        overview: [
            {
                label: t('Problems'),
                href: '/problemen',
                perm: 'problems.problems',
            },
            {
                label: t('Known errors'),
                href: '/problemen?status=bekend',
                perm: 'problems.problems',
            },
        ],
        create: [
            {
                label: t('Problem'),
                icon: 'problem',
                href: '/problemen/nieuw',
                perm: 'problems.problems',
            },
        ],
        settings: [
            {
                label: t('Problem type'),
                href: '/instellingen/opzoeklijst-problem-types',
                perm: 'problems.settings',
            },
            {
                label: t('Problem status'),
                href: '/instellingen/opzoeklijst-problem-statuses',
                perm: 'problems.settings',
            },
        ],
    },
    {
        key: 'planbord',
        label: t('Planner'),
        icon: 'planning',
        overview: [
            { label: t('Planner'), href: '/planbord', perm: 'planning.board' },
            {
                label: t('Day schedules'),
                href: '/dagindelingen',
                perm: 'planning.settings',
            },
            { label: t('Roles'), href: '/rollen', perm: 'planning.settings' },
            {
                label: t('Appointments'),
                href: '/afspraken',
                perm: 'planning.appointments',
            },
        ],
        create: [
            {
                label: t('Day schedule'),
                icon: 'planning',
                href: '/dagindelingen/nieuw',
                perm: 'planning.settings',
            },
            {
                label: t('Role'),
                icon: 'planning',
                href: '/rollen/nieuw',
                perm: 'planning.settings',
            },
            {
                label: t('Appointment'),
                icon: 'planning',
                href: '/afspraken/nieuw',
                perm: 'planning.appointments',
            },
        ],
        settings: [
            {
                label: t('Planner'),
                href: '/instellingen/planbord',
                perm: 'planning.settings',
            },
        ],
    },
    {
        key: 'actiebeheer',
        label: t('Automations'),
        icon: 'mail',
        overview: [
            {
                label: t('Action explorer (email actions)'),
                href: '/actiebeheer?tab=acties',
                perm: 'admin.actions',
            },
            {
                label: t('Trigger explorer'),
                href: '/actiebeheer?tab=gebeurtenissen',
                perm: 'admin.actions',
            },
        ],
        create: [
            {
                label: t('Email action'),
                icon: 'mail',
                href: '/actiebeheer/acties/nieuw',
                perm: 'admin.actions',
            },
            {
                label: t('Trigger'),
                icon: 'mail',
                href: '/actiebeheer/gebeurtenissen/nieuw',
                perm: 'admin.actions',
            },
        ],
        settings: [
            {
                label: t('Email settings (sender, restrictions)'),
                href: '/instellingen/e-mail',
                perm: 'admin.mail',
            },
        ],
    },
    {
        key: 'selfserviceportal',
        label: t('Self-service portal'),
        icon: 'portal',
        overview: [
            {
                label: t('Services and forms'),
                href: '/portaaldiensten',
                perm: 'portal.services',
            },
            {
                label: t('Portal designer (home and tiles)'),
                href: '/portaaldesigner',
                perm: 'portal.designer',
            },
            { label: t('Open portal'), href: '/portaal' },
        ],
        create: [
            {
                label: t('Service'),
                icon: 'portal',
                href: '/portaaldiensten/nieuw',
                perm: 'portal.services',
            },
        ],
        settings: [
            {
                label: t('Self-service portal settings'),
                href: '/instellingen/selfserviceportal',
                perm: 'portal.settings',
            },
        ],
    },
    {
        key: 'taken',
        label: t('Tasks'),
        icon: 'task',
        overview: [
            { label: t('Tasks'), href: '/taken', perm: 'tasks.tasks' },
            {
                label: t('Overdue tasks'),
                href: '/taken?status=verlopen&van=alle',
                perm: 'tasks.tasks',
            },
            {
                label: t('Task series'),
                href: '/takenreeksen',
                perm: 'tasks.series',
            },
        ],
        create: [
            {
                label: t('Task'),
                icon: 'task',
                href: '/taken/nieuw',
                perm: 'tasks.tasks',
            },
            {
                label: t('Task series (new)'),
                icon: 'task_series',
                href: '/takenreeksen/nieuw',
                perm: 'tasks.series',
            },
        ],
        settings: [
            {
                label: t('General'),
                href: '/instellingen/taken-algemeen',
                perm: 'tasks.settings',
            },
            {
                label: t('Numbering'),
                href: '/instellingen/taken-nummering',
                perm: 'tasks.settings',
            },
            {
                label: t('Task type (lookup list)'),
                href: '/instellingen/opzoeklijst-task-types',
                perm: 'tasks.settings',
            },
            {
                label: t('Task status'),
                href: '/instellingen/opzoeklijst-task-statuses',
                perm: 'tasks.settings',
            },
        ],
    },
    {
        key: 'contracten',
        label: t('Contract management'),
        icon: 'contract',
        overview: [
            {
                label: t('Contracts'),
                href: '/contracten',
                perm: 'contracts.contracts',
            },
            {
                label: t('Expiring soon (contracts)'),
                href: '/contracten?status=binnenkort',
                perm: 'contracts.contracts',
            },
            {
                label: t('Agreements'),
                href: '/overeenkomsten',
                perm: 'contracts.agreements',
            },
            {
                label: t('To be signed'),
                href: '/overeenkomsten?status=to_sign',
                perm: 'contracts.agreements',
            },
        ],
        create: [
            {
                label: t('Contract'),
                icon: 'contract',
                href: '/contracten/nieuw',
                perm: 'contracts.contracts',
            },
        ],
        settings: [
            {
                label: t('General'),
                href: '/instellingen/contracten',
                perm: 'contracts.settings',
            },
            {
                label: t('Agreements (rules)'),
                href: '/instellingen/overeenkomsten',
                perm: 'contracts.settings',
            },
            {
                label: t('Agreement templates'),
                href: '/overeenkomstsjablonen',
                perm: 'contracts.settings',
            },
        ],
    },
];

function Panel({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <header className="flex items-center gap-2 border-b border-gray-300 px-4 py-2.5 dark:border-slate-700">
                <ChevronDown className="size-4 text-gray-500" />
                <h2 className="text-sm font-bold">{title}</h2>
            </header>
            <div className="p-4">{children}</div>
        </section>
    );
}

export default function Modules() {
    useTab({ title: t('Modules'), subtitle: t('Overview'), icon: 'modules' });
    const { permissions } = usePage<{ permissions: Record<string, string[]> }>()
        .props;
    const can = (perm?: string, action = 'read') =>
        !perm || (permissions?.[perm] ?? []).includes(action);
    // Instellingen → Functies: uitgeschakelde functies (en links ernaartoe) niet tonen
    const features = useModules();
    const linkOn = (href?: string) => {
        const m = href ? moduleOfUrl(href) : null;
        return !m || features[m];
    };
    const modules = MODULES().filter(
        (m) => !MODULE_FEATURE[m.key] || features[MODULE_FEATURE[m.key]],
    ).map((m) => ({
        ...m,
        overview: m.overview.filter((l) => linkOn(l.href)),
        create: m.create.filter((l) => linkOn(l.href)),
        settings: m.settings.filter((l) => linkOn(l.href)),
    }));
    const [selected, setSelected] = useState('meldingen');
    const mod = modules.find((m) => m.key === selected) ?? modules[0];
    const open = (href?: string) =>
        href &&
        window.dispatchEvent(new CustomEvent('tf:open', { detail: href }));

    const linkClass = (enabled: boolean) =>
        cn(
            'block py-0.5 text-[13px]',
            enabled
                ? 'text-primary hover:underline'
                : 'cursor-default text-gray-400',
        );

    return (
        <>
            <Head title={t('Modules')} />
            <div className="flex min-h-full gap-5 bg-gray-100 p-6 dark:bg-slate-950">
                <nav className="w-64 shrink-0 self-start overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <div className="border-b border-gray-300 px-4 py-2.5 text-sm font-bold dark:border-slate-700">
                        {t('Navigation')}
                    </div>
                    {modules.map((m) => (
                        <button
                            key={m.key}
                            type="button"
                            onClick={() => setSelected(m.key)}
                            className={cn(
                                'flex w-full items-center gap-2.5 px-4 py-1.5 text-left text-[13px] font-semibold',
                                m.key === selected
                                    ? 'bg-brand-soft text-primary'
                                    : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                            )}
                        >
                            <OperatorIcon
                                name={m.icon}
                                className="size-4 text-primary"
                            />
                            {m.label}
                        </button>
                    ))}
                </nav>

                <div className="min-w-0 flex-1">
                    <h1 className="mb-4 text-2xl">
                        <span className="text-gray-600 dark:text-slate-300">
                            {t('Modules')}
                        </span>{' '}
                        <span className="font-bold">{mod.label}</span>
                    </h1>
                    <div className="grid gap-5 xl:grid-cols-2">
                        <div className="space-y-5">
                            <Panel title={t('Overview')}>
                                {mod.overview.map((l) => (
                                    <button
                                        key={l.label}
                                        type="button"
                                        onClick={() => open(l.href)}
                                        disabled={!l.href || !can(l.perm)}
                                        className={linkClass(
                                            !!l.href && can(l.perm),
                                        )}
                                    >
                                        {l.label}
                                        {!l.href && (
                                            <Clock className="ml-1 inline size-3" />
                                        )}
                                    </button>
                                ))}
                            </Panel>
                            {mod.settings.length > 0 && (
                                <Panel title={t('Settings')}>
                                    {mod.settings.map((l) => (
                                        <button
                                            key={l.label}
                                            type="button"
                                            onClick={() => open(l.href)}
                                            disabled={!can(l.perm)}
                                            className={linkClass(can(l.perm))}
                                        >
                                            {l.label}
                                        </button>
                                    ))}
                                </Panel>
                            )}
                            {!!mod.imports?.length && (
                                <Panel title={t('Import')}>
                                    {mod.imports.map((l) => {
                                        const enabled =
                                            can(l.perm, 'create') ||
                                            can(l.perm, 'write');
                                        return (
                                            <button
                                                key={l.label}
                                                type="button"
                                                onClick={() => open(l.href)}
                                                disabled={!enabled}
                                                className={linkClass(enabled)}
                                            >
                                                {l.label}
                                            </button>
                                        );
                                    })}
                                </Panel>
                            )}
                        </div>
                        <Panel title={t('New (create)')}>
                            <div className="flex flex-wrap gap-3">
                                {mod.create.map((tile) => {
                                    const enabled =
                                        !!tile.href && can(tile.perm, 'create');
                                    return (
                                        <button
                                            key={tile.label}
                                            type="button"
                                            disabled={!enabled}
                                            onClick={() => open(tile.href)}
                                            title={
                                                enabled
                                                    ? undefined
                                                    : t('Coming soon')
                                            }
                                            className={cn(
                                                'flex w-24 flex-col items-center gap-1.5 text-center text-[12px]',
                                                !enabled && 'opacity-40',
                                            )}
                                        >
                                            <IconBadge
                                                name={tile.icon}
                                                size="lg"
                                                className="transition hover:bg-gray-50 dark:hover:bg-slate-800"
                                            />
                                            {tile.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </Panel>
                    </div>
                </div>
            </div>
        </>
    );
}
