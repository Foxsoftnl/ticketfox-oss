import { useSystemActions } from '@/hooks/use-system-actions';
import { router, usePage } from '@inertiajs/react';
import {
    Rows3,
    BellRing,
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    Keyboard,
    Loader2,
    LogOut,
    Moon,
    Pencil,
    Settings,
    Sun,
    X,
    Eye,
    EyeOff,
    ListX,
} from 'lucide-react';
import {
    cloneElement,
    isValidElement,
    useEffect,
    useRef,
    useState,
} from 'react';
import { toast } from 'sonner';
import { OperatorIcon } from '@/components/operator/icons';
import { OperatorRail } from '@/components/operator/rail';
import {
    CardPresence,
    EditConflicts,
    LiveUpdates,
    TabBars,
} from '@/components/operator/live-updates';
import { NotificationBell } from '@/components/operator/notification-bell';
import { RecentCards } from '@/components/operator/recent-cards';
import { SearchPalette } from '@/components/operator/search-palette';
import { TabErrorBoundary } from '@/components/operator/tab-error-boundary';
import { DevErrorPanel, useDevError } from '@/components/operator/dev-error';
import {
    HOME_KEY,
    TabKeyProvider,
    TabsProvider,
    type Tab,
    tabKeyFor,
    useTabs,
} from '@/components/operator/tabs';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/hooks/use-appearance';
import { useCompactMode } from '@/hooks/use-compact-mode';
import { useShortcut } from '@/hooks/use-shortcut';
import { TabModalScope } from '@/components/tab-modal-scope';
import { useConfirm } from '@/components/confirm-dialog';
import { cn } from '@/lib/utils';
import { MaintenanceBanner } from '@/components/operator/maintenance';

import { intlLocale, t } from '@/lib/i18n';
type SharedProps = {
    auth: { user: { id: number; name: string; email: string } };
    preferences: {
        workspace?: {
            tabs: Tab[];
            active: string | null;
            saved_at: string;
        } | null;
    } | null;
    tenant: { id: string; name: string } | null;
    flash: {
        success?: string | null;
        error?: string | null;
        replaced_tab?: string | null;
    };
};

/** Adresbalk altijd neutraal: /werkplek. De echte route zit in de Inertia-state. */
let currentPageUrl =
    typeof window !== 'undefined'
        ? window.location.pathname + window.location.search
        : '/dashboard';

function useNeutralAddress() {
    const { url } = usePage();
    currentPageUrl = url;
    // Na elke paginawissel (ook na herstel/replace) het adres weer neutraal maken
    // Elke adreswijziging direct als /werkplek wegschrijven (de echte route zit in de history-state van Inertia),
    // zodat de adresbalk nooit even de echte route laat zien bij wisselen/sluiten van tabbladen.
    useEffect(() => {
        const origPush = window.history.pushState.bind(window.history);
        const origReplace = window.history.replaceState.bind(window.history);
        window.history.pushState = (state, title) =>
            origPush(state, title, '/werkplek');
        window.history.replaceState = (state, title) =>
            origReplace(state, title, '/werkplek');
        if (window.location.pathname !== '/werkplek')
            origReplace(window.history.state, '', '/werkplek');
        return () => {
            window.history.pushState = origPush;
            window.history.replaceState = origReplace;
        };
    }, []);
    useEffect(() => {
        const t = setTimeout(() => {
            if (window.location.pathname !== '/werkplek')
                window.history.replaceState(
                    window.history.state,
                    '',
                    '/werkplek',
                );
        }, 30);
        return () => clearTimeout(t);
    }, [url]);
    useEffect(() => {
        const neutralize = () =>
            setTimeout(() => {
                if (window.location.pathname !== '/werkplek')
                    window.history.replaceState(
                        window.history.state,
                        '',
                        '/werkplek',
                    );
            }, 0);
        neutralize();
        const offNavigate = router.on('navigate', (e) => {
            currentPageUrl = e.detail.page.url;
            neutralize();
        });
        // Server laten weten op welke pagina we écht zijn (voor redirect()->back())
        const offBefore = router.on('before', (e) => {
            e.detail.visit.headers = {
                ...e.detail.visit.headers,
                'X-TF-Page': currentPageUrl,
            };
        });
        return () => {
            offNavigate();
            offBefore();
        };
    }, []);
}

export default function OperatorLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    useNeutralAddress();
    const { url, props } = usePage<SharedProps>();
    const storageKey = `tf:tabs:${props.tenant?.id}:${props.auth.user?.id}`;

    return (
        <TabsProvider
            storageKey={storageKey}
            currentUrl={url}
            replacedTab={props.flash?.replaced_tab}
        >
            <Shell>{children}</Shell>
        </TabsProvider>
    );
}

/* -------------------------------------------------------------------------- */

export const shortcuts = (): [string, string][] => [
    ['Ctrl+Q', t('Close active card/tab')],
    ['Alt+T', t('Reopen closed tab')],
    ['Ctrl+1 … Ctrl+9', t('Go to tab 1 to 9')],
    ['Ctrl+0 / Alt+H', t('Go to Home')],
    [t('Ctrl+PageUp / Ctrl+PageDown or Alt+← / Alt+→'), t('Previous / next tab')],
    ['Ctrl+S', t('Save')],
    [t('Ctrl+Space or /'), t('Open and close search (everywhere)')],
    ['Ctrl+K', t('Expand/collapse knowledge articles (on a ticket)')],
    ['Ctrl+F', t('Search in the current list')],
    ['Ctrl+N', t('New card (in a list)')],
    ['Ctrl+D', t('Dark mode on/off')],
    ['?', t('This keyboard shortcuts overview')],
];

function Shell({ children }: { children: React.ReactNode }) {
    const { url, props } = usePage<SharedProps>();
    const {
        tabs,
        activeKey,
        activate,
        closeActive,
        reopenClosed,
        pendingKey,
        switchingKey,
    } = useTabs();

    // Geen laadbalk bovenin in de werkruimte: het tabblad toont zelf dat het laadt
    useEffect(() => {
        document.body.classList.add('tf-operator');
        return () => document.body.classList.remove('tf-operator');
    }, []);
    const [helpOpen, setHelpOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const acceptance = (
        props as {
            tenant?: {
                acceptance?: {
                    refreshed_at: string | null;
                    own_color?: boolean;
                } | null;
            } | null;
        }
    ).tenant?.acceptance;

    // Elementen van alle geopende tabs bewaren → blijven gemount (keep-alive)
    const elements = useRef(new Map<string, React.ReactNode>());
    const currentKey = tabKeyFor(url);

    // Elk tabblad houdt een vaste React-sleutel. Inertia geeft de pagina na opslaan (zonder preserveState) een
    // nieuwe sleutel; zonder dit werd een ander, half ingevuld tabblad bij terugwisselen opnieuw opgebouwd en was
    // de invoer weg. Nu krijgt alleen het tabblad wáár opgeslagen/ververst wordt een nieuwe sleutel.
    const renderKeys = useRef(new Map<string, React.Key>());
    const lastRendered = useRef<{
        tab: string;
        pageKey: React.Key | null;
    } | null>(null);
    const pageKey = isValidElement(children) ? children.key : null;
    if (
        !renderKeys.current.has(currentKey) ||
        // Nieuwe paginasleutel terwijl we in dít tabblad bleven = hier opgeslagen/ververst → opnieuw opbouwen
        (lastRendered.current?.tab === currentKey &&
            lastRendered.current.pageKey !== pageKey)
    ) {
        renderKeys.current.set(currentKey, pageKey ?? currentKey);
    }
    lastRendered.current = { tab: currentKey, pageKey };
    elements.current.set(
        currentKey,
        isValidElement(children)
            ? cloneElement(children, {
                  key: renderKeys.current.get(currentKey),
              })
            : children,
    );
    // Wisselen naar een al geopend (en geladen) tabblad: dat meteen tonen, het verversen loopt op de achtergrond
    const shownKey =
        switchingKey && elements.current.has(switchingKey)
            ? switchingKey
            : currentKey;
    for (const key of elements.current.keys()) {
        if (!tabs.some((t) => t.key === key) && key !== currentKey) {
            elements.current.delete(key);
            renderKeys.current.delete(key);
        }
    }

    const { error: devError, clear: clearDevError } = useDevError();
    const { ask: askNotice, dialog: noticeDialog } = useConfirm();
    useEffect(() => {
        if (props.flash?.success) toast.success(props.flash.success);
        if (props.flash?.error) toast.error(props.flash.error);
        // Belangrijke uitkomst of fout: venster met uitleg en Sluiten in plaats van een melding onderin
        const n = (
            props.flash as { notice?: { title: string; message?: string } }
        )?.notice;
        if (n)
            void askNotice({
                title: n.title,
                message: n.message ? (
                    <p className="whitespace-pre-line">{n.message}</p>
                ) : undefined,
                confirmLabel: t('Close'),
                notice: true,
            });
    }, [props.flash, askNotice]);

    // Actiebeheer: na opslaan opent de mail in een eigen tabblad, of eerst de vraag of hij weg moet
    const { ask: askMail, dialog: mailDialog } = useConfirm();
    const mailReview = (
        props as {
            mailReview?: {
                ticket_id: number;
                action_id: number;
                event: string;
                ask?: boolean;
                name?: string;
                number?: string;
            }[];
        }
    ).mailReview;
    useEffect(() => {
        if (!mailReview?.length) return;
        void (async () => {
            for (const m of mailReview) {
                if (
                    m.ask &&
                    !(await askMail({
                        title: t('Send :name?', { name: (m.name ?? t('Email')).split(' → ')[0] }),
                        message: (
                            <p>
                                {t('Ticket :number (:event). The email opens as a tab, where you can still edit it.', { number: m.number, event: m.event })}
                            </p>
                        ),
                        confirmLabel: t('Compose'),
                        cancelLabel: t('Do not send'),
                    }))
                )
                    continue;
                window.dispatchEvent(
                    new CustomEvent('tf:open', {
                        detail: `/meldingen/${m.ticket_id}/mail/opstellen?actie=${m.action_id}&reden=${encodeURIComponent(t('Trigger: :event', { event: m.event }))}`,
                    }),
                );
            }
        })();
    }, [mailReview, askMail]);
    const openTabs = (props as { openTabs?: string[] }).openTabs;
    useEffect(() => {
        for (const url of openTabs ?? [])
            window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
    }, [openTabs]);

    // Sneltoetsen
    useShortcut('ctrl+q', () => closeActive());
    // Alt+T: gesloten tabblad terughalen (Ctrl+T is van de browser)
    useShortcut('alt+t', () => reopenClosed());
    // Ctrl+0 en Alt+H: naar Start (home/dashboard)
    useShortcut(['ctrl+0', 'alt+h'], () => activate(HOME_KEY));
    useShortcut(
        [
            'ctrl+1',
            'ctrl+2',
            'ctrl+3',
            'ctrl+4',
            'ctrl+5',
            'ctrl+6',
            'ctrl+7',
            'ctrl+8',
            'ctrl+9',
        ],
        (e) => {
            const n = Number(e.code.replace('Digit', ''));
            const tab = tabs[n];
            if (tab) activate(tab.key);
        },
    );
    useShortcut(['ctrl+pageup', 'ctrl+pagedown'], (e) => {
        const i = tabs.findIndex((t) => t.key === activeKey);
        const next =
            tabs[
                (i + (e.key === 'PageUp' ? -1 : 1) + tabs.length) % tabs.length
            ];
        activate(next.key);
    });
    // Alt+← / Alt+→: vorig / volgend tabblad (niet in een tekstveld: daar springt Alt+pijl per woord)
    useShortcut(
        ['alt+arrowleft', 'alt+arrowright'],
        (e) => {
            const i = tabs.findIndex((t) => t.key === activeKey);
            const next =
                tabs[
                    (i + (e.key === 'ArrowLeft' ? -1 : 1) + tabs.length) %
                        tabs.length
                ];
            activate(next.key);
        },
        { allowInInputs: false },
    );
    useShortcut(['shift+?', '?'], () => setHelpOpen(true), {
        allowInInputs: false,
    });
    // Ctrl+Spatie / Alt+Spatie: zoeken openen en weer sluiten
    useShortcut('ctrl+space', () => setSearchOpen((o) => !o));
    useShortcut('/', () => setSearchOpen(true), { allowInInputs: false });
    const { resolvedAppearance, updateAppearance } = useAppearance();
    useShortcut('ctrl+d', () =>
        updateAppearance(resolvedAppearance === 'dark' ? 'light' : 'dark'),
    );

    return (
        <div className="flex h-svh overflow-hidden bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
            <OperatorRail
                onShowShortcuts={() => setHelpOpen(true)}
                onSearch={() => setSearchOpen(true)}
            />
            <SearchPalette open={searchOpen} onOpenChange={setSearchOpen} />
            {noticeDialog}
            {mailDialog}

            <div className="flex min-w-0 flex-1 flex-col">
                <MaintenanceBanner />
                {/* Acceptatie met een eigen kleur is al herkenbaar: dan geen balk */}
                {acceptance && !acceptance.own_color && (
                    <div className="flex h-6 shrink-0 items-center justify-center gap-2 border-b border-slate-300 bg-slate-200 text-[12px] text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <span className="font-semibold">
                            {t('Acceptance environment')}
                        </span>
                        {acceptance.refreshed_at &&
                            ` · ${t('production data from :date', { date: new Date(acceptance.refreshed_at).toLocaleString(intlLocale(), { dateStyle: 'short', timeStyle: 'short' }) })}`}
                    </div>
                )}
                {/* Tabbladenbalk */}
                <header className="flex h-12 shrink-0 items-stretch border-b border-gray-400 bg-[#c9cbcf] dark:border-slate-700 dark:bg-slate-950">
                    <TabStrip />
                    <div className="flex items-center gap-1 px-3">
                        <RecentCards />
                        <NotificationBell />
                        <UserMenu
                            name={props.auth.user?.name ?? ''}
                            email={props.auth.user?.email ?? ''}
                            onShowShortcuts={() => setHelpOpen(true)}
                        />
                    </div>
                </header>

                <LiveUpdates />
                <EditConflicts />
                <CardPresence />

                {/* Inhoud: alle tabs gemount, alleen actieve zichtbaar */}
                <div className="tf-work relative min-h-0 flex-1">
                    {/* Laadscherm alleen voor een tabblad dat nog niet geladen is (nieuw of na verversen nog niet bezocht) */}
                    {((pendingKey && pendingKey !== activeKey) ||
                        (switchingKey &&
                            !elements.current.has(switchingKey))) && (
                        <TabLoading />
                    )}
                    {[...elements.current.entries()].map(([key, element]) => (
                        // Per tab een eigen laag voor vensters (vensters horen bij het tabblad)
                        <TabModalScope key={key} active={key === shownKey}>
                            {(layer) => (
                                <div
                                    className={cn(
                                        // isolate: eigen laag per tabblad, zodat het laadscherm er volledig overheen ligt
                                        // (anders kwamen de vaste kop en het Kennisitems-balkje er even doorheen)
                                        'absolute inset-0 isolate',
                                        key !== shownKey && 'hidden',
                                    )}
                                >
                                    {/* Balken van dit tabblad bovenaan (scrollen niet mee), daaronder de inhoud */}
                                    <div className="absolute inset-0 flex flex-col">
                                        <TabBars tabKey={key} />
                                        <div className="relative min-h-0 flex-1">
                                            <div className="absolute inset-0 overflow-auto bg-white dark:bg-slate-950">
                                                <TabKeyProvider tabKey={key}>
                                                    <TabErrorBoundary>
                                                        {element}
                                                    </TabErrorBoundary>
                                                </TabKeyProvider>
                                            </div>
                                        </div>
                                    </div>
                                    {layer}
                                </div>
                            )}
                        </TabModalScope>
                    ))}
                    {devError && (
                        <DevErrorPanel
                            error={devError}
                            onClose={clearDevError}
                        />
                    )}
                </div>
            </div>

            <Dialog open={helpOpen} onOpenChange={setHelpOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('Keyboard shortcuts')}</DialogTitle>
                    </DialogHeader>
                    <p className="-mt-2 text-sm text-slate-500 dark:text-slate-400">
                        {t('All keyboard shortcuts work with Ctrl and with Alt (useful when the browser uses a Ctrl combination itself).')}
                    </p>
                    <dl className="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                        {shortcuts().map(([keys, label]) => (
                            <div
                                key={keys}
                                className="flex items-center justify-between gap-4 py-2"
                            >
                                <dt className="text-slate-600 dark:text-slate-300">
                                    {label}
                                </dt>
                                <dd className="flex gap-1">
                                    {keys.split(' / ').map((k) => (
                                        <kbd
                                            key={k}
                                            className="rounded border border-slate-300 bg-slate-50 px-1.5 py-0.5 font-mono text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                        >
                                            {k}
                                        </kbd>
                                    ))}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </DialogContent>
            </Dialog>
        </div>
    );
}

/** Tabbladenbalk: tabs krimpen tot een minimum, daarna scrollen met pijltjes; slepen om te herordenen. */
function TabStrip() {
    const { tabs, activeKey, move } = useTabs();
    const strip = useRef<HTMLDivElement>(null);
    const [overflow, setOverflow] = useState({ left: false, right: false });
    const [dragKey, setDragKey] = useState<string | null>(null);
    const [dropIndex, setDropIndex] = useState<number | null>(null);

    const measure = () => {
        const el = strip.current;
        if (!el) return;
        setOverflow({
            left: el.scrollLeft > 2,
            right: el.scrollLeft + el.clientWidth < el.scrollWidth - 2,
        });
    };
    useEffect(() => {
        measure();
        const el = strip.current;
        const ro = new ResizeObserver(measure);
        if (el) ro.observe(el);
        return () => ro.disconnect();
    }, [tabs.length]);

    // Actieve tab altijd in beeld
    useEffect(() => {
        strip.current
            ?.querySelector<HTMLElement>('[aria-selected=true]')
            ?.scrollIntoView({
                inline: 'nearest',
                block: 'nearest',
                behavior: 'smooth',
            });
        setTimeout(measure, 300);
    }, [activeKey, tabs.map((t) => t.key).join('|')]);

    const scroll = (dir: number) =>
        strip.current?.scrollBy({
            left: dir * strip.current.clientWidth * 0.7,
            behavior: 'smooth',
        });
    const arrow =
        'flex w-7 shrink-0 items-center justify-center text-gray-600 hover:bg-gray-300 hover:text-gray-900 dark:text-slate-400 dark:hover:bg-slate-800';

    return (
        <div className="flex min-w-0 flex-1 items-stretch">
            {overflow.left && (
                <button
                    type="button"
                    className={cn(
                        arrow,
                        'border-r border-gray-400/60 dark:border-slate-700',
                    )}
                    onClick={() => scroll(-1)}
                    title={t('Tabs to the left')}
                >
                    <ChevronLeft className="size-4" />
                </button>
            )}
            <div
                ref={strip}
                onScroll={measure}
                onWheel={(e) => {
                    if (
                        strip.current &&
                        Math.abs(e.deltaY) > Math.abs(e.deltaX)
                    )
                        strip.current.scrollLeft += e.deltaY;
                }}
                className="flex min-w-0 flex-1 [scrollbar-width:none] items-stretch overflow-x-auto [&::-webkit-scrollbar]:hidden"
                onDragOver={(e) => {
                    if (!dragKey) return;
                    e.preventDefault();
                    const el = strip.current!;
                    // Automatisch meescrollen aan de randen
                    const r = el.getBoundingClientRect();
                    if (e.clientX < r.left + 40) el.scrollLeft -= 12;
                    if (e.clientX > r.right - 40) el.scrollLeft += 12;
                }}
                onDrop={(e) => {
                    e.preventDefault();
                    if (dragKey && dropIndex !== null) move(dragKey, dropIndex);
                    setDragKey(null);
                    setDropIndex(null);
                }}
            >
                {tabs.map((tab, i) => (
                    <TabButton
                        key={tab.key}
                        index={i}
                        dragging={dragKey === tab.key}
                        dropBefore={dropIndex === i && dragKey !== null}
                        dropAfter={
                            dropIndex === tabs.length &&
                            i === tabs.length - 1 &&
                            dragKey !== null
                        }
                        onDragStart={() => setDragKey(tab.key)}
                        onDragEnd={() => {
                            setDragKey(null);
                            setDropIndex(null);
                        }}
                        onDragOverTab={(after) =>
                            setDropIndex(Math.max(1, after ? i + 1 : i))
                        }
                    />
                ))}
            </div>
            {overflow.right && (
                <button
                    type="button"
                    className={cn(
                        arrow,
                        'border-l border-gray-400/60 dark:border-slate-700',
                    )}
                    onClick={() => scroll(1)}
                    title={t('Tabs to the right')}
                >
                    <ChevronRight className="size-4" />
                </button>
            )}
        </div>
    );
}

/** Werkruimte terwijl een tabblad laadt: rustig, pas na een kort moment (snelle pagina's knipperen niet). */
function TabLoading() {
    const [show, setShow] = useState(false);
    useEffect(() => {
        const t = window.setTimeout(() => setShow(true), 150);
        return () => window.clearTimeout(t);
    }, []);

    return (
        <div className="absolute inset-0 z-20 flex items-center justify-center bg-white dark:bg-slate-950">
            {show && (
                <div className="flex items-center gap-3 text-sm text-slate-500 dark:text-slate-400">
                    <Loader2 className="size-5 animate-spin text-primary" />
                    {t('Loading…')}
                </div>
            )}
        </div>
    );
}

function TabButton({
    index,
    dragging,
    dropBefore,
    dropAfter,
    onDragStart,
    onDragEnd,
    onDragOverTab,
}: {
    index: number;
    dragging?: boolean;
    dropBefore?: boolean;
    dropAfter?: boolean;
    onDragStart?: () => void;
    onDragEnd?: () => void;
    onDragOverTab?: (after: boolean) => void;
}) {
    const { tabs, activeKey, activate, close, pendingKey, switchingKey } =
        useTabs();
    const tab = tabs[index];
    const loading = tab.key === pendingKey;
    // Tijdens laden/wisselen is het doel-tabblad al "actief" (je ziet direct waar je heen gaat)
    const target = pendingKey ?? switchingKey;
    const active = target ? tab.key === target : tab.key === activeKey;

    return (
        <div
            role="tab"
            aria-selected={active}
            draggable={!tab.pinned}
            onDragStart={(e) => {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', tab.title);
                onDragStart?.();
            }}
            onDragEnd={onDragEnd}
            onDragOver={(e) => {
                const r = (
                    e.currentTarget as HTMLElement
                ).getBoundingClientRect();
                onDragOverTab?.(e.clientX > r.left + r.width / 2);
            }}
            onClick={() => activate(tab.key)}
            onAuxClick={(e) => e.button === 1 && close(tab.key)}
            title={index < 10 ? `Ctrl+${index}` : undefined}
            className={cn(
                'group relative flex cursor-pointer items-center gap-2 border-r border-slate-300 px-3 text-left select-none dark:border-slate-700',
                tab.pinned
                    ? 'w-14 shrink-0 justify-center'
                    : 'w-56 min-w-40 shrink',
                dragging && 'opacity-40',
                active
                    ? 'bg-white text-gray-900 dark:bg-slate-900 dark:text-slate-100'
                    : 'text-gray-800 hover:bg-gray-200 dark:text-slate-300 dark:hover:bg-slate-800',
            )}
        >
            {active && (
                <span className="absolute inset-x-0 top-0 h-0.5 bg-primary" />
            )}
            {dropBefore && (
                <span className="absolute inset-y-1 -left-px w-0.5 rounded bg-primary" />
            )}
            {dropAfter && (
                <span className="absolute inset-y-1 -right-px w-0.5 rounded bg-primary" />
            )}
            {loading ? (
                <Loader2 className="size-[18px] shrink-0 animate-spin text-primary" />
            ) : (
                <OperatorIcon
                    name={tab.icon}
                    className={cn(
                        'size-[18px] shrink-0',
                        active
                            ? 'text-primary'
                            : 'text-slate-500 dark:text-slate-400',
                    )}
                />
            )}
            {!tab.pinned && (
                <>
                    <div className="min-w-0 flex-1 leading-tight">
                        <div className="truncate text-[13px] font-medium">
                            {tab.title}
                        </div>
                        {tab.subtitle && (
                            <div className="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                {tab.subtitle}
                            </div>
                        )}
                    </div>
                    {tab.changedElsewhere && (
                        <span
                            title={t('Changed by someone else — refresh the card')}
                            className="shrink-0 text-amber-500"
                        >
                            <BellRing className="size-4" />
                        </span>
                    )}
                    {tab.dirty && (
                        <span
                            title={t('Changes not saved')}
                            className="shrink-0 text-primary"
                        >
                            <Pencil className="size-4" />
                        </span>
                    )}
                    <button
                        type="button"
                        onClick={(e) => {
                            e.stopPropagation();
                            close(tab.key);
                        }}
                        className="flex size-5 shrink-0 items-center justify-center rounded text-slate-500 hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-slate-700 dark:hover:text-slate-100"
                        title={t('Close (Ctrl+Q)')}
                    >
                        <X className="size-3.5" />
                    </button>
                </>
            )}
        </div>
    );
}

function UserMenu({
    name,
    email,
    onShowShortcuts,
}: {
    name: string;
    email: string;
    onShowShortcuts: () => void;
}) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const dark = resolvedAppearance === 'dark';
    const [showSystem, setShowSystem] = useSystemActions();
    const [compact, setCompact] = useCompactMode();
    useEffect(() => {
        document.documentElement.classList.toggle('tf-compact', compact);
    }, [compact]);
    const { activeKey, closeMany } = useTabs();
    const initials = name
        .split(' ')
        .map((p) => p[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="flex size-9 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white outline-none hover:ring-2 hover:ring-brand-muted focus-visible:ring-2 focus-visible:ring-brand-muted"
                >
                    {initials}
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="w-56"
                // Na sluiten geen focusrand op de knop laten staan
                onCloseAutoFocus={(e) => e.preventDefault()}
            >
                <DropdownMenuLabel>
                    <div className="font-medium">{name}</div>
                    <div className="text-xs font-normal text-slate-500 dark:text-slate-400">
                        {email}
                    </div>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    onSelect={() => router.visit('/settings/profile')}
                >
                    <Settings /> {t('Settings')}
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={onShowShortcuts}>
                    <Keyboard /> {t('Keyboard shortcuts')}
                    <span className="ml-auto text-xs text-slate-400">?</span>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    onSelect={() => updateAppearance(dark ? 'light' : 'dark')}
                >
                    {dark ? <Sun /> : <Moon />}{' '}
                    {dark ? t('Light mode') : t('Dark mode')}
                    <span className="ml-auto text-xs text-slate-400">
                        Ctrl+D
                    </span>
                </DropdownMenuItem>
                {/* Compacte modus: velden op kaarten minder hoog en dichter op elkaar (ook bij Instellingen → Weergave) */}
                <DropdownMenuItem
                    onSelect={(e) => {
                        e.preventDefault();
                        setCompact(!compact);
                    }}
                >
                    <Rows3 /> {t('Compact mode')}
                    <span className="ml-auto text-xs text-slate-400">
                        {compact ? t('Switched on') : t('Switched off')}
                    </span>
                </DropdownMenuItem>
                {/* Systeemregels in tijdlijnen tonen of verbergen (persoonlijke voorkeur, ook bij Instellingen → Weergave) */}
                <DropdownMenuItem
                    onSelect={(e) => {
                        e.preventDefault();
                        setShowSystem(!showSystem);
                    }}
                >
                    {showSystem ? <Eye /> : <EyeOff />} {t('Show system actions')}
                    <span className="ml-auto text-xs text-slate-400">
                        {showSystem ? t('Switched on') : t('Switched off')}
                    </span>
                </DropdownMenuItem>

                <DropdownMenuSeparator />
                {/* Tabbladen opruimen: Start en tabbladen met niet-opgeslagen wijzigingen blijven open */}
                <DropdownMenuItem onSelect={() => closeMany(null)}>
                    <X /> {t('Close all tabs')}
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => closeMany(activeKey)}>
                    <ListX /> {t('Close all other tabs')}
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                {/* Naar de selfserviceportal met dezelfde inlog (bovenin staat daar de weg terug) */}
                <DropdownMenuItem
                    onSelect={() => (window.location.href = '/portaal')}
                >
                    <ExternalLink /> {t('Go to the self-service portal')}
                </DropdownMenuItem>
                <DropdownMenuItem
                    onSelect={() => {
                        sessionStorage.removeItem('tf:restored');
                        router.post('/logout');
                    }}
                >
                    <LogOut /> {t('Log out')}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
