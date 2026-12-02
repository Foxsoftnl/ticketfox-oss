import { useCallback, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import { t } from '@/lib/i18n';
type Ask = {
    title: string;
    message?: ReactNode;
    /** Tekst op de bevestigknop (standaard "OK") */
    confirmLabel?: string;
    cancelLabel?: string;
    /** Rode knop (verwijderen, weggooien) */
    destructive?: boolean;
    /** Alleen een melding met één knop (in plaats van een browser-alert) */
    notice?: boolean;
    /** Invoerveld (in plaats van een browser-prompt), zie askText */
    input?: {
        label?: string;
        value?: string;
        placeholder?: string;
        /** Soort invoer, bv. 'date' */
        type?: string;
    };
};

/**
 * Nette vraag of melding in het tabblad (nooit een browser-popup): `const { ask, dialog } = useConfirm()`, render
 * `{dialog}` in de pagina en gebruik `if (await ask({ title: 'Weggooien?', destructive: true })) …`.
 */
export function useConfirm() {
    const [current, setCurrent] = useState<Ask | null>(null);
    const [text, setText] = useState('');
    const resolver = useRef<((ok: boolean) => void) | null>(null);

    const ask = useCallback(
        (opts: Ask) =>
            new Promise<boolean>((resolve) => {
                resolver.current?.(false);
                resolver.current = resolve;
                setText(opts.input?.value ?? '');
                setCurrent(opts);
            }),
        [],
    );
    /** Tekst vragen (bv. adres van een link); null = geannuleerd. */
    const textRef = useRef('');
    textRef.current = text;
    const askText = useCallback(
        async (
            opts: Omit<Ask, 'input'> & { input: NonNullable<Ask['input']> },
        ) => ((await ask(opts)) ? textRef.current : null),
        [ask],
    );
    const done = (ok: boolean) => {
        resolver.current?.(ok);
        resolver.current = null;
        setCurrent(null);
    };

    const dialog = (
        <Dialog open={!!current} onOpenChange={(o) => !o && done(false)}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{current?.title}</DialogTitle>
                </DialogHeader>
                {current?.message && (
                    <div className="text-sm text-gray-700 dark:text-slate-300">
                        {current.message}
                    </div>
                )}
                {current?.input && (
                    <label className="grid gap-1 text-sm">
                        {current.input.label && (
                            <span className="text-gray-600 dark:text-slate-400">
                                {current.input.label}
                            </span>
                        )}
                        <input
                            autoFocus
                            type={current.input.type ?? 'text'}
                            value={text}
                            placeholder={current.input.placeholder}
                            onChange={(e) => setText(e.target.value)}
                            onKeyDown={(e) =>
                                e.key === 'Enter' &&
                                (e.preventDefault(), done(true))
                            }
                            className="h-9 rounded-md border border-gray-300 bg-white px-2 dark:border-slate-600 dark:bg-slate-900"
                        />
                    </label>
                )}
                <DialogFooter className="gap-2">
                    {!current?.notice && (
                        <Button
                            variant="outline"
                            autoFocus={current?.destructive}
                            onClick={() => done(false)}
                        >
                            {current?.cancelLabel ?? t('Cancel')}
                        </Button>
                    )}
                    <Button
                        variant={
                            current?.destructive ? 'destructive' : 'default'
                        }
                        autoFocus={!current?.destructive && !current?.input}
                        onClick={() => done(true)}
                    >
                        {current?.confirmLabel ?? 'OK'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );

    return { ask, askText, dialog };
}
