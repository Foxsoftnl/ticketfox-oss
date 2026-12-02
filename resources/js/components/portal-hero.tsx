import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';

export type PortalHeroSettings = {
    /** Huisstijlkleur, licht, foto of geen bovenbalk */
    hero?: 'brand' | 'light' | 'photo' | 'none';
    photo?: string | null;
    hero_align?: 'center' | 'left';
    hero_size?: 'compact' | 'normal' | 'large';
};

/**
 * Bovenbalk van de startpagina (portaal én voorbeeld in de SSP-designer): welkomsttekst en zoekbalk op de huisstijlkleur,
 * licht of op een foto; links of gecentreerd; compact, normaal of groot.
 */
export function PortalHero({
    settings,
    greeting,
    welcome,
    subtitle,
    search,
    preview,
}: {
    settings: PortalHeroSettings;
    greeting?: string | null;
    welcome: string;
    subtitle?: string;
    search: string;
    preview?: boolean;
}) {
    const [q, setQ] = useState('');
    if (settings.hero === 'none') return null;
    const hero =
        settings.hero === 'photo' && !settings.photo
            ? 'brand'
            : (settings.hero ?? 'brand');
    const left = settings.hero_align === 'left';
    const size = settings.hero_size ?? 'normal';
    return (
        <section
            className={cn(
                'relative mb-8 overflow-hidden rounded-2xl px-6',
                size === 'compact'
                    ? 'py-6'
                    : size === 'large'
                      ? 'py-20'
                      : 'py-10',
                left ? 'text-left' : 'text-center',
                hero === 'light'
                    ? 'border border-gray-200 bg-white text-gray-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100'
                    : 'bg-primary text-white',
            )}
            style={
                hero === 'photo' && settings.photo
                    ? {
                          backgroundImage: `linear-gradient(rgba(0,0,0,.45), rgba(0,0,0,.45)), url(${settings.photo})`,
                          backgroundSize: 'cover',
                          backgroundPosition: 'center',
                      }
                    : undefined
            }
        >
            {greeting && (
                <p className="mb-1 text-[15px] opacity-90">{greeting}</p>
            )}
            <h1
                className={cn(
                    'font-bold',
                    size === 'compact' ? 'text-2xl' : 'text-3xl',
                    size === 'large' && 'md:text-4xl',
                )}
            >
                {welcome}
            </h1>
            {subtitle && (
                <p
                    className={cn(
                        'mt-2 max-w-2xl text-[15px] opacity-90',
                        !left && 'mx-auto',
                    )}
                >
                    {subtitle}
                </p>
            )}
            <form
                className={cn('relative mt-5 max-w-xl', !left && 'mx-auto')}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!preview) router.get('/portaal/zoeken', { q });
                }}
            >
                <Search className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-gray-400" />
                <input
                    className={cn(
                        'w-full rounded-full border-0 bg-white py-3.5 pr-4 pl-12 text-[15px] text-gray-900 shadow-lg outline-none focus:ring-4',
                        hero === 'light'
                            ? 'ring-1 ring-gray-300 focus:ring-primary/20'
                            : 'focus:ring-white/40',
                    )}
                    placeholder={search}
                    value={q}
                    readOnly={preview}
                    tabIndex={preview ? -1 : undefined}
                    onChange={(e) => setQ(e.target.value)}
                />
            </form>
        </section>
    );
}
