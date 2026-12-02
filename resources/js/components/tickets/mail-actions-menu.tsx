import { Ellipsis, Mail } from 'lucide-react';
import { useState } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

import { t } from '@/lib/i18n';
/** Puntjes naast Status: handmatige e-mailacties; kiezen opent de mail in een eigen tabblad. */
export function MailActionsMenu({ ticketId }: { ticketId: number }) {
    const [items, setItems] = useState<{ id: number; name: string }[] | null>(
        null,
    );
    const load = () =>
        items === null &&
        fetch(`/meldingen/${ticketId}/mail`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : { templates: [] }))
            .then((d) => setItems(d.templates ?? []))
            .catch(() => setItems([]));
    return (
        <DropdownMenu onOpenChange={(o) => o && load()}>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    tabIndex={-1}
                    title={t('Send email')}
                    className="flex size-7 shrink-0 items-center justify-center rounded-full border border-gray-300 text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    <Ellipsis className="size-4" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="min-w-56">
                {items === null && (
                    <div className="px-2 py-1.5 text-[13px] text-gray-500">
                        {t('Loading…')}
                    </div>
                )}
                {items?.length === 0 && (
                    <div className="px-2 py-1.5 text-[13px] text-gray-500">
                        {t('No mail actions')}
                    </div>
                )}
                {items?.map((t) => (
                    <DropdownMenuItem
                        key={t.id}
                        onSelect={() =>
                            window.dispatchEvent(
                                new CustomEvent('tf:open', {
                                    detail: `/meldingen/${ticketId}/mail/opstellen?actie=${t.id}`,
                                }),
                            )
                        }
                    >
                        <Mail className="size-4" /> {t.name}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
