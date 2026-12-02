import { Paperclip, Search, UserRound, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { InlineComplete } from '@/components/fields/inline-complete';
import type { CompleteItem } from '@/components/fields/inline-complete';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type FieldType =
    | 'text'
    | 'textarea'
    | 'date'
    | 'select'
    | 'radio'
    | 'checkbox'
    | 'file'
    | 'asset'
    | 'person'
    | 'category'
    | 'ticket_type'
    | 'phone'
    | 'heading'
    | 'info';

export type FormField = {
    key: string;
    type: FieldType;
    label: string;
    help: string | null;
    required: boolean;
    options: string[] | null;
    maps_to:
        | 'subject'
        | 'request'
        | 'asset'
        | 'emergency'
        | 'urgency'
        | 'impact'
        | null;
    /** Alleen tonen als een eerder keuzeveld deze keuze heeft */
    show_if?: { key: string; value: string } | null;
    /** Keuzeveld → urgentie/impact: per keuze (tekst) de waarde uit de opzoeklijst */
    option_values?: Record<string, number> | null;
    scope?: 'organisation' | 'location' | 'all';
    /** Collega: aanvrager moet het personeelsnummer intypen ter bevestiging */
    confirm_number?: boolean;
    /** Mijn object: eigen objecten of alle objecten van de eigen organisatie */
    asset_scope?: 'own' | 'organisation';
    /** Mijn object: alleen deze middelsoorten (sjablonen); leeg = alle */
    asset_types?: number[];
};

/** Voorwaardelijk veld zichtbaar bij deze antwoorden? */
export const fieldVisible = (
    field: FormField,
    answers: Record<string, unknown>,
): boolean =>
    !field.show_if ||
    String(answers[field.show_if.key] ?? '') === field.show_if.value;

export type Choice = {
    value: number;
    label: string;
    type?: string | null;
    sub?: string | null;
    /** Collega: nummer moet bevestigd worden; `confirmNr` = wat de aanvrager intypte */
    confirm?: boolean;
    confirmNr?: string;
};

export const portalField =
    'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[14px] outline-none transition focus:border-primary focus:ring-[3px] focus:ring-primary/20 disabled:cursor-not-allowed dark:border-slate-600 dark:bg-slate-950';

/** Eén veld van een portaalformulier, zoals de aanvrager het ziet (ook gebruikt als voorbeeld in de formulierbouwer). */
export function PortalFieldView({
    field,
    value,
    onChange,
    error,
    assets = [],
    categories = [],
    ticketTypes = [],
    peopleUrl,
    numberLabel = t('employee number'),
    preview = false,
}: {
    field: FormField;
    value?: unknown;
    onChange?: (v: unknown) => void;
    error?: string;
    assets?: Choice[];
    /** Veld Categorie: categorieën met subcategorieën */
    categories?: (Choice & { children: Choice[] })[];
    /** Veld Soort melding */
    ticketTypes?: Choice[];
    /** Zoek-URL voor het veld "Collega" (?q=…) */
    peopleUrl?: string;
    numberLabel?: string;
    preview?: boolean;
}) {
    const set = (v: unknown) => onChange?.(v);
    const id = `f-${field.key}`;
    const fileRef = useRef<HTMLInputElement>(null);

    if (field.type === 'heading')
        return (
            <h3 className="pt-2 text-[17px] font-semibold">
                {field.label || t('Heading')}
            </h3>
        );
    if (field.type === 'info')
        return (
            <div className="rounded-lg border-l-4 border-primary bg-brand-soft px-4 py-3 text-[14px] whitespace-pre-line text-gray-700 dark:text-slate-200">
                {field.label || t('Information text')}
            </div>
        );

    const label = (
        <label
            htmlFor={id}
            className="mb-1 block text-[14px] font-semibold text-gray-800 dark:text-slate-100"
        >
            {field.label || t('Untitled question')}
            {field.required && <span className="text-red-600"> *</span>}
        </label>
    );
    const help = field.help && (
        <p className="mb-1.5 text-[13px] text-gray-500 dark:text-slate-400">
            {field.help}
        </p>
    );
    const cls = cn(portalField, error && 'border-red-500');
    let control: React.ReactNode;
    switch (field.type) {
        case 'textarea':
            control = (
                <textarea
                    id={id}
                    rows={4}
                    className={cls}
                    disabled={preview}
                    value={(value as string) ?? ''}
                    onChange={(e) => set(e.target.value)}
                />
            );
            break;
        case 'date':
            control = (
                <input
                    id={id}
                    type="date"
                    className={cn(cls, 'max-w-56')}
                    disabled={preview}
                    value={(value as string) ?? ''}
                    onChange={(e) => set(e.target.value)}
                />
            );
            break;
        case 'select': {
            // Aanvullen zoals in het behandelaarsdeel (typen vult aan, pijltje opent de lijst)
            const items = (field.options ?? []).map((o, i) => ({
                id: i + 1,
                text: o,
                sub: null,
            }));
            control = (
                <InlineComplete
                    id={id}
                    size="portal"
                    source={localSource(items)}
                    value={(value as string) ?? ''}
                    disabled={preview}
                    invalid={!!error}
                    placeholder={t('Choose or type…')}
                    onPick={(item) => set(item?.text ?? '')}
                />
            );
            break;
        }
        case 'radio':
            control = (
                <div className="space-y-1.5">
                    {(field.options ?? []).length === 0 && (
                        <p className="text-[13px] text-gray-400 italic">
                            {t('No choices yet')}
                        </p>
                    )}
                    {(field.options ?? []).map((o) => (
                        <label
                            key={o}
                            className="flex items-center gap-2 text-[14px]"
                        >
                            <input
                                type="radio"
                                name={id}
                                className="size-4 accent-[var(--primary)]"
                                disabled={preview}
                                checked={value === o}
                                onChange={() => set(o)}
                            />
                            {o}
                        </label>
                    ))}
                </div>
            );
            break;
        case 'checkbox':
            return (
                <div>
                    <label className="flex items-start gap-2 text-[14px]">
                        <input
                            id={id}
                            type="checkbox"
                            className="mt-0.5 size-4 accent-[var(--primary)]"
                            disabled={preview}
                            checked={!!value}
                            onChange={(e) => set(e.target.checked)}
                        />
                        <span>
                            <span className="font-semibold">
                                {field.label || t('Checkbox')}
                                {field.required && (
                                    <span className="text-red-600"> *</span>
                                )}
                            </span>
                            {field.help && (
                                <span className="block text-[13px] text-gray-500">
                                    {field.help}
                                </span>
                            )}
                        </span>
                    </label>
                    {error && (
                        <p className="mt-1 text-[13px] text-red-600">{error}</p>
                    )}
                </div>
            );
        case 'person':
            control = (
                <PersonLookup
                    id={id}
                    numberLabel={numberLabel}
                    url={peopleUrl}
                    preview={preview}
                    invalid={!!error}
                    value={(value as Choice | null | undefined) ?? null}
                    onChange={set}
                />
            );
            break;
        case 'asset': {
            const items = assets.map((o) => ({
                id: o.value,
                text: o.label,
                sub: o.type ?? null,
            }));
            const current = assets.find((o) => o.value === value);
            control = (
                <InlineComplete
                    id={id}
                    size="portal"
                    source={localSource(items)}
                    value={current?.label ?? ''}
                    disabled={preview || (assets.length === 0 && !preview)}
                    invalid={!!error}
                    placeholder={
                        assets.length === 0 && !preview
                            ? t('No objects to choose from')
                            : t('Choose or type…')
                    }
                    onPick={(item) => set(item?.id ?? null)}
                />
            );
            break;
        }
        case 'category': {
            // Categorie en subcategorie in één lijst ("Hardware › Printer"); waarde "12" of "12:34"
            const flat = categories.flatMap((c) => [
                { code: String(c.value), label: c.label },
                ...c.children.map((x) => ({
                    code: `${c.value}:${x.value}`,
                    label: `${c.label} › ${x.label}`,
                })),
            ]);
            const current = flat.find((o) => o.code === value);
            control = (
                <InlineComplete
                    id={id}
                    size="portal"
                    source={localSource(
                        flat.map((o, i) => ({
                            id: i + 1,
                            text: o.label,
                            sub: null,
                        })),
                    )}
                    value={current?.label ?? ''}
                    disabled={preview}
                    invalid={!!error}
                    placeholder={t('Choose or type…')}
                    onPick={(item) =>
                        set(item ? (flat[item.id - 1]?.code ?? null) : null)
                    }
                />
            );
            break;
        }
        case 'ticket_type': {
            const current = ticketTypes.find((o) => o.value === value);
            control = (
                <InlineComplete
                    id={id}
                    size="portal"
                    source={localSource(
                        ticketTypes.map((o) => ({
                            id: o.value,
                            text: o.label,
                            sub: null,
                        })),
                    )}
                    value={current?.label ?? ''}
                    disabled={preview}
                    invalid={!!error}
                    placeholder={t('Choose or type…')}
                    onPick={(item) => set(item?.id ?? null)}
                />
            );
            break;
        }
        case 'phone':
            control = (
                <input
                    id={id}
                    type="tel"
                    autoComplete="tel"
                    className={cn(cls, 'max-w-72')}
                    disabled={preview}
                    value={(value as string) ?? ''}
                    onChange={(e) => set(e.target.value)}
                />
            );
            break;
        case 'file': {
            const files = (value as File[] | undefined) ?? [];
            control = (
                <div>
                    <input
                        ref={fileRef}
                        id={id}
                        type="file"
                        multiple
                        className="hidden"
                        onChange={(e) =>
                            set([...files, ...Array.from(e.target.files ?? [])])
                        }
                    />
                    <button
                        type="button"
                        disabled={preview}
                        onClick={() => fileRef.current?.click()}
                        className="flex w-full items-center justify-center gap-2 rounded-lg border border-dashed border-gray-300 px-3 py-4 text-[14px] text-gray-600 hover:border-primary hover:text-primary dark:border-slate-600 dark:text-slate-300"
                    >
                        <Paperclip className="size-4" /> {t('Choose file')}
                    </button>
                    {files.length > 0 && (
                        <ul className="mt-2 space-y-1 text-[13px]">
                            {files.map((f, i) => (
                                <li
                                    key={i}
                                    className="flex items-center gap-2 rounded bg-gray-100 px-2 py-1 dark:bg-slate-800"
                                >
                                    <Paperclip className="size-3.5" />
                                    <span className="flex-1 truncate">
                                        {f.name}
                                    </span>
                                    <button
                                        type="button"
                                        title={t('Remove')}
                                        onClick={() =>
                                            set(files.filter((_, j) => j !== i))
                                        }
                                    >
                                        <X className="size-3.5" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            );
            break;
        }
        default:
            control = (
                <input
                    id={id}
                    className={cls}
                    disabled={preview}
                    value={(value as string) ?? ''}
                    onChange={(e) => set(e.target.value)}
                />
            );
    }
    return (
        <div>
            {label}
            {help}
            {control}
            {error && <p className="mt-1 text-[13px] text-red-600">{error}</p>}
        </div>
    );
}

/** Opzoekveld voor een persoon: typ een naam of personeelsnummer, kies met muis of pijltjes + Enter. */
function PersonLookup({
    id,
    numberLabel,
    url,
    value,
    onChange,
    preview,
    invalid,
}: {
    id: string;
    numberLabel: string;
    url?: string;
    value: Choice | null;
    onChange: (v: Choice | null) => void;
    preview?: boolean;
    invalid?: boolean;
}) {
    const [q, setQ] = useState('');
    const [hits, setHits] = useState<Choice[]>([]);
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(0);
    useEffect(() => {
        if (!open || !url) return;
        const ctrl = new AbortController();
        const t = setTimeout(() => {
            fetch(`${url}&q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
                signal: ctrl.signal,
            })
                .then((r) => (r.ok ? r.json() : []))
                .then((r: Choice[]) => (setHits(r), setActive(0)))
                .catch(() => {});
        }, 180);
        return () => (clearTimeout(t), ctrl.abort());
    }, [q, open, url]);

    if (value)
        return (
            <div className="space-y-2">
                <div className="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-[14px] dark:border-slate-600 dark:bg-slate-950">
                    <UserRound className="size-4 text-gray-400" />
                    <span className="flex-1">
                        {value.label}
                        {value.sub && (
                            <span className="ml-2 text-[12px] text-gray-500">
                                {value.sub}
                            </span>
                        )}
                    </span>
                    <button
                        type="button"
                        title={t('Choose another person')}
                        onClick={() => (
                            onChange(null),
                            setQ(''),
                            setOpen(true)
                        )}
                        className="text-gray-400 hover:text-gray-700"
                    >
                        <X className="size-4" />
                    </button>
                </div>
                {value.confirm && (
                    <label className="block rounded-lg bg-amber-50 px-3 py-2 text-[13px] text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        {t('Confirm the :number of :name, so we are sure we have the right person', { number: numberLabel.toLowerCase() }).split(':name')[0]}
                        <b>{value.label}</b>
                        {t('Confirm the :number of :name, so we are sure we have the right person', { number: numberLabel.toLowerCase() }).split(':name')[1]}
                        <input
                            autoFocus
                            inputMode="numeric"
                            autoComplete="off"
                            className={cn(
                                portalField,
                                'mt-1.5 max-w-56',
                                invalid && 'border-red-500',
                            )}
                            placeholder={numberLabel}
                            value={value.confirmNr ?? ''}
                            onChange={(e) =>
                                onChange({
                                    ...value,
                                    confirmNr: e.target.value,
                                })
                            }
                        />
                    </label>
                )}
            </div>
        );
    const pick = (c: Choice) => (onChange(c), setOpen(false), setQ(''));
    return (
        <div className="relative">
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
            <input
                id={id}
                disabled={preview}
                autoComplete="off"
                className={cn(portalField, 'pl-9', invalid && 'border-red-500')}
                placeholder={t('Search by name or employee number')}
                value={q}
                onFocus={() => setOpen(true)}
                onBlur={() => setTimeout(() => setOpen(false), 150)}
                onChange={(e) => (setQ(e.target.value), setOpen(true))}
                onKeyDown={(e) => {
                    if (e.key === 'ArrowDown')
                        (e.preventDefault(),
                            setActive((a) => Math.min(a + 1, hits.length - 1)));
                    if (e.key === 'ArrowUp')
                        (e.preventDefault(),
                            setActive((a) => Math.max(a - 1, 0)));
                    if (e.key === 'Enter' && open && hits[active])
                        (e.preventDefault(), pick(hits[active]));
                    if (e.key === 'Escape') setOpen(false);
                }}
            />
            {open && hits.length > 0 && (
                <ul className="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                    {hits.map((h, i) => (
                        <li key={h.value}>
                            <button
                                type="button"
                                onMouseDown={(e) => e.preventDefault()}
                                onMouseEnter={() => setActive(i)}
                                onClick={() => pick(h)}
                                className={cn(
                                    'flex w-full items-baseline gap-2 px-3 py-1.5 text-left text-[14px]',
                                    i === active && 'bg-brand-soft',
                                )}
                            >
                                <span>{h.label}</span>
                                {h.sub && (
                                    <span className="text-[12px] text-gray-500">
                                        {h.sub}
                                    </span>
                                )}
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {open && q.length > 0 && hits.length === 0 && (
                <div className="absolute z-20 mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-[13px] text-gray-500 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                    {t('Nobody found')}
                </div>
            )}
        </div>
    );
}

/** Lokale keuzelijst voor InlineComplete: begint-met voor het aanvullen, alles (of wat past) voor de lijst. */
function localSource(items: CompleteItem[]) {
    return (prefix: string, list: boolean): CompleteItem[] => {
        const p = prefix.toLowerCase();
        const hits = items.filter((o) => o.text.toLowerCase().startsWith(p));
        return list ? (p ? hits : items) : hits.slice(0, 1);
    };
}
