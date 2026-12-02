import { AtSign, FolderOpen, Loader2, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';

import { t } from '@/lib/i18n';
type Opt = { value: number; label: string; parent?: number };
export type AddressRule = {
    address: string;
    line: string | number | null;
    operator_group_id: number | null;
    category_id: number | null;
    subcategory_id: number | null;
    ticket_type_id: number | null;
    impact_id: number | null;
    urgency_id: number | null;
    /** Na verwerken naar deze map; leeg = zoals de mailbox */
    folder?: string | null;
    /** Telt niet mee voor "Te veel mail van één afzender" (bv. monitoring@: bij een storing komen veel meldingen tegelijk) */
    unlimited?: boolean;
};

const sel =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';

const empty: AddressRule = {
    address: '',
    line: null,
    operator_group_id: null,
    category_id: null,
    subcategory_id: null,
    ticket_type_id: null,
    impact_id: null,
    urgency_id: null,
    folder: null,
    unlimited: false,
};

/**
 * Regels per ontvangend adres (aliassen van de mailbox): mail aan dat adres krijgt eigen lijn, groep, categorie,
 * soort, urgentie en impact (bv. storingen@ → urgentie Kritiek). De eerste passende regel telt; leeg = zoals de mailbox.
 */
export function MailAddressRules({
    accountId,
    value,
    groups,
    categories,
    subcategories,
    ticketTypes,
    impacts,
    urgencies,
    errors,
    disabled,
    onChange,
}: {
    /** Mailbox (opgeslagen) om de mappen op te halen */
    accountId?: number | null;
    value: AddressRule[];
    groups: Opt[];
    categories: Opt[];
    subcategories: Opt[];
    ticketTypes: Opt[];
    impacts: Opt[];
    urgencies: Opt[];
    errors?: Record<string, string>;
    disabled?: boolean;
    onChange: (rules: AddressRule[]) => void;
}) {
    const rules = value ?? [];
    // Mappen uit de mailbox om te kiezen (paden zoals "Infra / Monitoring"); een nieuwe naam typen kan ook
    const [folders, setFolders] = useState<string[] | null>(null);
    const [loading, setLoading] = useState(false);
    const [folderError, setFolderError] = useState<string | null>(null);
    const listId = `tf-mailfolders-${accountId ?? 'nieuw'}`;
    const loadFolders = async () => {
        if (!accountId || loading) return;
        setLoading(true);
        setFolderError(null);
        const r = await fetch(`/mailboxen/${accountId}/mappen`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        }).catch(() => null);
        const d = r ? await r.json().catch(() => null) : null;
        setLoading(false);
        if (!r?.ok)
            return setFolderError(
                d?.error ?? t('The folders could not be retrieved.'),
            );
        setFolders(
            ((d?.folders ?? []) as { label: string }[]).map((f) => f.label),
        );
    };
    const patch = (i: number, p: Partial<AddressRule>) =>
        onChange(rules.map((r, j) => (j === i ? { ...r, ...p } : r)));
    const num = (v: string) => (v ? Number(v) : null);

    const pick = (
        i: number,
        key: keyof AddressRule,
        label: string,
        options: Opt[],
        extra?: Partial<AddressRule>,
    ) => (
        <label className="block">
            <span className="mb-0.5 block text-[12px] text-gray-600 dark:text-slate-400">
                {label}
            </span>
            <select
                className={sel}
                disabled={disabled}
                value={(rules[i][key] as number | null) ?? ''}
                onChange={(e) =>
                    patch(i, { [key]: num(e.target.value), ...extra })
                }
            >
                <option value="">—</option>
                {options.map((o) => (
                    <option key={o.value} value={o.value}>
                        {o.label}
                    </option>
                ))}
            </select>
        </label>
    );

    return (
        <div className="space-y-2 text-[13px]">
            <p className="text-gray-600 dark:text-slate-400">
                {t('Mail to a specific address (for example an alias such as outages@) can differ from the default. Only fill in what should be different; empty = default. The address must be in To or CC; the first matching rule counts.')}
            </p>
            {rules.map((r, i) => (
                <div
                    key={i}
                    className="space-y-2 rounded border border-gray-300 p-2 dark:border-slate-600"
                >
                    <div className="flex items-center gap-2">
                        <AtSign className="size-4 shrink-0 text-gray-500" />
                        <input
                            className={sel}
                            type="email"
                            disabled={disabled}
                            value={r.address}
                            onChange={(e) =>
                                patch(i, { address: e.target.value })
                            }
                        />
                        <button
                            type="button"
                            disabled={disabled}
                            title={t('Remove rule')}
                            onClick={() =>
                                onChange(rules.filter((_, j) => j !== i))
                            }
                            className="flex size-7 shrink-0 items-center justify-center rounded text-gray-500 hover:bg-gray-100 hover:text-red-600 dark:hover:bg-slate-800"
                        >
                            <X className="size-4" />
                        </button>
                    </div>
                    {errors?.[`address_rules.${i}.address`] && (
                        <p className="text-red-600">
                            {errors[`address_rules.${i}.address`]}
                        </p>
                    )}
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <label className="block">
                            <span className="mb-0.5 block text-[12px] text-gray-600 dark:text-slate-400">
                                {t('Line')}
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
                        </label>
                        {pick(
                            i,
                            'operator_group_id',
                            t('Operator group'),
                            groups,
                        )}
                        {pick(i, 'category_id', t('Category'), categories, {
                            subcategory_id: null,
                        })}
                        {pick(
                            i,
                            'subcategory_id',
                            t('Subcategory'),
                            subcategories.filter(
                                (s) => s.parent === r.category_id,
                            ),
                        )}
                        {pick(
                            i,
                            'ticket_type_id',
                            t('Ticket type'),
                            ticketTypes,
                        )}
                        {pick(i, 'urgency_id', t('Urgency'), urgencies)}
                        {pick(i, 'impact_id', t('Impact'), impacts)}
                        <label className="col-span-2 block">
                            <span className="mb-0.5 block text-[12px] text-gray-600 dark:text-slate-400">
                                {t('After processing move to folder')}
                            </span>
                            <span className="flex gap-1">
                                <input
                                    className={sel}
                                    list={listId}
                                    placeholder={t('Choose a folder or type a new one; empty = as the mailbox')}
                                    disabled={disabled}
                                    value={r.folder ?? ''}
                                    onFocus={() => {
                                        if (folders === null)
                                            void loadFolders();
                                    }}
                                    onChange={(e) =>
                                        patch(i, {
                                            folder: e.target.value || null,
                                        })
                                    }
                                />
                                {accountId && (
                                    <button
                                        type="button"
                                        title={t('Retrieve folders from the mailbox')}
                                        disabled={disabled || loading}
                                        onClick={() => void loadFolders()}
                                        className="flex size-8 shrink-0 items-center justify-center rounded border border-gray-300 text-gray-600 hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                                    >
                                        {loading ? (
                                            <Loader2 className="size-4 animate-spin" />
                                        ) : (
                                            <FolderOpen className="size-4" />
                                        )}
                                    </button>
                                )}
                            </span>
                        </label>
                    </div>
                    <label className="flex items-start gap-2">
                        <input
                            type="checkbox"
                            className="mt-0.5"
                            disabled={disabled}
                            checked={!!r.unlimited}
                            onChange={(e) =>
                                patch(i, { unlimited: e.target.checked })
                            }
                        />
                        <span>
                            {t('No limit')}
                            <span className="block text-[12px] text-gray-600 dark:text-slate-400">
                                {t('Mail to this address does not count towards "Too much mail from one sender" (Spam prevention). For monitoring: during an outage many tickets arrive at once.')}
                            </span>
                        </span>
                    </label>
                </div>
            ))}
            <datalist id={listId}>
                {(folders ?? []).map((f) => (
                    <option key={f} value={f} />
                ))}
            </datalist>
            {folderError && <p className="text-red-600">{folderError}</p>}
            <Button
                type="button"
                size="sm"
                variant="outline"
                disabled={disabled}
                onClick={() => onChange([...rules, { ...empty }])}
            >
                <Plus /> {t('Add address')}
            </Button>
        </div>
    );
}
