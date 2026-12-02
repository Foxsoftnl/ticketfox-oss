import { Head } from '@inertiajs/react';
import { Download, FileUp, Undo2 } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import type { OperatorIconName } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { t, tc } from '@/lib/i18n';

type Field = {
    key: string;
    label: string;
    type: string;
    required: boolean;
    aliases: string[];
    help: string | null;
    options: string[] | null;
};
type Definition = {
    id: number | null;
    name: string;
    slug: string;
    title: string;
    singular: string;
    fields: Field[];
    match: { key: string; label: string }[];
    example: Record<string, string>;
    notes: string[];
    can: { create: boolean; write: boolean };
};
type Counts = {
    rows: number;
    created: number;
    updated: number;
    unchanged: number;
    skipped: number;
    failed: number;
};
type UndoResult = { counts: Record<string, number>; notes: string[] };
type Batch = {
    id: number;
    file: string | null;
    type: string | null;
    user: string | null;
    at: string;
    status: string;
    counts: Counts;
    undone: { at: string; by: string | null } | null;
    undo_result: UndoResult | null;
    canUndo: boolean;
};
type Status = 'created' | 'updated' | 'unchanged' | 'skipped' | 'error';
type Result = {
    row: number;
    status: Status;
    message?: string | null;
    title?: string | null;
    url?: string | null;
    changes?: [string, string | null, string | null][];
};
type Sheet = { name: string; headers: string[]; rows: string[][] };
type Mode = 'both' | 'new' | 'update';
type Step = 'start' | 'map' | 'preview' | 'import';

const ICONS: Record<string, OperatorIconName> = {
    personen: 'users',
    organisaties: 'organisation',
    vestigingen: 'location',
    leveranciers: 'supplier',
    assets: 'asset',
};

const STATUS: Record<Status, { label: string; className: string }> = {
    created: { label: t('New row'), className: 'text-emerald-700' },
    updated: { label: t('Update row'), className: 'text-sky-700' },
    unchanged: { label: t('Unchanged'), className: 'text-gray-500' },
    skipped: { label: t('Skipped'), className: 'text-gray-500' },
    error: { label: t('Error'), className: 'text-red-700' },
};

const UNDO_LABELS: Record<string, (count: number) => string> = {
    deleted: (count) => t(':count deleted', { count }),
    archived: (count) => t(':count archived (linked or changed)', { count }),
    restored: (count) => t(':count restored', { count }),
    partial: (count) => t(':count partly restored', { count }),
    kept: (count) => t(':count not restored (changed since)', { count }),
    missing: (count) => t(':count no longer existed', { count }),
    error: (count) => t(':count failed', { count }),
};

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

async function post<T>(url: string, body: unknown = {}): Promise<T> {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': xsrf(),
        },
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => null);
    if (!res.ok) {
        const first = data?.errors
            ? (Object.values(data.errors)[0] as string[])[0]
            : null;
        throw new Error(
            first ??
                data?.message ??
                t('Something went wrong (:status).', { status: res.status }),
        );
    }
    return data as T;
}

/** Kolomnaam vergelijkbaar maken: kleine letters, zonder accenten, spaties en leestekens. */
const norm = (s: string) =>
    s
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]/g, '');

/** CSV (; , of tab, UTF-8 of Windows-1252) of Excel (eerste blad) inlezen als tekst. */
async function readSheet(file: File): Promise<Sheet> {
    const XLSX = await import('xlsx');
    const buf = await file.arrayBuffer();
    let wb;
    if (/\.(csv|txt)$/i.test(file.name)) {
        let text: string;
        try {
            text = new TextDecoder('utf-8', { fatal: true }).decode(buf);
        } catch {
            text = new TextDecoder('windows-1252').decode(buf);
        }
        text = text.replace(/^﻿/, '');
        const first = text.split(/\r?\n/)[0] ?? '';
        const count = (c: string) => first.split(c).length - 1;
        const FS =
            count('\t') > Math.max(count(';'), count(','))
                ? '\t'
                : count(';') >= count(',') && count(';') > 0
                  ? ';'
                  : ',';
        // raw: tekst laten zoals hij is (voorloopnullen, datums)
        wb = XLSX.read(text, { type: 'string', FS, raw: true });
    } else {
        wb = XLSX.read(buf, { type: 'array', cellDates: true });
    }
    const ws = wb.Sheets[wb.SheetNames[0]];
    if (!ws) throw new Error(t('The file contains no data.'));
    const aoa = XLSX.utils.sheet_to_json<unknown[]>(ws, {
        header: 1,
        raw: false,
        defval: '',
        blankrows: false,
        dateNF: 'dd-mm-yyyy',
    });
    const cells = aoa.map((r) => r.map((c) => String(c ?? '').trim()));
    const headers = (cells[0] ?? []).map(
        (h, i) => h || t('Column :number', { number: i + 1 }),
    );
    const rows = cells
        .slice(1)
        .filter((r) => r.some((c) => c !== ''))
        .map((r) => headers.map((_, i) => r[i] ?? ''));
    if (!headers.length || !rows.length)
        throw new Error(t('No rows found below the header row.'));
    return { name: file.name, headers, rows };
}

/** Automatisch voorstel: kolomnaam = veldnaam, sleutel of een bekende andere naam uit een ander pakket. */
function suggest(headers: string[], fields: Field[]): string[] {
    const taken = new Set<string>();
    return headers.map((h) => {
        const n = norm(h);
        const hit = fields.find(
            (f) =>
                !taken.has(f.key) &&
                (norm(f.label) === n ||
                    norm(f.key) === n ||
                    f.aliases.some((a) => norm(a) === n)),
        );
        if (hit) taken.add(hit.key);
        return hit?.key ?? '';
    });
}

/** Kleine letter, behalve afkortingen (Middel-ID, IP-adres blijven zoals ze zijn). */
const lower = (s: string) =>
    /^[A-Z][a-z]/.test(s) && !/[A-Z]{2}/.test(s) ? s.toLowerCase() : s;

/** "a, b of c" */
const orList = (items: string[]) =>
    items.length > 1
        ? t(':items or :last', {
              items: items.slice(0, -1).join(', '),
              last: items[items.length - 1],
          })
        : (items[0] ?? '');

function hint(f: Field): string {
    switch (f.type) {
        case 'bool':
            return t('Yes or No');
        case 'date':
            return t('Date, e.g. 31-12-2026');
        case 'datetime':
            return t('Date and time, e.g. 31-12-2026 09:00');
        case 'number':
            return t('Numeric');
        case 'select':
            return f.options?.length
                ? t('One of: :options', {
                      options: `${f.options.slice(0, 8).join(', ')}${f.options.length > 8 ? ', …' : ''}`,
                  })
                : t('Choice from the list');
        case 'relation':
            return t('Name of an existing :thing', {
                thing: f.label.replace(/^.*: /, '').toLowerCase(),
            });
        default:
            return '';
    }
}

function Panel({
    title,
    children,
    actions,
}: {
    title: string;
    children: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <header className="flex items-center gap-2 border-b border-gray-300 px-4 py-2.5 dark:border-slate-700">
                <h2 className="flex-1 text-sm font-bold">{title}</h2>
                {actions}
            </header>
            <div className="p-4 text-[13px]">{children}</div>
        </section>
    );
}

function Steps({ step }: { step: Step }) {
    const steps: [Step, string][] = [
        ['start', t('Explanation and file')],
        ['map', t('Map columns')],
        ['preview', t('Example')],
        ['import', t('Import')],
    ];
    const at = steps.findIndex(([s]) => s === step);
    return (
        <ol className="mb-4 flex flex-wrap gap-x-6 gap-y-1 text-[13px]">
            {steps.map(([s, label], i) => (
                <li
                    key={s}
                    className={cn(
                        'flex items-center gap-2',
                        i === at
                            ? 'font-bold'
                            : i < at
                              ? 'text-gray-600 dark:text-slate-300'
                              : 'text-gray-400',
                    )}
                >
                    <span
                        className={cn(
                            'flex size-5 items-center justify-center rounded-full border text-[11px]',
                            i === at
                                ? 'border-primary bg-primary text-white'
                                : 'border-gray-300 dark:border-slate-600',
                        )}
                    >
                        {i + 1}
                    </span>
                    {label}
                </li>
            ))}
        </ol>
    );
}

function Progress({ done, total }: { done: number; total: number }) {
    const pct = total ? Math.round((done / total) * 100) : 0;
    return (
        <div className="flex items-center gap-3">
            <div className="h-2 flex-1 overflow-hidden rounded bg-gray-200 dark:bg-slate-700">
                <div
                    className="h-full bg-primary transition-[width]"
                    style={{ width: `${pct}%` }}
                />
            </div>
            <span className="w-36 text-right text-[12px] text-gray-600 tabular-nums dark:text-slate-400">
                {t(':done of :total rows', { done, total })}
            </span>
        </div>
    );
}

function CountChips({
    results,
    filter,
    onFilter,
}: {
    results: Result[];
    filter: Status | null;
    onFilter: (s: Status | null) => void;
}) {
    const counts = results.reduce<Record<string, number>>((acc, r) => {
        acc[r.status] = (acc[r.status] ?? 0) + 1;
        return acc;
    }, {});
    const chip = (s: Status | null, label: string, n: number) => (
        <button
            key={s ?? 'all'}
            type="button"
            onClick={() => onFilter(s)}
            className={cn(
                'rounded border px-2.5 py-1 text-[12px]',
                filter === s
                    ? 'border-primary bg-brand-soft font-semibold text-primary'
                    : 'border-gray-300 hover:bg-gray-50 dark:border-slate-600 dark:hover:bg-slate-800',
            )}
        >
            {label} <span className="tabular-nums">{n}</span>
        </button>
    );
    return (
        <div className="flex flex-wrap gap-2">
            {chip(null, t('All rows'), results.length)}
            {(Object.keys(STATUS) as Status[])
                .filter((s) => counts[s])
                .map((s) => chip(s, STATUS[s].label, counts[s]))}
        </div>
    );
}

function ResultTable({
    results,
    filter,
    limit = 200,
}: {
    results: Result[];
    filter: Status | null;
    limit?: number;
}) {
    const shown = results.filter((r) => !filter || r.status === filter);
    const open = (url: string) =>
        window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
    return (
        <>
            <table className="tf-grid w-full table-fixed text-[13px]">
                <thead>
                    <tr>
                        <th className="w-16 text-left">{t('Row')}</th>
                        <th className="w-72 text-left">{t('Card')}</th>
                        <th className="w-28 text-left">{t('Result')}</th>
                        <th className="text-left">{t('Row details')}</th>
                    </tr>
                </thead>
                <tbody>
                    {shown.slice(0, limit).map((r) => (
                        <tr key={r.row} className="align-top">
                            <td className="tabular-nums">{r.row}</td>
                            <td className="truncate">
                                {r.url ? (
                                    <button
                                        type="button"
                                        className="text-primary hover:underline"
                                        onClick={() => open(r.url!)}
                                    >
                                        {r.title ?? r.url}
                                    </button>
                                ) : (
                                    (r.title ?? '')
                                )}
                            </td>
                            <td
                                className={cn(
                                    'font-semibold',
                                    STATUS[r.status].className,
                                )}
                            >
                                {STATUS[r.status].label}
                            </td>
                            <td className="break-words whitespace-normal">
                                {r.message}
                                {r.changes?.map(([f, o, n], i) => (
                                    <div key={i}>
                                        <span className="font-medium">
                                            {f}:
                                        </span>{' '}
                                        {o !== null && (
                                            <s className="text-gray-500">{o}</s>
                                        )}
                                        {o !== null && ' → '}
                                        {n ?? (
                                            <i className="text-gray-500">
                                                {t('empty')}
                                            </i>
                                        )}
                                    </div>
                                ))}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
            {shown.length > limit && (
                <p className="mt-2 text-[12px] text-gray-600 dark:text-slate-400">
                    {t('The first :limit of :total rows are shown above.', {
                        limit,
                        total: shown.length,
                    })}
                </p>
            )}
        </>
    );
}

function UndoSummary({ result }: { result: UndoResult }) {
    return (
        <div className="space-y-2">
            <ul className="list-disc pl-5">
                {Object.entries(result.counts).map(([k, n]) => (
                    <li key={k}>{UNDO_LABELS[k]?.(n) ?? `${n} ${k}`}</li>
                ))}
            </ul>
            {result.notes.length > 0 && (
                <details>
                    <summary className="cursor-pointer text-primary">
                        {t('Notes (:count)', { count: result.notes.length })}
                    </summary>
                    <ul className="mt-1 list-disc pl-5 text-gray-700 dark:text-slate-300">
                        {result.notes.map((n, i) => (
                            <li key={i}>{n}</li>
                        ))}
                    </ul>
                </details>
            )}
        </div>
    );
}

export default function ImportPage({
    kind,
    title,
    definitions,
    chunk,
    history: initialHistory,
}: {
    kind: string;
    title: string;
    definitions: Definition[];
    chunk: number;
    history: Batch[];
}) {
    const [step, setStep] = useState<Step>('start');
    const [defId, setDefId] = useState<number | null>(
        definitions[0]?.id ?? null,
    );
    const def = definitions.find((d) => d.id === defId) ?? definitions[0];
    const [sheet, setSheet] = useState<Sheet | null>(null);
    const [mapping, setMapping] = useState<string[]>([]);
    const [match, setMatch] = useState('');
    const [mode, setMode] = useState<Mode>(
        def.can.create && def.can.write
            ? 'both'
            : def.can.create
              ? 'new'
              : 'update',
    );
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [progress, setProgress] = useState<{
        done: number;
        total: number;
    } | null>(null);
    const [preview, setPreview] = useState<Result[] | null>(null);
    const [results, setResults] = useState<Result[] | null>(null);
    const [filter, setFilter] = useState<Status | null>(null);
    const [batchId, setBatchId] = useState<number | null>(null);
    const [undo, setUndo] = useState<UndoResult | null>(null);
    const [history, setHistory] = useState<Batch[]>(initialHistory);
    const stop = useRef(false);
    const fileInput = useRef<HTMLInputElement>(null);
    const { ask, dialog } = useConfirm();

    const running = busy && (step === 'import' || step === 'preview');
    useTab({
        title: t('Import'),
        subtitle: def.title,
        icon: ICONS[kind] ?? 'file',
        dirty: running,
    });

    const fieldsByKey = useMemo(
        () => Object.fromEntries(def.fields.map((f) => [f.key, f])),
        [def],
    );
    const mappedKeys = mapping.filter(Boolean);
    const missingRequired =
        mode === 'update'
            ? []
            : def.fields.filter(
                  (f) => f.required && !mappedKeys.includes(f.key),
              );
    const matchMapped = mappedKeys.includes(match);

    /* ---------- Bestand ---------- */

    const pick = async (file: File | undefined) => {
        if (!file) return;
        setError(null);
        setBusy(true);
        try {
            const s = await readSheet(file);
            const m = suggest(s.headers, def.fields);
            setSheet(s);
            setMapping(m);
            setMatch(
                def.match.find((o) => m.includes(o.key))?.key ??
                    def.match[0]?.key ??
                    '',
            );
            setPreview(null);
            setResults(null);
            setUndo(null);
            setBatchId(null);
            setStep('map');
        } catch (e) {
            setError(
                e instanceof Error
                    ? e.message
                    : t('This file could not be read.'),
            );
        } finally {
            setBusy(false);
            if (fileInput.current) fileInput.current.value = '';
        }
    };

    const downloadExample = async (format: 'csv' | 'xlsx') => {
        const XLSX = await import('xlsx');
        const fields = def.fields;
        const ws = XLSX.utils.aoa_to_sheet([
            fields.map((f) => f.label),
            fields.map((f) => def.example[f.key] ?? ''),
        ]);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(
            wb,
            ws,
            def.title.slice(0, 31).replace(/[:\\/?*[\]]/g, ' '),
        );
        const name = `${t('example')}-${def.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;
        if (format === 'xlsx') {
            XLSX.writeFile(wb, `${name}.xlsx`);
            return;
        }
        const csv = XLSX.utils.sheet_to_csv(ws, { FS: ';' });
        const url = URL.createObjectURL(
            new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }),
        );
        const a = document.createElement('a');
        a.href = url;
        a.download = `${name}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    };

    /* ---------- Regels opbouwen ---------- */

    /** Regels met waarde per veld; dubbele regels (zelfde sleutel als eerder in het bestand) als foutregel apart. */
    const buildRows = () => {
        const rows: { row: number; values: Record<string, string> }[] = [];
        const dupes: Result[] = [];
        const seen = new Map<string, number>();
        const matchLabel = def.match.find((m) => m.key === match)?.label ?? '';
        sheet!.rows.forEach((cells, i) => {
            const values: Record<string, string> = {};
            mapping.forEach((key, c) => {
                if (key && cells[c] !== '') values[key] = cells[c];
            });
            const row = i + 2;
            const k = (values[match] ?? '').trim().toLowerCase();
            // Vestigingen heten per organisatie hetzelfde: sleutel binnen de organisatie
            const scoped =
                kind === 'vestigingen' && k
                    ? `${(values.organisation_id ?? '').toLowerCase()}|${k}`
                    : k;
            if (scoped && seen.has(scoped)) {
                dupes.push({
                    row,
                    status: 'error',
                    message: t(
                        'Duplicate in the file: same :field as row :row.',
                        { field: lower(matchLabel), row: seen.get(scoped) },
                    ),
                });
                return;
            }
            if (scoped) seen.set(scoped, row);
            rows.push({ row, values });
        });
        return { rows, dupes };
    };

    /** Wat de regel in het bestand is (voor foutregels zonder kaart): de herkenningswaarde of de eerste waarden. */
    const label = (r: Result): Result => {
        if (r.title || !sheet) return r;
        const cells = sheet.rows[r.row - 2] ?? [];
        const at = mapping.indexOf(match);
        const text =
            (at >= 0 && cells[at]) ||
            cells.filter(Boolean).slice(0, 2).join(' · ');
        return { ...r, title: text || null };
    };

    const config = () => ({
        type_id: def.id,
        match,
        mode,
        file_name: sheet?.name,
    });

    const runPreview = async () => {
        setError(null);
        setBusy(true);
        setStep('preview');
        setFilter(null);
        const { rows, dupes } = buildRows();
        const out: Result[] = [...dupes];
        setProgress({ done: 0, total: sheet!.rows.length });
        try {
            for (let i = 0; i < rows.length; i += chunk) {
                const res = await post<{ results: Result[] }>(
                    `/importeren/${kind}/voorbeeld`,
                    { ...config(), rows: rows.slice(i, i + chunk) },
                );
                out.push(...res.results);
                setProgress({
                    done: dupes.length + Math.min(i + chunk, rows.length),
                    total: sheet!.rows.length,
                });
            }
            setPreview(out.map(label).sort((a, b) => a.row - b.row));
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
            setStep('map');
        } finally {
            setBusy(false);
            setProgress(null);
        }
    };

    const runImport = async () => {
        setError(null);
        setBusy(true);
        setStep('import');
        setFilter(null);
        setUndo(null);
        stop.current = false;
        const { rows, dupes } = buildRows();
        const out: Result[] = [...dupes];
        setResults(out);
        setProgress({ done: dupes.length, total: sheet!.rows.length });
        let batch: number | null = null;
        try {
            batch = (
                await post<{ batch: number }>(`/importeren/${kind}/starten`, {
                    ...config(),
                    columns: sheet!.headers.map((h, i) => [
                        h,
                        mapping[i] || null,
                    ]),
                })
            ).batch;
            setBatchId(batch);
            for (let i = 0; i < rows.length && !stop.current; i += chunk) {
                const res = await post<{ results: Result[] }>(
                    `/importeren/batch/${batch}/regels`,
                    { rows: rows.slice(i, i + chunk) },
                );
                out.push(...res.results);
                setResults(out.map(label).sort((a, b) => a.row - b.row));
                setProgress({
                    done: dupes.length + Math.min(i + chunk, rows.length),
                    total: sheet!.rows.length,
                });
            }
        } catch (e) {
            setError(
                t(':error The rows up to this point have been processed.', {
                    error: e instanceof Error ? e.message : String(e),
                }),
            );
        } finally {
            if (batch) {
                const fin = await post<{ history: Batch[] }>(
                    `/importeren/batch/${batch}/afronden`,
                    { failed: dupes.length },
                ).catch(() => null);
                if (fin) setHistory(fin.history);
            }
            setResults(out.map(label).sort((a, b) => a.row - b.row));
            setBusy(false);
            setProgress(null);
        }
    };

    /** Ongedaan maken in stukken; geeft de uitkomst terug (of null als geannuleerd). */
    const undoBatch = async (id: number, summary: string) => {
        const ok = await ask({
            title: t('Undo import?'),
            message: (
                <div className="space-y-2">
                    <p>{summary}</p>
                    <p>
                        {t(
                            'Newly created cards will be deleted. Cards that have since been linked to something or changed will be archived. Updated fields get their old value back, except fields that someone has changed since.',
                        )}
                    </p>
                </div>
            ),
            confirmLabel: t('Undo'),
            destructive: true,
        });
        if (!ok) return null;
        setError(null);
        setBusy(true);
        try {
            let res: {
                done: boolean;
                result: UndoResult;
                history: Batch[] | null;
            };
            do {
                res = await post(`/importeren/batch/${id}/ongedaan-maken`);
            } while (!res.done);
            if (res.history) setHistory(res.history);
            return res.result;
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
            return null;
        } finally {
            setBusy(false);
        }
    };

    const reset = () => {
        setStep('start');
        setSheet(null);
        setPreview(null);
        setResults(null);
        setUndo(null);
        setBatchId(null);
        setError(null);
    };

    const counts = (list: Result[]) =>
        list.reduce<Record<string, number>>((acc, r) => {
            acc[r.status] = (acc[r.status] ?? 0) + 1;
            return acc;
        }, {});

    const errorBox = error && (
        <div className="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-2.5 text-[13px] text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
            {error}
        </div>
    );

    const modeLabels: Record<Mode, string> = {
        both: t('Add new and update existing'),
        new: t('Only add new (skip existing)'),
        update: t('Only update existing (skip new)'),
    };
    const modes = (Object.keys(modeLabels) as Mode[]).filter((m) =>
        m === 'both'
            ? def.can.create && def.can.write
            : m === 'new'
              ? def.can.create
              : def.can.write,
    );

    return (
        <>
            <Head title={t('Import: :title', { title })} />
            {dialog}
            <div className="min-h-full bg-gray-100 p-6 dark:bg-slate-950">
                <h1 className="mb-3 text-2xl">
                    <span className="text-gray-600 dark:text-slate-300">
                        {t('Import')}
                    </span>{' '}
                    <span className="font-bold">{def.title}</span>
                </h1>
                <Steps step={step} />
                {errorBox}

                {step === 'start' && (
                    <div className="grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                        <div className="space-y-5">
                            {kind === 'assets' && (
                                <Panel title={t('Type of asset')}>
                                    <p className="mb-2">
                                        {t(
                                            'You import assets of one type, with the fields of the template of that type.',
                                        )}
                                    </p>
                                    <div className="max-w-sm">
                                        <ValueOptionComplete
                                            value={String(defId ?? '')}
                                            options={definitions.map((d) => ({
                                                value: String(d.id),
                                                label: d.name,
                                            }))}
                                            onChange={(v) => {
                                                const next = definitions.find(
                                                    (d) => String(d.id) === v,
                                                );
                                                if (!next) return;
                                                setDefId(next.id);
                                                setMode(
                                                    next.can.create &&
                                                        next.can.write
                                                        ? 'both'
                                                        : next.can.create
                                                          ? 'new'
                                                          : 'update',
                                                );
                                            }}
                                        />
                                    </div>
                                </Panel>
                            )}
                            <Panel title={t('What can you import')}>
                                <p className="mb-3">
                                    {t(
                                        'A CSV file (separated by ; or ,) or an Excel file (.xlsx, the first sheet). The first row contains the column names; each following row is one :singular. After choosing the file, you map each column to a field and first see what will happen, before anything is saved.',
                                        { singular: def.singular },
                                    )}
                                </p>
                                <ul className="mb-3 list-disc space-y-1 pl-5">
                                    <li>
                                        {t(
                                            'Existing :items are recognised by :fields (you choose this when mapping).',
                                            {
                                                items: def.title.startsWith(
                                                    'Assets',
                                                )
                                                    ? 'assets'
                                                    : def.title.toLowerCase(),
                                                fields: orList(
                                                    def.match.map((m) =>
                                                        lower(m.label),
                                                    ),
                                                ),
                                            },
                                        )}
                                    </li>
                                    <li>
                                        {t(
                                            'An empty cell keeps the existing value.',
                                        )}
                                    </li>
                                    <li>
                                        {t(
                                            'A row with an error (e.g. an unknown site) is skipped; the other rows carry on as normal.',
                                        )}
                                    </li>
                                    {def.notes.map((n) => (
                                        <li key={n}>{n}</li>
                                    ))}
                                </ul>
                                <table className="tf-grid w-full table-fixed text-[13px]">
                                    <thead>
                                        <tr>
                                            <th className="w-56 text-left">
                                                {t('Column')}
                                            </th>
                                            <th className="w-20 text-left">
                                                {t('Required')}
                                            </th>
                                            <th className="text-left">
                                                {t('Content')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {def.fields.map((f) => (
                                            <tr
                                                key={f.key}
                                                className="align-top"
                                            >
                                                <td className="font-medium">
                                                    {f.label}
                                                </td>
                                                <td>
                                                    {f.required ? t('Yes') : ''}
                                                </td>
                                                <td className="break-words whitespace-normal text-gray-700 dark:text-slate-300">
                                                    {[hint(f), f.help]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </Panel>
                        </div>
                        <div className="space-y-5">
                            <Panel title={t('Example file')}>
                                <p className="mb-3">
                                    {t('With all columns and one example row.')}
                                </p>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => downloadExample('xlsx')}
                                    >
                                        <Download /> Excel
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => downloadExample('csv')}
                                    >
                                        <Download /> CSV
                                    </Button>
                                </div>
                            </Panel>
                            <Panel title={t('Choose file')}>
                                <label
                                    onDragOver={(e) => e.preventDefault()}
                                    onDrop={(e) => {
                                        e.preventDefault();
                                        void pick(e.dataTransfer.files[0]);
                                    }}
                                    className="flex cursor-pointer flex-col items-center gap-2 rounded-md border border-dashed border-gray-400 px-4 py-8 text-center hover:bg-gray-50 dark:border-slate-600 dark:hover:bg-slate-800"
                                >
                                    <FileUp className="size-6 text-gray-500" />
                                    <span>
                                        {busy
                                            ? t('Reading file…')
                                            : t(
                                                  'Drag a file here or click to choose',
                                              )}
                                    </span>
                                    <span className="text-[12px] text-gray-500">
                                        .xlsx, .csv
                                    </span>
                                    <input
                                        ref={fileInput}
                                        type="file"
                                        accept=".csv,.txt,.xlsx,.xls"
                                        className="hidden"
                                        onChange={(e) =>
                                            void pick(e.target.files?.[0])
                                        }
                                    />
                                </label>
                            </Panel>
                            <History
                                history={history}
                                busy={busy}
                                onUndo={async (b) => {
                                    const r = await undoBatch(
                                        b.id,
                                        b.file
                                            ? t(
                                                  ':file of :date: :created new, :updated updated.',
                                                  {
                                                      file: b.file,
                                                      date: b.at,
                                                      created: b.counts.created,
                                                      updated: b.counts.updated,
                                                  },
                                              )
                                            : t(
                                                  'Import of :date: :created new, :updated updated.',
                                                  {
                                                      date: b.at,
                                                      created: b.counts.created,
                                                      updated: b.counts.updated,
                                                  },
                                              ),
                                    );
                                    if (r) setUndo(r);
                                }}
                            />
                            {undo && step === 'start' && (
                                <Panel title={t('Import undone')}>
                                    <UndoSummary result={undo} />
                                </Panel>
                            )}
                        </div>
                    </div>
                )}

                {step === 'map' && sheet && (
                    <div className="space-y-5">
                        <Panel
                            title={tc(
                                'Map columns — :file (:count row)|Map columns — :file (:count rows)',
                                sheet.rows.length,
                                { file: sheet.name },
                            )}
                        >
                            <table className="tf-grid w-full table-fixed text-[13px]">
                                <thead>
                                    <tr>
                                        <th className="w-64 text-left">
                                            {t('Column in the file')}
                                        </th>
                                        <th className="text-left">
                                            {t('Example')}
                                        </th>
                                        <th className="w-80 text-left">
                                            {t('Import as')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {sheet.headers.map((h, c) => (
                                        <tr key={c}>
                                            <td className="font-medium">{h}</td>
                                            <td className="truncate text-gray-600 dark:text-slate-400">
                                                {sheet.rows
                                                    .slice(0, 3)
                                                    .map((r) => r[c])
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </td>
                                            <td>
                                                <ValueOptionComplete
                                                    value={mapping[c] || '-'}
                                                    options={[
                                                        {
                                                            value: '-',
                                                            label: t(
                                                                'Do not import',
                                                            ),
                                                        },
                                                        ...def.fields
                                                            .filter(
                                                                (f) =>
                                                                    f.key ===
                                                                        mapping[
                                                                            c
                                                                        ] ||
                                                                    !mapping.includes(
                                                                        f.key,
                                                                    ),
                                                            )
                                                            .map((f) => ({
                                                                value: f.key,
                                                                label: f.label,
                                                            })),
                                                    ]}
                                                    onChange={(v) =>
                                                        setMapping((m) =>
                                                            m.map((x, i) =>
                                                                i === c
                                                                    ? v === '-'
                                                                        ? ''
                                                                        : v
                                                                    : x,
                                                            ),
                                                        )
                                                    }
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </Panel>
                        <Panel title={t('Existing cards')}>
                            <div className="grid max-w-3xl items-start gap-4 md:grid-cols-2">
                                <label className="grid content-start gap-1">
                                    <span className="text-gray-600 dark:text-slate-400">
                                        {t('Recognise by')}
                                    </span>
                                    <ValueOptionComplete
                                        value={match}
                                        options={def.match.map((m) => ({
                                            value: m.key,
                                            label: m.label,
                                        }))}
                                        onChange={setMatch}
                                    />
                                    {!matchMapped && (
                                        <span className="text-[12px] text-red-700">
                                            {mode === 'both'
                                                ? t(
                                                      'Map a column to :field, otherwise every row becomes a new card.',
                                                      {
                                                          field:
                                                              fieldsByKey[match]
                                                                  ?.label ??
                                                              t('this field'),
                                                      },
                                                  )
                                                : t('Map a column to :field.', {
                                                      field:
                                                          fieldsByKey[match]
                                                              ?.label ??
                                                          t('this field'),
                                                  })}
                                        </span>
                                    )}
                                </label>
                                <fieldset className="grid gap-1">
                                    <legend className="mb-1 text-gray-600 dark:text-slate-400">
                                        {t('What to do')}
                                    </legend>
                                    {modes.map((m) => (
                                        <label
                                            key={m}
                                            className="flex items-center gap-2"
                                        >
                                            <input
                                                type="radio"
                                                name="mode"
                                                checked={mode === m}
                                                onChange={() => setMode(m)}
                                            />
                                            {modeLabels[m]}
                                        </label>
                                    ))}
                                </fieldset>
                            </div>
                            {missingRequired.length > 0 && (
                                <p className="mt-3 text-red-700">
                                    {t(
                                        'Required for new cards, still without a column: :fields.',
                                        {
                                            fields: missingRequired
                                                .map((f) => f.label)
                                                .join(', '),
                                        },
                                    )}
                                </p>
                            )}
                        </Panel>
                        <div className="flex gap-2">
                            <Button variant="outline" onClick={reset}>
                                {t('Other file')}
                            </Button>
                            <Button
                                onClick={runPreview}
                                disabled={
                                    busy ||
                                    !mappedKeys.length ||
                                    missingRequired.length > 0 ||
                                    (mode === 'update' && !matchMapped)
                                }
                            >
                                {t('View example')}
                            </Button>
                        </div>
                    </div>
                )}

                {step === 'preview' && (
                    <div className="space-y-5">
                        <Panel title={t('Example: what will happen')}>
                            {progress ? (
                                <div className="space-y-2">
                                    <p>{t('Calculating example…')}</p>
                                    <Progress {...progress} />
                                </div>
                            ) : (
                                preview && (
                                    <div className="space-y-3">
                                        <p>
                                            {t('Nothing has been saved yet.')}
                                            {counts(preview).error
                                                ? ` ${t('Rows with an error are skipped when importing.')}`
                                                : ''}
                                        </p>
                                        <CountChips
                                            results={preview}
                                            filter={filter}
                                            onFilter={setFilter}
                                        />
                                        <ResultTable
                                            results={preview}
                                            filter={filter}
                                        />
                                    </div>
                                )
                            )}
                        </Panel>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                disabled={busy}
                                onClick={() => setStep('map')}
                            >
                                {t('Back')}
                            </Button>
                            <Button
                                disabled={
                                    busy ||
                                    !preview ||
                                    !preview.some((r) =>
                                        ['created', 'updated'].includes(
                                            r.status,
                                        ),
                                    )
                                }
                                onClick={runImport}
                            >
                                {t('Import')}
                            </Button>
                        </div>
                    </div>
                )}

                {step === 'import' && results && (
                    <div className="space-y-5">
                        <Panel
                            title={
                                busy && progress ? t('Importing…') : t('Result')
                            }
                            actions={
                                busy && progress ? (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => (stop.current = true)}
                                    >
                                        {t('Stop')}
                                    </Button>
                                ) : null
                            }
                        >
                            <div className="space-y-3">
                                {busy && progress && <Progress {...progress} />}
                                {!busy && (
                                    <p>
                                        {(
                                            [
                                                [
                                                    'created',
                                                    (count: number) =>
                                                        t(':count new', {
                                                            count,
                                                        }),
                                                ],
                                                [
                                                    'updated',
                                                    (count: number) =>
                                                        t(':count updated', {
                                                            count,
                                                        }),
                                                ],
                                                [
                                                    'unchanged',
                                                    (count: number) =>
                                                        t(':count unchanged', {
                                                            count,
                                                        }),
                                                ],
                                                [
                                                    'skipped',
                                                    (count: number) =>
                                                        t(':count skipped', {
                                                            count,
                                                        }),
                                                ],
                                                [
                                                    'error',
                                                    (count: number) =>
                                                        t(
                                                            ':count with an error',
                                                            {
                                                                count,
                                                            },
                                                        ),
                                                ],
                                            ] as const
                                        )
                                            .filter(([s]) => counts(results)[s])
                                            .map(([s, l]) =>
                                                l(counts(results)[s]),
                                            )
                                            .join(', ')}
                                        {stop.current &&
                                            ` · ${t('Stopped after :done of :total rows.', { done: results.length, total: sheet?.rows.length ?? 0 })}`}
                                    </p>
                                )}
                                <CountChips
                                    results={results}
                                    filter={filter}
                                    onFilter={setFilter}
                                />
                                <ResultTable
                                    results={results}
                                    filter={filter}
                                />
                            </div>
                        </Panel>
                        {undo && (
                            <Panel title={t('Import undone')}>
                                <UndoSummary result={undo} />
                            </Panel>
                        )}
                        {!busy && (
                            <div className="flex gap-2">
                                <Button variant="outline" onClick={reset}>
                                    {t('New import')}
                                </Button>
                                {batchId &&
                                    !undo &&
                                    (counts(results).created ||
                                        counts(results).updated) && (
                                        <Button
                                            variant="outline"
                                            onClick={async () => {
                                                const r = await undoBatch(
                                                    batchId,
                                                    t(
                                                        ':created new, :updated updated.',
                                                        {
                                                            created:
                                                                counts(results)
                                                                    .created ??
                                                                0,
                                                            updated:
                                                                counts(results)
                                                                    .updated ??
                                                                0,
                                                        },
                                                    ),
                                                );
                                                if (r) setUndo(r);
                                            }}
                                        >
                                            <Undo2 /> {t('Undo import')}
                                        </Button>
                                    )}
                            </div>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

function History({
    history,
    busy,
    onUndo,
}: {
    history: Batch[];
    busy: boolean;
    onUndo: (b: Batch) => void;
}) {
    if (!history.length) return null;
    return (
        <Panel title={t('Previous imports')}>
            <table className="tf-grid w-full table-fixed text-[13px]">
                <thead>
                    <tr>
                        <th className="w-32 text-left">{t('Date')}</th>
                        <th className="text-left">{t('File')}</th>
                        <th className="w-28 pr-4 text-right">
                            {t('New / upd.')}
                        </th>
                        <th className="w-36 text-left" />
                    </tr>
                </thead>
                <tbody>
                    {history.map((b) => (
                        <tr key={b.id} className="align-top">
                            <td>
                                {b.at}
                                <div className="text-[12px] text-gray-500">
                                    {b.user}
                                </div>
                            </td>
                            <td className="break-words whitespace-normal">
                                {b.file ?? '—'}
                                {b.type && (
                                    <div className="text-[12px] text-gray-500">
                                        {b.type}
                                    </div>
                                )}
                                {b.counts.failed > 0 && (
                                    <div className="text-[12px] text-red-700">
                                        {t(':count with an error', {
                                            count: b.counts.failed,
                                        })}
                                    </div>
                                )}
                            </td>
                            <td className="pr-4 text-right tabular-nums">
                                {b.counts.created} / {b.counts.updated}
                            </td>
                            <td>
                                {b.undone ? (
                                    <span className="text-[12px] text-gray-600 dark:text-slate-400">
                                        {b.undone.by
                                            ? t('Undone :date by :name', {
                                                  date: b.undone.at,
                                                  name: b.undone.by,
                                              })
                                            : t('Undone :date', {
                                                  date: b.undone.at,
                                              })}
                                    </span>
                                ) : b.canUndo ? (
                                    <button
                                        type="button"
                                        disabled={busy}
                                        onClick={() => onUndo(b)}
                                        className="text-primary hover:underline disabled:opacity-50"
                                    >
                                        {t('Undo')}
                                    </button>
                                ) : b.status === 'running' ? (
                                    <span className="text-[12px] text-gray-500">
                                        {t('Interrupted')}
                                    </span>
                                ) : null}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Panel>
    );
}
