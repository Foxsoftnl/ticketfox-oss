import { usePage } from '@inertiajs/react';
import { History, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { OperatorIcon } from '@/components/operator/icons';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { clearRecent, readRecent, setRecentOwner } from '@/lib/recent-cards';
import type { RecentCard } from '@/lib/recent-cards';
import { moduleOfUrl, useModules } from '@/lib/modules';

import { intlLocale, t } from '@/lib/i18n';
const KINDS = (): [RegExp, string][] => [
    [/^\/meldingen\//, t('Ticket')],
    [/^\/problemen\//, t('Problem')],
    [/^\/wijzigingen\//, t('Change')],
    [/^\/activiteiten\//, t('Change activity')],
    [/^\/afspraken\//, t('Appointment')],
    [/^\/(kennis|nieuws)\//, t('Knowledge article')],
    [/^\/assets\//, t('Asset')],
    [/^\/personen\//, t('Person')],
    [/^\/persoonsgroepen\//, t('Person group')],
    [/^\/organisaties\//, t('Organisation')],
    [/^\/vestigingen\//, t('Site')],
    [/^\/behandelaars\//, t('Operator')],
];
const kindOf = (url: string) =>
    KINDS().find(([r]) => r.test(url))?.[1] ?? t('Card');
/** "26 11 23 025 Printer stuk" / "P2611 001 …" / "KI 0001 …" → nummer en omschrijving apart. */
const split = (title: string) => {
    const m = title.match(
        /^(\d{2} \d{2} \d{2} \d{3}|[A-Z]{1,2}\d{4} \d{3,4}|KI \d+)\s+(.*)$/,
    );
    return m ? { number: m[1], text: m[2] } : { number: '', text: title };
};

const ago = (ts: number) => {
    const m = Math.round((Date.now() - ts) / 60000);
    if (m < 1) return t('just now');
    if (m < 60) return t(':count min ago', { count: m });
    const h = Math.round(m / 60);
    if (h < 24) return t(':count hours ago', { count: h });
    return new Date(ts).toLocaleDateString(intlLocale(), {
        day: 'numeric',
        month: 'short',
    });
};

/** Knop rechtsboven (naast de notificaties): recent bekeken kaarten. */
export function RecentCards() {
    const { auth, tenant } = usePage<{
        auth?: { user?: { id: number } };
        tenant?: { id: string };
    }>().props;
    setRecentOwner(`${tenant?.id ?? ''}:${auth?.user?.id ?? ''}`);
    // Instellingen → Functies: kaarten van uitgeschakelde functies niet tonen
    const features = useModules();
    const [all, setItems] = useState<RecentCard[]>(() => readRecent());
    const items = all.filter((c) => {
        const m = moduleOfUrl(c.url);
        return !m || features[m];
    });
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const update = () => setItems(readRecent());
        window.addEventListener('tf:recent', update);
        window.addEventListener('storage', update);
        return () => {
            window.removeEventListener('tf:recent', update);
            window.removeEventListener('storage', update);
        };
    }, []);

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <button
                    type="button"
                    title={t('Recently viewed cards')}
                    className="flex size-9 items-center justify-center rounded-full text-gray-600 hover:bg-gray-200/70 dark:text-slate-300 dark:hover:bg-slate-700"
                >
                    <History className="size-5" />
                </button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-96 p-0">
                <div className="flex items-center border-b border-gray-200 px-3 py-2 dark:border-slate-700">
                    <h3 className="text-sm font-bold">{t('Recently viewed')}</h3>
                    {items.length > 0 && (
                        <button
                            type="button"
                            onClick={clearRecent}
                            className="ml-auto text-[12px] text-gray-500 hover:text-primary"
                        >
                            {t('Clear the list')}
                        </button>
                    )}
                </div>
                <ul className="max-h-[60vh] overflow-auto py-1 text-[13px]">
                    {items.length === 0 && (
                        <li className="px-3 py-4 text-center text-gray-500">
                            {t('No cards viewed yet.')}
                        </li>
                    )}
                    {items.map((c) => (
                        <li key={c.url}>
                            <button
                                type="button"
                                onClick={() => {
                                    setOpen(false);
                                    window.dispatchEvent(
                                        new CustomEvent('tf:open', {
                                            detail: c.url,
                                        }),
                                    );
                                }}
                                className="flex w-full items-center gap-2.5 px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-slate-800"
                            >
                                <OperatorIcon
                                    name={c.icon ?? 'file'}
                                    className="size-4 shrink-0 text-primary"
                                />
                                <span className="min-w-0 flex-1">
                                    <span className="block text-[11px] text-gray-500">
                                        {kindOf(c.url)}
                                        {split(c.title).number && (
                                            <b className="ml-1 font-semibold text-primary">
                                                {split(c.title).number}
                                            </b>
                                        )}
                                    </span>
                                    <span className="line-clamp-2 font-medium">
                                        {split(c.title).text}
                                    </span>
                                    {c.subtitle &&
                                        c.subtitle !== kindOf(c.url) && (
                                            <span className="block truncate text-[12px] text-gray-500">
                                                {c.subtitle}
                                            </span>
                                        )}
                                </span>
                                <span className="shrink-0 text-[11px] text-gray-400">
                                    {ago(c.at)}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            </PopoverContent>
        </Popover>
    );
}
