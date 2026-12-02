import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

/** Leeg, null, undefined en false gelden als "niets" — zodat aan/uit zetten weer "opgeslagen" geeft. */
function normalize(value: unknown): unknown {
    if (
        value === null ||
        value === undefined ||
        value === '' ||
        value === false
    )
        return null;
    if (Array.isArray(value)) return value.map(normalize);
    if (typeof value === 'object') {
        const out: Record<string, unknown> = {};
        for (const [k, v] of Object.entries(
            value as Record<string, unknown>,
        ).sort(([a], [b]) => a.localeCompare(b))) {
            const n = normalize(v);
            if (n !== null) out[k] = n;
        }
        return Object.keys(out).length ? out : null;
    }
    if (typeof value === 'number') return value;
    return String(value).trim() === '' ? null : value;
}

/**
 * Echte "heeft wijzigingen"-status: vergelijkt inhoudelijk met de laatst opgeslagen waarden.
 * `markSaved()` na een succesvolle opslag.
 */
export function useRealDirty(data: unknown, initial: unknown) {
    const [baseline, setBaseline] = useState(() =>
        JSON.stringify(normalize(initial)),
    );
    const current = useMemo(() => JSON.stringify(normalize(data)), [data]);
    const markSaved = useCallback(
        () => setBaseline(JSON.stringify(normalize(data))),
        [data],
    );
    const reset = useCallback(
        (values: unknown) => setBaseline(JSON.stringify(normalize(values))),
        [],
    );

    /** Welke velden (bovenste niveau) wijken af van de laatst opgeslagen stand. */
    const changedKeys = useCallback((): string[] => {
        const a = JSON.parse(baseline) as Record<string, unknown> | null;
        const b = JSON.parse(current) as Record<string, unknown> | null;
        if (!a || !b || typeof a !== 'object') return [];
        return [...new Set([...Object.keys(a), ...Object.keys(b)])].filter(
            (k) => JSON.stringify(a[k]) !== JSON.stringify(b[k]),
        );
    }, [baseline, current]);

    return { dirty: current !== baseline, markSaved, reset, changedKeys };
}

/**
 * Nieuwe gegevens van de server (verversen, wijziging van een collega, na opslaan) overnemen in de velden die je zelf
 * niet hebt aangeraakt; wat je aan het typen bent blijft staan. De vergelijkingsbasis (wat is "gewijzigd") gaat mee,
 * zodat een kaart na verversen niet ten onrechte als gewijzigd geldt.
 */
export function useSyncFromServer<T extends Record<string, unknown>>(
    values: T,
    data: T,
    setData: (next: T) => void,
    resetBaseline: (values: unknown) => void,
) {
    const prev = useRef(values);
    useEffect(() => {
        const old = prev.current;
        if (old === values) return;
        prev.current = values;
        const same = (a: unknown, b: unknown) =>
            JSON.stringify(a ?? null) === JSON.stringify(b ?? null);
        const next = { ...data };
        let changed = false;
        for (const k of Object.keys(values) as (keyof T)[]) {
            if (same(data[k], old[k]) && !same(data[k], values[k])) {
                next[k] = values[k];
                changed = true;
            }
        }
        if (changed) setData(next);
        resetBaseline(values);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [values]);
}
