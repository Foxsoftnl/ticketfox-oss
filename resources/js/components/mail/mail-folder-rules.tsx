import { FolderOpen, Loader2, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';

import { t } from '@/lib/i18n';
type Opt = { value: number; label: string };
export type FolderRule = {
    folder: string;
    label: string;
    line: string | number | null;
    operator_group_id: number | null;
    category_id: number | null;
};

const sel =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';

/**
 * Extra mappen van een mailbox om op te halen, elk met eigen lijn, behandelaarsgroep en categorie
 * (bv. map "Infra" → tweedelijns, Infrabeheer). Mappen kies je uit de mailbox zelf (knop Mappen ophalen).
 */
export function MailFolderRules({
    accountId,
    value,
    groups,
    categories,
    disabled,
    onChange,
}: {
    accountId: number | null;
    value: FolderRule[];
    groups: Opt[];
    categories: Opt[];
    disabled?: boolean;
    onChange: (rules: FolderRule[]) => void;
}) {
    const [folders, setFolders] = useState<
        { value: string; label: string }[] | null
    >(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const rules = value ?? [];
    const patch = (i: number, p: Partial<FolderRule>) =>
        onChange(rules.map((r, j) => (j === i ? { ...r, ...p } : r)));

    const load = async () => {
        if (!accountId) return;
        setBusy(true);
        setError(null);
        const r = await fetch(`/mailboxen/${accountId}/mappen`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        }).catch(() => null);
        const d = r ? await r.json().catch(() => null) : null;
        setBusy(false);
        if (!r?.ok)
            return setError(
                d?.error ?? t('The folders could not be retrieved.'),
            );
        setFolders(d.folders ?? []);
    };
    const free = (folders ?? []).filter(
        (f) => !rules.some((r) => r.folder === f.value),
    );

    return (
        <div className="space-y-2 text-[13px]">
            <p className="text-gray-600 dark:text-slate-400">
                {t('Besides the folder above you can retrieve more folders, each with its own line, operator group and category. Empty = as with New tickets.')}
            </p>
            {rules.length > 0 && (
                <div className="overflow-hidden rounded border border-gray-300 dark:border-slate-600">
                    <div className="grid grid-cols-[minmax(0,1.4fr)_110px_minmax(0,1fr)_minmax(0,1fr)_32px] gap-2 bg-gray-100 px-2 py-1.5 text-[12px] font-semibold text-gray-600 dark:bg-slate-800 dark:text-slate-300">
                        <span>{t('Folder')}</span>
                        <span>{t('Line')}</span>
                        <span>{t('Operator group')}</span>
                        <span>{t('Category')}</span>
                        <span />
                    </div>
                    {rules.map((r, i) => (
                        <div
                            key={r.folder}
                            className="grid grid-cols-[minmax(0,1.4fr)_110px_minmax(0,1fr)_minmax(0,1fr)_32px] items-center gap-2 border-t border-gray-200 px-2 py-1.5 dark:border-slate-700"
                        >
                            <span className="flex min-w-0 items-center gap-1.5">
                                <FolderOpen className="size-3.5 shrink-0 text-gray-500" />
                                <span className="truncate" title={r.label}>
                                    {r.label || r.folder}
                                </span>
                            </span>
                            <select
                                className={sel}
                                disabled={disabled}
                                value={r.line ? String(r.line) : ''}
                                onChange={(e) =>
                                    patch(i, { line: e.target.value || null })
                                }
                            >
                                <option value="">—</option>
                                <option value="1">{t('First-line')}</option>
                                <option value="2">{t('Second-line')}</option>
                            </select>
                            <select
                                className={sel}
                                disabled={disabled}
                                value={r.operator_group_id ?? ''}
                                onChange={(e) =>
                                    patch(i, {
                                        operator_group_id: e.target.value
                                            ? Number(e.target.value)
                                            : null,
                                    })
                                }
                            >
                                <option value="">—</option>
                                {groups.map((g) => (
                                    <option key={g.value} value={g.value}>
                                        {g.label}
                                    </option>
                                ))}
                            </select>
                            <select
                                className={sel}
                                disabled={disabled}
                                value={r.category_id ?? ''}
                                onChange={(e) =>
                                    patch(i, {
                                        category_id: e.target.value
                                            ? Number(e.target.value)
                                            : null,
                                    })
                                }
                            >
                                <option value="">—</option>
                                {categories.map((c) => (
                                    <option key={c.value} value={c.value}>
                                        {c.label}
                                    </option>
                                ))}
                            </select>
                            <button
                                type="button"
                                disabled={disabled}
                                title={t('Remove folder')}
                                onClick={() =>
                                    onChange(rules.filter((_, j) => j !== i))
                                }
                                className="flex size-7 items-center justify-center rounded text-gray-500 hover:bg-gray-100 hover:text-red-600 dark:hover:bg-slate-800"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                    ))}
                </div>
            )}
            {!accountId ? (
                <p className="text-gray-500">
                    {t('Save the mailbox first; then you can retrieve the folders.')}
                </p>
            ) : folders === null ? (
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={busy || disabled}
                    onClick={() => void load()}
                >
                    {busy ? (
                        <Loader2 className="animate-spin" />
                    ) : (
                        <FolderOpen />
                    )}
                    {t('Retrieve folders')}
                </Button>
            ) : (
                <div className="flex items-center gap-2">
                    <Plus className="size-4 text-gray-500" />
                    <select
                        className={sel}
                        disabled={disabled || free.length === 0}
                        value=""
                        onChange={(e) => {
                            const f = free.find(
                                (x) => x.value === e.target.value,
                            );
                            if (f)
                                onChange([
                                    ...rules,
                                    {
                                        folder: f.value,
                                        label: f.label,
                                        line: null,
                                        operator_group_id: null,
                                        category_id: null,
                                    },
                                ]);
                        }}
                    >
                        <option value="">
                            {free.length
                                ? t('Add folder…')
                                : t('All folders have already been chosen')}
                        </option>
                        {free.map((f) => (
                            <option key={f.value} value={f.value}>
                                {f.label}
                            </option>
                        ))}
                    </select>
                </div>
            )}
            {error && <p className="text-red-600">{error}</p>}
        </div>
    );
}
