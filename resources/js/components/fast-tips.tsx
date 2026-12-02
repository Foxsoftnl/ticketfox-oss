import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

/**
 * Snelle tooltips (±0,1 s) voor alles binnen `scope` met een `data-tip`-attribuut.
 * Eén listener i.p.v. een tooltip-component per element; verdwijnt bij klikken of slepen.
 */
export function FastTips({
    scope,
    delay = 100,
}: {
    scope: React.RefObject<HTMLElement | null>;
    delay?: number;
}) {
    const [tip, setTip] = useState<{
        text: string;
        x: number;
        y: number;
        below: boolean;
    } | null>(null);
    const timer = useRef<number | undefined>(undefined);
    const current = useRef<Element | null>(null);

    useEffect(() => {
        const root = scope.current;
        if (!root) return;
        const hide = () => {
            window.clearTimeout(timer.current);
            current.current = null;
            setTip(null);
        };
        const over = (e: MouseEvent) => {
            const el = (e.target as Element).closest('[data-tip]');
            if (el === current.current) return;
            hide();
            if (!el || !root.contains(el)) return;
            current.current = el;
            timer.current = window.setTimeout(() => {
                const text = el.getAttribute('data-tip');
                if (!text) return;
                const r = el.getBoundingClientRect();
                const below = r.top < 60;
                setTip({
                    text,
                    x: r.left + r.width / 2,
                    y: below ? r.bottom + 6 : r.top - 6,
                    below,
                });
            }, delay);
        };
        root.addEventListener('mouseover', over);
        root.addEventListener('mouseleave', hide);
        root.addEventListener('mousedown', hide);
        root.addEventListener('dragstart', hide);
        root.addEventListener('scroll', hide, true);
        return () => {
            hide();
            root.removeEventListener('mouseover', over);
            root.removeEventListener('mouseleave', hide);
            root.removeEventListener('mousedown', hide);
            root.removeEventListener('dragstart', hide);
            root.removeEventListener('scroll', hide, true);
        };
    }, [scope, delay]);

    if (!tip) return null;
    return createPortal(
        <div
            role="tooltip"
            className="pointer-events-none fixed z-[100] max-w-xs rounded-md border border-gray-300 bg-white px-2 py-1 text-[12px] whitespace-pre-line text-gray-900 shadow-md dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"
            style={{
                left: tip.x,
                top: tip.y,
                transform: `translate(-50%, ${tip.below ? '0' : '-100%'})`,
            }}
        >
            {tip.text}
        </div>,
        document.body,
    );
}
