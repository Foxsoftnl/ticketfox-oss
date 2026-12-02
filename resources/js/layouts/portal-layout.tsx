import { Link, router, usePage } from '@inertiajs/react';
import { LanguageChoice } from '@/components/language-choice';
import {
    FileSignature,
    BookOpen,
    CircleUserRound,
    House,
    LogOut,
    Megaphone,
    MessageSquareText,
    Monitor,
    Moon,
    Search,
    Sun,
    ShieldCheck,
    TriangleAlert,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

import { t, tc } from '@/lib/i18n';
import { PoweredBy } from '@/components/powered-by';
export type PortalShared = {
    portal: {
        name: string;
        welcome: string;
        person: {
            name: string;
            first_name: string;
            email: string;
            organisation: string | null;
            initials: string;
        } | null;
        knowledge: boolean;
        assets: boolean;
        /** Nieuws in het menu (Instellingen → Selfserviceportal) */
        news?: boolean;
        majors: number;
        show_majors?: boolean;
        manager: boolean;
        approvals: number;
        /** Overeenkomsten die de persoon nog moet ondertekenen */
        agreements?: number;
        /** Ingelogd via het behandelaarsaccount */
        via?: { kind: 'operator' } | null;
    };
    tenant?: { primary_color?: string | null; logo_url?: string | null } | null;
};

/** Selfserviceportal: eigen, rustige opmaak met de huisstijlkleur als accent. */
export default function PortalLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { portal, tenant, flash } = usePage<
        PortalShared & { flash?: { success?: string | null } }
    >().props;
    const url = usePage().url;
    const [menu, setMenu] = useState(false);
    // Kop blijft in beeld; na wat scrollen schuift de navigatie naast het logo (één balk)
    const [compact, setCompact] = useState(false);
    useEffect(() => {
        const onScroll = () =>
            setCompact((c) => (c ? window.scrollY > 24 : window.scrollY > 64));
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);
    const [search, setSearch] = useState(false);
    const [q, setQ] = useState('');
    const menuRef = useRef<HTMLDivElement>(null);
    useEffect(() => {
        if (tenant?.primary_color)
            document.documentElement.style.setProperty(
                '--brand',
                tenant.primary_color,
            );
    }, [tenant?.primary_color]);
    useEffect(() => {
        const close = (e: MouseEvent) =>
            menuRef.current &&
            !menuRef.current.contains(e.target as Node) &&
            setMenu(false);
        document.addEventListener('mousedown', close);
        return () => document.removeEventListener('mousedown', close);
    }, []);

    const nav = portal.person
        ? [
              {
                  href: '/portaal',
                  label: t('Start page'),
                  icon: House,
                  match: ['/portaal?', '/portaal#'],
                  exact: true,
              },
              ...(portal.news !== false && portal.knowledge
                  ? [
                        {
                            href: '/portaal/nieuws',
                            label: t('News'),
                            icon: Megaphone,
                        },
                    ]
                  : []),
              {
                  href: '/portaal/meldingen',
                  label: t('Requests'),
                  icon: MessageSquareText,
                  match: ['/portaal/meldingen', '/portaal/wijzigingen'],
              },
              ...(portal.assets
                  ? [
                        {
                            href: '/portaal/objecten',
                            label: t('My objects'),
                            icon: Monitor,
                        },
                    ]
                  : []),
              // Aantal alleen als er storingen zijn; niet in het menu als storingen uitstaan
              ...(portal.show_majors !== false
                  ? [
                        {
                            href: '/portaal/verstoringen',
                            label: portal.majors
                                ? t('Disruptions (:count)', {
                                      count: portal.majors,
                                  })
                                : t('Disruptions'),
                            icon: TriangleAlert,
                            alert: portal.majors > 0,
                        },
                    ]
                  : []),
              ...(portal.knowledge
                  ? [
                        {
                            href: '/portaal/kennis',
                            label: t('Knowledge'),
                            icon: BookOpen,
                        },
                    ]
                  : []),
              ...(portal.agreements
                  ? [
                        {
                            href: '/portaal/overeenkomsten',
                            label: t('Sign'),
                            icon: FileSignature,
                            count: portal.agreements,
                        },
                    ]
                  : []),
              ...(portal.manager
                  ? [
                        {
                            href: '/portaal/goedkeuringen',
                            label: t('Approvals'),
                            icon: ShieldCheck,
                            count: portal.approvals,
                        },
                    ]
                  : []),
          ]
        : [];

    const renderNav = (inline: boolean) => (
        <nav
            className={cn(
                'flex gap-1 overflow-x-auto text-[14px]',
                inline ? 'h-16 items-stretch' : '-mb-px',
            )}
        >
            {nav.map((n) => {
                const on =
                    'exact' in n && n.exact
                        ? url.split('?')[0] === n.href
                        : (n.match ?? [n.href]).some((m) => url.startsWith(m));
                return (
                    <Link
                        key={n.href}
                        href={n.href}
                        tabIndex={inline === compact ? undefined : -1}
                        className={cn(
                            'flex shrink-0 items-center gap-1.5 border-b-2 px-3',
                            inline ? 'pt-0.5' : 'py-2.5',
                            on
                                ? 'border-primary font-semibold text-gray-900 dark:text-white'
                                : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-300 dark:hover:text-white',
                        )}
                    >
                        <n.icon
                            className={cn('size-4', n.alert && 'text-red-600')}
                        />
                        {n.label}
                        {!!n.count && (
                            <span className="rounded-full bg-amber-500 px-1.5 text-[11px] leading-4 font-bold text-white">
                                {n.count}
                            </span>
                        )}
                    </Link>
                );
            })}
        </nav>
    );

    return (
        <div className="flex min-h-screen flex-col bg-gray-50 text-gray-900 dark:bg-slate-950 dark:text-slate-100">
            {portal.via && (
                <div className="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-amber-100 px-4 py-1.5 text-center text-[13px] text-amber-950 dark:bg-amber-950 dark:text-amber-100">
                    <span>{t('Note: you are logged in as an operator.')}</span>
                    <a
                        href="/werkplek"
                        className="font-semibold underline underline-offset-2"
                    >
                        {t('Back to the operator section')}
                    </a>
                </div>
            )}
            <header
                className={cn(
                    'sticky top-0 z-30 border-b border-gray-200 bg-white transition-shadow duration-300 dark:border-slate-800 dark:bg-slate-900',
                    compact && 'shadow-sm',
                )}
            >
                <div className="mx-auto max-w-6xl px-4">
                    <div className="flex h-16 items-center gap-4">
                        <Link
                            href="/portaal"
                            className="flex shrink-0 items-center gap-2.5 text-[18px] font-semibold"
                        >
                            {tenant?.logo_url ? (
                                <img
                                    src={tenant.logo_url}
                                    alt=""
                                    className="h-8 w-auto"
                                />
                            ) : (
                                <AppLogoIcon className="h-7 w-auto" />
                            )}
                            <span>{portal.name}</span>
                        </Link>
                        {nav.length > 0 && (
                            <div
                                className={cn(
                                    'min-w-0 transition-opacity duration-300',
                                    compact
                                        ? 'opacity-100'
                                        : 'pointer-events-none w-0 opacity-0',
                                )}
                                aria-hidden={!compact}
                            >
                                {compact && renderNav(true)}
                            </div>
                        )}
                        {portal.person && (
                            <div className="ml-auto flex items-center gap-2">
                                {search ? (
                                    <form
                                        onSubmit={(e) => (
                                            e.preventDefault(),
                                            router.get('/portaal/zoeken', { q })
                                        )}
                                        className="relative"
                                    >
                                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-gray-400" />
                                        <input
                                            autoFocus
                                            value={q}
                                            onChange={(e) =>
                                                setQ(e.target.value)
                                            }
                                            onBlur={() =>
                                                !q && setSearch(false)
                                            }
                                            onKeyDown={(e) =>
                                                e.key === 'Escape' &&
                                                setSearch(false)
                                            }
                                            placeholder={t('Search…')}
                                            className="w-64 rounded-full border border-gray-300 bg-white py-1.5 pr-3 pl-8 text-[14px] outline-none focus:border-primary dark:border-slate-600 dark:bg-slate-950"
                                        />
                                    </form>
                                ) : (
                                    <button
                                        type="button"
                                        title={t('Search')}
                                        onClick={() => setSearch(true)}
                                        className="rounded-full p-2 text-gray-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                    >
                                        <Search className="size-5" />
                                    </button>
                                )}
                                <ThemeToggle />
                                <div ref={menuRef} className="relative">
                                    <button
                                        type="button"
                                        onClick={() => setMenu((m) => !m)}
                                        className="flex size-9 items-center justify-center rounded-full bg-primary text-[13px] font-semibold text-white"
                                        title={portal.person.name}
                                    >
                                        {portal.person.initials}
                                    </button>
                                    {menu && (
                                        <div className="absolute right-0 z-20 mt-2 w-64 rounded-xl border border-gray-200 bg-white p-2 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                                            <div className="flex items-center gap-2 px-2 py-2">
                                                <CircleUserRound className="size-8 text-gray-400" />
                                                <div className="min-w-0 text-[13px] leading-tight">
                                                    <div className="truncate font-semibold">
                                                        {portal.person.name}
                                                    </div>
                                                    <div className="truncate text-gray-500">
                                                        {portal.person.email}
                                                    </div>
                                                    {portal.person
                                                        .organisation && (
                                                        <div className="truncate text-gray-500">
                                                            {
                                                                portal.person
                                                                    .organisation
                                                            }
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                            <Link
                                                href="/portaal/profiel"
                                                className="block rounded-md px-2 py-1.5 text-[14px] hover:bg-gray-100 dark:hover:bg-slate-800"
                                            >
                                                {t('My profile')}
                                            </Link>
                                            {portal.assets && (
                                                <Link
                                                    href="/portaal/objecten"
                                                    className="block rounded-md px-2 py-1.5 text-[14px] hover:bg-gray-100 dark:hover:bg-slate-800"
                                                >
                                                    {t('My objects')}
                                                </Link>
                                            )}
                                            <Link
                                                href="/portaal/meldingen"
                                                className="block rounded-md px-2 py-1.5 text-[14px] hover:bg-gray-100 dark:hover:bg-slate-800"
                                            >
                                                {t('My requests')}
                                            </Link>
                                            <LanguageChoice
                                                variant="menu"
                                                className="my-1 border-y py-1"
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        '/portaal/uitloggen',
                                                    )
                                                }
                                                className="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-[14px] hover:bg-gray-100 dark:hover:bg-slate-800"
                                            >
                                                <LogOut className="size-4" />{' '}
                                                {t('Log out')}
                                            </button>
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}
                    </div>
                    {/* Navigatie onder het logo; compact (na scrollen) klapt deze rij vloeiend in en staat hij naast het logo */}
                    {nav.length > 0 && (
                        <div
                            className={cn(
                                'grid transition-[grid-template-rows,opacity] duration-300 ease-out',
                                compact
                                    ? 'grid-rows-[0fr] opacity-0'
                                    : 'grid-rows-[1fr] opacity-100',
                            )}
                            aria-hidden={compact}
                        >
                            <div className="overflow-hidden">
                                {renderNav(false)}
                            </div>
                        </div>
                    )}
                </div>
            </header>
            <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-7">
                {!!portal.agreements &&
                    !url.startsWith('/portaal/overeenkomsten') && (
                        <div className="mb-5 flex flex-wrap items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-[14px] text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <span>
                                {tc(
                                    'An agreement is waiting for you.|:count agreements are waiting for you.',
                                    portal.agreements,
                                )}
                            </span>
                            <Link
                                href="/portaal/overeenkomsten"
                                className="font-semibold underline"
                            >
                                {t('Sign agreement')}
                            </Link>
                        </div>
                    )}
                {flash?.success && !url.startsWith('/portaal/profiel') && (
                    <div className="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-[14px] text-green-900 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200">
                        {flash.success}
                    </div>
                )}
                {children}
            </main>
            <footer className="border-t border-gray-200 bg-white py-4 text-[13px] text-gray-500 dark:border-slate-800 dark:bg-slate-900">
                <div className="mx-auto flex max-w-6xl items-center gap-4 px-4">
                    <span>{portal.name}</span>
                    <PoweredBy />
                    {portal.person && (
                        <Link
                            href="/portaal/diensten"
                            className="ml-auto text-primary hover:underline"
                        >
                            {t('All services')}
                        </Link>
                    )}
                </div>
            </footer>
        </div>
    );
}

/** Licht/donker wisselen (zoals op het inlogscherm); de keuze geldt voor het hele portaal. */
function ThemeToggle() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const dark = resolvedAppearance === 'dark';
    return (
        <button
            type="button"
            title={dark ? t('Light theme') : t('Dark theme')}
            onClick={() => updateAppearance(dark ? 'light' : 'dark')}
            className="rounded-full p-2 text-gray-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-slate-800"
        >
            {dark ? <Sun className="size-5" /> : <Moon className="size-5" />}
        </button>
    );
}
