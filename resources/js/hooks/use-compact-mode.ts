import { router, usePage } from '@inertiajs/react';

/**
 * Persoonlijke voorkeur "Compacte modus" (accountmenu en Instellingen → Weergave): invoervelden op kaarten minder hoog
 * en dichter op elkaar, zodat er meer in één keer in beeld past. Standaard uit.
 */
export function useCompactMode(): [boolean, (on: boolean) => void] {
    const on =
        usePage<{ preferences?: { compact?: boolean } | null }>().props
            .preferences?.compact ?? false;
    const set = (value: boolean) =>
        router.patch(
            '/settings/preferences',
            { compact: value },
            { preserveScroll: true, preserveState: true },
        );
    return [on, set];
}
