import { Head, router } from '@inertiajs/react';
import { CheckCheck, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { MobileHeader } from '@/components/mobile/ui';
import { cn } from '@/lib/utils';
import { intlLocale, t } from '@/lib/i18n';

type N = {
    id: number;
    title: string;
    body: string | null;
    url: string | null;
    ticket_id: number | null;
    read: boolean;
    actor: string | null;
    at: string;
};

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const post = (url: string, method = 'POST') =>
    fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
    });

/** Mobiel adres bij een notificatie: meldingen en assets openen in de app, de rest op de werkplek. */
export function mobileUrl(n: {
    url: string | null;
    ticket_id: number | null;
}): string | null {
    if (n.ticket_id) return `/m/meldingen/${n.ticket_id}`;
    const m = n.url?.match(/^\/(meldingen|assets)\/(\d+)/);
    return m ? `/m/${m[1]}/${m[2]}` : n.url;
}

function ago(iso: string): string {
    const s = (Date.now() - new Date(iso).getTime()) / 1000;
    if (s < 60) return t('just now');
    if (s < 3600) return t(':minutes min', { minutes: Math.floor(s / 60) });
    if (s < 86400) return t(':hours h', { hours: Math.floor(s / 3600) });
    return new Date(iso).toLocaleDateString(intlLocale(), {
        day: 'numeric',
        month: 'short',
    });
}

export default function Notificaties() {
    const [items, setItems] = useState<N[] | null>(null);
    const { ask, dialog } = useConfirm();
    // Verwijderen: direct uit de lijst, op de achtergrond op de server
    const remove = (id: number) => {
        setItems((l) => l?.filter((n) => n.id !== id) ?? l);
        void post(`/notificaties/${id}`, 'DELETE');
    };
    const clearAll = async () => {
        if (
            await ask({
                title: t('Clear all notifications?'),
                confirmLabel: t('Clear (notifications)'),
                destructive: true,
            })
        ) {
            setItems([]);
            void post('/notificaties', 'DELETE');
        }
    };
    const load = () =>
        fetch('/notificaties', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((r) => r.json())
            .then((d) => setItems(d.items))
            .catch(() => setItems([]));
    useEffect(() => {
        void load();
    }, []);

    return (
        <>
            <Head title={t('Notifications')} />
            {dialog}
            <MobileHeader
                title={t('Notifications')}
                back
                right={
                    <div className="flex">
                        {items?.some((n) => !n.read) ? (
                            <button
                                type="button"
                                aria-label={t('Mark all as read')}
                                className="flex size-11 items-center justify-center rounded-full active:bg-gray-100"
                                onClick={() =>
                                    void post(
                                        '/notificaties/alles-gelezen',
                                    ).then(load)
                                }
                            >
                                <CheckCheck className="size-6" />
                            </button>
                        ) : null}
                        {items?.length ? (
                            <button
                                type="button"
                                aria-label={t('Clear all')}
                                className="flex size-11 items-center justify-center rounded-full active:bg-gray-100"
                                onClick={() => void clearAll()}
                            >
                                <Trash2 className="size-6" />
                            </button>
                        ) : null}
                    </div>
                }
            />
            {items === null ? (
                <p className="px-6 py-12 text-center text-gray-500">{t('Loading…')}</p>
            ) : items.length ? (
                <ul className="">
                    {items.map((n) => (
                        <SwipeRow key={n.id} onRemove={() => remove(n.id)}>
                            <button
                                type="button"
                                className="flex w-full gap-3 px-4 py-3 text-left active:bg-gray-50"
                                onClick={() => {
                                    if (!n.read)
                                        void post(
                                            `/notificaties/${n.id}/gelezen`,
                                        );
                                    const url = mobileUrl(n);
                                    if (url) router.visit(url);
                                }}
                            >
                                <span
                                    className={cn(
                                        'mt-1.5 size-2.5 shrink-0 rounded-full',
                                        n.read
                                            ? 'bg-transparent'
                                            : 'bg-primary',
                                    )}
                                />
                                <span className="min-w-0 flex-1">
                                    <span
                                        className={cn(
                                            'block',
                                            !n.read && 'font-semibold',
                                        )}
                                    >
                                        {n.title}
                                    </span>
                                    {n.body && (
                                        <span className="line-clamp-2 block text-[14px] text-gray-600 dark:text-slate-400">
                                            {n.body}
                                        </span>
                                    )}
                                    <span className="block text-[12px] text-gray-500">
                                        {[n.actor, ago(n.at)]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </span>
                            </button>
                        </SwipeRow>
                    ))}
                </ul>
            ) : (
                <p className="px-6 py-12 text-center text-gray-500">
                    {t('No notifications.')}
                </p>
            )}
        </>
    );
}

/** Notificatie naar links vegen om te verwijderen (rode achtergrond met prullenbak), zoals op een telefoon gebruikelijk. */
function SwipeRow({
    children,
    onRemove,
}: {
    children: React.ReactNode;
    onRemove: () => void;
}) {
    const [dx, setDx] = useState(0);
    const [gone, setGone] = useState(false);
    const start = useRef<{
        x: number;
        y: number;
        horizontal: boolean | null;
    } | null>(null);
    const width = useRef(0);
    return (
        <li
            className={cn(
                'relative overflow-hidden border-b border-gray-200 last:border-b-0 dark:border-slate-800',
                gone && 'max-h-0 border-b-0 transition-all duration-200',
            )}
            style={gone ? undefined : { maxHeight: 400 }}
        >
            <div className="absolute inset-0 flex items-center justify-end bg-red-600 pr-6 text-white">
                <Trash2 className="size-6" />
            </div>
            <div
                className={cn(
                    'relative bg-white dark:bg-slate-950',
                    start.current === null &&
                        'transition-transform duration-200',
                )}
                style={{ transform: `translateX(${dx}px)` }}
                onTouchStart={(e) => {
                    const touch = e.touches[0];
                    width.current = e.currentTarget.offsetWidth;
                    start.current = {
                        x: touch.clientX,
                        y: touch.clientY,
                        horizontal: null,
                    };
                }}
                onTouchMove={(e) => {
                    const s = start.current;
                    if (!s) return;
                    const touch = e.touches[0];
                    const mx = touch.clientX - s.x;
                    const my = touch.clientY - s.y;
                    // Pas vegen als de beweging vooral horizontaal is (anders gewoon scrollen)
                    if (
                        s.horizontal === null &&
                        (Math.abs(mx) > 8 || Math.abs(my) > 8)
                    )
                        s.horizontal = Math.abs(mx) > Math.abs(my);
                    if (s.horizontal) setDx(Math.min(0, mx));
                }}
                onTouchEnd={() => {
                    const far = dx < -Math.max(90, width.current * 0.35);
                    start.current = null;
                    if (far) {
                        setDx(-width.current);
                        window.setTimeout(() => setGone(true), 180);
                        window.setTimeout(onRemove, 380);
                    } else setDx(0);
                }}
                onClickCapture={(e) => {
                    // Na vegen geen klik op de notificatie
                    if (dx !== 0) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                }}
            >
                {children}
            </div>
        </li>
    );
}
