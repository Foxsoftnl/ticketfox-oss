import { Check } from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/**
 * Tekst die je met één klik kopieert. Feedback ter plekke (nooit een melding onderin):
 * de tekst wordt kort "Gekopieerd", zonder dat de breedte verspringt.
 * `flash` verhogen = van buitenaf (bv. vanuit een menu) dezelfde feedback tonen.
 */
export function CopyText({
    text,
    className,
    title = t('Click to copy'),
    flash = 0,
    label,
}: {
    text: string;
    /** Opschrift in plaats van de tekst zelf (bv. "Foutgegevens kopiëren") */
    label?: ReactNode;
    className?: string;
    title?: string;
    flash?: number;
}) {
    const [copied, setCopied] = useState(false);
    const timer = useRef<number | undefined>(undefined);

    const show = () => {
        setCopied(true);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => setCopied(false), 500);
    };

    useEffect(() => {
        if (flash) show();
    }, [flash]);
    useEffect(() => () => window.clearTimeout(timer.current), []);

    return (
        <button
            type="button"
            title={title}
            onClick={() => {
                copyToClipboard(text);
                show();
            }}
            className={cn(
                // Een nummer breekt nooit af ("W2611" / "006") en krimpt niet; de tekst ernaast past zich aan
                'relative inline-grid shrink-0 rounded px-1 whitespace-nowrap hover:bg-gray-100 dark:hover:bg-slate-800',
                className,
            )}
        >
            <span
                className={cn(
                    'col-start-1 row-start-1 transition-opacity',
                    copied && 'opacity-0',
                )}
            >
                {label ?? text}
            </span>
            <span
                aria-live="polite"
                // Zwevend over de tekst: bepaalt de breedte niet (anders gaf een kort ID als "FC4" een gat erachter)
                className={cn(
                    'pointer-events-none absolute top-1/2 left-1/2 inline-flex -translate-x-1/2 -translate-y-1/2 items-center justify-center gap-1 text-[0.8em] font-semibold whitespace-nowrap text-primary transition-opacity',
                    copied ? 'opacity-100' : 'opacity-0',
                )}
            >
                <Check className="size-[1em]" /> {t('Copied')}
            </span>
        </button>
    );
}

/**
 * Kopiëren naar het klembord. navigator.clipboard bestaat alleen op een veilige verbinding (https); daarbuiten
 * (bv. http-testomgeving, Safari) via een verborgen tekstveld, zodat kopiëren altijd werkt.
 */
export function copyToClipboard(text: string) {
    const fallback = () => {
        const el = document.createElement('textarea');
        el.value = text;
        el.setAttribute('readonly', '');
        el.style.position = 'fixed';
        el.style.opacity = '0';
        document.body.appendChild(el);
        el.select();
        try {
            document.execCommand('copy');
        } finally {
            el.remove();
        }
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).catch(fallback);
    } else {
        fallback();
    }
}
