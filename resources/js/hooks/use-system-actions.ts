import { router, usePage } from '@inertiajs/react';

/**
 * Persoonlijke voorkeur "Systeemacties tonen" (accountmenu en Instellingen → Weergave): uit = in tijdlijnen geen
 * systeemregels (verzonden mails, statuswijzigingen) en geen regels "Originele e-mail". Standaard aan.
 */
export function useSystemActions(): [boolean, (show: boolean) => void] {
    const show =
        usePage<{ preferences?: { system_actions?: boolean } | null }>().props
            .preferences?.system_actions ?? true;
    const set = (value: boolean) =>
        router.patch(
            '/settings/preferences',
            { system_actions: value },
            { preserveScroll: true, preserveState: true },
        );
    return [show, set];
}
