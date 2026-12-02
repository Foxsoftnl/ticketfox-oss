import { Check, ChevronDown, ExternalLink, Loader2, X } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { InlineComplete, LIST_MAX } from '@/components/fields/inline-complete';
import type { CompleteItem } from '@/components/fields/inline-complete';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type Option = {
    id: number;
    label: string;
    sub?: string | null;
    code?: string | null;
};

/** Zoekt in /zoek/{resource}. `where` filtert (bv. vestigingen van gekozen organisatie). */
export async function lookup(
    resource: string,
    q: string,
    where: Record<string, unknown> = {},
    limit?: number,
): Promise<Option[]> {
    const params = new URLSearchParams({ q });
    if (limit) params.set('limit', String(limit));
    for (const [k, v] of Object.entries(where))
        if (v !== null && v !== undefined && v !== '')
            params.append(`where[${k}]`, String(v));
    const res = await fetch(`/zoek/${resource}?${params}`, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (!res.ok) return [];
    return res.json();
}

function useDebounced<T>(value: T, ms = 180) {
    const [v, setV] = useState(value);
    useEffect(() => {
        const t = setTimeout(() => setV(value), ms);
        return () => clearTimeout(t);
    }, [value, ms]);
    return v;
}

/**
 * Relatieveld (persoon, vestiging, organisatie, …) met aanvullen per teken, net als de meldingvelden:
 * per teken direct aanvullen met de eerste naam die zo begint (rest geselecteerd), tekens zonder treffer worden geweigerd,
 * bij klik is alles geselecteerd, Backspace stelt direct opnieuw voor, de lijst opent met ↓ of het pijltje (zoekt dan ook óp nummer e.d.).
 */
export function RelationSelect({
    resource,
    value,
    onChange,
    where,
    disabled,
    invalid,
    id,
    exclude = [],
    placeholder = t('Search…'),
    autoFocus,
}: {
    resource: string;
    value: Option | null;
    onChange: (option: Option | null) => void;
    where?: Record<string, unknown>;
    disabled?: boolean;
    invalid?: boolean;
    id?: string;
    exclude?: number[];
    placeholder?: string;
    autoFocus?: boolean;
}) {
    const fetcher = async (
        prefix: string,
        list: boolean,
    ): Promise<CompleteItem[]> => {
        const opts = (
            await lookup(
                resource,
                prefix,
                where,
                list ? LIST_MAX + 1 : undefined,
            )
        ).filter((o) => !exclude.includes(o.id));
        opts.forEach((o) => (labels.current[o.id] = o.label));
        const items = opts.map((o) => ({
            id: o.id,
            text: o.label,
            sub: o.sub ?? null,
        }));
        if (list) return items;
        // Aanvullen: eerst op naam; anders op nummer (bv. personeelsnummer → "0000042 Jansen, Sanne")
        const p = prefix.toLowerCase();
        const byName = items.find((i) => i.text.toLowerCase().startsWith(p));
        if (byName) return [byName];
        const byCode = opts.find(
            (o) => o.code && o.code.toLowerCase().startsWith(p),
        );
        return byCode
            ? [
                  {
                      id: byCode.id,
                      text: `${byCode.code} ${byCode.label}`,
                      sub: byCode.sub ?? null,
                  },
              ]
            : [];
    };
    const subs = useRef<Record<number, string | null>>({});
    const labels = useRef<Record<number, string>>({});

    return (
        <div className="flex items-center gap-0.5">
            <div className="min-w-0 flex-1">
                <InlineComplete
                    id={id}
                    fetcher={async (p, l) => {
                        const r = await fetcher(p, l);
                        r.forEach((i) => (subs.current[i.id] = i.sub));
                        return r;
                    }}
                    value={value?.label ?? ''}
                    placeholder={placeholder}
                    disabled={disabled}
                    invalid={invalid}
                    autoFocus={autoFocus}
                    onPick={(item) =>
                        onChange(
                            item
                                ? {
                                      id: item.id,
                                      label:
                                          labels.current[item.id] ?? item.text,
                                      sub:
                                          item.sub ??
                                          subs.current[item.id] ??
                                          null,
                                  }
                                : null,
                        )
                    }
                />
            </div>
            {value && (
                <a
                    href={`/${resource}/${value.id}`}
                    onClick={(e) => {
                        e.preventDefault();
                        window.dispatchEvent(
                            new CustomEvent('tf:open', {
                                detail: `/${resource}/${value.id}`,
                            }),
                        );
                    }}
                    className="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-slate-800"
                    title={t('Open card')}
                    tabIndex={-1}
                >
                    <ExternalLink className="size-3.5" />
                </a>
            )}
        </div>
    );
}

/** Meerdere relaties (chips + zoeklijst om toe te voegen). */
export function RelationsMulti({
    resource,
    value,
    onChange,
    disabled,
}: {
    resource: string;
    value: Option[];
    onChange: (v: Option[]) => void;
    disabled?: boolean;
}) {
    return (
        <div className="space-y-1">
            {value.length > 0 && (
                <div className="flex flex-wrap gap-1.5">
                    {value.map((o) => (
                        <span
                            key={o.id}
                            className="inline-flex items-center gap-1 rounded border border-gray-300 bg-gray-50 py-px pr-1 pl-2 text-[13px] dark:border-slate-700 dark:bg-slate-800"
                        >
                            <button
                                type="button"
                                className="hover:underline"
                                onClick={() =>
                                    window.dispatchEvent(
                                        new CustomEvent('tf:open', {
                                            detail: `/${resource}/${o.id}`,
                                        }),
                                    )
                                }
                            >
                                {o.label}
                            </button>
                            {!disabled && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        onChange(
                                            value.filter((x) => x.id !== o.id),
                                        )
                                    }
                                    className="rounded p-0.5 text-gray-400 hover:bg-gray-200 hover:text-gray-700 dark:hover:bg-slate-700"
                                    title={t('Delete')}
                                >
                                    <X className="size-3" />
                                </button>
                            )}
                        </span>
                    ))}
                </div>
            )}
            {!disabled && (
                <RelationSelect
                    resource={resource}
                    value={null}
                    exclude={value.map((v) => v.id)}
                    placeholder={t('Add…')}
                    onChange={(o) => o && onChange([...value, o])}
                />
            )}
        </div>
    );
}
