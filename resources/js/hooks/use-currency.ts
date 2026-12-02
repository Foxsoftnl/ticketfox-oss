import { usePage } from '@inertiajs/react';

import { intlLocale } from '@/lib/i18n';
/** Valuta van de omgeving (Instellingen → Land en taal): teken en of het voor of achter het bedrag staat. */
export function useCurrency() {
    const c = usePage<{
        ui?: { currency?: { symbol: string; position: string } } | null;
    }>().props.ui?.currency ?? { symbol: '€', position: 'prefix' };
    const format = (amount: number | string | null | undefined) => {
        const n = Number(amount ?? 0).toLocaleString(intlLocale(), {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
        return c.position === 'postfix'
            ? `${n} ${c.symbol}`
            : `${c.symbol} ${n}`;
    };
    return { symbol: c.symbol, position: c.position, format };
}
