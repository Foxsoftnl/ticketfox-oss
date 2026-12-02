import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';
import { Th } from '@/components/sortable-th';

import { t } from '@/lib/i18n';
type Catalog = Record<
    string,
    {
        label: string;
        items: Record<string, { label: string; actions: string[] }>;
    }
>;
type Value = Record<string, string[]>;

/**
 * Rechtenmatrix: per module een tabel onderdeel × actie, met "Op alles toepassen".
 */
export function PermissionsMatrix({
    catalog,
    actions,
    value,
    onChange,
    disabled,
}: {
    catalog: Catalog;
    actions: Record<string, string>;
    value: Value;
    onChange: (v: Value) => void;
    disabled?: boolean;
}) {
    const [open, setOpen] = useState<Record<string, boolean>>(() =>
        Object.fromEntries(Object.keys(catalog).map((k) => [k, true])),
    );
    const actionKeys = Object.keys(actions);

    const has = (item: string, action: string) =>
        (value[item] ?? []).includes(action);

    const set = (item: string, action: string, on: boolean) => {
        const current = new Set(value[item] ?? []);
        if (on) {
            current.add(action);
            // Schrijven/aanmaken/archiveren/verwijderen zonder lezen is zinloos: lezen gaat mee aan
            if (
                action !== 'read' &&
                catalog &&
                Object.values(catalog).some((m) =>
                    m.items[item]?.actions.includes('read'),
                )
            )
                current.add('read');
        } else {
            current.delete(action);
            if (action === 'read') current.clear();
        }
        const next = { ...value, [item]: [...current] };
        if (!next[item].length) delete next[item];
        onChange(next);
    };

    const setModule = (moduleKey: string, action: string, on: boolean) => {
        let next = { ...value };
        for (const [item, def] of Object.entries(catalog[moduleKey].items)) {
            if (!def.actions.includes(action)) continue;
            const current = new Set(next[item] ?? []);
            if (on) {
                current.add(action);
                if (def.actions.includes('read')) current.add('read');
            } else {
                current.delete(action);
                if (action === 'read') current.clear();
            }
            next = { ...next, [item]: [...current] };
            if (!next[item].length) delete next[item];
        }
        onChange(next);
    };

    return (
        <div className="space-y-3">
            {Object.entries(catalog).map(([moduleKey, mod]) => {
                const items = Object.entries(mod.items);
                const count = items.reduce(
                    (n, [item]) => n + (value[item]?.length ?? 0),
                    0,
                );
                return (
                    <div
                        key={moduleKey}
                        className="overflow-hidden rounded-md border border-gray-300 dark:border-slate-700"
                    >
                        <button
                            type="button"
                            onClick={() =>
                                setOpen({
                                    ...open,
                                    [moduleKey]: !open[moduleKey],
                                })
                            }
                            className="flex w-full items-center gap-2 bg-gray-50 px-4 py-1.5 text-left dark:bg-slate-800/60"
                        >
                            <ChevronDown
                                className={cn(
                                    'size-4 text-gray-500 transition',
                                    !open[moduleKey] && '-rotate-90',
                                )}
                            />
                            <span className="font-semibold">{mod.label}</span>
                            <span className="text-xs text-gray-500 italic">
                                {count
                                    ? t(':count permissions', { count })
                                    : t('No permissions selected')}
                            </span>
                        </button>
                        {open[moduleKey] && (
                            <table className="tf-grid w-full text-[13px]">
                                <thead>
                                    <tr className="border-b border-gray-200 dark:border-slate-700">
                                        <Th className="px-4 py-2 text-left font-semibold">
                                            {t('Apply to all')}
                                        </Th>
                                        {actionKeys.map((a) => {
                                            const applicable = items.filter(
                                                ([, d]) =>
                                                    d.actions.includes(a),
                                            );
                                            const all =
                                                applicable.length > 0 &&
                                                applicable.every(([item]) =>
                                                    has(item, a),
                                                );
                                            return (
                                                <Th
                                                    key={a}
                                                    className="w-28 px-2 py-2 text-center font-semibold"
                                                >
                                                    <div className="mb-1">
                                                        {actions[a]}
                                                    </div>
                                                    {applicable.length > 0 && (
                                                        <Checkbox
                                                            disabled={disabled}
                                                            checked={all}
                                                            onCheckedChange={(
                                                                v,
                                                            ) =>
                                                                setModule(
                                                                    moduleKey,
                                                                    a,
                                                                    v === true,
                                                                )
                                                            }
                                                        />
                                                    )}
                                                </Th>
                                            );
                                        })}
                                    </tr>
                                </thead>
                                <tbody>
                                    {items.map(([item, def]) => (
                                        <tr
                                            key={item}
                                            className="border-b border-gray-100 last:border-0 hover:bg-gray-50 dark:border-slate-800 dark:hover:bg-slate-800/40"
                                        >
                                            <td className="px-4 py-1">
                                                {def.label}
                                            </td>
                                            {actionKeys.map((a) => (
                                                <td
                                                    key={a}
                                                    className="px-2 py-1 text-center"
                                                >
                                                    {def.actions.includes(
                                                        a,
                                                    ) && (
                                                        <Checkbox
                                                            disabled={disabled}
                                                            checked={has(
                                                                item,
                                                                a,
                                                            )}
                                                            onCheckedChange={(
                                                                v,
                                                            ) =>
                                                                set(
                                                                    item,
                                                                    a,
                                                                    v === true,
                                                                )
                                                            }
                                                            aria-label={`${def.label}: ${actions[a]}`}
                                                        />
                                                    )}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </div>
                );
            })}
        </div>
    );
}
