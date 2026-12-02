import { BellRing, Share } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
type State = {
    allowed: boolean;
    publicKey: string;
    shift_only: boolean;
    on_duty: boolean;
    devices: number;
};

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const send = (method: string, url: string, body?: unknown) =>
    fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrf(),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });

/** VAPID-sleutel (base64url) naar bytes voor pushManager.subscribe. */
function keyBytes(base64: string): Uint8Array<ArrayBuffer> {
    const pad = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    const out = new Uint8Array(new ArrayBuffer(raw.length));
    for (let i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
}

/**
 * Pushmeldingen op dit apparaat aan/uit, standaard alleen tijdens je dienst (planbord). Welke meldingen volgt het
 * belletje. Op een iPhone kan het alleen als TicketFox op het beginscherm staat (regel van Apple).
 */
export function PushSettings() {
    const [state, setState] = useState<State | null>(null);
    const [subscribed, setSubscribed] = useState(false);
    const [busy, setBusy] = useState(false);
    const [msg, setMsg] = useState<string | null>(null);
    const supported =
        'serviceWorker' in navigator &&
        'PushManager' in window &&
        'Notification' in window;
    const ios =
        /iPhone|iPad|iPod/.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const installed =
        window.matchMedia('(display-mode: standalone)').matches ||
        (navigator as { standalone?: boolean }).standalone === true;

    useEffect(() => {
        void send('GET', '/m/push')
            .then((r) => r.json())
            .then(setState)
            .catch(() => {});
        if (supported)
            void navigator.serviceWorker.ready
                .then((reg) => reg.pushManager.getSubscription())
                .then((s) => setSubscribed(!!s))
                .catch(() => {});
    }, [supported]);

    const toggle = async () => {
        if (!state) return;
        setBusy(true);
        setMsg(null);
        try {
            const reg = await navigator.serviceWorker.ready;
            const current = await reg.pushManager.getSubscription();
            if (subscribed && current) {
                await send('DELETE', '/m/push', { endpoint: current.endpoint });
                await current.unsubscribe();
                setSubscribed(false);
                return;
            }
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                setMsg(
                    t('Notifications are not allowed. Turn them on in your phone settings (Notifications → TicketFox).'),
                );
                return;
            }
            const sub =
                current ??
                (await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: keyBytes(state.publicKey),
                }));
            const r = await send('POST', '/m/push', sub.toJSON());
            if (!r.ok) throw new Error();
            setSubscribed(true);
        } catch {
            setMsg(t('Turning on did not work. Please try again.'));
        } finally {
            setBusy(false);
        }
    };

    if (state && !state.allowed) return null;

    return (
        <section className="mx-3 mt-3 overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <div className="flex items-center gap-3 border-b border-gray-200 px-4 py-2.5 dark:border-slate-800">
                <BellRing className="size-4.5 text-primary" />
                <h2 className="flex-1 text-[15px] font-bold">
                    {t('Push notifications on this phone')}
                </h2>
            </div>
            {!supported || (ios && !installed) ? (
                <div className="flex gap-3 px-4 py-3 text-[14px]">
                    <Share className="size-5 shrink-0 text-primary" />
                    <span>
                        {ios
                            ? t('On an iPhone or iPad, push notifications work when TicketFox is on your home screen: in Safari tap Share → Add to Home Screen, and open TicketFox from there.')
                            : t('This browser does not support push notifications.')}
                    </span>
                </div>
            ) : (
                <div className="space-y-3 px-4 py-3 text-[14px]">
                    <button
                        type="button"
                        role="switch"
                        aria-checked={subscribed}
                        disabled={busy || !state}
                        onClick={() => void toggle()}
                        className="flex w-full items-center gap-3 text-left"
                    >
                        <span className="flex-1">
                            <span className="block font-semibold">
                                {subscribed ? t('Switched on') : t('Switched off')}
                            </span>
                            <span className="block text-[13px] text-gray-500">
                                {t('Which notifications: as with the bell (picked up, changed, @mention…).')}
                            </span>
                        </span>
                        <span
                            className={cn(
                                'relative h-7 w-12 shrink-0 rounded-full transition-colors',
                                subscribed ? 'bg-green-500' : 'bg-gray-300',
                            )}
                        >
                            <span
                                className={cn(
                                    'absolute top-0.5 size-6 rounded-full bg-white shadow transition-all',
                                    subscribed ? 'left-5.5' : 'left-0.5',
                                )}
                            />
                        </span>
                    </button>
                    {state && (
                        <label className="flex items-start gap-3">
                            <Checkbox
                                className="mt-0.5"
                                checked={state.shift_only}
                                onCheckedChange={(v) => {
                                    const shift_only = v === true;
                                    setState({ ...state, shift_only });
                                    void send('PUT', '/m/push/instellingen', {
                                        shift_only,
                                    });
                                }}
                            />
                            <span>
                                <span className="block">
                                    {t('Only during my shift')}
                                </span>
                                <span
                                    className={cn(
                                        'block text-[13px]',
                                        state.on_duty
                                            ? 'text-green-700'
                                            : 'text-gray-500',
                                    )}
                                >
                                    {state.on_duty
                                        ? t('According to the planner. You are on shift now.')
                                        : t('According to the planner. You are not on shift now.')}
                                </span>
                            </span>
                        </label>
                    )}
                    {subscribed && (
                        <button
                            type="button"
                            onClick={() =>
                                void send('POST', '/m/push/test').then(() =>
                                    setMsg(
                                        t('Test message sent. You will receive it within a few seconds.'),
                                    ),
                                )
                            }
                            className="h-9 rounded border border-gray-300 px-3 text-[14px] font-semibold"
                        >
                            {t('Send test message')}
                        </button>
                    )}
                    {msg && <p className="text-[13px] text-gray-700">{msg}</p>}
                </div>
            )}
        </section>
    );
}
