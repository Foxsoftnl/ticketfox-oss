import { useEffect, useState } from 'react';

import { t } from '@/lib/i18n';
type Card = {
    title: string;
    subtitle: string | null;
    lines: [string, string][];
};

/** Gegevens van een gekozen persoon onder het veld (nummer, organisatie, vestiging, afdeling, telefoon, e-mail), zoals op de meldingkaart. */
export function PersonDetails({ id }: { id: number | null | undefined }) {
    const [card, setCard] = useState<Card | null>(null);
    useEffect(() => {
        setCard(null);
        if (!id) return;
        const ctrl = new AbortController();
        fetch(`/kaartinfo?url=${encodeURIComponent(`/personen/${id}`)}`, {
            headers: { Accept: 'application/json' },
            signal: ctrl.signal,
        })
            .then((r) => (r.ok ? r.json() : null))
            .then(setCard)
            .catch(() => {});
        return () => ctrl.abort();
    }, [id]);
    if (!card) return null;
    const rows: [string, string][] = [
        ...(card.subtitle
            ? [[t('Number'), card.subtitle] as [string, string]]
            : []),
        ...card.lines,
    ];
    return (
        <div className="mt-1 space-y-0.5 rounded-md bg-gray-50 px-2.5 py-1.5 text-[12px] dark:bg-slate-800/60">
            {rows.map(([k, v]) => (
                <div
                    key={k}
                    className="grid grid-cols-[90px_minmax(0,1fr)] gap-2"
                >
                    <span className="text-gray-500">{k}</span>
                    <span className="truncate">
                        {k === t('Phone') || k === 'Telefoon' ? (
                            <a href={`tel:${v}`} className="hover:underline">
                                {v}
                            </a>
                        ) : (
                            v
                        )}
                    </span>
                </div>
            ))}
        </div>
    );
}
