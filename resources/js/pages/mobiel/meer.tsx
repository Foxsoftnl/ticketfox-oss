import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    Download,
    LogOut,
    Monitor,
    Moon,
    Share,
    Smartphone,
    Sun,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { PushSettings } from '@/components/mobile/push-settings';
import { MobileHeader, initials } from '@/components/mobile/ui';
import { useAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';

type InstallPrompt = Event & { prompt: () => Promise<void> };

/** Vertaalde zin met :naam-plekken die vet worden getoond (namen van knoppen in de browser). */
const withBold = (text: string, parts: Record<string, string>) =>
    text.split(/(:\w+)/).map((s, i) =>
        s.startsWith(':') && parts[s.slice(1)] !== undefined ? (
            <b key={i}>{parts[s.slice(1)]}</b>
        ) : (
            s
        ),
    );

/** Meer: wie je bent, app installeren, weergave (desktop), donker/licht, uitloggen. */
export default function Meer({ company }: { company: string }) {
    const { auth } = usePage<{
        auth: { user: { name: string; email: string } };
    }>().props;
    const { appearance, updateAppearance } = useAppearance();
    const dark =
        appearance === 'dark' ||
        (appearance === 'system' &&
            window.matchMedia('(prefers-color-scheme: dark)').matches);
    const [prompt, setPrompt] = useState<InstallPrompt | null>(null);
    const installed =
        window.matchMedia('(display-mode: standalone)').matches ||
        (navigator as { standalone?: boolean }).standalone === true;
    const ios =
        /iPhone|iPad|iPod/.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    useEffect(() => {
        const h = (e: Event) => {
            e.preventDefault();
            setPrompt(e as InstallPrompt);
        };
        window.addEventListener('beforeinstallprompt', h);
        return () => window.removeEventListener('beforeinstallprompt', h);
    }, []);

    const row =
        'flex w-full items-center gap-3 border-t border-gray-100 px-4 py-3 text-left first:border-t-0 active:bg-gray-50 dark:border-slate-800';

    return (
        <>
            <Head title={t('More')} />
            <MobileHeader title={t('More')} />
            <Card>
                <div className="flex items-center gap-3 px-4 py-4">
                    <span className="flex size-11 items-center justify-center rounded-full bg-gray-200 text-base font-bold text-gray-700">
                        {initials(auth.user.name)}
                    </span>
                    <div className="min-w-0">
                        <div className="truncate font-bold">
                            {auth.user.name}
                        </div>
                        <div className="truncate text-[13px] text-gray-500">
                            {company}
                        </div>
                    </div>
                </div>
            </Card>

            {!installed && (
                <Card title={t('Install app')}>
                    {prompt ? (
                        <button
                            type="button"
                            className={row}
                            onClick={() =>
                                void prompt.prompt().then(() => setPrompt(null))
                            }
                        >
                            <Download className="size-5 text-primary" />
                            <span className="flex-1 font-semibold">
                                {t('Add TicketFox to your home screen')}
                            </span>
                        </button>
                    ) : ios ? (
                        <div className="flex gap-3 px-4 py-3.5 text-[14px]">
                            <Share className="size-5 shrink-0 text-primary" />
                            <span>
                                {withBold(
                                    t(
                                        'In Safari, tap :share and choose :add. TicketFox then opens as an app, without an address bar.',
                                    ),
                                    {
                                        share: t('Share (iOS)'),
                                        add: t('Add to Home Screen'),
                                    },
                                )}
                            </span>
                        </div>
                    ) : (
                        <div className="flex gap-3 px-4 py-3.5 text-[14px]">
                            <Download className="size-5 shrink-0 text-primary" />
                            <span>
                                {withBold(
                                    t(
                                        'Open your browser menu and choose :install or :add.',
                                    ),
                                    {
                                        install: t('Install app'),
                                        add: t('Add to home screen'),
                                    },
                                )}
                            </span>
                        </div>
                    )}
                </Card>
            )}

            {/* Pushnotificaties op deze telefoon (de notificaties zelf staan achter het belletje op Tickets) */}
            <PushSettings />

            <Card>
                <button
                    type="button"
                    className={row}
                    onClick={() => updateAppearance(dark ? 'light' : 'dark')}
                >
                    {dark ? (
                        <Sun className="size-5 text-gray-600" />
                    ) : (
                        <Moon className="size-5 text-gray-600" />
                    )}
                    <span className="flex-1">
                        {dark ? t('Light mode') : t('Dark mode')}
                    </span>
                </button>
                {/* Op een tablet kun je de volledige werkplek gebruiken; dit apparaat onthoudt de keuze */}
                <a href="/weergave/desktop" className={row}>
                    <Monitor className="size-5 text-gray-600" />
                    <span className="flex-1">
                        {t('Desktop view')}
                        <span className="block text-[12px] text-gray-500">
                            {t('Full workspace, e.g. on a tablet')}
                        </span>
                    </span>
                    <ChevronRight className="size-5 text-gray-400" />
                </a>
            </Card>

            <Card>
                {/* Ander soort apparaat kiezen of pincode opnieuw instellen: apparaat vergeten en opnieuw inloggen */}
                <button
                    type="button"
                    className={row}
                    onClick={() => router.post('/m/apparaat/vergeten')}
                >
                    <Smartphone className="size-5 text-gray-600" />
                    <span className="flex-1">
                        {t('Set up device again')}
                        <span className="block text-[12px] text-gray-500">
                            {t('Own or shared, new PIN (you sign in again)')}
                        </span>
                    </span>
                </button>
                <button
                    type="button"
                    className={`${row} text-red-700`}
                    onClick={() => router.post('/logout')}
                >
                    <LogOut className="size-5" />
                    <span className="flex-1 font-semibold">{t('Log out')}</span>
                </button>
            </Card>
        </>
    );
}

/** Groep rijen zoals een sectie op de werkplek (lijnen, geen kaarten). */
function Card({
    title,
    children,
}: {
    title?: string;
    children: React.ReactNode;
}) {
    return (
        <section className="border-b border-gray-200 dark:border-slate-800">
            {title && (
                <h2 className="px-4 pt-3 pb-1 text-[15px] font-bold">
                    {title}
                </h2>
            )}
            {children}
        </section>
    );
}
