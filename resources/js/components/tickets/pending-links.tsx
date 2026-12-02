import { Link2, Paperclip, X } from 'lucide-react';
import { useRef } from 'react';
import { useState } from 'react';
import { LinkDialog } from '@/components/link-dialog';
import { Button } from '@/components/ui/button';
import { useModules } from '@/lib/modules';

import { t } from '@/lib/i18n';
type Kind = 'personen' | 'middelen' | 'kennisitems';
type Item = { id: number; label: string };
export type Pending = Partial<Record<Kind, Item[]>>;

const TITLES = (): Record<Kind, string> => ({
    personen: t('Persons'),
    middelen: t('Assets (list)'),
    kennisitems: t('Knowledge articles'),
});
const LINK_TITLES = (): Record<Kind, string> => ({
    personen: t('Link persons to this ticket'),
    middelen: t('Link assets to this ticket'),
    kennisitems: t('Link knowledge articles to this ticket'),
});

/**
 * Koppelingen bij een nieuwe melding (nog niet opgeslagen): personen, middelen en kennisitems kiezen en een major
 * melding. Bij opslaan worden ze gekoppeld, net als via het tabblad Koppelingen van een opgeslagen melding.
 */
export function PendingLinks({
    value,
    onChange,
    majors,
    majorId,
    onMajor,
    canPersons,
    canKnowledge,
}: {
    value: Pending;
    onChange: (v: Pending) => void;
    majors: { value: number; label: string }[];
    majorId: number | null;
    onMajor: (id: number | null) => void;
    canPersons: boolean;
    canKnowledge: boolean;
}) {
    const features = useModules();
    const [dialog, setDialog] = useState<Kind | null>(null);
    const kinds = (['personen', 'middelen', 'kennisitems'] as Kind[]).filter(
        (k) =>
            (k !== 'personen' || canPersons) &&
            (k !== 'middelen' || features.assets) &&
            (k !== 'kennisitems' || canKnowledge),
    );

    return (
        <div className="space-y-5 p-6 text-[13px]">
            <p className="text-gray-600 dark:text-slate-400">
                {t('The ticket has not been saved yet. What you choose here is linked when saving.')}
            </p>
            {majors.length > 0 && (
                <section>
                    <h3 className="mb-1.5 text-sm font-bold">{t('Major incident')}</h3>
                    <select
                        value={majorId ?? ''}
                        onChange={(e) =>
                            onMajor(
                                e.target.value ? Number(e.target.value) : null,
                            )
                        }
                        className="h-8 w-full max-w-md rounded border border-gray-300 bg-white px-2 dark:border-slate-700 dark:bg-slate-900"
                    >
                        <option value="">{t('Not linked')}</option>
                        {majors.map((m) => (
                            <option key={m.value} value={m.value}>
                                {m.label}
                            </option>
                        ))}
                    </select>
                </section>
            )}
            {kinds.map((k) => (
                <section key={k}>
                    <div className="mb-1.5 flex items-center gap-3">
                        <h3 className="text-sm font-bold">
                            {TITLES()[k]} ({value[k]?.length ?? 0})
                        </h3>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setDialog(k)}
                        >
                            <Link2 /> {t('Link…')}
                        </Button>
                    </div>
                    {value[k]?.length ? (
                        <ul className="flex flex-wrap gap-1.5">
                            {value[k]!.map((i) => (
                                <li
                                    key={i.id}
                                    className="flex items-center gap-1 rounded border border-gray-300 bg-gray-50 py-0.5 pr-1 pl-2 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    {i.label}
                                    <button
                                        type="button"
                                        aria-label={t('Remove')}
                                        className="rounded p-0.5 text-gray-500 hover:bg-gray-200"
                                        onClick={() =>
                                            onChange({
                                                ...value,
                                                [k]: value[k]!.filter(
                                                    (x) => x.id !== i.id,
                                                ),
                                            })
                                        }
                                    >
                                        <X className="size-3.5" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="text-gray-500 italic">
                            {t('Nothing linked yet.')}
                        </p>
                    )}
                </section>
            ))}
            {dialog && (
                <LinkDialog
                    open
                    onOpenChange={(o) => !o && setDialog(null)}
                    title={LINK_TITLES()[dialog]}
                    resource={dialog}
                    endpoint={
                        dialog === 'middelen'
                            ? '/assets/zoeken'
                            : dialog === 'kennisitems'
                              ? '/kennis/suggesties'
                              : undefined
                    }
                    exclude={(value[dialog] ?? []).map((i) => i.id)}
                    onLink={(ids, rows) => {
                        const added = ids.map((id) => {
                            const r = rows.find((x) => x.id === id);
                            const num = r?.number ? String(r.number) : '';
                            const title = r?.title ? String(r.title) : '';
                            return {
                                id,
                                label:
                                    [num, title !== num ? title : '']
                                        .filter(Boolean)
                                        .join(' ') || `#${id}`,
                            };
                        });
                        onChange({
                            ...value,
                            [dialog]: [...(value[dialog] ?? []), ...added],
                        });
                        setDialog(null);
                    }}
                />
            )}
        </div>
    );
}

/** Bijlagen bij een nieuwe melding: nu kiezen, worden direct na het eerste opslaan toegevoegd. */
export function PendingFiles({
    files,
    onChange,
}: {
    files: File[];
    onChange: (f: File[]) => void;
}) {
    const input = useRef<HTMLInputElement>(null);
    const size = (n: number) =>
        n > 1024 * 1024
            ? `${(n / 1024 / 1024).toFixed(1)} MB`
            : `${Math.max(1, Math.round(n / 1024))} kB`;
    return (
        <div className="space-y-3 p-6 text-[13px]">
            <p className="text-gray-600 dark:text-slate-400">
                {t('The ticket has not been saved yet. Chosen files are added when saving.')}
            </p>
            <Button
                variant="outline"
                size="sm"
                onClick={() => input.current?.click()}
            >
                <Paperclip /> {t('Choose files…')}
            </Button>
            <input
                ref={input}
                type="file"
                multiple
                className="hidden"
                onChange={(e) => {
                    const f = e.target.files;
                    if (f?.length)
                        onChange([...files, ...Array.from(f)].slice(0, 20));
                    e.target.value = '';
                }}
            />
            {files.length > 0 && (
                <ul className="divide-y divide-gray-200 rounded border border-gray-200 dark:divide-slate-700 dark:border-slate-700">
                    {files.map((f, i) => (
                        <li
                            key={i}
                            className="flex items-center gap-2 px-3 py-1.5"
                        >
                            <Paperclip className="size-3.5 text-gray-400" />
                            <span className="min-w-0 flex-1 truncate">
                                {f.name}
                            </span>
                            <span className="text-gray-500">
                                {size(f.size)}
                            </span>
                            <button
                                type="button"
                                aria-label={t('Remove')}
                                onClick={() =>
                                    onChange(files.filter((_, j) => j !== i))
                                }
                                className="rounded p-0.5 text-gray-500 hover:bg-gray-100"
                            >
                                <X className="size-3.5" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
