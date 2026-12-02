import { ExternalLink, Link2, MapPin, UserRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import { AssetIcon } from '@/components/asset-icon';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
type Info = {
    id: number;
    number: string;
    summary: string | null;
    type: string | null;
    icon: string | null;
    operational: boolean;
    archived: boolean;
    notes: string | null;
    blocks: { title: string; rows: [string, string][] }[];
    assignments: {
        id: number;
        kind: string;
        label: string;
        sub: string | null;
        url: string | null;
    }[];
    related: {
        id: number;
        number: string;
        type: string | null;
        summary: string | null;
    }[];
    open_tickets: {
        id: number;
        number: string;
        subject: string;
        status: string | null;
    }[];
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Tabblad "Object info" op de melding: de assetkaart van het object om te lezen, zonder de melding te verlaten. */
export function ObjectInfoTab({ assetId }: { assetId: number }) {
    const [info, setInfo] = useState<Info | null>(null);
    const [error, setError] = useState<string | null>(null);
    useEffect(() => {
        setInfo(null);
        setError(null);
        fetch(`/assets/${assetId}/info`, {
            headers: { Accept: 'application/json' },
        })
            .then(async (r) =>
                r.ok
                    ? setInfo(await r.json())
                    : setError(
                          r.status === 403
                              ? t('You do not have permission to view this object.')
                              : t('The object could not be loaded.'),
                      ),
            )
            .catch(() => setError(t('The object could not be loaded.')));
    }, [assetId]);

    if (error)
        return <p className="px-6 py-4 text-sm text-gray-500">{error}</p>;
    if (!info) return <p className="px-6 py-4 text-sm text-gray-400">{t('Loading…')}</p>;

    const card =
        'rounded-md border border-gray-200 bg-white dark:border-slate-700 dark:bg-slate-900';
    const head =
        'border-b border-gray-200 px-4 py-2 text-[13px] font-bold dark:border-slate-700';
    return (
        <div className="px-6 py-4 text-[13px]">
            <div className="mb-4 flex items-center gap-3">
                <AssetIcon name={info.icon} className="size-8 text-primary" />
                <div className="min-w-0">
                    <div className="flex items-center gap-2">
                        <span className="text-lg font-bold">{info.number}</span>
                        <span className="text-gray-500">{info.type}</span>
                        <span
                            className={cn(
                                'rounded px-1.5 text-[11px] font-semibold',
                                info.operational
                                    ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                    : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
                            )}
                        >
                            {info.operational
                                ? t('Operational')
                                : t('Not operational')}
                        </span>
                        {info.archived && (
                            <span className="rounded bg-gray-200 px-1.5 text-[11px] dark:bg-slate-700">
                                {t('Archived')}
                            </span>
                        )}
                    </div>
                    {info.summary && (
                        <div className="text-gray-500">{info.summary}</div>
                    )}
                </div>
                <Button
                    size="sm"
                    variant="outline"
                    className="ml-auto"
                    onClick={() => open(`/assets/${info.id}`)}
                >
                    <ExternalLink /> {t('Open asset card')}
                </Button>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <div className="space-y-4">
                    {info.blocks.map((b) => (
                        <section key={b.title} className={card}>
                            <h3 className={head}>{b.title}</h3>
                            <dl className="grid grid-cols-[40%_minmax(0,1fr)] gap-x-3 gap-y-1.5 px-4 py-3">
                                {b.rows.map(([label, value]) => (
                                    <div key={label} className="contents">
                                        <dt className="text-gray-500">
                                            {label}
                                        </dt>
                                        <dd className="break-words">{value}</dd>
                                    </div>
                                ))}
                            </dl>
                        </section>
                    ))}
                    {info.notes && (
                        <section className={card}>
                            <h3 className={head}>{t('Asset notes')}</h3>
                            <p className="px-4 py-3 whitespace-pre-line">
                                {info.notes}
                            </p>
                        </section>
                    )}
                </div>
                <div className="space-y-4">
                    <section className={card}>
                        <h3 className={head}>{t('Assignments')}</h3>
                        <ul className="space-y-1.5 px-4 py-3">
                            {info.assignments.length === 0 && (
                                <li className="text-gray-500 italic">
                                    {t('Not assigned.')}
                                </li>
                            )}
                            {info.assignments.map((a) => {
                                const Icon =
                                    a.kind === 'person' ? UserRound : MapPin;
                                return (
                                    <li key={a.id} className="flex gap-2">
                                        <Icon className="mt-0.5 size-4 shrink-0 text-primary" />
                                        <span className="min-w-0">
                                            <button
                                                type="button"
                                                disabled={!a.url}
                                                className="font-medium text-primary hover:underline disabled:text-gray-700 disabled:no-underline"
                                                onClick={() =>
                                                    a.url && open(a.url)
                                                }
                                            >
                                                {a.label}
                                            </button>
                                            {a.sub && (
                                                <span className="block text-[12px] text-gray-500">
                                                    {a.sub}
                                                </span>
                                            )}
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                    </section>
                    <section className={card}>
                        <h3 className={head}>{t('Relations')}</h3>
                        <ul className="space-y-1 px-4 py-3">
                            {info.related.length === 0 && (
                                <li className="text-gray-500 italic">
                                    {t('No linked assets.')}
                                </li>
                            )}
                            {info.related.map((r) => (
                                <li key={r.id} className="flex gap-2">
                                    <Link2 className="mt-0.5 size-3.5 shrink-0 text-gray-400" />
                                    <button
                                        type="button"
                                        className="text-primary hover:underline"
                                        onClick={() => open(`/assets/${r.id}`)}
                                    >
                                        {r.number}
                                    </button>
                                    <span className="truncate text-gray-600">
                                        {[r.type, r.summary]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                    <section className={card}>
                        <h3 className={head}>
                            {t('Open tickets (:count)', { count: info.open_tickets.length })}
                        </h3>
                        <ul className="space-y-1 px-4 py-3">
                            {info.open_tickets.length === 0 && (
                                <li className="text-gray-500 italic">
                                    {t('No other open tickets.')}
                                </li>
                            )}
                            {info.open_tickets.map((t) => (
                                <li key={t.id} className="flex gap-2">
                                    <button
                                        type="button"
                                        className="shrink-0 text-primary hover:underline"
                                        onClick={() =>
                                            open(`/meldingen/${t.id}`)
                                        }
                                    >
                                        {t.number}
                                    </button>
                                    <span className="truncate">
                                        {t.subject}
                                    </span>
                                    <span className="ml-auto shrink-0 text-gray-500">
                                        {t.status}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    );
}
