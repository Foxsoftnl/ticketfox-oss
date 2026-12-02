import { router } from '@inertiajs/react';
import { Paperclip, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useConfirm } from '@/components/confirm-dialog';

import { t } from '@/lib/i18n';
export type ResourceAttachment = {
    id: number;
    name: string;
    size: number | null;
    url: string;
    viewable?: boolean;
    category?: string;
};

const size = (n: number | null) =>
    n === null
        ? ''
        : n > 1024 * 1024
          ? `${(n / 1024 / 1024).toFixed(1)} MB`
          : `${Math.max(1, Math.round(n / 1024))} kB`;

/**
 * Bijlagen op een kaart (bv. een contract als pdf): uploaden naar `${base}/${id}/bijlagen`, verwijderen via
 * `${base}/bijlagen/${bijlage}`. Verwijderen vraagt eerst in een venster in het tabblad.
 */
export function ResourceAttachments({
    base,
    id,
    files,
    canWrite,
    categories,
}: {
    base: string;
    id: number;
    files: ResourceAttachment[];
    canWrite: boolean;
    /** Soorten bijlage (bv. Contract, Factuur, Overig): keuze bij uploaden en per bijlage */
    categories?: { value: string; label: string }[];
}) {
    const [busy, setBusy] = useState(false);
    const [category, setCategory] = useState(categories?.[0]?.value ?? '');
    const select =
        'h-6 rounded border border-gray-300 bg-white px-1 text-[12px] dark:border-slate-600 dark:bg-slate-900';
    const { ask, dialog } = useConfirm();
    return (
        <div className="text-[13px]">
            {dialog}
            {canWrite && categories?.length ? (
                <select
                    aria-label={t('Attachment type')}
                    className={`${select} mr-2`}
                    value={category}
                    onChange={(e) => setCategory(e.target.value)}
                >
                    {categories.map((c) => (
                        <option key={c.value} value={c.value}>
                            {c.label}
                        </option>
                    ))}
                </select>
            ) : null}
            {canWrite && (
                <label className="mb-1.5 inline-block cursor-pointer text-primary hover:underline">
                    {busy ? t('Uploading…') : t('Add attachment')}
                    <input
                        type="file"
                        multiple
                        className="hidden"
                        disabled={busy}
                        onChange={(e) => {
                            const list = Array.from(e.target.files ?? []);
                            e.target.value = '';
                            if (!list.length) return;
                            setBusy(true);
                            router.post(
                                `${base}/${id}/bijlagen`,
                                categories?.length
                                    ? { files: list, category_id: category }
                                    : { files: list },
                                {
                                    forceFormData: true,
                                    preserveScroll: true,
                                    onFinish: () => setBusy(false),
                                },
                            );
                        }}
                    />
                </label>
            )}
            {files.length === 0 ? (
                <p className="text-[12px] text-gray-500">{t('No attachments yet.')}</p>
            ) : (
                <ul className="divide-y divide-gray-100 rounded border border-gray-200 dark:divide-slate-800 dark:border-slate-700">
                    {files.map((f) => (
                        <li
                            key={f.id}
                            className="group flex items-center gap-2 px-2 py-1.5"
                        >
                            <Paperclip className="size-3.5 shrink-0 text-gray-400" />
                            <a
                                href={
                                    f.viewable ? `${f.url}?bekijken=1` : f.url
                                }
                                target="_blank"
                                rel="noreferrer"
                                className="min-w-0 flex-1 truncate text-primary hover:underline"
                            >
                                {f.name}
                            </a>
                            {categories?.length ? (
                                canWrite ? (
                                    <select
                                        aria-label={t('Attachment type')}
                                        className={select}
                                        value={f.category ?? ''}
                                        onChange={(e) =>
                                            router.patch(
                                                `${base}/bijlagen/${f.id}`,
                                                { category_id: e.target.value },
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {categories.map((c) => (
                                            <option
                                                key={c.value}
                                                value={c.value}
                                            >
                                                {c.label}
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <span className="shrink-0 text-[11px] text-gray-500">
                                        {categories.find(
                                            (c) => c.value === f.category,
                                        )?.label ?? ''}
                                    </span>
                                )
                            ) : null}
                            <span className="shrink-0 text-[11px] text-gray-500">
                                {size(f.size)}
                            </span>
                            {canWrite && (
                                <button
                                    type="button"
                                    title={t('Delete attachment')}
                                    className="shrink-0 rounded p-0.5 text-gray-400 opacity-0 group-hover:opacity-100 hover:text-red-600"
                                    onClick={async () => {
                                        if (
                                            await ask({
                                                title: t('Delete :name?', { name: f.name }),
                                                confirmLabel: t('Delete'),
                                                destructive: true,
                                            })
                                        )
                                            router.delete(
                                                `${base}/bijlagen/${f.id}`,
                                                { preserveScroll: true },
                                            );
                                    }}
                                >
                                    <Trash2 className="size-3.5" />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
