import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import OperatorLayout from '@/layouts/operator-layout';
import MobileLayout from '@/layouts/mobile-layout';
import PortalLayout from '@/layouts/portal-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { configureEcho } from '@laravel/echo-react';
import { router } from '@inertiajs/react';
import { loadLocale, locale } from '@/lib/i18n';
import { layoutFor } from '@/lib/page-layouts';

// Pagina's van de kern, en (alleen in de build van TicketFox Cloud) die uit cloud/: een glob op een map die niet
// bestaat is gewoon leeg, dus de open-source build heeft ze niet
const pages = import.meta.glob('./pages/**/*.tsx');
const cloudPages = import.meta.glob('../../cloud/resources/js/pages/**/*.tsx');
import.meta.glob('../../cloud/resources/js/register.ts', { eager: true });

// Live updates via Reverb: zelfde host als de pagina (werkt ook via het netwerkadres), poort uit .env
const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
configureEcho({
    broadcaster: 'reverb',
    // Sleutel van deze installatie (meta-tag uit de server), anders die van de build
    key:
        document
            .querySelector('meta[name="tf-realtime-key"]')
            ?.getAttribute('content') || import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: window.location.hostname,
    // Productie: via dezelfde ingang als de pagina (poort en https van het adres), zodat het werkt op ticketfox.cloud,
    // achter Caddy of een eigen proxy en op een IP-adres. Ontwikkelen: Reverb op een eigen poort (8081).
    wsPort: import.meta.env.PROD
        ? Number(window.location.port || 80)
        : Number(import.meta.env.VITE_REVERB_PORT ?? 8081),
    wssPort: import.meta.env.PROD
        ? Number(window.location.port || 443)
        : Number(import.meta.env.VITE_REVERB_PORT ?? 8081),
    forceTLS: import.meta.env.PROD
        ? window.location.protocol === 'https:'
        : (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel: { name: string }) => ({
        // eslint-disable-next-line @typescript-eslint/no-explicit-any
        authorize: (
            socketId: string,
            callback: (error: Error | null, data: any) => void,
        ) => {
            fetch('/broadcasting/auth', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf(),
                },
                body: JSON.stringify({
                    socket_id: socketId,
                    channel_name: channel.name,
                }),
            })
                .then((r) =>
                    r.ok
                        ? r.json()
                        : Promise.reject(new Error(`auth ${r.status}`)),
                )
                .then((data) => callback(null, data))
                .catch((e) => callback(e, null));
        },
    }),
});

const appName = import.meta.env.VITE_APP_NAME || 'TicketFox';

// Eerst de vertalingen van de taal die de server koos (<html lang>), dan pas de app tekenen
void loadLocale(document.documentElement.lang).then(() =>
    createInertiaApp({
        title: (title) => (title ? `${title} - ${appName}` : appName),
        resolve: async (name) => {
            const load =
                pages[`./pages/${name}.tsx`] ??
                cloudPages[`../../cloud/resources/js/pages/${name}.tsx`];
            if (!load) throw new Error(`Page not found: ${name}`);
            return ((await load()) as { default: unknown }).default as never;
        },
        layout: (name) => {
            const extra = layoutFor(name);
            if (extra) return extra.layout as never;
            switch (true) {
                case name === 'feedback' ||
                    name === 'setup' ||
                    name.startsWith('beheer/'):
                    return null;
                case name.startsWith('auth/'):
                    return AuthLayout;
                case name.startsWith('portaal/'):
                    return PortalLayout;
                case name.startsWith('mobiel/'):
                    return MobileLayout;
                case name.startsWith('settings/'):
                    return [OperatorLayout, SettingsLayout];
                default:
                    return OperatorLayout;
            }
        },
        strictMode: true,
        withApp(app) {
            return (
                <TooltipProvider delayDuration={0}>
                    {app}
                    <Toaster />
                </TooltipProvider>
            );
        },
        progress: {
            color: '#4B5563',
        },
    }),
);

// Andere taal na een navigatie (inloggen, taal gekozen): opnieuw laden, want de vertalingen liggen per paginalading vast
router.on('navigate', (event) => {
    const next = (event.detail.page.props as { locale?: string }).locale;
    if (next && next.split('-')[0] !== locale()) window.location.reload();
});

// Safari/Chrome herstellen een gesloten tab soms uit hun geheugen (bfcache). Die oude pagina past niet bij het
// neutrale adres (/werkplek) en de sessie kan verlopen zijn → altijd vers laden (sessie verlopen = inlogscherm).
window.addEventListener('pageshow', (e) => {
    if (e.persisted) window.location.reload();
});

// This will set light / dark mode on load...
initializeTheme();
