import { Plus, Table2, Trash2 } from 'lucide-react';
import { TextOptionComplete } from '@/components/fields/inline-complete';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type DatasetColumn = {
    key: string;
    label: string;
    type: 'text' | 'number' | 'date' | 'checkbox' | 'lookup';
    options: string[];
};
export type Dataset = { id: number; name: string; columns: DatasetColumn[] };
export type DatasetRow = Record<string, string | number | boolean | null>;

/** Sleutel waaronder de regels van een dataset in de gegevens van een middel staan. */
export const datasetKey = (id: number) => `@ds:${id}`;

const cell =
    'h-7 w-full min-w-24 rounded-md border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:bg-gray-100 disabled:opacity-70 dark:border-slate-700 dark:bg-slate-900 dark:disabled:bg-slate-800';

/**
 * Dataset op de assetkaart: tabel met de kolommen uit het sjabloon, regels toevoegen en verwijderen.
 * Zonder onChange (ontwerpmodus) alleen de kolomkoppen.
 */
export function DatasetTable({
    dataset,
    rows,
    onChange,
    disabled,
}: {
    dataset: Dataset;
    rows: DatasetRow[];
    onChange?: (rows: DatasetRow[]) => void;
    disabled?: boolean;
}) {
    const cols = dataset.columns;
    if (cols.length === 0)
        return (
            <p className="flex items-center gap-3 py-1 text-[13px] text-gray-500 italic">
                <Table2 className="size-6 text-gray-400" /> Kolommen verschijnen
                hier.
            </p>
        );
    const set = (i: number, key: string, v: DatasetRow[string]) =>
        onChange?.(rows.map((r, j) => (j === i ? { ...r, [key]: v } : r)));
    const editable = !!onChange && !disabled;

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-[13px]">
                <thead>
                    <tr className="border-b border-gray-200 text-left dark:border-slate-700">
                        {cols.map((c) => (
                            <th
                                key={c.key}
                                className="px-1.5 py-1 font-semibold whitespace-nowrap"
                            >
                                {c.label}
                            </th>
                        ))}
                        {editable && <th className="w-8" />}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((r, i) => (
                        <tr
                            key={i}
                            className="border-b border-gray-100 last:border-0 dark:border-slate-800"
                        >
                            {cols.map((c) => (
                                <td key={c.key} className="px-1.5 py-1">
                                    {c.type === 'checkbox' ? (
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-primary"
                                            disabled={!editable}
                                            checked={!!r[c.key]}
                                            onChange={(e) =>
                                                set(i, c.key, e.target.checked)
                                            }
                                        />
                                    ) : c.type === 'lookup' ? (
                                        <TextOptionComplete
                                            value={(r[c.key] as string) ?? null}
                                            options={c.options}
                                            disabled={!editable}
                                            onChange={(v) => set(i, c.key, v)}
                                        />
                                    ) : (
                                        <input
                                            type={
                                                c.type === 'number'
                                                    ? 'number'
                                                    : c.type === 'date'
                                                      ? 'date'
                                                      : 'text'
                                            }
                                            className={cell}
                                            disabled={!editable}
                                            value={
                                                (r[c.key] as string | number) ??
                                                ''
                                            }
                                            onChange={(e) =>
                                                set(
                                                    i,
                                                    c.key,
                                                    e.target.value === ''
                                                        ? null
                                                        : e.target.value,
                                                )
                                            }
                                        />
                                    )}
                                </td>
                            ))}
                            {editable && (
                                <td className="px-1 text-right">
                                    <button
                                        type="button"
                                        title={t('Delete row')}
                                        onClick={() =>
                                            onChange(
                                                rows.filter((_, j) => j !== i),
                                            )
                                        }
                                        className="rounded p-1 text-gray-500 hover:text-red-600"
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                </td>
                            )}
                        </tr>
                    ))}
                    {rows.length === 0 && (
                        <tr>
                            <td
                                colSpan={cols.length + 1}
                                className={cn(
                                    'px-1.5 py-2 text-gray-500 italic',
                                )}
                            >
                                {t('No rows yet.')}
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
            {editable && (
                <button
                    type="button"
                    onClick={() =>
                        onChange([
                            ...rows,
                            Object.fromEntries(cols.map((c) => [c.key, null])),
                        ])
                    }
                    className="mt-2 inline-flex items-center gap-1 text-[13px] font-medium text-primary hover:underline"
                >
                    <Plus className="size-4" /> {t('Add row')}
                </button>
            )}
        </div>
    );
}
