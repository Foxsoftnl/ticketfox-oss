import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react';
import { useMemo, useState } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type SortState = { key: string; dir: 'asc' | 'desc' } | null;

/**
 * Sleeprand rechts in een kolomkop: kolom breder/smaller maken. Werkt in elke tabel met class `tf-grid`.
 * Bij de eerste sleepbeweging worden alle kolombreedtes vastgezet (table-layout: fixed), daarna groeit
 * de tabel mee (horizontaal scrollen) in plaats van andere kolommen samen te drukken.
 */
export function ColResizeHandle() {
    const start = (e: React.MouseEvent<HTMLSpanElement>) => {
        e.preventDefault();
        e.stopPropagation();
        const th = e.currentTarget.parentElement as HTMLTableCellElement;
        const table = th.closest('table');
        if (!table) return;
        const ths = Array.from(th.parentElement!.children) as HTMLElement[];
        if (table.style.tableLayout !== 'fixed') {
            const widths = ths.map((t) => t.getBoundingClientRect().width);
            ths.forEach((t, i) => (t.style.width = `${widths[i]}px`));
            table.style.tableLayout = 'fixed';
        }
        const startX = e.clientX;
        const startW = th.getBoundingClientRect().width;
        const sum = () =>
            ths.reduce((n, t) => n + t.getBoundingClientRect().width, 0);
        const move = (ev: MouseEvent) => {
            th.style.width = `${Math.max(32, Math.round(startW + ev.clientX - startX))}px`;
            table.style.width = `${sum()}px`;
            table.style.minWidth = '100%';
        };
        const up = () => {
            window.removeEventListener('mousemove', move);
            window.removeEventListener('mouseup', up);
            document.body.style.cursor = '';
        };
        document.body.style.cursor = 'col-resize';
        window.addEventListener('mousemove', move);
        window.addEventListener('mouseup', up);
    };
    return (
        <span
            onMouseDown={start}
            onClick={(e) => e.stopPropagation()}
            className="tf-col-resize"
            title={t('Drag to adjust the column width')}
        />
    );
}

/** Gewone kolomkop (niet sorteerbaar) met sleeprand. */
export function Th({
    children,
    className,
    style,
    resizable = true,
    ...rest
}: React.ThHTMLAttributes<HTMLTableCellElement> & { resizable?: boolean }) {
    return (
        <th className={className} style={style} {...rest}>
            {children}
            {resizable && <ColResizeHandle />}
        </th>
    );
}

/**
 * Kolomkop waarop je klikt om te sorteren (opnieuw klikken = omdraaien). Gebruik in ALLE tabellen.
 */
export function SortableTh({
    label,
    sortKey,
    sort,
    onSort,
    disabled,
    className,
    style,
    resizeHandle,
}: {
    label: string;
    sortKey: string;
    sort: SortState;
    onSort: (s: SortState) => void;
    disabled?: boolean;
    className?: string;
    style?: React.CSSProperties;
    resizeHandle?: React.ReactNode;
}) {
    const active = sort?.key === sortKey;
    const Icon = active
        ? sort!.dir === 'asc'
            ? ArrowUp
            : ArrowDown
        : ArrowUpDown;

    if (disabled)
        return (
            <th className={className} style={style}>
                {label}
                {resizeHandle ?? <ColResizeHandle />}
            </th>
        );

    return (
        <th
            className={className}
            style={style}
            aria-sort={
                active
                    ? sort!.dir === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none'
            }
        >
            <button
                type="button"
                onClick={() =>
                    onSort({
                        key: sortKey,
                        dir: active && sort!.dir === 'asc' ? 'desc' : 'asc',
                    })
                }
                className={cn(
                    'group inline-flex max-w-full items-center gap-1 truncate font-semibold hover:text-primary',
                    active && 'text-primary',
                )}
                title={t('Sort by :column', { column: label.toLowerCase() })}
            >
                {label}
                <Icon
                    className={cn(
                        'size-3.5',
                        active
                            ? 'opacity-100'
                            : 'opacity-0 group-hover:opacity-50',
                    )}
                />
            </button>
            {resizeHandle ?? <ColResizeHandle />}
        </th>
    );
}

/** Sorteren in de browser (voor lijsten op kaarten, kleine tabellen). Getallen en datums worden slim vergeleken. */
export function useClientSort<T extends Record<string, unknown>>(
    rows: T[],
    initial: SortState = null,
) {
    const [sort, setSort] = useState<SortState>(initial);
    const sorted = useMemo(() => {
        if (!sort) return rows;
        const collator = new Intl.Collator('nl', {
            numeric: true,
            sensitivity: 'base',
        });
        return [...rows].sort((a, b) => {
            const x = a[sort.key];
            const y = b[sort.key];
            if (x == null || x === '') return 1;
            if (y == null || y === '') return -1;
            const r = collator.compare(String(x), String(y));
            return sort.dir === 'asc' ? r : -r;
        });
    }, [rows, sort]);
    return { rows: sorted, sort, setSort };
}
