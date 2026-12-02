import { recordRecent } from '@/lib/recent-cards';
import { router } from '@inertiajs/react';
import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';
import type { OperatorIconName } from '@/components/operator/icons';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { moduleOfUrl, useModules } from '@/lib/modules';

import { t, locale, retranslate } from '@/lib/i18n';
/**
 * Tabbladen-werkruimte.
 *
 * Elke tab is gekoppeld aan een URL. De OperatorLayout houdt de React-elementen van alle
 * geopende tabs gemount (verborgen), zodat formulierstatus behouden blijft bij wisselen.
 */
export type Tab = {
    key: string;
    url: string;
    title: string;
    subtitle?: string;
    icon: OperatorIconName;
    dirty?: boolean;
    /** Kaart is door iemand anders gewijzigd terwijl je hem open had (live, via websockets). */
    changedElsewhere?: boolean;
    /** Wie de kaart elders wijzigde (live updates). */
    changedBy?: string;
    /** Versie van de kaart; wijzigt na verversen/opslaan → belletje verdwijnt. */
    rev?: string;
    pinned?: boolean;
};

export const HOME_KEY = '/dashboard';

const homeTab = (): Tab => ({
    key: HOME_KEY,
    url: HOME_KEY,
    title: t('Start page'),
    icon: 'home',
    pinned: true,
});

/** Bepaalt bij welke tab een URL hoort (bv. alle instellingen-pagina's in één tab). */
export function tabKeyFor(url: string): string {
    const path = url.split('?')[0].replace(/\/+$/, '') || '/';
    if (path === '/' || path === HOME_KEY || path === '/werkplek')
        return HOME_KEY;
    if (path.startsWith('/settings')) return '/settings';
    if (path.startsWith('/instellingen')) return '/instellingen';
    // Sjabloondesigner: één tabblad, wisselen van sjabloon gebeurt daarbinnen
    if (path.startsWith('/assets/sjablonen')) return '/assets/sjablonen';
    if (path === '/meldingen/nieuw')
        return url.includes('lijn=2')
            ? '/meldingen/nieuw?2'
            : '/meldingen/nieuw';
    // Elke bak een eigen tabblad ("Servicedesk (Mij)" en "Servicedesk (Alle)")
    if (path.startsWith('/meldingen') && /[?&]bak=\d+/.test(url)) {
        const bak = url.match(/[?&]bak=(\d+)/)![1];
        const van = url.match(/[?&]van=([a-z-]+)/)?.[1] ?? 'alle';
        return `${path}?bak=${bak}&van=${van}`;
    }
    return path;
}

type TabsContextValue = {
    tabs: Tab[];
    activeKey: string;
    open: (url: string) => void;
    activate: (key: string) => void;
    close: (key: string, force?: boolean) => void;
    closeActive: () => void;
    /**
     * Meerdere tabbladen tegelijk sluiten: alle (keep = null) of alle andere (keep = sleutel die open blijft).
     * Start en tabbladen met niet-opgeslagen wijzigingen blijven open; geeft het aantal open gebleven tabbladen met
     * wijzigingen terug.
     */
    closeMany: (keep: string | null) => number;
    /** Laatst gesloten tabblad weer openen (Alt+T) */
    reopenClosed: () => void;
    updateMeta: (key: string, meta: Partial<Omit<Tab, 'key'>>) => void;
    registerSave: (key: string, save: (() => Promise<boolean>) | null) => void;
    saveTab: (key: string) => Promise<boolean>;
    /** Tab verplaatsen naar positie (Start blijft altijd vooraan). */
    move: (key: string, toIndex: number) => void;
    /** Nieuw tabblad dat nu geladen wordt (al zichtbaar, met spinner), tot de pagina binnen is. */
    pendingKey: string | null;
    /** Al geopend tabblad waarnaar gewisseld wordt: direct tonen (verversen gebeurt op de achtergrond). */
    switchingKey: string | null;
};

const TabsContext = createContext<TabsContextValue | null>(null);
const TabKeyContext = createContext<string | null>(null);

export function useTabs() {
    const ctx = useContext(TabsContext);
    if (!ctx)
        throw new Error('useTabs moet binnen <TabsProvider> gebruikt worden');
    return ctx;
}

/**
 * Laat een pagina de titel/icoon van haar eigen tab instellen.
 * Bv. useTab({ title: 'M2611-0001', subtitle: 'Printer stuk', icon: 'ticket' }).
 */
export function useTab(meta: Partial<Omit<Tab, 'key'>>) {
    const ctx = useContext(TabsContext);
    const key = useContext(TabKeyContext);
    const serialized = JSON.stringify(meta);

    useEffect(() => {
        if (ctx && key) ctx.updateMeta(key, JSON.parse(serialized));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key, serialized]);

    // Recent bekeken kaarten bijhouden (alleen echte kaarten: /meldingen/12, /problemen/3, …), op het moment dat je ze bekijkt
    const isActive = !!ctx && ctx.activeKey === key;
    useEffect(() => {
        if (key && meta.title && isActive)
            recordRecent({
                url: key,
                title: meta.title,
                subtitle: meta.subtitle,
                icon: meta.icon,
            });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key, meta.title, isActive]);
}

export const draftKey = (tabKey: string) => `tf:concept:${tabKey}`;
const CLOSED_KEY = 'tf:gesloten-tabs';

/**
 * Schermstand van een tabblad (bv. welke blokken ingeklapt zijn) die een F5 overleeft, net als het concept.
 * Bewaard in sessionStorage per tabblad; sluiten van het tabblad ruimt op.
 */
export function useTabState<T>(
    name: string,
    initial: T,
): [T, React.Dispatch<React.SetStateAction<T>>] {
    const tabKey = useContext(TabKeyContext);
    const key = `tf:stand:${name}:${tabKey ?? window.location.pathname}`;
    const [value, setValue] = useState<T>(() => {
        try {
            const raw = sessionStorage.getItem(key);
            return raw ? { ...initial, ...JSON.parse(raw) } : initial;
        } catch {
            return initial;
        }
    });
    useEffect(() => {
        sessionStorage.setItem(key, JSON.stringify(value));
    }, [key, value]);
    return [value, setValue];
}

/**
 * Niet-opgeslagen wijzigingen van een kaart bewaren: na F5 staan ze er weer, ook in tabbladen op de
 * achtergrond. Alleen de velden die afwijken van de opgeslagen stand, zodat nieuwere gegevens van collega's blijven staan.
 * Opslaan of het tabblad sluiten ruimt het concept op. `skip`: velden die niet bewaard worden (bv. met eigen weergave).
 */
export function useDraft<T extends Record<string, unknown>>(
    data: T,
    saved: T,
    apply: (changes: Partial<T>) => void,
    skip: string[] = [],
) {
    const tabKey = useContext(TabKeyContext);
    const key = draftKey(
        tabKey ?? window.location.pathname + window.location.search,
    );
    const latest = useRef<string | null>(null);
    // Ander adres na opslaan (nieuwe kaart → /problemen/5): concept van het oude adres opruimen
    const prevKey = useRef(key);
    useEffect(() => {
        if (prevKey.current !== key) sessionStorage.removeItem(prevKey.current);
        prevKey.current = key;
    }, [key]);

    // Terugzetten bij openen (één keer per tabblad)
    useEffect(() => {
        const raw = sessionStorage.getItem(key);
        if (!raw) return;
        try {
            const changes = JSON.parse(raw) as Partial<T>;
            if (Object.keys(changes).length) apply(changes);
        } catch {
            sessionStorage.removeItem(key);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key]);

    // Bijhouden wat afwijkt van de opgeslagen stand
    const savedJson = JSON.stringify(saved);
    useEffect(() => {
        const base = JSON.parse(savedJson) as Record<string, unknown>;
        const changes: Record<string, unknown> = {};
        for (const [k, v] of Object.entries(data)) {
            if (skip.includes(k)) continue;
            const empty = (x: unknown) =>
                x === null || x === undefined || x === '' || x === false;
            if (empty(v) && empty(base[k])) continue;
            if (JSON.stringify(v) !== JSON.stringify(base[k])) changes[k] = v;
        }
        latest.current = Object.keys(changes).length
            ? JSON.stringify(changes)
            : null;
        const t = window.setTimeout(() => flush(), 300);
        return () => window.clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [data, savedJson, key]);

    const flush = () => {
        if (latest.current) sessionStorage.setItem(key, latest.current);
        else sessionStorage.removeItem(key);
    };
    // F5 binnen de 300 ms na typen: toch bewaren
    useEffect(() => {
        window.addEventListener('pagehide', flush);
        return () => window.removeEventListener('pagehide', flush);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key]);

    /** Na opslaan (ook als het tabblad daarna een ander adres krijgt, zoals een nieuwe melding) */
    return {
        clear: () => {
            latest.current = null;
            sessionStorage.removeItem(key);
        },
    };
}

/**
 * Laat een kaart weten hoe hij opgeslagen wordt, zodat "Sluiten" (Ctrl+Q) ook "Opslaan" kan aanbieden.
 * `save` resolvet true bij succes.
 */
export function useTabSave(save: () => Promise<boolean>) {
    const ctx = useContext(TabsContext);
    const key = useContext(TabKeyContext);
    const ref = useRef(save);
    ref.current = save;

    useEffect(() => {
        if (!ctx || !key) return;
        ctx.registerSave(key, () => ref.current());
        return () => ctx.registerSave(key, null);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key]);
}

/** De tab waarin dit component staat (of null buiten de werkruimte). */
export function useCurrentTab():
    | (Tab & { save: () => Promise<boolean> })
    | null {
    const ctx = useContext(TabsContext);
    const key = useContext(TabKeyContext);
    const tab = ctx?.tabs.find((t) => t.key === key);
    return tab && ctx ? { ...tab, save: () => ctx.saveTab(tab.key) } : null;
}

/** Is de tab waarin dit component staat de actieve tab? (voor sneltoetsen in keep-alive tabs) */
export function useIsActiveTab(): boolean {
    const ctx = useContext(TabsContext);
    const key = useContext(TabKeyContext);
    return !ctx || !key || ctx.activeKey === key;
}

export function TabKeyProvider({
    tabKey,
    children,
}: {
    tabKey: string;
    children: React.ReactNode;
}) {
    return (
        <TabKeyContext.Provider value={tabKey}>
            {children}
        </TabKeyContext.Provider>
    );
}

export function TabsProvider({
    storageKey,
    currentUrl,
    replacedTab,
    children,
}: {
    storageKey: string;
    currentUrl: string;
    /** Tab die vervangen is door de huidige (bv. "/personen/nieuw" na opslaan). */
    replacedTab?: string | null;
    children: React.ReactNode;
}) {
    const [pendingClose, setPendingClose] = useState<string | null>(null);
    const [savingClose, setSavingClose] = useState(false);
    const saveHandlers = useRef<Record<string, () => Promise<boolean>>>({});
    const registerSave = useCallback(
        (key: string, save: (() => Promise<boolean>) | null) => {
            if (save) saveHandlers.current[key] = save;
            else delete saveHandlers.current[key];
        },
        [],
    );
    // Instellingen → Functies: tabbladen van uitgeschakelde functies niet terugzetten
    const features = useModules();
    const featureOn = (url: string) => {
        const m = moduleOfUrl(url);
        return !m || features[m];
    };
    // Opgeslagen tabbladen opnieuw indelen (bv. oude losse sjabloontabbladen → één Sjabloondesigner)
    const normalize = (list: Tab[]): Tab[] => {
        const seen = new Set<string>();
        return list
            .map((t) => ({ ...t, key: tabKeyFor(t.url ?? t.key) }))
            .filter((t) => !seen.has(t.key) && !!seen.add(t.key));
    };
    const [tabs, setTabs] = useState<Tab[]>(() => {
        // Open tabbladen horen bij dit apparaat (browser), niet bij het account: een andere pc begint schoon
        try {
            const saved = JSON.parse(
                localStorage.getItem(storageKey) ?? '[]',
            ) as Tab[];
            const rest = normalize(saved).filter(
                (t) => t.key !== HOME_KEY && featureOn(t.key),
            );
            return [homeTab(), ...rest];
        } catch {
            return [homeTab()];
        }
    });

    // Taal gewisseld sinds de tabbladen bewaard zijn: titels en ondertitels omzetten naar de huidige taal
    useEffect(() => {
        let saved: string | null = null;
        try {
            // Nog niets bewaard: tabbladen van vóór de vertaling, en die waren Nederlands
            saved =
                localStorage.getItem(`${storageKey}:lang`) ??
                (localStorage.getItem(storageKey) ? 'nl' : null);
        } catch {
            return;
        }
        if (!saved || saved === locale()) return;
        const texts = tabs.flatMap((tab) =>
            [tab.title, tab.subtitle].filter((x): x is string => !!x),
        );
        void retranslate(saved, texts).then((map) => {
            if (map.size === 0) return;
            setTabs((list) =>
                list.map((tab) => ({
                    ...tab,
                    title: map.get(tab.title) ?? tab.title,
                    subtitle: tab.subtitle
                        ? (map.get(tab.subtitle) ?? tab.subtitle)
                        : tab.subtitle,
                })),
            );
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const activeKey = tabKeyFor(currentUrl);

    // Concepten en schermstand van tabbladen die niet (meer) open staan opruimen (bv. alles gesloten, nieuwe sessie),
    // zodat een nieuwe melding nooit oude, niet-opgeslagen invoer laat zien
    useState(() => {
        const open = new Set([...tabs.map((t) => t.key), activeKey]);
        for (const k of Object.keys(sessionStorage)) {
            const tabKey = k.startsWith('tf:concept:')
                ? k.slice('tf:concept:'.length)
                : k.startsWith('tf:stand:')
                  ? k.split(':').slice(3).join(':')
                  : null;
            if (tabKey !== null && !open.has(tabKey))
                sessionStorage.removeItem(k);
        }
        return null;
    });

    // Laden: het tabblad meteen tonen (met spinner) in plaats van een laadbalk bovenin.
    // Alleen echte navigatie naar een ander tabblad; verversen van de huidige kaart (live updates) niet.
    const [pendingKey, setPendingKey] = useState<string | null>(null);
    const [switchingKey, setSwitchingKey] = useState<string | null>(null);
    const activeKeyRef = useRef(activeKey);
    activeKeyRef.current = activeKey;
    useEffect(() => {
        let placeholder: string | null = null;
        const offStart = router.on('start', (e) => {
            const v = e.detail.visit as typeof e.detail.visit & {
                prefetch?: boolean;
            };
            if (v.method !== 'get' || v.only.length > 0 || v.prefetch) return;
            const url = v.url.pathname + v.url.search;
            const key = tabKeyFor(url);
            if (key === activeKeyRef.current) return;
            placeholder = null;
            // Al open: meteen tonen, geen laadscherm
            if (tabsRef.current.some((t) => t.key === key)) {
                setSwitchingKey(key);
                return;
            }
            // Mail opstellen: direct naast het huidige tabblad, en bij sluiten terug naar dat tabblad
            const besideOpener = url.includes('/mail/opstellen');
            if (besideOpener) openerRef.current[key] = activeKeyRef.current;
            setTabs((prev) => {
                if (prev.some((t) => t.key === key)) return prev;
                placeholder = key;
                const tab: Tab = {
                    key,
                    url,
                    title: t('Loading…'),
                    icon: 'file',
                    ...pendingMeta.current[key],
                };
                const at = besideOpener
                    ? prev.findIndex((t) => t.key === activeKeyRef.current)
                    : -1;
                return at >= 0
                    ? [...prev.slice(0, at + 1), tab, ...prev.slice(at + 1)]
                    : [...prev, tab];
            });
            setPendingKey(key);
        });
        const offFinish = router.on('finish', (e) => {
            setPendingKey(null);
            setSwitchingKey(null);
            // Niet gelukt (fout, afgebroken): het nieuwe lege tabblad weer weg
            const v = e.detail.visit;
            if (placeholder && !v.completed) {
                const key = placeholder;
                setTabs((prev) =>
                    key === activeKeyRef.current
                        ? prev
                        : prev.filter((t) => t.key !== key),
                );
            }
            placeholder = null;
        });
        return () => {
            offStart();
            offFinish();
        };
    }, []);
    // Tabblad dat een mailtabblad opende (sleutel mail → sleutel opener)
    const openerRef = useRef<Record<string, string>>({});
    // Meta (titel/icoon) die een pagina doorgeeft vóórdat haar tab bestaat
    const pendingMeta = useRef<Record<string, Partial<Omit<Tab, 'key'>>>>({});
    const tabsRef = useRef(tabs);
    tabsRef.current = tabs;

    // Huidige URL altijd als tab aanwezig
    useEffect(() => {
        setTabs((prev) => {
            const existing = prev.find((t) => t.key === activeKey);
            if (existing) {
                return existing.url === currentUrl
                    ? prev
                    : prev.map((t) =>
                          t.key === activeKey ? { ...t, url: currentUrl } : t,
                      );
            }
            return [
                ...prev,
                {
                    key: activeKey,
                    url: currentUrl,
                    title: t('Loading…'),
                    icon: 'file',
                    ...pendingMeta.current[activeKey],
                },
            ];
        });
    }, [activeKey, currentUrl]);

    // Bewaren: direct lokaal, en (vertraagd) op de server zodat een ander apparaat dezelfde tabs krijgt
    const serialized = JSON.stringify(
        tabs
            // Ook nieuwe, nog niet opgeslagen kaarten: na F5 staan ze er weer (met het concept)
            .filter((t) => t.key !== HOME_KEY)
            .map(
                ({
                    dirty: _d,
                    changedElsewhere: _c,
                    changedBy: _b,
                    pinned: _p,
                    rev: _r,
                    ...t
                }) => t,
            ),
    );
    // Alleen lokaal bewaren (F5, browser opnieuw openen); niets naar de server
    useEffect(() => {
        try {
            localStorage.setItem(storageKey, serialized);
            localStorage.setItem(`${storageKey}:active`, activeKey);
            // Taal van de bewaarde titels (na een taalwissel worden ze omgezet, zie hieronder)
            localStorage.setItem(`${storageKey}:lang`, locale());
        } catch {
            // opslag niet beschikbaar (bv. privévenster): dan begint de volgende keer schoon
        }
    }, [serialized, activeKey, storageKey]);

    // Bij openen/verversen (via /werkplek) of nieuwe sessie: terug naar het tabblad waar je gebleven was
    useEffect(() => {
        const fromReload = currentUrl.includes('herstel=1');
        if (!fromReload && sessionStorage.getItem('tf:restored')) return;
        sessionStorage.setItem('tf:restored', '1');
        let target: string | null = null;
        try {
            target = localStorage.getItem(`${storageKey}:active`);
        } catch {
            target = null;
        }
        const tab = tabsRef.current.find((t) => t.key === target);
        if (tab && activeKey === HOME_KEY && tab.key !== HOME_KEY) {
            router.visit(tab.url, { preserveState: true, replace: true });
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const activate = useCallback((key: string) => {
        const tab = tabsRef.current.find((t) => t.key === key);
        if (tab)
            router.visit(tab.url, {
                preserveState: true,
                preserveScroll: true,
            });
    }, []);

    const open = useCallback((url: string) => {
        router.visit(url, { preserveState: true });
    }, []);

    // Gesloten tabblad onthouden voor Alt+T en het concept/de tabstand opruimen
    const forgetTab = useCallback((tab: Tab) => {
        const key = tab.key;
        // Onthouden voor Alt+T (gesloten tabblad terughalen), alleen binnen deze sessie
        try {
            const closed = JSON.parse(
                sessionStorage.getItem(CLOSED_KEY) ?? '[]',
            ) as string[];
            if (
                !tab.key.endsWith('/nieuw') &&
                !tab.url.includes('/mail/opstellen')
            )
                sessionStorage.setItem(
                    CLOSED_KEY,
                    JSON.stringify(
                        [tab.url, ...closed.filter((u) => u !== tab.url)].slice(
                            0,
                            20,
                        ),
                    ),
                );
        } catch {
            // niets
        }
        // Sluiten = niet-opgeslagen concept weggooien
        sessionStorage.removeItem(draftKey(key));
        Object.keys(sessionStorage)
            .filter((k) => k.startsWith('tf:stand:') && k.endsWith(`:${key}`))
            .forEach((k) => sessionStorage.removeItem(k));
    }, []);

    const close = useCallback(
        (key: string, force = false) => {
            const list = tabsRef.current;
            const tab = list.find((t) => t.key === key);
            if (!tab || tab.pinned) return;
            if (tab.dirty && !force) {
                setPendingClose(key);
                return;
            }
            setPendingClose(null);
            forgetTab(tab);

            const index = list.findIndex((t) => t.key === key);
            const next = list.filter((t) => t.key !== key);
            setTabs(next);

            const opener = openerRef.current[key];
            delete openerRef.current[key];
            if (key === activeKey) {
                const neighbour =
                    next.find((t) => t.key === opener) ??
                    next[Math.min(index, next.length - 1)] ??
                    homeTab();
                router.visit(neighbour.url, {
                    preserveState: true,
                    preserveScroll: true,
                });
            }
        },
        [activeKey],
    );

    // "Nieuw …"-tab vervangen door de zojuist opgeslagen kaart
    useEffect(() => {
        if (replacedTab && replacedTab !== activeKey) {
            // De opgeslagen kaart neemt de plek in van "Nieuw …" (een mailtabblad ernaast blijft dan rechts staan)
            setTabs((prev) => {
                const cur = prev.find((t) => t.key === activeKey);
                if (!cur || !prev.some((t) => t.key === replacedTab))
                    return prev.filter((t) => t.key !== replacedTab);
                return prev
                    .filter((t) => t.key !== activeKey)
                    .map((t) => (t.key === replacedTab ? cur : t));
            });
            for (const [mail, opener] of Object.entries(openerRef.current))
                if (opener === replacedTab) openerRef.current[mail] = activeKey;
        }
    }, [replacedTab, activeKey]);

    // Kaart openen vanuit willekeurige plek (relatievelden, lijsten)
    useEffect(() => {
        const onOpen = (e: Event) => open((e as CustomEvent<string>).detail);
        window.addEventListener('tf:open', onOpen);
        return () => window.removeEventListener('tf:open', onOpen);
    }, [open]);

    const updateMeta = useCallback(
        (key: string, meta: Partial<Omit<Tab, 'key'>>) => {
            pendingMeta.current[key] = { ...pendingMeta.current[key], ...meta };
            setTabs((prev) =>
                prev.map((t) =>
                    t.key === key ? { ...t, ...meta, pinned: t.pinned } : t,
                ),
            );
        },
        [],
    );

    const value = useMemo<TabsContextValue>(
        () => ({
            tabs,
            activeKey,
            open,
            activate,
            close,
            closeActive: () => close(activeKey),
            closeMany: (keep: string | null) => {
                const list = tabsRef.current;
                const gone = list.filter(
                    (t) => !t.pinned && t.key !== keep && !t.dirty,
                );
                const keptDirty = list.filter(
                    (t) => !t.pinned && t.key !== keep && t.dirty,
                ).length;
                if (gone.length) {
                    gone.forEach(forgetTab);
                    setTabs(list.filter((t) => !gone.includes(t)));
                    if (gone.some((t) => t.key === activeKey)) {
                        const target =
                            list.find((t) => t.key === keep) ?? homeTab();
                        router.visit(target.url, {
                            preserveState: true,
                            preserveScroll: true,
                        });
                    }
                }
                return keptDirty;
            },
            reopenClosed: () => {
                const closed = JSON.parse(
                    sessionStorage.getItem(CLOSED_KEY) ?? '[]',
                ) as string[];
                // Het eerste dat niet al open staat
                const url = closed.find(
                    (u) => !tabsRef.current.some((t) => t.key === tabKeyFor(u)),
                );
                if (!url) return;
                sessionStorage.setItem(
                    CLOSED_KEY,
                    JSON.stringify(closed.filter((u) => u !== url)),
                );
                open(url);
            },
            updateMeta,
            registerSave,
            saveTab: async (key: string) =>
                saveHandlers.current[key] ? saveHandlers.current[key]() : true,
            move: (key: string, toIndex: number) =>
                setTabs((prev) => {
                    const from = prev.findIndex((t) => t.key === key);
                    if (from < 1) return prev;
                    const next = [...prev];
                    const [tab] = next.splice(from, 1);
                    next.splice(
                        Math.max(
                            1,
                            Math.min(
                                toIndex > from ? toIndex - 1 : toIndex,
                                next.length,
                            ),
                        ),
                        0,
                        tab,
                    );
                    return next;
                }),
            pendingKey,
            switchingKey,
        }),
        [
            tabs,
            activeKey,
            open,
            activate,
            close,
            forgetTab,
            updateMeta,
            registerSave,
            pendingKey,
            switchingKey,
        ],
    );

    const pending = tabs.find((t) => t.key === pendingClose);

    return (
        <TabsContext.Provider value={value}>
            {children}
            <Dialog
                open={!!pending}
                onOpenChange={(o) => !o && setPendingClose(null)}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {t('Close: :title', { title: pending?.title })}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'You have changed the card and not saved it yet. Do you want to save, discard the changes or go back to the card?',
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        {pending && saveHandlers.current[pending.key] && (
                            <Button
                                autoFocus
                                disabled={savingClose}
                                onClick={async () => {
                                    const key = pending.key;
                                    setSavingClose(true);
                                    const ok =
                                        await saveHandlers.current[key]?.();
                                    setSavingClose(false);
                                    if (ok) {
                                        // na opslaan is de tab mogelijk vervangen (nieuw → id); sluit de actieve
                                        setTabs((prev) =>
                                            prev.map((t) =>
                                                t.key === key
                                                    ? { ...t, dirty: false }
                                                    : t,
                                            ),
                                        );
                                        setPendingClose(null);
                                        setTimeout(
                                            () =>
                                                close(
                                                    tabKeyFor(
                                                        window.location
                                                            .pathname,
                                                    ),
                                                    true,
                                                ),
                                            0,
                                        );
                                    } else {
                                        setPendingClose(null);
                                    }
                                }}
                            >
                                {savingClose ? t('Saving…') : t('Save')}
                            </Button>
                        )}
                        <Button
                            variant="outline"
                            onClick={() => pending && close(pending.key, true)}
                        >
                            {t('Throw away')}
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setPendingClose(null)}
                        >
                            {t('Cancel')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </TabsContext.Provider>
    );
}
