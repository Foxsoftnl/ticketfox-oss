import { ExternalLink } from 'lucide-react';
import { useEffect, useState } from 'react';
import { InlineComplete } from '@/components/fields/inline-complete';
import type { CompleteItem } from '@/components/fields/inline-complete';

import { t } from '@/lib/i18n';
export type ObjectOption = {
    id: number;
    number: string;
    type: string | null;
    icon?: string | null;
    summary: string | null;
    /** Object zonder assetkaart (Opzoeklijst); id is dan de id van de keuzewaarde */
    free?: boolean;
};

/** Object (asset) kiezen, met dezelfde aanvulling als de andere velden. */
export function ObjectPicker({
    value,
    onChange,
    disabled,
    callerId,
    allowFree,
}: {
    value: ObjectOption | null;
    onChange: (o: ObjectOption | null) => void;
    disabled?: boolean;
    /** Aanmelder: met het objectfilter alleen diens objecten (of van de organisatie) */
    callerId?: number | null;
    /** Ook objecten zonder assetkaart aanbieden (meldingen) */
    allowFree?: boolean;
}) {
    // Objectfilter (Instellingen → Meldingenbeheer): "aan" = alleen objecten van de aanmelder, "uit" = op verzoek alles
    const [filter, setFilter] = useState<'aan' | 'uit' | null>(null);
    const [all, setAll] = useState(false);
    // Andere aanmelder: weer beginnen met diens objecten
    useEffect(() => {
        setAll(false);
        setFilter(null);
    }, [callerId]);

    const fetcher = async (
        prefix: string,
        list: boolean,
    ): Promise<CompleteItem[]> => {
        const params = new URLSearchParams({ veld: 'object', begin: prefix });
        if (list) params.set('lijst', '1');
        if (callerId) params.set('aanmelder', String(callerId));
        if (allowFree) params.set('vrij', '1');
        if (all) params.set('alle', '1');
        const r = await fetch(`/meldingen/aanvullen?${params}`, {
            headers: { Accept: 'application/json' },
        }).catch(() => null);
        if (!r?.ok) return [];
        const state = r.headers.get('X-Objectfilter');
        setFilter(state === 'aan' || state === 'uit' ? state : null);
        return r.json();
    };

    return (
        <div>
            <div className="flex items-center gap-1">
                <div className="min-w-0 flex-1">
                    <InlineComplete
                        fetcher={fetcher}
                        refreshKey={`${callerId ?? ''}:${all ? 1 : 0}`}
                        footer={
                            filter && (
                                <button
                                    type="button"
                                    tabIndex={-1}
                                    onClick={() => setAll(!all)}
                                    className="text-primary hover:underline"
                                >
                                    {filter === 'aan'
                                        ? t('Show other objects')
                                        : t('Only show objects of the requester')}
                                </button>
                            )
                        }
                        value={value?.number ?? ''}
                        disabled={disabled}
                        onPick={(item) => {
                            if (!item) return onChange(null);
                            // Negatieve id = object zonder assetkaart
                            if (item.id < 0)
                                return onChange({
                                    id: -item.id,
                                    number: item.text,
                                    type: null,
                                    summary: t('Without asset card'),
                                    free: true,
                                });
                            const [type, ...rest] = (item.sub ?? '').split(
                                ' · ',
                            );
                            onChange({
                                id: item.id,
                                number: item.text,
                                type: type || null,
                                summary: rest.join(' · ') || null,
                            });
                        }}
                    />
                </div>
                {value && !value.free && (
                    <button
                        type="button"
                        tabIndex={-1}
                        title={t('Open asset card')}
                        onClick={() =>
                            window.dispatchEvent(
                                new CustomEvent('tf:open', {
                                    detail: `/assets/${value.id}`,
                                }),
                            )
                        }
                        className="rounded p-1 text-gray-500 hover:text-primary"
                    >
                        <ExternalLink className="size-3.5" />
                    </button>
                )}
            </div>
            {value && (
                <div className="mt-0.5 text-[12px] text-gray-500">
                    {[value.type, value.summary].filter(Boolean).join(' · ')}
                </div>
            )}
        </div>
    );
}
