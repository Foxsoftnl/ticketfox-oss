import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

/**
 * Volledig TicketFox-logo (beeldmerk + woordmerk). `inverted` voor donkere achtergronden.
 */
export default function AppLogo({
    className,
    inverted = false,
}: {
    className?: string;
    inverted?: boolean;
}) {
    return (
        <span className={cn('inline-flex items-center gap-2', className)}>
            <AppLogoIcon className="h-[0.9em] w-auto shrink-0" />
            <span
                className={cn(
                    'leading-none font-extrabold tracking-tight',
                    inverted ? 'text-white' : 'text-navy dark:text-white',
                )}
            >
                TicketFox
            </span>
        </span>
    );
}
