import { router, usePage } from '@inertiajs/react';
import { Check, RefreshCw } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { draftKey, useCurrentTab, useTabs } from '@/components/operator/tabs';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/**
 * Verversen met feedback: icoon draait tijdens laden en toont daarna kort een vinkje.
 */
export function RefreshButton({
    label,
    only,
    className,
}: {
    label?: string;
    only?: string[];
    className?: string;
}) {
    const [state, setState] = useState<'idle' | 'loading' | 'done'>('idle');
    const { url } = usePage();
    const tab = useCurrentTab();
    const { updateMeta } = useTabs();
    // 'save' = je hebt wijzigingen (gewone verversknop); 'elsewhere' = vanuit de balk "gewijzigd door …"
    const [ask, setAsk] = useState<false | 'save' | 'elsewhere'>(false);

    const refresh = (discard = false) => {
        if (state === 'loading') return;
        if (tab?.dirty && !discard) {
            setAsk('save');
            return;
        }
        setAsk(false);
        // Weggooien: ook het bewaarde concept (F5-vangnet), anders komen je wijzigingen meteen terug
        if (discard && tab) sessionStorage.removeItem(draftKey(tab.key));
        if (tab)
            window.dispatchEvent(
                new CustomEvent('tf:card-refreshing', { detail: tab.key }),
            );
        setState('loading');
        const started = Date.now();
        router.visit(url, {
            only,
            // Weggooien = formulier vers laden (wijzigingen weg), kaart blijft open
            preserveState: !discard,
            preserveScroll: true,
            replace: true,
            onSuccess: () => {
                // Vers geladen: balk "gewijzigd door …" weg
                if (tab) updateMeta(tab.key, { changedElsewhere: false });
            },
            onFinish: () => {
                // Minimaal 400ms draaien zodat je het ziet, daarna 1,2s een vinkje
                setTimeout(
                    () => {
                        setState('done');
                        setTimeout(() => setState('idle'), 1200);
                    },
                    Math.max(0, 400 - (Date.now() - started)),
                );
            },
        });
    };

    // Verversen vanuit de gele balk "gewijzigd door …": dezelfde knop (met animatie) doet het werk
    const refreshRef = useRef(refresh);
    refreshRef.current = refresh;
    useEffect(() => {
        const on = (e: Event) => {
            const d = (
                e as CustomEvent<{
                    key: string;
                    discard: boolean;
                    handled: boolean;
                }>
            ).detail;
            if (!tab || d.key !== tab.key || d.handled) return;
            d.handled = true;
            // Eigen wijzigingen: eerst vragen (weggooien of annuleren), opslaan kan niet meer
            if (tab.dirty) setAsk('elsewhere');
            else refreshRef.current(false);
        };
        window.addEventListener('tf:refresh-card', on);
        return () => window.removeEventListener('tf:refresh-card', on);
    }, [tab]);

    return (
        <>
            <Button
                variant="outline"
                size={label ? 'default' : 'icon'}
                onClick={() => refresh()}
                title={t('Reload')}
                className={className}
                aria-busy={state === 'loading'}
            >
                {state === 'done' ? (
                    <Check className="animate-in text-emerald-600 duration-200 zoom-in-50 fade-in" />
                ) : (
                    <RefreshCw
                        className={cn(state === 'loading' && 'animate-spin')}
                    />
                )}
                {label}
            </Button>
            <Dialog open={!!ask} onOpenChange={(o) => !o && setAsk(false)}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{t('Refresh: :title', { title: tab?.title })}</DialogTitle>
                        <DialogDescription>
                            {ask === 'elsewhere'
                                ? t('This card has meanwhile been changed by :name. Refreshing discards your unsaved changes; copy your action text first if needed.', { name: tab?.changedBy ?? t('someone else') })
                                : t('You have changed the card and not saved it yet. Do you want to save first, discard the changes or go back to the card?')}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        {ask === 'save' && (
                            <Button
                                autoFocus
                                onClick={async () => {
                                    setAsk(false);
                                    if (await tab?.save()) refresh(true);
                                }}
                            >
                                {t('Save')}
                            </Button>
                        )}
                        <Button
                            variant={
                                ask === 'elsewhere' ? 'default' : 'outline'
                            }
                            onClick={() => refresh(true)}
                        >
                            {ask === 'elsewhere' ? t('Reload') : t('Throw away')}
                        </Button>
                        <Button variant="outline" onClick={() => setAsk(false)}>
                            {t('Cancel')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
