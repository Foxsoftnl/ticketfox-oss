import { useConfirm } from '@/components/confirm-dialog';
import { Head, router } from '@inertiajs/react';
import { Mail, Palette, Plus, Zap } from 'lucide-react';
import { HtmlCodeEditor, MailFrame } from '@/components/mail/html-mail';
import { Fragment, useState, type ReactNode } from 'react';
import { OperatorIcon } from '@/components/operator/icons';
import { ArchivedToggle } from '@/components/archive';
import { useTab } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { intlLocale, t } from '@/lib/i18n';

type Props = {
    actions: {
        id: number;
        name: string;
        active: boolean;
        manual: boolean;
        lines: number[];
        events: number;
        /** Snellijst: status, ontvanger, gebeurtenis, handmatig/los */
        groups: { group: string; label: string }[];
    }[];
    events: {
        id: number;
        name: string;
        active: boolean;
        lines: number[];
        trigger: string;
        actions: string[];
    }[];
    tab: string;
    layout: string;
    defaultLayout: string;
    canWrite: boolean;
    archived: boolean;
    archivedCount: number;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
const Lines = ({ lines }: { lines: number[] }) => (
    <span className="inline-flex gap-0.5">
        {lines.map((l) => (
            <OperatorIcon
                key={l}
                name={l === 2 ? 'ticket2' : 'ticket1'}
                className="size-4 text-primary"
            />
        ))}
    </span>
);
const Active = ({ on }: { on: boolean }) => (
    <span className={on ? 'text-green-600' : 'text-red-500'}>
        {on ? '✔' : '✕'}
    </span>
);

/** Actiebeheer: actieverkenner (e-mailacties) en gebeurtenisverkenner. */
export default function ActionManagement({
    actions,
    events,
    tab: initialTab,
    layout,
    defaultLayout,
    canWrite,
    archived,
    archivedCount,
}: Props) {
    useTab({
        title: t('Automations'),
        subtitle: t('Actions and triggers'),
        icon: 'mail',
    });
    const [tab, setTab] = useState<'acties' | 'gebeurtenissen' | 'huisstijl'>(
        initialTab === 'gebeurtenissen' || initialTab === 'huisstijl'
            ? initialTab
            : 'acties',
    );
    const th = 'px-2 py-1.5 text-left font-semibold';

    return (
        <>
            <Head title={t('Automations')} />
            <div className="px-6 pt-4 pb-6">
                <div className="mb-3 flex items-center gap-3">
                    <h1 className="text-2xl">
                        <span className="text-gray-600">
                            {t('Automations')}
                        </span>{' '}
                        <span className="font-bold">
                            {t('Ticket management')}
                        </span>
                    </h1>
                    <span className="ml-auto" />
                    {tab !== 'huisstijl' && (
                        <ArchivedToggle
                            url={`/actiebeheer?tab=${tab}`}
                            archived={archived}
                            count={archivedCount}
                        />
                    )}
                    {canWrite && tab !== 'huisstijl' && !archived && (
                        <Button
                            className=""
                            onClick={() =>
                                open(
                                    tab === 'acties'
                                        ? '/actiebeheer/acties/nieuw'
                                        : '/actiebeheer/gebeurtenissen/nieuw',
                                )
                            }
                        >
                            <Plus />{' '}
                            {tab === 'acties'
                                ? t('New email action')
                                : t('New trigger')}
                        </Button>
                    )}
                </div>
                <nav className="mb-3 flex gap-1 border-b border-gray-300 dark:border-slate-700">
                    {(
                        [
                            ['acties', t('Action explorer'), Mail],
                            ['gebeurtenissen', t('Trigger explorer'), Zap],
                            ['huisstijl', t('Email house style'), Palette],
                        ] as const
                    ).map(([k, label, Icon]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => {
                                setTab(k);
                                router.replace({
                                    url: `/actiebeheer?tab=${k}`,
                                    preserveState: true,
                                } as never);
                            }}
                            className={cn(
                                '-mb-px inline-flex items-center gap-1.5 border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
                                tab === k
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-gray-600 hover:text-gray-900',
                            )}
                        >
                            <Icon className="size-4" /> {label}
                        </button>
                    ))}
                </nav>

                {tab === 'huisstijl' ? null : tab === 'acties' ? (
                    <ActionExplorer actions={actions} />
                ) : null}
                {tab === 'huisstijl' ? (
                    <LayoutEditor
                        layout={layout}
                        defaultLayout={defaultLayout}
                        canWrite={canWrite}
                    />
                ) : tab === 'acties' ? null : (
                    <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                        <table className="tf-grid w-full table-fixed text-[13px]">
                            {(tab as string) === 'acties' ? (
                                <>
                                    <thead className="bg-gray-100 dark:bg-slate-800">
                                        <tr>
                                            <th className={cn(th, 'w-16')}>
                                                {t('Line')}
                                            </th>
                                            <th className={cn(th, 'w-16')}>
                                                {t('Active')}
                                            </th>
                                            <th className={th}>{t('Name')}</th>
                                            <th className={cn(th, 'w-40')}>
                                                {t('Manual (Email to)')}
                                            </th>
                                            <th className={cn(th, 'w-36')}>
                                                {t('Triggers')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {actions.map((a) => (
                                            <tr
                                                key={a.id}
                                                className="cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60"
                                                onClick={() =>
                                                    open(
                                                        `/actiebeheer/acties/${a.id}`,
                                                    )
                                                }
                                            >
                                                <td className="px-2 py-1">
                                                    <Lines lines={a.lines} />
                                                </td>
                                                <td className="px-2 py-1">
                                                    <Active on={a.active} />
                                                </td>
                                                <td className="truncate px-2 py-1 text-primary">
                                                    {a.name}
                                                </td>
                                                <td className="px-2 py-1">
                                                    {a.manual ? t('Yes') : ''}
                                                </td>
                                                <td className="px-2 py-1 tabular-nums">
                                                    {a.events || ''}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </>
                            ) : (
                                <>
                                    <thead className="bg-gray-100 dark:bg-slate-800">
                                        <tr>
                                            <th className={cn(th, 'w-16')}>
                                                {t('Line')}
                                            </th>
                                            <th className={cn(th, 'w-16')}>
                                                {t('Active')}
                                            </th>
                                            <th className={th}>{t('Name')}</th>
                                            <th className={cn(th, 'w-40')}>
                                                {t('Trigger type')}
                                            </th>
                                            <th className={th}>
                                                {t('Linked actions')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {events.map((e) => (
                                            <tr
                                                key={e.id}
                                                className="cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60"
                                                onClick={() =>
                                                    open(
                                                        `/actiebeheer/gebeurtenissen/${e.id}`,
                                                    )
                                                }
                                            >
                                                <td className="px-2 py-1">
                                                    <Lines lines={e.lines} />
                                                </td>
                                                <td className="px-2 py-1">
                                                    <Active on={e.active} />
                                                </td>
                                                <td className="truncate px-2 py-1 text-primary">
                                                    {e.name}
                                                </td>
                                                <td className="px-2 py-1">
                                                    {e.trigger}
                                                </td>
                                                <td className="truncate px-2 py-1">
                                                    {e.actions.join(', ')}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </>
                            )}
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

const SAMPLE = () =>
    t(
        '<p>Dear Jansen, Sanne,</p><p>Your ticket is being handled. This is an example of the message from an email action.</p><p>Kind regards,<br>Service desk</p>',
    );

/** Huisstijl voor alle mails met opgemaakte tekst: eigen HTML-opmaak met [Inhoud] op de plek van het bericht. */
function LayoutEditor({
    layout,
    defaultLayout,
    canWrite,
}: {
    layout: string;
    defaultLayout: string;
    canWrite: boolean;
}) {
    const { ask, dialog } = useConfirm();
    const [value, setValue] = useState(layout);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const custom = value.trim() !== '';
    const save = (v: string) => {
        setBusy(true);
        setError(null);
        router.put(
            '/actiebeheer/opmaak',
            { layout: v },
            {
                preserveScroll: true,
                preserveState: true,
                onError: (e) => setError(e.layout ?? t('Saving failed.')),
                onFinish: () => setBusy(false),
            },
        );
    };
    return (
        <div className="space-y-3 text-[13px]">
            {dialog}
            <p className="max-w-4xl text-gray-600 dark:text-slate-400">
                {rich(
                    t(
                        'All email actions with <b>formatted text</b> and manual emails (Email to requester) are sent in this layout. Put <code>[Inhoud]</code> where the message goes; fields such as [Omgeving] and [Meldingnummer] work too. Empty = the default TicketFox layout. Email actions with <b>custom HTML</b> use their own design.',
                    ),
                    {
                        b: (c) => <b>{c}</b>,
                        code: (c) => (
                            <code className="rounded bg-gray-100 px-1 dark:bg-slate-800">
                                {c}
                            </code>
                        ),
                    },
                )}
            </p>
            <div className="flex flex-wrap items-center gap-2">
                {canWrite && (
                    <>
                        <Button
                            disabled={busy || value === layout}
                            onClick={() => save(value)}
                        >
                            {t('Save')}
                        </Button>
                        {!custom && (
                            <Button
                                variant="outline"
                                onClick={() => setValue(defaultLayout)}
                            >
                                {t('Create custom layout')}
                            </Button>
                        )}
                        {custom && (
                            <Button
                                variant="outline"
                                onClick={async () =>
                                    (await ask({
                                        title: t('Delete custom layout?'),
                                        message: t(
                                            'The default layout will be used again.',
                                        ),
                                        confirmLabel: t('Delete'),
                                        destructive: true,
                                    })) && (setValue(''), save(''))
                                }
                            >
                                {t('Restore default layout')}
                            </Button>
                        )}
                    </>
                )}
                {error && <span className="text-red-600">{error}</span>}
            </div>
            <div className="grid gap-3 xl:grid-cols-2">
                {custom ? (
                    <HtmlCodeEditor
                        value={value}
                        onChange={setValue}
                        disabled={!canWrite}
                        invalid={!!error}
                    />
                ) : (
                    <div className="flex h-[480px] items-center justify-center rounded border border-dashed border-gray-300 text-gray-500 dark:border-slate-600">
                        {t(
                            'Default TicketFox layout (house style colour of this environment)',
                        )}
                    </div>
                )}
                <MailFrame
                    html={(custom ? value : defaultLayout).replace(
                        '[Inhoud]',
                        SAMPLE(),
                    )}
                />
            </div>
        </div>
    );
}

const GROUP_ORDER = ['Status', 'Ontvanger', 'Gebeurtenis', 'Overig'];
/** Groepsnamen komen als vaste (Nederlandse) waarde van de server; hier pas vertalen. */
const groupLabel = (g: string) =>
    (
        ({
            Status: t('Status'),
            Ontvanger: t('Recipient'),
            Gebeurtenis: t('Trigger'),
            Overig: t('Other'),
        }) as Record<string, string>
    )[g] ?? g;

/**
 * Actieverkenner met snellijst: links per status, ontvanger en gebeurtenis welke mailacties erbij
 * horen; klik om te filteren. Handig bij veel mails (gereedmelding, bevestiging, mail naar behandelaar, …).
 */
function ActionExplorer({ actions }: { actions: Props['actions'] }) {
    const th = 'px-2 py-1.5 text-left font-semibold';
    const [pick, setPick] = useState<{ group: string; label: string } | null>(
        null,
    );
    const [q, setQ] = useState('');
    const groups = GROUP_ORDER.map((g) => ({
        group: g,
        items: [
            ...new Set(
                actions.flatMap((a) =>
                    a.groups.filter((x) => x.group === g).map((x) => x.label),
                ),
            ),
        ]
            .sort((x, y) => x.localeCompare(y, intlLocale()))
            .map((label) => ({
                label,
                count: actions.filter((a) =>
                    a.groups.some((x) => x.group === g && x.label === label),
                ).length,
            })),
    })).filter((g) => g.items.length);
    const shown = actions.filter(
        (a) =>
            (!pick ||
                a.groups.some(
                    (x) => x.group === pick.group && x.label === pick.label,
                )) &&
            a.name.toLowerCase().includes(q.trim().toLowerCase()),
    );
    const item = (active: boolean) =>
        cn(
            'flex w-full items-center gap-2 rounded px-2 py-1 text-left',
            active
                ? 'bg-brand-soft font-semibold text-primary'
                : 'hover:bg-gray-50 dark:hover:bg-slate-800',
        );
    return (
        <div className="flex gap-4">
            <aside className="w-60 shrink-0 space-y-3 rounded border border-gray-300 bg-white p-2 text-[13px] dark:border-slate-700 dark:bg-slate-900">
                <button
                    type="button"
                    className={item(!pick)}
                    onClick={() => setPick(null)}
                >
                    <span className="flex-1">{t('All email actions')}</span>
                    <span className="text-[11px] text-gray-500">
                        {actions.length}
                    </span>
                </button>
                {groups.map((g) => (
                    <div key={g.group}>
                        <div className="px-2 pb-0.5 text-[11px] font-semibold text-gray-500 uppercase">
                            {groupLabel(g.group)}
                        </div>
                        {g.items.map((it) => (
                            <button
                                key={it.label}
                                type="button"
                                className={item(
                                    pick?.group === g.group &&
                                        pick.label === it.label,
                                )}
                                onClick={() =>
                                    setPick({ group: g.group, label: it.label })
                                }
                            >
                                <span className="flex-1 truncate">
                                    {it.label}
                                </span>
                                <span className="text-[11px] text-gray-500 tabular-nums">
                                    {it.count}
                                </span>
                            </button>
                        ))}
                    </div>
                ))}
            </aside>
            <div className="min-w-0 flex-1 space-y-2">
                <input
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder={t('Search an email action')}
                    className="h-8 w-72 rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900"
                />
                <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <table className="tf-grid w-full table-fixed text-[13px]">
                        <thead className="bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <th className={cn(th, 'w-16')}>{t('Line')}</th>
                                <th className={cn(th, 'w-16')}>
                                    {t('Active')}
                                </th>
                                <th className={th}>{t('Name')}</th>
                                <th className={th}>{t('Part of')}</th>
                                <th className={cn(th, 'w-28')}>
                                    {t('Triggers')}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {shown.map((a) => (
                                <tr
                                    key={a.id}
                                    className="cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60"
                                    onClick={() =>
                                        open(`/actiebeheer/acties/${a.id}`)
                                    }
                                >
                                    <td className="px-2 py-1">
                                        <Lines lines={a.lines} />
                                    </td>
                                    <td className="px-2 py-1">
                                        <Active on={a.active} />
                                    </td>
                                    <td className="truncate px-2 py-1 text-primary">
                                        {a.name}
                                    </td>
                                    <td className="truncate px-2 py-1 text-gray-600 dark:text-slate-400">
                                        {a.groups
                                            .filter((g) =>
                                                [
                                                    'Status',
                                                    'Ontvanger',
                                                ].includes(g.group),
                                            )
                                            .map((g) => g.label)
                                            .join(' · ')}
                                    </td>
                                    <td className="px-2 py-1 tabular-nums">
                                        {a.events || ''}
                                    </td>
                                </tr>
                            ))}
                            {shown.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-2 py-4 text-center text-gray-500"
                                    >
                                        {t('No email actions.')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    );
}

/** Tekst met <b>…</b>/<code>…</code> uit een vertaling als JSX tonen. */
function rich(
    text: string,
    tags: Record<string, (children: string) => ReactNode>,
): ReactNode[] {
    const out: ReactNode[] = [];
    let last = 0;
    for (const m of text.matchAll(/<(\w+)>([\s\S]*?)<\/\1>/g)) {
        out.push(text.slice(last, m.index));
        out.push(
            <Fragment key={m.index}>{tags[m[1]]?.(m[2]) ?? m[2]}</Fragment>,
        );
        last = m.index + m[0].length;
    }
    out.push(text.slice(last));
    return out;
}
