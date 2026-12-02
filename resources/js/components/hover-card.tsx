import { createPortal } from 'react-dom';
import { useEffect, useRef, useState } from 'react';

type Card = {
    icon: string;
    title: string;
    subtitle?: string | null;
    lines: [string, string][];
};
const cache = new Map<string, Promise<Card | null>>();

function load(url: string): Promise<Card | null> {
    if (!cache.has(url)) {
        cache.set(
            url,
            fetch(`/kaartinfo?url=${encodeURIComponent(url)}`, {
                headers: { Accept: 'application/json' },
            })
                .then((r) => (r.ok ? (r.json() as Promise<Card>) : null))
                .catch(() => null),
        );
    }
    return cache.get(url)!;
}

/** Kaart-URL bij een @vermelding of automatische koppeling in meldingtekst. */
export function cardUrlFor(el: HTMLElement | null): string | null {
    if (!el) return null;
    const auto = el.closest<HTMLElement>('[data-autolink]');
    if (auto?.dataset.autolink) return auto.dataset.autolink;
    const id =
        el.closest<HTMLElement>('[data-type="mention"]')?.dataset.id ?? '';
    if (id.startsWith('u:')) return `/behandelaars/${id.slice(2)}`;
    if (id.startsWith('p:')) return `/personen/${id.slice(2)}`;
    return null;
}

/**
 * Tooltip met basisinfo bij hoveren over een getagde persoon/behandelaar of een herkend nummer (middel, melding).
 * Verschijnt na een korte pauze, zonder klik.
 */
export function useHoverCard() {
    const [state, setState] = useState<{
        card: Card;
        x: number;
        y: number;
        below: boolean;
    } | null>(null);
    const timer = useRef<number | undefined>(undefined);
    const current = useRef<string | null>(null);

    useEffect(() => () => window.clearTimeout(timer.current), []);

    const onMouseOver = (e: React.MouseEvent) => {
        const target = e.target as HTMLElement;
        const url = cardUrlFor(target);
        if (url === current.current) return;
        current.current = url;
        window.clearTimeout(timer.current);
        setState(null);
        if (!url) return;
        const el =
            (target.closest(
                '[data-autolink], [data-type="mention"]',
            ) as HTMLElement) ?? target;
        timer.current = window.setTimeout(() => {
            void load(url).then((card) => {
                if (!card || current.current !== url) return;
                const r = el.getBoundingClientRect();
                const below = r.bottom + 180 < window.innerHeight;
                setState({
                    card,
                    x: Math.min(r.left, window.innerWidth - 330),
                    y: below ? r.bottom + 6 : r.top - 6,
                    below,
                });
            });
        }, 250);
    };
    const onMouseLeave = () => {
        current.current = null;
        window.clearTimeout(timer.current);
        setState(null);
    };

    const node =
        state &&
        createPortal(
            <div
                role="tooltip"
                style={{
                    left: state.x,
                    top: state.y,
                    transform: state.below ? undefined : 'translateY(-100%)',
                }}
                className="pointer-events-none fixed z-[100] w-80 rounded-md border border-gray-200 bg-white p-3 text-[12px] shadow-lg dark:border-slate-700 dark:bg-slate-900"
            >
                <div className="text-[13px] font-semibold">
                    {state.card.title}
                </div>
                {state.card.subtitle && (
                    <div className="mb-1.5 text-gray-500">
                        {state.card.subtitle}
                    </div>
                )}
                {state.card.lines.length > 0 && (
                    <dl className="grid grid-cols-[100px_minmax(0,1fr)] gap-x-2 gap-y-0.5">
                        {state.card.lines.map(([k, v]) => (
                            <div key={k} className="contents">
                                <dt className="text-gray-500">{k}</dt>
                                <dd className="truncate">{v}</dd>
                            </div>
                        ))}
                    </dl>
                )}
            </div>,
            document.body,
        );

    return { onMouseOver, onMouseLeave, node };
}
