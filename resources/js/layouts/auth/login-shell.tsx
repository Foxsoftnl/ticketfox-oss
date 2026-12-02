import { usePage } from '@inertiajs/react';
import { Moon, Sun } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLogo from '@/components/app-logo';
import AppLogoIcon from '@/components/app-logo-icon';

import { t } from '@/lib/i18n';
import { PoweredBy } from '@/components/powered-by';
export type LoginBrandingProps = {
    name: string;
    welcome: string;
    logo_url: string | null;
    photo_url: string;
    portal_logo_url?: string | null;
    portal_photo_url?: string | null;
    /** Logo voor de donkere modus (anders het gewone logo) */
    logo_dark_url?: string | null;
    portal_logo_dark_url?: string | null;
    /** Foto voor de donkere modus (anders de gewone foto) */
    photo_dark_url?: string | null;
    portal_photo_dark_url?: string | null;
    link?: { url: string; text: string };
    privacy_url?: string;
    sso_text?: string;
    portal: boolean;
    portal_login: 'both' | 'password' | 'link';
    sso: {
        label: string;
        behandelaar: 'off' | 'optional' | 'only';
        portaal: 'off' | 'optional' | 'only';
        break_glass: boolean;
    };
};

const KEY = 'tf-login-theme';

function initialTheme(): 'light' | 'dark' {
    if (typeof window === 'undefined') return 'light';
    const saved = window.localStorage.getItem(KEY);
    if (saved === 'light' || saved === 'dark') return saved;
    return window.matchMedia('(prefers-color-scheme: dark)').matches
        ? 'dark'
        : 'light';
}

/**
 * Inlogscherm: links een lichte of donkere balk (volgt het systeem, zon/maan om te wisselen) met bovenin het eigen logo
 * en onderin TicketFox; rechts de foto van de omgeving (Huisstijl → Inlogscherm) of de standaardafbeelding.
 */
export default function LoginShell({
    children,
}: {
    children: React.ReactNode;
}) {
    const { login, tenant, mode } = usePage<{
        login: LoginBrandingProps | null;
        tenant?: { primary_color?: string | null } | null;
        mode?: string | null;
    }>().props;
    // Inloggen op de selfserviceportal: eigen logo/foto als die er zijn (Look & Feel), anders die van de behandelaars
    const isPortal =
        mode === 'portaal' ||
        (typeof window !== 'undefined' &&
            window.location.pathname.startsWith('/portaal'));
    const [theme, setTheme] = useState<'light' | 'dark'>(initialTheme);
    // Donkere modus: eerst het donkere logo van het portaal/de behandelaars, anders het gewone logo
    const dark = theme === 'dark';
    const logoUrl =
        (isPortal && dark ? login?.portal_logo_dark_url : null) ??
        (isPortal ? login?.portal_logo_url : null) ??
        (dark ? login?.logo_dark_url : null) ??
        login?.logo_url ??
        null;
    const photoUrl =
        (isPortal && dark ? login?.portal_photo_dark_url : null) ??
        (isPortal ? login?.portal_photo_url : null) ??
        (dark ? login?.photo_dark_url : null) ??
        login?.photo_url ??
        '/images/login-default.svg';

    useEffect(() => {
        const root = document.documentElement;
        const had = root.classList.contains('dark');
        root.classList.toggle('dark', theme === 'dark');
        return () => void root.classList.toggle('dark', had);
    }, [theme]);
    useEffect(() => {
        if (tenant?.primary_color)
            document.documentElement.style.setProperty(
                '--brand',
                tenant.primary_color,
            );
    }, [tenant?.primary_color]);

    const toggle = () => {
        const next = theme === 'dark' ? 'light' : 'dark';
        window.localStorage.setItem(KEY, next);
        setTheme(next);
    };

    return (
        <div className="flex min-h-svh bg-background text-foreground">
            <div className="relative z-10 flex w-full flex-col px-8 py-8 shadow-[8px_0_40px_rgba(0,0,0,0.12)] sm:px-12 lg:w-[500px] lg:shrink-0 xl:w-[540px]">
                <header className="flex min-h-12 items-center">
                    {logoUrl && login ? (
                        <img
                            src={logoUrl}
                            alt={login.name}
                            className="max-h-12 max-w-[260px] object-contain"
                        />
                    ) : login ? (
                        <span className="flex items-center gap-2.5 text-[20px] font-bold tracking-tight">
                            <AppLogoIcon className="h-7 w-auto" />
                            {login.name}
                        </span>
                    ) : (
                        <AppLogo className="text-2xl" />
                    )}
                </header>
                <main className="flex flex-1 items-center py-10">
                    <div className="w-full">
                        {children}
                        {login?.link?.url && (
                            <p className="mt-6 text-[13px] text-muted-foreground">
                                <a
                                    href={login.link.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="text-primary hover:underline"
                                >
                                    {login.link.text || login.link.url}
                                </a>
                            </p>
                        )}
                    </div>
                </main>
                <footer className="flex items-center gap-3 text-[12px] text-muted-foreground">
                    <PoweredBy />
                    {login?.privacy_url && (
                        <a
                            href={login.privacy_url}
                            target="_blank"
                            rel="noreferrer"
                            className="hover:text-foreground hover:underline"
                        >
                            {t('Privacy policy')}
                        </a>
                    )}
                    <button
                        type="button"
                        onClick={toggle}
                        title={
                            theme === 'dark'
                                ? t('Light theme')
                                : t('Dark theme')
                        }
                        aria-label={
                            theme === 'dark'
                                ? t('Light theme')
                                : t('Dark theme')
                        }
                        className="ml-auto flex size-9 items-center justify-center rounded-full border border-border text-muted-foreground transition hover:bg-muted hover:text-foreground"
                    >
                        {theme === 'dark' ? (
                            <Sun className="size-4" />
                        ) : (
                            <Moon className="size-4" />
                        )}
                    </button>
                </footer>
            </div>
            <div className="relative hidden flex-1 overflow-hidden lg:block">
                <img
                    src={photoUrl}
                    alt=""
                    // Smaller venster: de rechterkant van de foto blijft in beeld (daar staat meestal het onderwerp)
                    className="absolute inset-0 size-full object-cover object-right"
                />
            </div>
        </div>
    );
}
