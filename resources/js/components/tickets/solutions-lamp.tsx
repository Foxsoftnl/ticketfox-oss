import { Lightbulb } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type Solution = {
    id: number;
    name: string;
    description: string | null;
    scope: 'subcategorie' | 'categorie' | 'algemeen';
    fields: Record<string, number | string>;
    request: string | null;
    action: string | null;
    action_internal: boolean;
    asset: { id: number; label: string; sub: string | null } | null;
};

/**
 * Lampje rechts naast "Details": standaardoplossingen voor de gekozen categorie/subcategorie.
 * Geel = er zijn oplossingen; klik → menu, kies → velden, verzoek en actie worden ingevuld.
 */
export function SolutionsLamp({
    category,
    subcategory,
    line,
    disabled,
    onApply,
}: {
    category: number | null;
    subcategory: number | null;
    line: number;
    disabled?: boolean;
    onApply: (s: Solution) => void;
}) {
    const [list, setList] = useState<Solution[]>([]);
    const [open, setOpen] = useState(false);

    useEffect(() => {
        let cancelled = false;
        const qs = new URLSearchParams({ lijn: String(line) });
        if (category) qs.set('categorie', String(category));
        if (subcategory) qs.set('subcategorie', String(subcategory));
        fetch(`/standaardoplossingen/voor-melding?${qs}`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : []))
            .then((l) => !cancelled && setList(l))
            .catch(() => undefined);
        return () => {
            cancelled = true;
        };
    }, [category, subcategory, line]);

    const has = list.length > 0;
    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <button
                    type="button"
                    id="tf-solutions-lamp"
                    tabIndex={-1}
                    disabled={disabled || !has}
                    onClick={(e) => e.stopPropagation()}
                    title={
                        has
                            ? t('Standard solutions (:count)', { count: list.length })
                            : t('No standard solutions for this category')
                    }
                    className={cn(
                        'ml-auto rounded-full p-1',
                        has
                            ? 'text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-950/40'
                            : 'cursor-default text-gray-300 dark:text-slate-600',
                    )}
                >
                    <Lightbulb
                        className={cn('size-4', has && 'fill-amber-200')}
                    />
                </button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-80 p-0">
                <div className="border-b border-gray-200 px-3 py-2 text-[13px] font-bold dark:border-slate-700">
                    {t('Standard solutions')}
                </div>
                <ul className="max-h-80 overflow-y-auto py-1 text-[13px]">
                    {list.map((s) => (
                        <li key={s.id}>
                            <button
                                type="button"
                                className="w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-slate-800"
                                onClick={() => {
                                    setOpen(false);
                                    onApply(s);
                                    void fetch(
                                        `/standaardoplossingen/${s.id}/gebruikt`,
                                        {
                                            method: 'POST',
                                            headers: {
                                                Accept: 'application/json',
                                                'X-XSRF-TOKEN':
                                                    decodeURIComponent(
                                                        document.cookie.match(
                                                            /XSRF-TOKEN=([^;]+)/,
                                                        )?.[1] ?? '',
                                                    ),
                                            },
                                        },
                                    );
                                }}
                            >
                                <div className="font-medium">{s.name}</div>
                                {s.description && (
                                    <div className="line-clamp-2 text-xs text-gray-500">
                                        {s.description}
                                    </div>
                                )}
                            </button>
                        </li>
                    ))}
                </ul>
            </PopoverContent>
        </Popover>
    );
}
