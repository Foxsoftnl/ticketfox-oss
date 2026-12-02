import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

/**
 * Naamsvermelding "Powered by Foxsoft TicketFox" met het logo. Verplicht volgens de licentie (AGPL-3.0-only met
 * aanvullende voorwaarden, zie LICENSE): staat op het inlogscherm, onder in het portaal en op Over TicketFox.
 * Bewust niet vertaald: de licentie noemt deze exacte tekst.
 */
export function PoweredBy({ className }: { className?: string }) {
    return (
        <a
            href="https://ticketfox.cloud"
            target="_blank"
            rel="noreferrer"
            className={cn(
                'inline-flex items-center gap-1.5 text-[12px] text-muted-foreground hover:text-foreground',
                className,
            )}
        >
            <AppLogoIcon className="h-3.5 w-auto" />
            <span>Powered by Foxsoft TicketFox</span>
        </a>
    );
}
