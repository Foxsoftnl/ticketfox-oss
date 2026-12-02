import { Pencil } from 'lucide-react';
import { useEffect, useState } from 'react';
import { RichEditor, RichText } from '@/components/rich-editor';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/**
 * Verzoek/omschrijving in de gekleurde ballon (zoals op de meldingkaart): nieuwe kaart = direct bewerken,
 * opgeslagen kaart = leesbaar met potlood onderin om te bewerken. Na opslaan (`savedKey` verandert) weer leesbaar.
 */
export function RequestBubble({
    value,
    onChange,
    isNew,
    readOnly,
    kind,
    placeholder,
    minHeight = 120,
    savedKey,
}: {
    value: string;
    onChange: (v: string) => void;
    isNew: boolean;
    readOnly?: boolean;
    kind: 'change' | 'problem' | 'ticket' | 'task';
    placeholder?: string;
    minHeight?: number;
    savedKey?: unknown;
}) {
    const [editing, setEditing] = useState(false);
    useEffect(() => setEditing(false), [savedKey]);
    const bubble = `tf-request tf-request-${kind} rounded-md`;
    if (isNew || editing)
        return (
            <div className={cn(bubble, 'p-2')}>
                <RichEditor
                    value={value}
                    onChange={onChange}
                    minHeight={minHeight}
                    disabled={readOnly}
                    autoFocus={editing}
                    placeholder={placeholder}
                />
            </div>
        );
    return (
        <div className={cn(bubble, 'px-3 py-2 text-[13px]')}>
            {value ? (
                <RichText html={value} />
            ) : (
                <span className="text-gray-500 italic">
                    {t('Nothing filled in yet.')}
                </span>
            )}
            {!readOnly && (
                <div className="mt-1.5 flex justify-end">
                    <button
                        type="button"
                        title={t('Edit')}
                        onClick={() => setEditing(true)}
                        className="flex size-6 items-center justify-center rounded-full bg-white/50 text-gray-500 transition-colors outline-none hover:bg-white dark:bg-slate-900/40 dark:hover:bg-slate-900"
                    >
                        <Pencil className="size-3" />
                    </button>
                </div>
            )}
        </div>
    );
}
