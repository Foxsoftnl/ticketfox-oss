import { Loader2, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { Th } from '@/components/sortable-th';

import { t } from '@/lib/i18n';
type Column = { key: string; label: string };
type Row = { id: number; title: string } & Record<string, unknown>;

/**
 * Koppelvenster: zoeken, kaarten aanvinken in een tabel en in één keer koppelen.
 * Dubbelklik op een regel koppelt direct die ene kaart. Al gekoppelde kaarten worden niet getoond.
 */
export function LinkDialog({
    open,
    onOpenChange,
    title,
    resource,
    exclude,
    onLink,
    endpoint,
    single,
}: {
    /** Eén kaart kiezen (veld met één waarde): geen vinkjes, klik selecteert, knop "Kiezen" */
    single?: boolean;
    /** Eigen zoekadres (bv. /assets/zoeken); standaard /zoek/{resource}. */
    endpoint?: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    resource: string;
    exclude: number[];
    /** Gekozen ids, met de rijen (titel e.d.) voor wie die nodig heeft */
    onLink: (ids: number[], rows: Row[]) => void;
}) {
    const [query, setQuery] = useState('');
    const [columns, setColumns] = useState<Column[]>([]);
    const [rows, setRows] = useState<Row[]>([]);
    const [loading, setLoading] = useState(false);
    const [selected, setSelected] = useState<number[]>([]);
    const searchRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (!open) {
            setQuery('');
            setSelected([]);
        }
    }, [open]);

    useEffect(() => {
        if (!open) return;
        let cancelled = false;
        setLoading(true);
        const t = setTimeout(async () => {
            const res = await fetch(
                `${endpoint ?? `/zoek/${resource}`}${(endpoint ?? '').includes('?') ? '&' : '?'}tabel=1&q=${encodeURIComponent(query)}`,
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                },
            );
            const data = res.ok ? await res.json() : { columns: [], rows: [] };
            if (cancelled) return;
            setColumns(data.columns);
            setRows(
                (data.rows as Row[]).filter((r) => !exclude.includes(r.id)),
            );
            setLoading(false);
        }, 180);
        return () => {
            cancelled = true;
            clearTimeout(t);
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, query, resource]);

    const toggle = (id: number) =>
        setSelected((s) =>
            single
                ? [id]
                : s.includes(id)
                  ? s.filter((x) => x !== id)
                  : [...s, id],
        );
    const allChecked =
        rows.length > 0 && rows.every((r) => selected.includes(r.id));

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="flex h-[min(640px,85vh)] flex-col gap-0 p-0 sm:max-w-4xl"
                onOpenAutoFocus={(e) => {
                    e.preventDefault();
                    searchRef.current?.focus();
                }}
            >
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">{title}</DialogTitle>
                </DialogHeader>

                <div className="px-5 py-3">
                    <div className="relative">
                        <Search className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-gray-400" />
                        <input
                            ref={searchRef}
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder={t('Search…')}
                            className="h-8 w-full rounded-md border border-gray-300 bg-white pr-8 pl-8 text-[13px] outline-none focus:border-primary focus:ring-[3px] focus:ring-ring/30 dark:border-slate-700 dark:bg-slate-900"
                        />
                        {loading && (
                            <Loader2 className="absolute top-1/2 right-2.5 size-4 -translate-y-1/2 animate-spin text-gray-400" />
                        )}
                    </div>
                </div>

                <div className="mx-5 min-h-0 flex-1 overflow-auto rounded-md border border-gray-300 dark:border-slate-700">
                    <table className="tf-grid w-full text-[13px]">
                        <thead className="sticky top-0 bg-gray-100 dark:bg-slate-800">
                            <tr>
                                {!single && (
                                    <Th className="w-9 px-3 py-1.5">
                                        <Checkbox
                                            checked={allChecked}
                                            onCheckedChange={(v) =>
                                                setSelected(
                                                    v === true
                                                        ? rows.map((r) => r.id)
                                                        : [],
                                                )
                                            }
                                            aria-label={t('Select all')}
                                        />
                                    </Th>
                                )}
                                {columns.map((c) => (
                                    <Th
                                        key={c.key}
                                        className="px-3 py-1.5 text-left font-semibold"
                                    >
                                        {c.label}
                                    </Th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {!loading && rows.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={
                                            columns.length + (single ? 0 : 1)
                                        }
                                        className="px-4 py-8 text-center text-gray-500"
                                    >
                                        {t('No cards found.')}
                                    </td>
                                </tr>
                            )}
                            {rows.map((r) => {
                                const checked = selected.includes(r.id);
                                return (
                                    <tr
                                        key={r.id}
                                        onClick={() => toggle(r.id)}
                                        onDoubleClick={() =>
                                            onLink([r.id], [r])
                                        }
                                        className={cn(
                                            'cursor-default border-t border-gray-200 select-none dark:border-slate-800',
                                            checked
                                                ? 'bg-brand-soft'
                                                : 'odd:bg-white even:bg-gray-50 hover:bg-gray-100 dark:odd:bg-slate-900 dark:even:bg-slate-900/60',
                                        )}
                                    >
                                        {!single && (
                                            <td
                                                className="px-3 py-1"
                                                onClick={(e) =>
                                                    e.stopPropagation()
                                                }
                                            >
                                                <Checkbox
                                                    checked={checked}
                                                    onCheckedChange={() =>
                                                        toggle(r.id)
                                                    }
                                                />
                                            </td>
                                        )}
                                        {columns.map((c, i) => (
                                            <td
                                                key={c.key}
                                                className={cn(
                                                    'px-3 py-1',
                                                    i === 0 && 'font-medium',
                                                )}
                                            >
                                                {(r[c.key] as string) ?? ''}
                                            </td>
                                        ))}
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                <DialogFooter className="items-center px-5 py-3">
                    <span className="mr-auto text-[13px] text-gray-600 dark:text-slate-400">
                        {!single &&
                            t(':selected of :total selected', { selected: selected.length, total: rows.length })}
                    </span>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('Cancel')}
                    </Button>
                    <Button
                        disabled={selected.length === 0}
                        onClick={() =>
                            onLink(
                                selected,
                                rows.filter((r) => selected.includes(r.id)),
                            )
                        }
                    >
                        {single ? t('Choose') : t('Link')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
