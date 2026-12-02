import { router, usePage } from '@inertiajs/react';
import { Check, Pencil } from 'lucide-react';
import { useEffect, useState } from 'react';
import { RichEditor, RichText } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
const plain = (html: string) =>
    html
        .replace(/<[^>]*>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

/**
 * Standaardteksten (stempelknop in de editor): 9 persoonlijke teksten; kiezen (pijltjes/cijfer),
 * bekijken, bewerken, invoegen.
 */
export function StandardTextsDialog({
    open,
    onOpenChange,
    onInsert,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    onInsert: (html: string) => void;
}) {
    const saved =
        usePage<{ preferences?: { standard_texts?: string[] } | null }>().props
            .preferences?.standard_texts ?? [];
    const [texts, setTexts] = useState<string[]>(() =>
        Array.from({ length: 9 }, (_, i) => saved[i] ?? ''),
    );
    const [sel, setSel] = useState(0);
    const [editing, setEditing] = useState(false);
    const [draft, setDraft] = useState('');
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        if (open) {
            setTexts(Array.from({ length: 9 }, (_, i) => saved[i] ?? ''));
            setEditing(false);
            const first = saved.findIndex((t) => plain(t ?? '') !== '');
            setSel(first >= 0 ? first : 0);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const current = texts[sel] ?? '';
    const insert = () => {
        if (!plain(current) && !current.includes('<img')) return;
        onInsert(current);
        onOpenChange(false);
    };
    const save = () => {
        const next = texts.map((t, i) => (i === sel ? draft : t));
        setBusy(true);
        router.patch(
            '/settings/preferences',
            { standard_texts: next },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setTexts(next);
                    setEditing(false);
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="gap-0 p-0 sm:max-w-4xl"
                onKeyDown={(e) => {
                    if (editing) return;
                    if (e.key === 'ArrowDown')
                        (e.preventDefault(), setSel((s) => Math.min(8, s + 1)));
                    if (e.key === 'ArrowUp')
                        (e.preventDefault(), setSel((s) => Math.max(0, s - 1)));
                    if (/^[1-9]$/.test(e.key)) setSel(Number(e.key) - 1);
                    if (e.key === 'Enter') (e.preventDefault(), insert());
                }}
            >
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {t('Standard texts')}
                    </DialogTitle>
                </DialogHeader>
                <div className="grid min-h-[360px] grid-cols-[minmax(0,320px)_minmax(0,1fr)] gap-5 px-5 py-4 text-[13px]">
                    <ul className="space-y-0.5 overflow-auto rounded border border-gray-200 p-1 dark:border-slate-700">
                        {texts.map((text, i) => {
                            const label = plain(text);
                            return (
                                <li key={i}>
                                    <button
                                        type="button"
                                        onClick={() => (
                                            setSel(i),
                                            setEditing(false)
                                        )}
                                        onDoubleClick={() => (
                                            setSel(i),
                                            insert()
                                        )}
                                        className={cn(
                                            'flex w-full items-center gap-2 rounded px-2 py-1.5 text-left',
                                            sel === i
                                                ? 'bg-brand-soft font-medium'
                                                : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                                        )}
                                    >
                                        <span className="w-4 shrink-0 text-primary">
                                            {sel === i && (
                                                <Check className="size-3.5" />
                                            )}
                                        </span>
                                        <span className="w-4 shrink-0 text-gray-500 tabular-nums">
                                            {i + 1}.
                                        </span>
                                        <span
                                            className={cn(
                                                'min-w-0 flex-1 truncate',
                                                !label &&
                                                    'text-gray-400 italic',
                                            )}
                                        >
                                            {label || t('Empty standard text')}
                                        </span>
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                    <div className="flex min-w-0 flex-col">
                        <h3 className="mb-2 font-semibold">
                            Standaardtekst {sel + 1}
                        </h3>
                        {editing ? (
                            <RichEditor
                                portal
                                value={draft}
                                onChange={setDraft}
                                minHeight={220}
                                autoFocus
                            />
                        ) : current ? (
                            <div className="min-h-0 flex-1 overflow-auto">
                                <RichText html={current} />
                            </div>
                        ) : (
                            <p className="text-gray-500">
                                {t('Still empty. Click Edit to create a text you use often.')}
                            </p>
                        )}
                        <div className="mt-3">
                            {editing ? (
                                <span className="flex gap-2">
                                    <Button
                                        size="sm"
                                        disabled={busy}
                                        onClick={save}
                                    >
                                        {t('Save')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setEditing(false)}
                                    >
                                        {t('Cancel')}
                                    </Button>
                                </span>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => (
                                        setDraft(current),
                                        setEditing(true)
                                    )}
                                    className="inline-flex items-center gap-1.5 text-primary hover:underline"
                                >
                                    <Pencil className="size-3.5" /> {t('Edit')}
                                </button>
                            )}
                        </div>
                    </div>
                </div>
                <DialogFooter className="border-t border-gray-200 px-5 py-3 dark:border-slate-700">
                    <Button
                        disabled={editing || !plain(current)}
                        onClick={insert}
                    >
                        {t('Insert')}
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('Cancel')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
