import { router, usePage } from '@inertiajs/react';
import { echo } from '@laravel/echo-react';
import { Eye } from 'lucide-react';
import { useEffect, useRef, useState, useSyncExternalStore } from 'react';
import { createPortal } from 'react-dom';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { draftKey, tabKeyFor, useTabs } from '@/components/operator/tabs';

import { t } from '@/lib/i18n';
import { tn } from '@/lib/trans';
/** Balk die in- en uitschuift (hoogte vloeiend), zodat balken eronder niet verspringen. */
function SlideDown({
    open,
    children,
}: {
    open: boolean;
    children: React.ReactNode;
}) {
    return (
        <div
            className={cn(
                'grid transition-[grid-template-rows] duration-200 ease-out motion-reduce:transition-none',
                open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]',
            )}
            aria-hidden={!open}
            inert={!open}
        >
            <div className="overflow-hidden">{children}</div>
        </div>
    );
}

type Payload = {
    cards: { url: string; kind: string }[];
    by_id: number | null;
    by: string;
    at: string;
};

type SharedProps = {
    auth: { user: { id: number } | null };
    tenant: { id: string } | null;
    /** Instellingen → Algemeen → Gelijktijdig bewerken (aan = laten zien wie de kaart ook open heeft) */
    ui?: { concurrent_warning?: boolean } | null;
};

/** Lijstpagina → welke soorten wijzigingen hem raken (voor automatisch verversen). */
function kindsFor(path: string): string[] {
    if (path.startsWith('/meldingen') && !/^\/meldingen\/\d+/.test(path))
        return ['meldingen'];
    if (path === '/dashboard' || path.startsWith('/takenbord'))
        return ['meldingen'];
    if (path.startsWith('/planbord')) return ['meldingen', 'afspraken'];
    if (path === '/assets' || path.startsWith('/assets?')) return ['assets'];
    const m = path.match(/^\/([a-z-]+)\/?(\?|$)/);
    return m ? [m[1]] : [];
}

/**
 * Live updates (Reverb): een kaart die iemand anders wijzigt krijgt een balk "gewijzigd door …" met Verversen (nooit
 * vanzelf verversen). Open overzichten verversen wel stil.
 */
export function LiveUpdates() {
    const { props, url } = usePage<SharedProps>();
    const { tabs, activeKey, updateMeta } = useTabs();
    const state = useRef({ tabs, activeKey, url, me: props.auth.user?.id });
    state.current = { tabs, activeKey, url, me: props.auth.user?.id };
    const timer = useRef<number | undefined>(undefined);
    const tenantId = props.tenant?.id;

    useEffect(() => {
        if (!tenantId) return;
        let channel: ReturnType<ReturnType<typeof echo>['private']> | null =
            null;
        try {
            channel = echo().private(`tf.${tenantId}`);
        } catch {
            return; // geen websocket beschikbaar: alles blijft gewoon werken, alleen niet live
        }
        channel.listen('.card.changed', (e: Payload) => {
            const {
                tabs: open,
                activeKey: active,
                url: current,
                me,
            } = state.current;
            if (e.by_id && e.by_id === me) return; // eigen wijziging: staat al op je scherm
            // Open kaart: nooit vanzelf verversen; balk "gewijzigd door …" met Verversen (jij bepaalt wanneer)
            for (const card of e.cards) {
                const tab = open.find((t) => t.key === card.url);
                if (tab)
                    updateMeta(tab.key, {
                        changedElsewhere: true,
                        changedBy: e.by,
                    });
            }
            // Open overzicht van dezelfde soort → stil verversen, via het adres van het tabblad zelf
            // (de adresbalk toont altijd /werkplek = dashboard)
            const listTab = open.find((t) => t.key === active);
            const path = (listTab?.url ?? current).split('#')[0];
            const kinds = kindsFor(path);
            if (listTab && e.cards.some((c) => kinds.includes(c.kind))) {
                window.clearTimeout(timer.current);
                timer.current = window.setTimeout(
                    () =>
                        router.visit(listTab.url, {
                            preserveScroll: true,
                            preserveState: true,
                            replace: true,
                        }),
                    400,
                );
            }
        });
        return () => {
            window.clearTimeout(timer.current);
            echo().leave(`tf.${tenantId}`);
        };
    }, [tenantId, updateMeta]);

    return null;
}

/**
 * Vangnet bij opslaan: stuurt de revisie van de open kaart mee; bij een conflict (iemand anders heeft tussendoor
 * opgeslagen) een venster: toch opslaan (overschrijven), verversen (eigen wijzigingen weggooien) of annuleren.
 * Plus een balk op de actieve kaart als die elders is gewijzigd terwijl je zelf aan het wijzigen bent.
 */
/**
 * Versie (_rev) van elke kaart zoals die op je scherm staat, per tabblad. Ook te gebruiken bij eigen wijzigingen buiten
 * Inertia om (bv. een bijlage uploaden): stuur de versie mee en neem de nieuwe over als niemand anders tussendoor wijzigde.
 */
const cardRevs: Record<string, number> = {};
export function getCardRev(url: string): number | undefined {
    return cardRevs[tabKeyFor(url)];
}
export function setCardRev(url: string, rev: number): void {
    cardRevs[tabKeyFor(url)] = rev;
}

export function EditConflicts() {
    const { props, url } = usePage<SharedProps & { _rev?: number }>();
    const { tabs, activeKey, updateMeta } = useTabs();
    const [conflict, setConflict] = useState<string | null>(null);
    const tabsRef = useRef(tabs);
    tabsRef.current = tabs;
    // Per tabblad de versie van de kaart zoals die op je scherm staat (niet die van de laatst bezochte pagina)
    const revs = useRef<Record<string, number>>(cardRevs);
    const method = useRef('get');
    useEffect(() => {
        const key = tabKeyFor(url);
        if (props._rev && !revs.current[key]) revs.current[key] = props._rev;
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        const offStart = router.on('start', (e) => {
            method.current = e.detail.visit.method;
        });
        const offSuccess = router.on('success', (e) => {
            const page = e.detail.page as {
                url: string;
                props: { _rev?: number };
            };
            const rev = page.props._rev;
            if (!rev) return;
            const key = tabKeyFor(page.url);
            const dirty = tabsRef.current.find((t) => t.key === key)?.dirty;
            // Na eigen opslaan altijd de nieuwe versie; bij alleen ophalen niet als je wijzigingen hebt op een oudere versie
            if (method.current !== 'get' || !dirty || !revs.current[key])
                revs.current[key] = rev;
        });
        const offBefore = router.on('before', (e) => {
            const v = e.detail.visit;
            if (v.method === 'get') return;
            const target =
                typeof v.url === 'string'
                    ? new URL(v.url, window.location.origin)
                    : v.url;
            const rev = revs.current[tabKeyFor(target.pathname)];
            if (!rev) return;
            v.headers = { ...v.headers, 'X-TF-Rev': String(rev) };
        });
        // Verversknop ververst echt: daarna geldt de nieuwe versie van de kaart
        const onRefreshing = (e: Event) =>
            delete revs.current[(e as CustomEvent<string>).detail];
        window.addEventListener('tf:card-refreshing', onRefreshing);
        const offError = router.on('error', (e) => {
            const msg = (e.detail.errors as Record<string, string>)._conflict;
            if (msg) setConflict(msg);
        });
        return () => {
            window.removeEventListener('tf:card-refreshing', onRefreshing);
            offStart();
            offSuccess();
            offBefore();
            offError();
        };
    }, []);

    return (
        <>
            <Dialog
                open={!!conflict}
                onOpenChange={(o) => !o && setConflict(null)}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {t('Card has already been changed by someone else')}
                        </DialogTitle>
                        <DialogDescription>
                            {conflict}{' '}
                            {t('Your changes have not been saved. Copy your action text if needed and then refresh the card (Refresh in the yellow bar at the top).')}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            onClick={() => {
                                setConflict(null);
                                updateMeta(activeKey, {
                                    changedElsewhere: true,
                                });
                            }}
                        >
                            {t('Close')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

type Member = { id: number; name: string };

/** Kaarttabblad (bv. /meldingen/12) → kanaal; lijsten, nieuwe kaarten en mailtabbladen niet. */
function presenceChannel(tenantId: string, key: string): string | null {
    const m = key.match(/^\/([a-z-]+)\/(\d+)$/);
    return m ? `tf.${tenantId}.kaart.${m[1]}.${m[2]}` : null;
}

/**
 * Wie heeft deze kaart ook open: voor elk open kaarttabblad lid van het presence-kanaal van die
 * kaart, ook als het tabblad niet actief is. Op de actieve kaart een balk met de namen (alle namen als tooltip).
 */
export function CardPresence() {
    const { props } = usePage<SharedProps>();
    const { tabs, activeKey } = useTabs();
    const tenantId = props.tenant?.id;
    const me = props.auth.user?.id;
    // Instellingen → Algemeen → Gelijktijdig bewerken uit: niemand meldt zich aan, dus ook niemand ziet een balk
    const enabled = props.ui?.concurrent_warning !== false;
    const [members, setMembers] = useState<Record<string, Member[]>>({});
    const joined = useRef(new Map<string, string>()); // tabblad → kanaal

    const keys = tabs.map((t) => t.key).join('|');
    useEffect(() => {
        if (!tenantId) return;
        const wanted = new Map<string, string>();
        // Uitgezet (instelling): niets nieuw aanmelden, bestaande kanalen hieronder verlaten
        for (const key of !enabled ? [] : keys.split('|')) {
            const ch = presenceChannel(tenantId, key);
            if (ch) wanted.set(key, ch);
        }
        // Weg: tabblad gesloten
        for (const [key, ch] of joined.current) {
            if (wanted.get(key) === ch) continue;
            try {
                echo().leave(ch);
            } catch {
                /* geen websocket */
            }
            joined.current.delete(key);
            setMembers((m) => {
                const next = { ...m };
                delete next[key];
                return next;
            });
        }
        // Nieuw: tabblad geopend
        for (const [key, ch] of wanted) {
            if (joined.current.has(key)) continue;
            joined.current.set(key, ch);
            const set = (fn: (list: Member[]) => Member[]) =>
                setMembers((m) => ({ ...m, [key]: fn(m[key] ?? []) }));
            try {
                echo()
                    .join(ch)
                    .here((list: Member[]) => set(() => list))
                    .joining((u: Member) =>
                        set((list) => [
                            ...list.filter((x) => x.id !== u.id),
                            u,
                        ]),
                    )
                    .leaving((u: Member) =>
                        set((list) => list.filter((x) => x.id !== u.id)),
                    );
            } catch {
                joined.current.delete(key); // geen websocket: geen aanwezigheid, verder werkt alles
            }
        }
    }, [keys, tenantId, enabled]);

    // Alles verlaten bij uitloggen / weggaan
    useEffect(
        () => () => {
            for (const ch of joined.current.values()) {
                try {
                    echo().leave(ch);
                } catch {
                    /* geen websocket */
                }
            }
            joined.current.clear();
        },
        [],
    );

    // Doorgeven aan de balken in de tabbladen
    useEffect(() => {
        presence.map = members;
        presence.me = me;
        presence.listeners.forEach((l) => l());
    }, [members, me]);
    return null;
}

/** Wie heeft welke kaart open (gevuld door CardPresence, gelezen door de balk in elk tabblad). */
const presence = {
    map: {} as Record<string, Member[]>,
    me: undefined as number | undefined,
    listeners: new Set<() => void>(),
};
const subscribePresence = (l: () => void) => {
    presence.listeners.add(l);
    return () => presence.listeners.delete(l);
};

/** Balken bovenin een tabblad: "gewijzigd door … Verversen" en "… heeft deze kaart open". Per tabblad, dus bij
 * wisselen van tabblad staat alles al goed (geen animatie); alleen een verandering op dit tabblad schuift in of uit. */
export function TabBars({ tabKey }: { tabKey: string }) {
    return (
        <>
            <ChangedBar tabKey={tabKey} />
            <PresenceBar tabKey={tabKey} />
        </>
    );
}

function ChangedBar({ tabKey }: { tabKey: string }) {
    const { tabs, updateMeta } = useTabs();
    const tab = tabs.find((t) => t.key === tabKey);
    const refresh = () => {
        // De verversknop van de kaart doet het (met animatie; bij eigen wijzigingen eerst een vraag)
        const detail = { key: tabKey, discard: false, handled: false };
        window.dispatchEvent(new CustomEvent('tf:refresh-card', { detail }));
        if (detail.handled || !tab) return;
        // Kaart zonder verversknop: zelf verversen (eigen wijzigingen en het bewaarde concept weg)
        window.dispatchEvent(
            new CustomEvent('tf:card-refreshing', { detail: tabKey }),
        );
        sessionStorage.removeItem(draftKey(tabKey));
        updateMeta(tabKey, {
            dirty: false,
            changedElsewhere: false,
            changedBy: undefined,
        });
        router.visit(tab.url, { preserveScroll: true, preserveState: false });
    };
    return (
        <SlideDown open={!!tab?.changedElsewhere}>
            <div className="flex items-center gap-3 border-b border-amber-300 bg-amber-50 px-6 py-[3px] text-[12.5px] leading-5 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                <span>
                    {tn(t('This card has been changed by :name.'), {
                        name: <strong>{tab?.changedBy ?? t('someone else')}</strong>,
                    })}
                </span>
                <button
                    type="button"
                    className="font-semibold underline"
                    onClick={refresh}
                >
                    {t('Reload')}
                </button>
            </div>
        </SlideDown>
    );
}

function PresenceBar({ tabKey }: { tabKey: string }) {
    const list = useSyncExternalStore(
        subscribePresence,
        () => presence.map[tabKey],
    );
    const me = presence.me;
    const [tip, setTip] = useState<{ x: number; y: number } | null>(null);
    const hoverTimer = useRef<number | undefined>(undefined);
    const others = (list ?? [])
        .filter((u) => u.id !== me)
        .filter((u, i, all) => all.findIndex((x) => x.id === u.id) === i);
    const names = others.map((u) => u.name);
    const who = names.length === 1 ? names[0] : `${names.length} behandelaren`;
    const bar = others.length ? (
        <div
            className="flex cursor-default items-center gap-1.5 border-b border-yellow-300 bg-yellow-50 px-6 py-[3px] text-[12.5px] leading-5 text-yellow-950 dark:border-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-100"
            role="status"
            // Wie: na een halve seconde stilhouden op de balk, bij de muisaanwijzer (niet als je er alleen overheen beweegt)
            onMouseMove={(e) => {
                window.clearTimeout(hoverTimer.current);
                setTip(null);
                const at = { x: e.clientX, y: e.clientY };
                hoverTimer.current = window.setTimeout(() => setTip(at), 500);
            }}
            onMouseLeave={() => {
                window.clearTimeout(hoverTimer.current);
                setTip(null);
            }}
        >
            <Eye className="size-3.5 shrink-0" />
            <span>
                {tn(
                    names.length === 1
                        ? t(':who has this card open.')
                        : t(':who have this card open.'),
                    { who: <strong>{who}</strong> },
                )}
            </span>
            {tip &&
                createPortal(
                    <ul
                        className="pointer-events-none fixed z-50 max-w-sm animate-in space-y-0.5 rounded-md border border-white/30 bg-navy px-3 py-1.5 text-xs text-white shadow-lg shadow-black/25 duration-150 fade-in-0 zoom-in-95 dark:border-slate-500"
                        style={{ left: tip.x + 12, top: tip.y + 16 }}
                    >
                        {names.map((n) => (
                            <li key={n}>{n}</li>
                        ))}
                    </ul>,
                    document.body,
                )}
        </div>
    ) : null;
    // Bij wegschuiven de laatste inhoud laten staan tot hij uit beeld is
    const last = useRef<React.ReactNode>(null);
    if (bar) last.current = bar;
    return <SlideDown open={!!bar}>{bar ?? last.current}</SlideDown>;
}
