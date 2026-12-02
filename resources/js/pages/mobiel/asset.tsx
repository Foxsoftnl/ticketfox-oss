import { Head, Link, router } from '@inertiajs/react';
import { Building2, MapPin, UserRound, X } from 'lucide-react';
import { useState } from 'react';
import {
    Card,
    CardAction,
    Field,
    MobileHeader,
    Picker,
    SelectBox,
    Sheet,
    searchResource,
} from '@/components/mobile/ui';
import { OperatorIcon, ticketIconName } from '@/components/operator/icons';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Assignment = {
    id: number;
    kind: 'person' | 'location' | 'organisation';
    target: { id: number; label: string };
    label: string;
};
type Info = {
    id: number;
    number: string;
    summary: string | null;
    type: string | null;
    operational: boolean;
    archived: boolean;
    blocks: { title: string; rows: [string, string][] }[];
    notes: string | null;
    assignments: Assignment[];
    open_tickets: {
        id: number;
        number: string;
        subject: string;
        status: string | null;
        line?: number;
        at: string;
    }[];
    updated_at: string | null;
};

const KIND_ICON = {
    person: UserRound,
    location: MapPin,
    organisation: Building2,
};

/**
 * Asset op locatie, opgebouwd als de assetkaart op de werkplek: kaart Algemeen (ID, status), Toewijzingen met
 * "Persoon toewijzen", de blokken van het sjabloon (label links, waarde rechts) en de lopende meldingen.
 */
export default function AssetPage({
    asset: a,
    can,
}: {
    asset: Info;
    can: { write: boolean; ticket: boolean; persons: boolean; status: boolean };
}) {
    const [assign, setAssign] = useState(false);
    const [locate, setLocate] = useState(false);
    const [busy, setBusy] = useState(false);
    const writable = can.write && !a.archived;

    return (
        <>
            <Head title={a.number} />
            <MobileHeader title={a.number} sub={a.type} back="/m/assets" />

            <Card
                title={t('General')}
                actions={
                    can.ticket ? (
                        <CardAction href={`/m/meldingen/nieuw?asset=${a.id}`}>
                            {t('Create ticket')}
                        </CardAction>
                    ) : undefined
                }
            >
                <div className="px-4 py-3">
                    <div className="text-[18px] font-bold">{a.number}</div>
                    {a.summary && (
                        <div className="text-[14px] text-gray-600 dark:text-slate-400">
                            {a.summary}
                        </div>
                    )}
                    {a.archived && (
                        <span className="mt-1 inline-block rounded bg-gray-200 px-1.5 text-[12px] font-semibold">
                            {t('Archived')}
                        </span>
                    )}
                </div>
                {can.status && (
                    <div className="flex items-center gap-3 border-t border-gray-200 px-4 py-2.5 dark:border-slate-800">
                        <div className="min-w-0 flex-1">
                            <div className="text-[14px] font-semibold">
                                {t('Status')}
                            </div>
                            <div
                                className={cn(
                                    'text-[13px] italic',
                                    a.operational
                                        ? 'text-gray-600'
                                        : 'text-red-700',
                                )}
                            >
                                {a.operational
                                    ? t('This asset is operational.')
                                    : t('This asset is not operational.')}
                            </div>
                        </div>
                        {/* Schakelaar zoals op de assetkaart */}
                        <button
                            type="button"
                            role="switch"
                            aria-checked={a.operational}
                            aria-label={t('Operational')}
                            disabled={!writable || busy}
                            onClick={() => {
                                setBusy(true);
                                router.put(
                                    `/assets/${a.id}`,
                                    { operational: !a.operational },
                                    {
                                        preserveScroll: true,
                                        onFinish: () => setBusy(false),
                                    },
                                );
                            }}
                            className={cn(
                                'relative h-7 w-12 shrink-0 rounded-full transition-colors disabled:opacity-60',
                                a.operational ? 'bg-green-500' : 'bg-red-500',
                            )}
                        >
                            <span
                                className={cn(
                                    'absolute top-0.5 size-6 rounded-full bg-white shadow transition-all',
                                    a.operational ? 'left-5.5' : 'left-0.5',
                                )}
                            />
                        </button>
                    </div>
                )}
            </Card>

            <Card
                title={t('Assignments')}
                actions={
                    writable && can.persons ? (
                        <CardAction onClick={() => setAssign(true)}>
                            {t('Assign person')}
                        </CardAction>
                    ) : undefined
                }
            >
                {a.assignments.length ? (
                    a.assignments.map((as) => {
                        const Icon = KIND_ICON[as.kind] ?? MapPin;
                        return (
                            <div
                                key={as.id}
                                className="flex items-center gap-3 border-b border-gray-100 px-4 py-2.5 text-[14px] last:border-b-0 dark:border-slate-800"
                            >
                                <Icon className="size-4.5 shrink-0 text-gray-500" />
                                <span className="min-w-0 flex-1 truncate">
                                    {as.label || as.target.label}
                                </span>
                                {writable && (
                                    <button
                                        type="button"
                                        aria-label={t('Remove link')}
                                        className="-m-1 p-1 text-gray-400"
                                        onClick={() =>
                                            router.delete(
                                                `/assets/${a.id}/toewijzingen/${as.id}`,
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <X className="size-4" />
                                    </button>
                                )}
                            </div>
                        );
                    })
                ) : (
                    <p className="flex items-center gap-3 px-4 py-3 text-[14px] text-gray-500 italic">
                        <UserRound className="size-4.5" />{' '}
                        {t('This asset is not assigned.')}
                    </p>
                )}
            </Card>

            <Card
                title={t('Current events (:count)', {
                    count: a.open_tickets.length,
                })}
            >
                {a.open_tickets.length ? (
                    a.open_tickets.map((ticket) => (
                        <Link
                            key={ticket.id}
                            href={`/m/meldingen/${ticket.id}`}
                            className="flex gap-3 border-b border-gray-100 px-4 py-2.5 last:border-b-0 active:bg-gray-50 dark:border-slate-800"
                        >
                            <OperatorIcon
                                name={ticketIconName(ticket.line ?? 1)}
                                className="mt-0.5 size-5 shrink-0"
                            />
                            <span className="min-w-0 flex-1">
                                <span className="block text-[13px] text-gray-500">
                                    {ticket.number}
                                    {ticket.status && ` · ${ticket.status}`}
                                </span>
                                <span className="block truncate text-[15px] font-semibold">
                                    {ticket.subject}
                                </span>
                            </span>
                        </Link>
                    ))
                ) : (
                    <p className="px-4 py-3 text-[14px] text-gray-500 italic">
                        {t('There are no open tickets for this asset.')}
                    </p>
                )}
            </Card>

            {a.blocks.map((b) => (
                <Card key={b.title} title={b.title}>
                    <dl className="py-1.5">
                        {b.rows.map(([label, value]) => (
                            <div
                                key={label}
                                className="grid grid-cols-[38%_minmax(0,1fr)] gap-2 px-4 py-1.5 text-[14px]"
                            >
                                <dt className="text-gray-600 dark:text-slate-400">
                                    {label}
                                </dt>
                                <dd className="break-words">{value}</dd>
                            </div>
                        ))}
                    </dl>
                </Card>
            ))}

            {a.notes && (
                <Card title={t('Notes')}>
                    <p className="px-4 py-3 text-[14px] whitespace-pre-wrap">
                        {a.notes}
                    </p>
                </Card>
            )}
            {a.updated_at && (
                <p className="px-4 py-4 text-center text-[12px] text-gray-500">
                    {t('Modified on :date', { date: a.updated_at })}
                </p>
            )}

            {locate && (
                <LocationSheet
                    assetId={a.id}
                    onClose={() => setLocate(false)}
                />
            )}
            <Picker
                open={assign}
                onClose={() => setAssign(false)}
                title={t('Assign person')}
                load={(q) => searchResource('personen', q)}
                onPick={(o) =>
                    o &&
                    router.post(
                        `/assets/${a.id}/toewijzen`,
                        { kind: 'person', id: o.value },
                        { preserveScroll: true },
                    )
                }
            />
        </>
    );
}

/** Locatie toewijzen zoals op de werkplek: organisatie, dan eventueel een vestiging van die organisatie. */
function LocationSheet({
    assetId,
    onClose,
}: {
    assetId: number;
    onClose: () => void;
}) {
    const [org, setOrg] = useState<{ id: number; label: string } | null>(null);
    const [loc, setLoc] = useState<{ id: number; label: string } | null>(null);
    const [pick, setPick] = useState<null | 'org' | 'loc'>(null);
    const submit = () =>
        router.post(
            `/assets/${assetId}/toewijzen`,
            loc
                ? { kind: 'location', id: loc.id }
                : { kind: 'organisation', id: org!.id },
            { preserveScroll: true, onSuccess: onClose },
        );
    return (
        <Sheet open onClose={onClose} title={t('Assign location')}>
            <div className="space-y-3 p-4">
                <Field label={t('Organisation')}>
                    <SelectBox
                        value={org?.label}
                        placeholder={t('Choose an organisation')}
                        onClick={() => setPick('org')}
                    />
                </Field>
                <Field label={t('Site')}>
                    <SelectBox
                        value={loc?.label}
                        placeholder={
                            org
                                ? t('Only the organisation')
                                : t('Search for a site')
                        }
                        onClick={() => setPick('loc')}
                    />
                </Field>
                <button
                    type="button"
                    disabled={!org && !loc}
                    onClick={submit}
                    className="h-10 w-full rounded bg-primary text-[15px] font-semibold text-white disabled:opacity-50"
                >
                    {t('Assign')}
                </button>
            </div>
            <Picker
                open={pick === 'org'}
                onClose={() => setPick(null)}
                title={t('Organisation')}
                load={(q) => searchResource('organisaties', q)}
                value={org?.id}
                clearable
                onPick={(o) => {
                    setOrg(o ? { id: Number(o.value), label: o.label } : null);
                    setLoc(null);
                }}
            />
            <Picker
                open={pick === 'loc'}
                onClose={() => setPick(null)}
                title={t('Site')}
                load={async (q) => {
                    const p = new URLSearchParams({ q, limit: '30' });
                    if (org) p.append('where[organisation_id]', String(org.id));
                    const r = await fetch(`/zoek/vestigingen?${p}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    return r.ok
                        ? (
                              (await r.json()) as {
                                  id: number;
                                  label: string;
                                  sub?: string;
                              }[]
                          ).map((o) => ({
                              value: o.id,
                              label: o.label,
                              sub: o.sub ?? null,
                          }))
                        : [];
                }}
                value={loc?.id}
                clearable
                onPick={(o) =>
                    setLoc(o ? { id: Number(o.value), label: o.label } : null)
                }
            />
        </Sheet>
    );
}
