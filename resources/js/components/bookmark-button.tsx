import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Star } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/**
 * Bladwijzer (ster) op een kaart: aan = in "Mijn bladwijzers" en een notificatie als iemand anders de kaart bijwerkt.
 * `url` = het adres van de kaart (bv. /wijzigingen/12); de ster post naar `${url}/bladwijzer`.
 */
export function BookmarkButton({
    url,
    bookmarked,
}: {
    url: string;
    bookmarked: boolean;
}) {
    // Meteen tonen (niet wachten op de server); bij een fout terug naar de echte stand
    const [on, setOn] = useState(bookmarked);
    useEffect(() => setOn(bookmarked), [bookmarked]);
    return (
        <Button
            variant="outline"
            size="icon"
            title={on ? t('Remove bookmark') : t('Add bookmark')}
            onClick={() => {
                setOn(!on);
                router.post(
                    `${url}/bladwijzer`,
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        onError: () => setOn(bookmarked),
                    },
                );
            }}
        >
            <Star className={cn(on && 'fill-primary text-primary')} />
        </Button>
    );
}
