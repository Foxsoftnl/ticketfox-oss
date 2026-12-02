import { Plus, X } from 'lucide-react';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import { Button } from '@/components/ui/button';

import { t } from '@/lib/i18n';
export type Cond = { field: string; op: string; value: string | null };
type Opt = { value: string; label: string };
export type ConditionEditorData = {
    fields: (Opt & { type: string })[];
    operators: Opt[];
    options: Record<string, Opt[]>;
};

const NO_VALUE = ['changed', 'set', 'empty'];

/** Voorwaarden met EN/OF (gebeurtenis, of de ALS-voorwaarde van één gekoppelde mailactie). */
export function ConditionsEditor({
    match,
    conditions,
    onChange,
    editor,
    canWrite,
    intro = t('Trigger occurs if'),
    empty,
}: {
    match: string;
    conditions: Cond[];
    onChange: (match: string, conditions: Cond[]) => void;
    editor: ConditionEditorData;
    canWrite: boolean;
    intro?: string;
    empty: string;
}) {
    const set = (i: number, patch: Partial<Cond>) =>
        onChange(
            match,
            conditions.map((c, j) => (j === i ? { ...c, ...patch } : c)),
        );
    return (
        <div className="space-y-2">
            <div className="flex items-center gap-2">
                <span>{intro}</span>
                <div className="w-80">
                    <ValueOptionComplete
                        value={match}
                        options={[
                            {
                                value: 'all',
                                label: t('All conditions apply (AND)'),
                            },
                            {
                                value: 'any',
                                label: t('One of the conditions applies (OR)'),
                            },
                        ]}
                        onChange={(v) => onChange(v ?? 'all', conditions)}
                    />
                </div>
            </div>
            {conditions.length === 0 && (
                <p className="text-gray-500">{empty}</p>
            )}
            {conditions.map((c, i) => (
                <div
                    key={i}
                    className="grid grid-cols-[30px_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_28px] items-center gap-2"
                >
                    <span className="text-right text-gray-500">
                        {i === 0 ? '' : match === 'any' ? 'of' : 'en'}
                    </span>
                    <ValueOptionComplete
                        value={c.field}
                        options={editor.fields}
                        onChange={(v) =>
                            set(i, { field: v ?? c.field, value: null })
                        }
                    />
                    <ValueOptionComplete
                        value={c.op}
                        options={editor.operators}
                        onChange={(v) => set(i, { op: v ?? 'is' })}
                    />
                    {NO_VALUE.includes(c.op) ? (
                        <span />
                    ) : (
                        <ValueOptionComplete
                            value={c.value ?? ''}
                            options={editor.options[c.field] ?? []}
                            onChange={(v) => set(i, { value: v })}
                        />
                    )}
                    <button
                        type="button"
                        title={t('Delete')}
                        className="text-gray-500 hover:text-red-600"
                        onClick={() =>
                            onChange(
                                match,
                                conditions.filter((_, j) => j !== i),
                            )
                        }
                    >
                        <X className="size-4" />
                    </button>
                </div>
            ))}
            {canWrite && (
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onClick={() =>
                        onChange(match, [
                            ...conditions,
                            { field: 'priority', op: 'is', value: null },
                        ])
                    }
                >
                    <Plus /> {t('Add condition')}
                </Button>
            )}
        </div>
    );
}
