import { router, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

type Choice = { value: string; label: string };

/**
 * Taalkeuze: alleen te zien als de organisatie meer dan één taal aanbiedt (Instellingen → Land en taal).
 * Na de keuze laadt de pagina opnieuw in de nieuwe taal.
 *   variant "buttons": rij knoppen (profiel, inlogscherm)
 *   variant "menu": regels in een uitklapmenu (portaal)
 */
export function LanguageChoice({
    variant = 'buttons',
    className,
}: {
    variant?: 'buttons' | 'menu';
    className?: string;
}) {
    const { languages, locale } = usePage<{
        languages?: Choice[];
        locale: string;
    }>().props;
    if (!languages || languages.length < 2) return null;

    const choose = (language: string) => {
        if (language === locale) return;
        router.post(
            '/taal',
            { language },
            {
                preserveScroll: true,
                onSuccess: () => window.location.reload(),
            },
        );
    };

    if (variant === 'menu') {
        return (
            <div className={className}>
                {languages.map((l) => (
                    <button
                        key={l.value}
                        type="button"
                        lang={l.value}
                        onClick={() => choose(l.value)}
                        className="flex w-full items-center justify-between rounded-md px-2 py-1.5 text-left text-[14px] hover:bg-gray-100 dark:hover:bg-slate-800"
                    >
                        {l.label}
                        {l.value === locale && <Check className="size-4" />}
                    </button>
                ))}
            </div>
        );
    }

    return (
        <div className={cn('inline-flex rounded-md border', className)}>
            {languages.map((l, i) => (
                <button
                    key={l.value}
                    type="button"
                    lang={l.value}
                    aria-pressed={l.value === locale}
                    onClick={() => choose(l.value)}
                    className={cn(
                        'px-3 py-1.5 text-sm',
                        i > 0 && 'border-l',
                        l.value === locale
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-muted',
                    )}
                >
                    {l.label}
                </button>
            ))}
        </div>
    );
}
