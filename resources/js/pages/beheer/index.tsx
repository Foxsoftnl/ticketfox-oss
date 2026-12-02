import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    Archive,
    Download,
    ExternalLink,
    FlaskConical,
    Loader2,
    LogOut,
    RefreshCw,
    ScrollText,
    Trash2,
    Upload,
} from 'lucide-react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { useConfirm } from '@/components/confirm-dialog';
import { Performance } from '@/components/manager/performance';
import { PoweredBy } from '@/components/powered-by';
import { Button } from '@/components/ui/button';
import { intlLocale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Task = {
    action: string;
    argument?: string | null;
    status: 'running' | 'done' | 'failed';
    started_at?: string;
    finished_at?: string;
    error?: string | null;
} | null;

type Props = {
    tab: string;
    installation: {
        version: {
            version: string;
            build: string | null;
            built_at: string | null;
        };
        resources: [string, string][];
        server: [string, string][];
        database_mb: number | null;
        queue: { waiting: number; failed: number };
        helper: boolean;
        containers: { service: string; state: string; status: string }[];
    };
    environments: {
        production: { name: string; url: string } | null;
        acceptance: {
            url: string;
            status: string;
            refreshed_at: string | null;
        } | null;
    };
    ports: { production: number; acceptance: number; manager: number };
    task: Task;
    updates: {
        current: string;
        latest: {
            tag: string;
            name: string;
            notes: string;
            published_at: string | null;
            url: string | null;
        } | null;
        available: boolean;
        status: {
            status: string;
            tag: string;
            log?: string;
            updated_at?: string;
        } | null;
    };
    backups: {
        list: { name: string; size: number; created_at: string }[];
        keep_days: number;
        configured: boolean;
    };
    logs: { at: string; level: string; message: string }[];
};

const TABS = () =>
    [
        { key: 'status', label: t('Status'), icon: Activity },
        { key: 'updates', label: t('Updates'), icon: Download },
        { key: 'back-ups', label: t('Backups'), icon: Archive },
        {
            key: 'acceptatie',
            label: t('Acceptance environment'),
            icon: FlaskConical,
        },
        { key: 'logboek', label: t('Log'), icon: ScrollText },
    ] as const;

const when = (iso?: string | null) =>
    iso
        ? new Date(iso).toLocaleString(intlLocale(), {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';

const mb = (bytes: number) => `${(bytes / 1048576).toFixed(1)} MB`;

/**
 * Beheerpagina van een eigen installatie: status, updates, back-ups, acceptatieomgeving en logboek. Langere taken
 * lopen op de achtergrond; de pagina ververst zichzelf zolang er iets bezig is.
 */
export default function Manager(props: Props) {
    const { tab, task, updates } = props;
    const { flash } = usePage<{ flash?: { error?: string | null } }>().props;
    const busy =
        task?.status === 'running' ||
        ['requested', 'running'].includes(updates.status?.status ?? '');

    useEffect(() => {
        if (!busy) return;
        const timer = window.setInterval(
            () =>
                router.reload({
                    only: [
                        'task',
                        'updates',
                        'backups',
                        'environments',
                        'installation',
                    ],
                }),
            3000,
        );
        return () => window.clearInterval(timer);
    }, [busy]);

    return (
        <div className="min-h-svh bg-muted/40">
            <Head title={t('TicketFox management')} />
            <header className="border-b bg-background">
                <div className="mx-auto flex max-w-5xl items-center gap-3 px-4 py-3">
                    <span className="flex size-9 items-center justify-center rounded-lg bg-navy">
                        <AppLogoIcon className="h-auto w-5" />
                    </span>
                    <div className="leading-tight">
                        <div className="font-bold">
                            {t('TicketFox management')}
                        </div>
                        <div className="text-xs text-muted-foreground">
                            {props.environments.production?.name ??
                                t('This installation')}
                            {' · '}TicketFox {updates.current}
                        </div>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        className="ml-auto"
                        onClick={() => router.post('/beheer/uitloggen')}
                    >
                        <LogOut /> {t('Sign out')}
                    </Button>
                </div>
                <nav className="mx-auto flex max-w-5xl gap-1 overflow-x-auto px-4">
                    {TABS().map((x) => (
                        <Link
                            key={x.key}
                            href={`/beheer?tab=${x.key}`}
                            preserveScroll
                            className={cn(
                                'flex items-center gap-1.5 border-b-2 px-3 py-2 text-sm whitespace-nowrap',
                                tab === x.key
                                    ? 'border-primary font-semibold text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            <x.icon className="size-4" /> {x.label}
                        </Link>
                    ))}
                </nav>
            </header>

            <main className="mx-auto max-w-5xl space-y-4 px-4 py-6">
                {flash?.error && (
                    <div className="rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                        {flash.error}
                    </div>
                )}
                <TaskBanner task={task} />
                {tab === 'status' && <StatusTab {...props} />}
                {tab === 'updates' && <UpdatesTab {...props} />}
                {tab === 'back-ups' && <BackupsTab {...props} busy={busy} />}
                {tab === 'acceptatie' && (
                    <AcceptanceTab {...props} busy={busy} />
                )}
                {tab === 'logboek' && <LogTab logs={props.logs} />}
                <div className="flex justify-center pt-4">
                    <PoweredBy />
                </div>
            </main>
        </div>
    );
}

function Panel({
    title,
    actions,
    children,
}: {
    title: string;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-lg border bg-background">
            <header className="flex items-center gap-2 border-b px-4 py-2.5">
                <h2 className="text-sm font-semibold">{title}</h2>
                <div className="ml-auto flex gap-2">{actions}</div>
            </header>
            <div className="p-4 text-sm">{children}</div>
        </section>
    );
}

function Rows({ rows }: { rows: [string, ReactNode][] }) {
    return (
        <dl className="grid grid-cols-[minmax(9rem,auto)_1fr] gap-x-6 gap-y-1.5">
            {rows.map(([k, v]) => (
                <div key={k} className="contents">
                    <dt className="text-muted-foreground">{k}</dt>
                    <dd>{v}</dd>
                </div>
            ))}
        </dl>
    );
}

const taskLabel = (action: string) =>
    ({
        backup: t('Creating a backup'),
        restore: t('Restoring a backup'),
        'acceptance.create': t('Creating the acceptance environment'),
        'acceptance.refresh': t('Refreshing the acceptance environment'),
        'acceptance.delete': t('Deleting the acceptance environment'),
    })[action] ?? action;

function TaskBanner({ task }: { task: Task }) {
    if (!task) return null;
    if (task.status === 'running') {
        return (
            <div className="flex items-center gap-2 rounded-md border bg-background px-4 py-2 text-sm">
                <Loader2 className="size-4 animate-spin" />{' '}
                {taskLabel(task.action)}…
            </div>
        );
    }
    if (task.status === 'failed') {
        return (
            <div className="rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                {t(':task failed: :error', {
                    task: taskLabel(task.action),
                    error: task.error ?? '',
                })}
            </div>
        );
    }
    return null;
}

function StatusTab({ installation, environments, ports }: Props) {
    const i = installation;
    return (
        <>
            <Panel title={t('Performance')}>
                <Performance />
            </Panel>
            <Panel title={t('Environments')}>
                <Rows
                    rows={[
                        [
                            t('Production (port :port)', {
                                port: ports.production,
                            }),
                            environments.production ? (
                                <a
                                    href={environments.production.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 text-primary hover:underline"
                                >
                                    {environments.production.url}{' '}
                                    <ExternalLink className="size-3.5" />
                                </a>
                            ) : (
                                t('Not set up yet')
                            ),
                        ],
                        [
                            t('Acceptance (port :port)', {
                                port: ports.acceptance,
                            }),
                            environments.acceptance ? (
                                <a
                                    href={environments.acceptance.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 text-primary hover:underline"
                                >
                                    {environments.acceptance.url}{' '}
                                    <ExternalLink className="size-3.5" />
                                </a>
                            ) : (
                                t('None')
                            ),
                        ],
                        [
                            t('Management (port :port)', {
                                port: ports.manager,
                            }),
                            t('This page'),
                        ],
                    ]}
                />
            </Panel>
            <Panel title={t('Server')}>
                <Rows
                    rows={[
                        [
                            t('TicketFox version'),
                            `${i.version.version}${i.version.build ? ` · ${i.version.build}` : ''}`,
                        ],
                        ...i.resources.slice(0, 1),
                        [
                            t('Database'),
                            i.database_mb !== null
                                ? `${i.database_mb} MB`
                                : '—',
                        ],
                        [
                            t('Queue'),
                            t(':waiting waiting · :failed failed', i.queue),
                        ],
                        [
                            t('Update helper'),
                            i.helper ? t('Running') : t('Not running'),
                        ],
                    ]}
                />
            </Panel>
            {i.containers.length > 0 && (
                <Panel title={t('Containers')}>
                    <Rows
                        rows={i.containers.map(
                            (c) =>
                                [c.service, `${c.state} · ${c.status}`] as [
                                    string,
                                    string,
                                ],
                        )}
                    />
                </Panel>
            )}
            <Panel title={t('Technical information')}>
                <Rows rows={i.server} />
            </Panel>
        </>
    );
}

function UpdatesTab({ updates, installation }: Props) {
    const { ask, dialog } = useConfirm();
    const s = updates.status;
    const running = ['requested', 'running'].includes(s?.status ?? '');
    const install = async () => {
        if (!updates.latest) return;
        if (
            await ask({
                title: t('Install TicketFox :version?', {
                    version: updates.latest.tag,
                }),
                message: t(
                    'TicketFox is briefly unavailable while it restarts. Make a backup first if you want to be able to go back.',
                ),
                confirmLabel: t('Install'),
            })
        ) {
            router.post(
                '/beheer/updates',
                { tag: updates.latest.tag },
                { preserveScroll: true },
            );
        }
    };

    return (
        <>
            {dialog}
            <Panel
                title={t('Version')}
                actions={
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            router.post(
                                '/beheer/updates/controleren',
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <RefreshCw /> {t('Check for updates')}
                    </Button>
                }
            >
                <Rows
                    rows={[
                        [t('Installed'), updates.current],
                        [
                            t('Latest version'),
                            updates.latest
                                ? `${updates.latest.tag} (${when(updates.latest.published_at)})`
                                : t('Unknown (no connection with GitHub)'),
                        ],
                    ]}
                />
                {updates.available && updates.latest && (
                    <div className="mt-4 space-y-3 rounded-md border p-3">
                        <div className="font-semibold">
                            {t('Version :version is available', {
                                version: updates.latest.tag,
                            })}
                        </div>
                        {updates.latest.notes && (
                            <pre className="max-h-64 overflow-auto text-xs whitespace-pre-wrap text-muted-foreground">
                                {updates.latest.notes}
                            </pre>
                        )}
                        <Button
                            onClick={install}
                            disabled={running || !installation.helper}
                        >
                            {running ? (
                                <Loader2 className="animate-spin" />
                            ) : (
                                <Download />
                            )}{' '}
                            {t('Install now')}
                        </Button>
                        {!installation.helper && (
                            <p className="text-xs text-muted-foreground">
                                {t(
                                    'The update helper is not running. Update with: docker compose pull && docker compose up -d',
                                )}
                            </p>
                        )}
                    </div>
                )}
            </Panel>
            {s && (
                <Panel title={t('Last update')}>
                    <Rows
                        rows={[
                            [t('Version'), s.tag],
                            [
                                t('Status'),
                                (
                                    {
                                        requested: t(
                                            'Waiting for the update helper…',
                                        ),
                                        running: t('Busy…'),
                                        done: t('Done'),
                                        failed: t('Failed'),
                                    } as Record<string, string>
                                )[s.status] ?? s.status,
                            ],
                            [t('Time'), when(s.updated_at)],
                        ]}
                    />
                    {s.log && (
                        <pre className="mt-3 max-h-80 overflow-auto rounded bg-muted p-3 text-xs whitespace-pre-wrap">
                            {s.log}
                        </pre>
                    )}
                </Panel>
            )}
        </>
    );
}

function BackupsTab({ backups, busy }: Props & { busy: boolean }) {
    const { ask, dialog } = useConfirm();
    const task = (action: string, argument?: string) =>
        router.post(
            '/beheer/taak',
            { action, argument },
            { preserveScroll: true },
        );
    const restore = async (name: string) => {
        if (
            await ask({
                title: t('Restore this backup?'),
                message: t(
                    'Everything in production is replaced by the backup of :date. Changes made after that are lost.',
                    { date: name },
                ),
                confirmLabel: t('Restore'),
                destructive: true,
            })
        ) {
            task('restore', name);
        }
    };
    const remove = async (name: string) => {
        if (
            await ask({
                title: t('Delete this backup?'),
                confirmLabel: t('Delete'),
                destructive: true,
            })
        ) {
            router.delete(`/beheer/back-ups/${encodeURIComponent(name)}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <Panel
            title={t('Backups')}
            actions={
                <Button
                    size="sm"
                    disabled={busy || !backups.configured}
                    onClick={() => task('backup')}
                >
                    <Archive /> {t('Create backup now')}
                </Button>
            }
        >
            {dialog}
            <p className="mb-3 text-muted-foreground">
                {backups.configured
                    ? t(
                          'Every night at 02:30 a complete, encrypted backup is made (database and all files). Backups are kept for :days days.',
                          { days: backups.keep_days },
                      )
                    : t(
                          'No backup password has been set (TICKETFOX_BACKUP_PASSWORD in .env).',
                      )}
            </p>
            {backups.list.length === 0 ? (
                <p className="text-muted-foreground">{t('No backups yet.')}</p>
            ) : (
                <ul className="divide-y">
                    {backups.list.map((b) => (
                        <li
                            key={b.name}
                            className="flex items-center gap-3 py-2"
                        >
                            <span className="flex-1">{when(b.created_at)}</span>
                            <span className="text-muted-foreground tabular-nums">
                                {mb(b.size)}
                            </span>
                            <Button asChild size="sm" variant="outline">
                                <a
                                    href={`/beheer/back-ups/${encodeURIComponent(b.name)}`}
                                >
                                    <Download /> {t('Download')}
                                </a>
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                disabled={busy}
                                onClick={() => restore(b.name)}
                            >
                                <Upload /> {t('Restore')}
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                aria-label={t('Delete')}
                                onClick={() => remove(b.name)}
                            >
                                <Trash2 />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}

function AcceptanceTab({
    environments,
    ports,
    busy,
}: Props & { busy: boolean }) {
    const { ask, dialog } = useConfirm();
    const acc = environments.acceptance;
    const task = (action: string) =>
        router.post('/beheer/taak', { action }, { preserveScroll: true });
    const confirmThen = async (
        action: string,
        title: string,
        message: string,
        destructive = false,
    ) => {
        if (await ask({ title, message, confirmLabel: t('OK'), destructive }))
            task(action);
    };

    return (
        <Panel title={t('Acceptance environment')}>
            {dialog}
            <p className="mb-4 text-muted-foreground">
                {t(
                    'A copy of production on port :port, to try out settings and ways of working without affecting production. Incoming mail (mail import) is switched off in the copy; outgoing mail works.',
                    { port: ports.acceptance },
                )}
            </p>
            {acc ? (
                <>
                    <Rows
                        rows={[
                            [
                                t('Address'),
                                <a
                                    key="a"
                                    href={acc.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="text-primary hover:underline"
                                >
                                    {acc.url}
                                </a>,
                            ],
                            [
                                t('Status'),
                                acc.status === 'refreshing'
                                    ? t('Being copied…')
                                    : t('Ready'),
                            ],
                            [
                                t('Last copy of production'),
                                when(acc.refreshed_at),
                            ],
                        ]}
                    />
                    <div className="mt-4 flex gap-2">
                        <Button
                            disabled={busy}
                            onClick={() =>
                                confirmThen(
                                    'acceptance.refresh',
                                    t('Refresh the acceptance environment?'),
                                    t(
                                        'Everything in acceptance is replaced by a fresh copy of production.',
                                    ),
                                )
                            }
                        >
                            <RefreshCw /> {t('Refresh from production')}
                        </Button>
                        <Button
                            variant="outline"
                            disabled={busy}
                            onClick={() =>
                                confirmThen(
                                    'acceptance.delete',
                                    t('Delete the acceptance environment?'),
                                    t(
                                        'The acceptance environment and everything in it is deleted. Production is not affected.',
                                    ),
                                    true,
                                )
                            }
                        >
                            <Trash2 /> {t('Delete')}
                        </Button>
                    </div>
                </>
            ) : (
                <Button
                    disabled={busy}
                    onClick={() => task('acceptance.create')}
                >
                    <FlaskConical /> {t('Create acceptance environment')}
                </Button>
            )}
        </Panel>
    );
}

function LogTab({ logs }: { logs: Props['logs'] }) {
    const level = (l: string) =>
        ['error', 'critical', 'alert', 'emergency'].includes(l)
            ? 'text-red-600'
            : l === 'warning'
              ? 'text-amber-600'
              : 'text-muted-foreground';

    return (
        <Panel
            title={t('Log')}
            actions={
                <>
                    <Button size="sm" variant="outline" asChild>
                        <Link href="/beheer?tab=logboek" preserveScroll>
                            {t('Everything')}
                        </Link>
                    </Button>
                    <Button size="sm" variant="outline" asChild>
                        <Link
                            href="/beheer?tab=logboek&fouten=1"
                            preserveScroll
                        >
                            {t('Errors only')}
                        </Link>
                    </Button>
                </>
            }
        >
            {logs.length === 0 ? (
                <p className="text-muted-foreground">{t('No log entries.')}</p>
            ) : (
                <div className="max-h-[32rem] overflow-auto font-mono text-xs">
                    {[...logs].reverse().map((l, n) => (
                        <div key={n} className="flex gap-3 border-b py-1">
                            <span className="whitespace-nowrap text-muted-foreground">
                                {l.at.slice(0, 19).replace('T', ' ')}
                            </span>
                            <span
                                className={cn(
                                    'w-16 shrink-0 uppercase',
                                    level(l.level),
                                )}
                            >
                                {l.level}
                            </span>
                            <span className="break-all">{l.message}</span>
                        </div>
                    ))}
                </div>
            )}
        </Panel>
    );
}
