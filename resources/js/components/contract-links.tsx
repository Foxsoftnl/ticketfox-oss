import { router } from '@inertiajs/react';
import { Unlink } from 'lucide-react';
import { useEffect, useState } from 'react';
import { InlineComplete } from '@/components/fields/inline-complete';
import type { CompleteItem } from '@/components/fields/inline-complete';

import { t } from '@/lib/i18n';
export type ContractRow = {
    id: number;
    name: string;
    reference: string | null;
    kind: string | null;
    end_date: string | null;
    expired: boolean;
};

export type ContractData = {
    linked: ContractRow[];
    suggested: ContractRow[];
    organisation_id: number | null;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/**
 * Contracten bij een melding, wijziging of probleem: gekoppelde contracten (klikbaar, ontkoppelen), lopende
 * verkoopcontracten van de klant als suggestie, en een keuzelijst met aanvullen. Is er een organisatie, dan eerst
 * alleen haar contracten, met onderin "Andere contracten tonen".
 */
export function ContractLinks({
    base,
    data,
    canWrite,
}: {
    /** bv. /meldingen/12 */
    base: string;
    data: ContractData;
    canWrite: boolean;
}) {
    const [filter, setFilter] = useState<'aan' | 'uit' | null>(null);
    const [all, setAll] = useState(false);
    // Aanvullen kiest al tijdens het typen: pas koppelen met de knop
    const [picked, setPicked] = useState<CompleteItem | null>(null);
    const [reset, setReset] = useState(0);
    useEffect(() => {
        setAll(false);
        setFilter(null);
    }, [data.organisation_id]);

    const link = (id: number) =>
        router.post(
            `${base}/contracten`,
            { contract_id: id },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPicked(null);
                    setReset((n) => n + 1);
                },
            },
        );
    const fetcher = async (
        prefix: string,
        list: boolean,
    ): Promise<CompleteItem[]> => {
        const params = new URLSearchParams({ begin: prefix });
        if (list) params.set('lijst', '1');
        if (data.organisation_id)
            params.set('organisatie', String(data.organisation_id));
        if (all) params.set('alle', '1');
        const r = await fetch(`/contracten/aanvullen?${params}`, {
            headers: { Accept: 'application/json' },
        }).catch(() => null);
        if (!r?.ok) return [];
        const state = r.headers.get('X-Contractfilter');
        setFilter(state === 'aan' || state === 'uit' ? state : null);
        return r.json();
    };

    return (
        <div className="space-y-1 text-[13px]">
            {data.linked.map((c) => (
                <div key={c.id} className="group flex items-center gap-2">
                    <button
                        type="button"
                        onClick={() => open(`/contracten/${c.id}`)}
                        className="min-w-0 truncate text-left text-primary hover:underline"
                    >
                        {c.name}
                    </button>
                    <span
                        className={
                            c.expired
                                ? 'shrink-0 text-[12px] text-red-600'
                                : 'shrink-0 text-[12px] text-gray-500'
                        }
                    >
                        {[c.kind, c.end_date ? t('until :date', { date: c.end_date }) : null]
                            .filter(Boolean)
                            .join(' · ')}
                    </span>
                    {canWrite && (
                        <button
                            type="button"
                            title={t('Unlink')}
                            onClick={() =>
                                router.delete(`${base}/contracten/${c.id}`, {
                                    preserveScroll: true,
                                })
                            }
                            className="ml-auto shrink-0 rounded p-0.5 text-gray-400 opacity-0 group-hover:opacity-100 hover:text-red-600"
                        >
                            <Unlink className="size-3.5" />
                        </button>
                    )}
                </div>
            ))}
            {data.suggested.length > 0 && (
                <div className="rounded border border-gray-200 bg-gray-50 px-2 py-1 dark:border-slate-700 dark:bg-slate-800/60">
                    {data.suggested.map((c) => (
                        <div key={c.id} className="flex items-center gap-2">
                            <span className="min-w-0 truncate text-gray-700 dark:text-slate-300">
                                Contract van deze klant:{' '}
                                <button
                                    type="button"
                                    onClick={() => open(`/contracten/${c.id}`)}
                                    className="text-primary hover:underline"
                                >
                                    {c.name}
                                </button>
                            </span>
                            {canWrite && (
                                <button
                                    type="button"
                                    onClick={() => link(c.id)}
                                    className="ml-auto shrink-0 text-primary hover:underline"
                                >
                                    {t('Link')}
                                </button>
                            )}
                        </div>
                    ))}
                </div>
            )}
            {canWrite && (
                <div className="flex items-center gap-2">
                    <div className="min-w-0 flex-1">
                        <InlineComplete
                            key={reset}
                            fetcher={fetcher}
                            refreshKey={`${data.organisation_id ?? ''}:${all ? 1 : 0}`}
                            value={picked?.text ?? ''}
                            placeholder={t('Search contract…')}
                            onPick={(item) => setPicked(item)}
                            footer={
                                filter && (
                                    <button
                                        type="button"
                                        tabIndex={-1}
                                        onClick={() => setAll(!all)}
                                        className="text-primary hover:underline"
                                    >
                                        {filter === 'aan'
                                            ? t('Show other contracts')
                                            : t('Only show contracts of this organisation')}
                                    </button>
                                )
                            }
                        />
                    </div>
                    <button
                        type="button"
                        disabled={!picked}
                        onClick={() => picked && link(picked.id)}
                        className="shrink-0 text-primary hover:underline disabled:text-gray-400 disabled:no-underline"
                    >
                        {t('Link')}
                    </button>
                </div>
            )}
        </div>
    );
}
