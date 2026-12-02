import type { KeyboardEvent } from 'react';
import { useState } from 'react';
import { t } from '@/lib/i18n';

/**
 * Caps Lock herkennen in een wachtwoordveld. Geef `handlers` (of `field('naam')` bij meerdere velden) aan het
 * invoerveld en toon `<CapsLockNote on={on} />` (of `isOn('naam')`) eronder. De melding verdwijnt als het veld de focus verliest of Caps Lock uit gaat.
 */
export function useCapsLock() {
    const [active, setActive] = useState<string | null>(null);
    const handlersFor = (key: string) => {
        const check = (e: KeyboardEvent<HTMLInputElement>) =>
            setActive(e.getModifierState?.('CapsLock') ? key : null);
        return {
            onKeyDown: check,
            onKeyUp: check,
            onBlur: () => setActive((a) => (a === key ? null : a)),
        };
    };

    return {
        /** Eén veld: `on` en `handlers`. */
        on: active === 'default',
        handlers: handlersFor('default'),
        /** Meerdere velden op één pagina: handlers en status per veld. */
        field: handlersFor,
        isOn: (key: string) => active === key,
    };
}

export function CapsLockNote({ on }: { on: boolean }) {
    if (!on) return null;

    return (
        <p
            role="status"
            className="mt-1 text-xs font-medium text-amber-700 dark:text-amber-400"
        >
            {t('Caps Lock is on')}
        </p>
    );
}
