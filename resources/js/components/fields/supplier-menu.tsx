import { Ellipsis, ExternalLink, Search } from 'lucide-react';
import { useState } from 'react';
import { LinkDialog } from '@/components/link-dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

import { t } from '@/lib/i18n';
/** Puntjesmenu naast Leverancier (zoals bij Behandelaar): zoeken in alle leveranciers of de gekozen kaart openen. */
export function SupplierMenu({
    value,
    disabled,
    onPick,
}: {
    value: number | null;
    disabled?: boolean;
    onPick: (id: number) => void;
}) {
    const [open, setOpen] = useState(false);
    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        tabIndex={-1}
                        title={t('More options')}
                        className="flex size-7 shrink-0 items-center justify-center rounded-full border border-gray-300 text-gray-500 hover:bg-gray-100 hover:text-gray-900 disabled:opacity-40 dark:border-slate-600 dark:hover:bg-slate-800"
                    >
                        <Ellipsis className="size-4" />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" className="min-w-48">
                    <DropdownMenuItem
                        disabled={disabled}
                        onSelect={() => setOpen(true)}
                    >
                        <Search className="size-4" /> {t('Search…')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={!value}
                        onSelect={() =>
                            value &&
                            window.dispatchEvent(
                                new CustomEvent('tf:open', {
                                    detail: `/leveranciers/${value}`,
                                }),
                            )
                        }
                    >
                        <ExternalLink className="size-4" /> {t('Open supplier')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <LinkDialog
                open={open}
                onOpenChange={setOpen}
                title={t('Search supplier')}
                resource="leveranciers"
                single
                exclude={[]}
                onLink={(ids) => {
                    if (ids[0]) onPick(ids[0]);
                    setOpen(false);
                }}
            />
        </>
    );
}
