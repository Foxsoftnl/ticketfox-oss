import {
    ArrowRightLeft,
    AtSign,
    Bell,
    CheckCheck,
    MessageSquare,
    Pencil,
    Settings,
    UserCheck,
    UserMinus,
    Users,
    X,
    Star,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useTabs } from '@/components/operator/tabs';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';

import { intlLocale, t } from '@/lib/i18n';
type Item = {
    id: number;
    type: string;
    title: string;
    body: string | null;
    url: string | null;
    ticket_id: number | null;
    read: boolean;
    actor: string | null;
    at: string;
};
type Prefs = {
    assigned: boolean;
    updated: boolean;
    group: boolean;
    mention: boolean;
    bookmark: boolean;
    browser: boolean;
    /** Instellingen → Takennotificaties: browsernotificaties toegestaan */
    browser_allowed?: boolean;
};

const ICONS: Record<string, typeof Bell> = {
    assigned: UserCheck,
    unassigned: UserMinus,
    group: Users,
    action: MessageSquare,
    updated: Pencil,
    escalated: ArrowRightLeft,
    mention: AtSign,
    bookmark: Star,
};

const xsrf = () =>
    decodeURIComponent(
        document.cookie
            .split('; ')
            .find((c) => c.startsWith('XSRF-TOKEN='))
            ?.split('=')[1] ?? '',
    );
const api = (url: string, method = 'GET', body?: unknown) =>
    fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrf(),
        },
        body: body ? JSON.stringify(body) : undefined,
    }).then((r) => (r.ok ? r.json() : null));

function ago(iso: string) {
    const s = Math.round((Date.now() - new Date(iso).getTime()) / 1000);
    if (s < 60) return t('just now');
    if (s < 3600) return t(':count min ago', { count: Math.floor(s / 60) });
    if (s < 86400) return t(':count hours ago', { count: Math.floor(s / 3600) });
    return new Date(iso).toLocaleDateString(intlLocale(), {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

/**
 * Belletje rechtsboven met notificatiepaneel: Alle / Ongelezen, Alles leegmaken,
 * browsernotificaties en instellingen. Controleert elke 20 s (later live via websockets).
 */
export function NotificationBell() {
    const [open, setOpen] = useState(false);
    const [confirmClear, setConfirmClear] = useState(false);
    const [tab, setTab] = useState<'alle' | 'ongelezen'>('alle');
    const [items, setItems] = useState<Item[]>([]);
    const [unread, setUnread] = useState(0);
    const [prefs, setPrefs] = useState<Prefs | null>(null);
    const [showSettings, setShowSettings] = useState(false);
    const latest = useRef<number | null>(null);
    // Markeringen die nog onderweg zijn: zolang die lopen geen (verouderd) aantal van de server overnemen
    const pending = useRef(0);
    const { tabs, updateMeta } = useTabs();
    const tabsRef = useRef(tabs);
    tabsRef.current = tabs;

    const load = useCallback(
        async (onlyCount = false) => {
            const data = await api(
                `/notificaties?${onlyCount ? 'alleen_aantal=1' : `filter=${tab}`}`,
            );
            if (!data) return;
            if (pending.current === 0) setUnread(data.unread);
            setPrefs(data.preferences);
            if (!onlyCount) setItems(data.items);

            // Nieuwe notificaties sinds vorige keer → browsermelding + 🔔 op open tabbladen van die melding
            if (latest.current !== null && data.latest_id > latest.current) {
                const fresh =
                    (
                        await api('/notificaties?filter=ongelezen')
                    )?.items?.filter(
                        (i: Item) => i.id > (latest.current ?? 0),
                    ) ?? [];
                for (const n of fresh as Item[]) {
                    if (n.ticket_id) {
                        const key = `/meldingen/${n.ticket_id}`;
                        if (tabsRef.current.some((t) => t.key === key))
                            updateMeta(key, { changedElsewhere: true });
                    }
                    if (
                        data.preferences?.browser &&
                        'Notification' in window &&
                        Notification.permission === 'granted' &&
                        // Ook als het venster achter een ander programma staat (telt op macOS vaak nog als zichtbaar)
                        (document.visibilityState !== 'visible' ||
                            !document.hasFocus())
                    ) {
                        const bn = new Notification(n.title, {
                            body: n.body ?? undefined,
                            tag: `tf-${n.id}`,
                        });
                        bn.onclick = () => {
                            window.focus();
                            bn.close();
                            // Aanklikken = gelezen, ook in het belletje
                            pending.current++;
                            setUnread((u) => Math.max(0, u - 1));
                            setItems((list) =>
                                list.map((i) =>
                                    i.id === n.id ? { ...i, read: true } : i,
                                ),
                            );
                            void api(`/notificaties/${n.id}/gelezen`, 'POST')
                                .catch(() => undefined)
                                .finally(() => pending.current--);
                            if (n.url)
                                window.dispatchEvent(
                                    new CustomEvent('tf:open', {
                                        detail: n.url,
                                    }),
                                );
                        };
                    }
                }
            }
            latest.current = data.latest_id;
        },
        [tab, updateMeta],
    );

    useEffect(() => {
        void load(true);
        const t = setInterval(() => void load(!open), 20000);
        return () => clearInterval(t);
    }, [load, open]);

    useEffect(() => {
        if (open) void load(false);
    }, [open, tab, load]);

    // Eerst openen, daarna (op de achtergrond) als gelezen markeren: een trage of mislukte markering mag het openen nooit tegenhouden
    const openItem = (n: Item) => {
        if (n.url) {
            setOpen(false);
            window.dispatchEvent(new CustomEvent('tf:open', { detail: n.url }));
        }
        if (!n.read) {
            setUnread((u) => Math.max(0, u - 1));
            setItems((list) =>
                list.map((i) => (i.id === n.id ? { ...i, read: true } : i)),
            );
            pending.current++;
            void api(`/notificaties/${n.id}/gelezen`, 'POST')
                .catch(() => undefined)
                .finally(() => {
                    pending.current--;
                    if (pending.current === 0) void load(true);
                });
        }
    };

    const remove = (n: Item) => {
        setItems((list) => list.filter((i) => i.id !== n.id));
        if (!n.read) setUnread((u) => Math.max(0, u - 1));
        pending.current++;
        void api(`/notificaties/${n.id}`, 'DELETE')
            .catch(() => undefined)
            .finally(() => {
                pending.current--;
                if (pending.current === 0) void load(true);
            });
    };

    const savePrefs = async (patch: Partial<Prefs>) => {
        if (
            patch.browser &&
            'Notification' in window &&
            Notification.permission !== 'granted'
        ) {
            const p = await Notification.requestPermission();
            if (p !== 'granted') return;
        }
        const data = await api('/notificaties/instellingen', 'PUT', {
            ...prefs,
            ...patch,
        });
        if (data) setPrefs(data.preferences);
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <button
                    type="button"
                    className="relative flex size-9 items-center justify-center rounded-md text-slate-500 hover:bg-slate-300 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-700 dark:hover:text-slate-100"
                    title={t('Notifications')}
                >
                    <Bell className="size-[18px]" />
                    {unread > 0 && (
                        <span className="absolute top-0.5 right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-white">
                            {unread > 99 ? '99+' : unread}
                        </span>
                    )}
                </button>
            </PopoverTrigger>
            <PopoverContent
                align="end"
                sideOffset={6}
                className="flex h-[520px] w-[420px] flex-col p-0"
            >
                <div className="px-4 pt-3">
                    <h2 className="font-bold">Notificaties ({unread})</h2>
                </div>
                <div className="flex items-end gap-1 border-b border-gray-200 px-2 dark:border-slate-700">
                    {(['alle', 'ongelezen'] as const).map((k) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => setTab(k)}
                            className={cn(
                                '-mb-px border-b-2 px-2.5 py-1.5 text-xs font-semibold uppercase',
                                tab === k
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-gray-600 dark:text-slate-400',
                            )}
                        >
                            {k === 'alle' ? t('All') : t('Unread')}
                        </button>
                    ))}
                    <div className="ml-auto flex gap-3 pb-1.5 text-[12px]">
                        {unread > 0 && (
                            <button
                                type="button"
                                className="inline-flex items-center gap-1 text-gray-600 hover:text-primary dark:text-slate-400"
                                onClick={async () => {
                                    await api(
                                        '/notificaties/alles-gelezen',
                                        'POST',
                                    );
                                    void load(false);
                                }}
                            >
                                <CheckCheck className="size-3.5" /> {t('Mark all read')}
                            </button>
                        )}
                        {items.length > 0 && (
                            <button
                                type="button"
                                className={cn(
                                    'rounded px-1',
                                    confirmClear
                                        ? 'bg-red-600 font-semibold text-white'
                                        : 'text-gray-600 hover:text-primary dark:text-slate-400',
                                )}
                                onClick={async () => {
                                    // Eerst bevestigen (per ongeluk klikken als je de bovenste melding wilt openen)
                                    if (!confirmClear) {
                                        setConfirmClear(true);
                                        window.setTimeout(
                                            () => setConfirmClear(false),
                                            3000,
                                        );
                                        return;
                                    }
                                    setConfirmClear(false);
                                    await api('/notificaties', 'DELETE');
                                    void load(false);
                                }}
                            >
                                {confirmClear
                                    ? t('Click again to clear')
                                    : t('Empty everything')}
                            </button>
                        )}
                    </div>
                </div>

                <div className="min-h-0 flex-1 overflow-auto bg-gray-50 dark:bg-slate-900/60">
                    {showSettings && prefs ? (
                        <div className="space-y-2 p-4 text-[13px]">
                            <h3 className="mb-1 font-bold">
                                {t('Send me a notification when…')}
                            </h3>
                            {(
                                [
                                    [
                                        'assigned',
                                        t('a ticket is assigned to me or removed from my name'),
                                    ],
                                    [
                                        'updated',
                                        t('a ticket in my name is updated by someone else'),
                                    ],
                                    [
                                        'group',
                                        t('a new ticket arrives in one of my operator groups'),
                                    ],
                                    [
                                        'mention',
                                        t('someone tags me (@name) in a ticket'),
                                    ],
                                    [
                                        'bookmark',
                                        t('someone updates a card I bookmarked (star)'),
                                    ],
                                ] as const
                            ).map(([k, l]) => (
                                <label
                                    key={k}
                                    className="flex items-center gap-2"
                                >
                                    <Checkbox
                                        checked={prefs[k]}
                                        onCheckedChange={(v) =>
                                            void savePrefs({ [k]: v === true })
                                        }
                                    />{' '}
                                    {l}
                                </label>
                            ))}
                            <button
                                type="button"
                                className="mt-2 text-primary hover:underline"
                                onClick={() => setShowSettings(false)}
                            >
                                {t('Back to notifications')}
                            </button>
                        </div>
                    ) : items.length === 0 ? (
                        <div className="flex h-full flex-col items-center justify-center gap-2 text-gray-400">
                            <Bell className="size-12 opacity-40" />
                            <p className="text-[13px] italic">
                                {t('No new updates')}
                            </p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-gray-200 dark:divide-slate-800">
                            {items.map((n) => {
                                const Icon = ICONS[n.type] ?? Bell;
                                return (
                                    <li key={n.id} className="group relative">
                                        <button
                                            type="button"
                                            title={t('Clear notification')}
                                            onClick={() => remove(n)}
                                            className="absolute top-1.5 right-2 z-10 hidden rounded p-1 text-gray-400 group-hover:block hover:bg-gray-200 hover:text-gray-800 dark:hover:bg-slate-700 dark:hover:text-slate-100"
                                        >
                                            <X className="size-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => openItem(n)}
                                            className={cn(
                                                'flex w-full gap-3 py-2.5 pr-8 pl-4 text-left hover:bg-white dark:hover:bg-slate-800',
                                                !n.read && 'bg-brand-soft',
                                            )}
                                        >
                                            <span
                                                className={cn(
                                                    'mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full',
                                                    n.read
                                                        ? 'bg-gray-200 text-gray-500 dark:bg-slate-700'
                                                        : 'bg-primary text-white',
                                                )}
                                            >
                                                <Icon className="size-3.5" />
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span
                                                    className={cn(
                                                        'block text-[13px]',
                                                        !n.read &&
                                                            'font-semibold',
                                                    )}
                                                >
                                                    {n.title}
                                                </span>
                                                {n.body && (
                                                    <span className="block text-[12px] whitespace-pre-line text-gray-600 dark:text-slate-400">
                                                        {n.body}
                                                    </span>
                                                )}
                                                <span className="mt-0.5 block text-[11px] text-gray-400">
                                                    {ago(n.at)}
                                                </span>
                                            </span>
                                            {!n.read && (
                                                <span className="mt-2 size-2 shrink-0 rounded-full bg-primary" />
                                            )}
                                        </button>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>

                <div className="flex items-center gap-2 border-t border-gray-200 px-4 py-2.5 text-[13px] dark:border-slate-700">
                    {prefs?.browser_allowed !== false && (
                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={!!prefs?.browser}
                                onCheckedChange={(v) =>
                                    void savePrefs({ browser: v === true })
                                }
                            />
                            {t('Browser notifications')}
                        </label>
                    )}
                    <button
                        type="button"
                        onClick={() => setShowSettings(!showSettings)}
                        className="ml-auto inline-flex items-center gap-1.5 rounded-md border border-gray-300 px-2.5 py-1 hover:bg-gray-50 dark:border-slate-700 dark:hover:bg-slate-800"
                    >
                        <Settings className="size-3.5" /> {t('Settings')}
                    </button>
                </div>
            </PopoverContent>
        </Popover>
    );
}
