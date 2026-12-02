import { Link, router, usePage } from '@inertiajs/react';
import { Boxes, CalendarDays, ClipboardList, Menu, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
type Flash = { success?: string | null; error?: string | null };

/** Gezet zodra de app in deze sessie open is (en na ontgrendelen); leeg = app net geopend. */
export const OPEN_KEY = 'tf:m:open';

/**
 * TicketFox Mobiel: wit en rustig zoals de werkplek, onderbalk met Werk, Assets, Nieuw en Meer.
 * Registreert de service worker zodat de app op het beginscherm gezet kan worden.
 */
export default function MobileLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const page = usePage<{
        flash?: Flash;
        modules?: Record<string, boolean>;
        mobile?: {
            tickets_create: boolean;
            assets_view: boolean;
            planning?: boolean;
            lock: { on_open: boolean; minutes: number } | null;
        };
    }>();
    const [notice, setNotice] = useState<Flash | null>(null);
    const path = page.url.split('?')[0];
    const assetsOn =
        page.props.modules?.assets !== false &&
        page.props.mobile?.assets_view !== false;
    const createOn = page.props.mobile?.tickets_create !== false;
    // Apparaat kiezen en ontgrendelen: zonder onderbalk
    const bare = path === '/m/apparaat' || path === '/m/ontgrendelen';

    // Na opslaan (bv. gereedmelden) een mail die eerst getoond moet worden (Actiebeheer): direct het mailscherm
    const mailReview = (
        page.props as {
            mailReview?: { ticket_id: number; action_id: number }[];
        }
    ).mailReview;
    useEffect(() => {
        const m = mailReview?.[0];
        if (m)
            router.visit(
                `/m/meldingen/${m.ticket_id}/mail?actie=${m.action_id}`,
            );
    }, [mailReview]);

    useEffect(() => {
        if ('serviceWorker' in navigator)
            navigator.serviceWorker
                .register('/m/sw.js', { scope: '/' })
                .catch(() => {});
    }, []);

    // Pincode: bij openen van de app (nieuwe sessie van het tabblad/de app) en na lang op de achtergrond vergrendelen
    const lock = page.props.mobile?.lock ?? null;
    useEffect(() => {
        if (!lock || bare) return;
        const lockNow = () =>
            router.post('/m/vergrendelen', {
                terug: window.location.pathname + window.location.search,
            });
        if (lock.on_open && !sessionStorage.getItem(OPEN_KEY)) {
            sessionStorage.setItem(OPEN_KEY, '1');
            lockNow();
            return;
        }
        sessionStorage.setItem(OPEN_KEY, '1');
        let hiddenAt = 0;
        const vis = () => {
            if (document.visibilityState === 'hidden') hiddenAt = Date.now();
            else if (hiddenAt && Date.now() - hiddenAt > lock.minutes * 60_000)
                lockNow();
        };
        document.addEventListener('visibilitychange', vis);
        return () => document.removeEventListener('visibilitychange', vis);
    }, [lock?.on_open, lock?.minutes, bare]);

    // Melding van de server (opgeslagen, gereed, fout) kort bovenin, op de plek waar je kijkt
    useEffect(() => {
        const f = page.props.flash;
        if (!f?.success && !f?.error) return;
        setNotice({ success: f.success, error: f.error });
        const t = window.setTimeout(() => setNotice(null), 3000);
        return () => window.clearTimeout(t);
    }, [page.props.flash]);

    const tab = (
        href: string,
        label: string,
        Icon: typeof Menu,
        active: boolean,
    ) => (
        <Link
            href={href}
            className={cn(
                'flex flex-1 flex-col items-center gap-0.5 border-t-2 pt-1.5 pb-1 text-[11px] font-medium',
                active
                    ? 'border-primary text-primary'
                    : 'border-transparent text-gray-500 dark:text-slate-400',
            )}
        >
            <Icon className="size-5.5" strokeWidth={active ? 2.2 : 1.8} />
            {label}
        </Link>
    );

    return (
        <div className="min-h-dvh bg-slate-100 text-[15px] text-gray-900 dark:bg-slate-950 dark:text-slate-100 [&_input]:text-base [&_select]:text-base [&_textarea]:text-base">
            {notice && (
                <div
                    className={cn(
                        'fixed inset-x-3 top-[calc(env(safe-area-inset-top)+60px)] z-50 rounded border px-3 py-2 text-[14px] shadow-md',
                        notice.error
                            ? 'border-red-300 bg-red-50 text-red-800'
                            : 'border-green-300 bg-green-50 text-green-800',
                    )}
                    onClick={() => setNotice(null)}
                >
                    {notice.error ?? notice.success}
                </div>
            )}
            {/* Onderbalk altijd in beeld (met één tik terug naar Tickets); op een melding staat het actieveld erboven */}
            <div
                className={
                    bare ? '' : 'pb-[calc(env(safe-area-inset-bottom)+60px)]'
                }
            >
                {children}
            </div>
            <nav
                hidden={bare}
                className="fixed inset-x-0 bottom-0 z-40 flex border-t border-gray-300 bg-white pb-[env(safe-area-inset-bottom)] dark:border-slate-800 dark:bg-slate-900"
            >
                {tab(
                    '/m',
                    'Tickets',
                    ClipboardList,
                    path === '/m' ||
                        path === '/m/notificaties' ||
                        (path.startsWith('/m/meldingen/') &&
                            path !== '/m/meldingen/nieuw'),
                )}
                {assetsOn &&
                    tab(
                        '/m/assets',
                        'Assets',
                        Boxes,
                        path.startsWith('/m/assets'),
                    )}
                {createOn &&
                    tab(
                        '/m/meldingen/nieuw',
                        t('Add new'),
                        Plus,
                        path === '/m/meldingen/nieuw',
                    )}
                {page.props.mobile?.planning &&
                    tab(
                        '/m/planbord',
                        t('Planner'),
                        CalendarDays,
                        path === '/m/planbord',
                    )}
                {tab('/m/meer', t('More'), Menu, path === '/m/meer')}
            </nav>
        </div>
    );
}
