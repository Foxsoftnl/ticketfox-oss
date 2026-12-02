import { useEffect, useRef } from 'react';

/**
 * Registreert een sneltoets, bv. useShortcut('ctrl+s', fn).
 *
 * TicketFox-regel: elke sneltoets met Ctrl werkt óók met Alt (en andersom). Schrijf dus gewoon
 * 'ctrl+s'; Alt+S werkt automatisch mee. In de UI tonen we alleen "Ctrl".
 * Werkt op basis van e.code zodat Alt-combinaties op macOS (die speciale tekens geven) ook werken.
 */
export function useShortcut(
    combos: string | string[],
    handler: (e: KeyboardEvent) => void,
    {
        allowInInputs = true,
        enabled = true,
    }: { allowInInputs?: boolean; enabled?: boolean } = {},
) {
    const ref = useRef(handler);
    ref.current = handler;

    useEffect(() => {
        const list = (Array.isArray(combos) ? combos : [combos])
            .flatMap(withCtrlAltTwin)
            .map(parse);

        if (!enabled) return;
        const onKey = (e: KeyboardEvent) => {
            if (!allowInInputs && isTyping(e)) return;
            if (list.some((c) => matches(c, e))) {
                e.preventDefault();
                e.stopPropagation();
                ref.current(e);
            }
        };

        window.addEventListener('keydown', onKey, { capture: true });
        return () =>
            window.removeEventListener('keydown', onKey, { capture: true });
    }, [
        Array.isArray(combos) ? combos.join('|') : combos,
        allowInInputs,
        enabled,
    ]);
}

/** 'ctrl+s' → ['ctrl+s', 'alt+s'] en 'alt+s' → ['alt+s', 'ctrl+s']. */
function withCtrlAltTwin(combo: string): string[] {
    const parts = combo.toLowerCase().split('+');
    const hasCtrl = parts.includes('ctrl');
    const hasAlt = parts.includes('alt');
    if (hasCtrl === hasAlt) return [combo];
    const twin = parts
        .map((p) => (p === 'ctrl' ? 'alt' : p === 'alt' ? 'ctrl' : p))
        .join('+');
    return [combo, twin];
}

type Combo = {
    ctrl: boolean;
    alt: boolean;
    shift: boolean;
    meta: boolean;
    key: string;
};

function parse(combo: string): Combo {
    const parts = combo.toLowerCase().split('+');
    return {
        ctrl: parts.includes('ctrl'),
        alt: parts.includes('alt'),
        shift: parts.includes('shift'),
        meta: parts.includes('meta') || parts.includes('cmd'),
        key: parts[parts.length - 1],
    };
}

function keyFromEvent(e: KeyboardEvent): string {
    if (e.code.startsWith('Key')) return e.code.slice(3).toLowerCase();
    if (e.code.startsWith('Digit')) return e.code.slice(5);
    // Alt+Spatie geeft op de Mac een vaste spatie als teken; op de toets letten
    if (e.code === 'Space') return 'space';
    return e.key.toLowerCase();
}

function matches(c: Combo, e: KeyboardEvent) {
    return (
        c.ctrl === e.ctrlKey &&
        c.alt === e.altKey &&
        c.shift === e.shiftKey &&
        c.meta === e.metaKey &&
        c.key === keyFromEvent(e)
    );
}

function isTyping(e: KeyboardEvent) {
    const t = e.target as HTMLElement | null;
    return (
        !!t &&
        (t.isContentEditable ||
            ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName))
    );
}
