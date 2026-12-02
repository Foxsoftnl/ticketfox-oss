import { router } from '@inertiajs/react';
import { Check, Eye, EyeOff, Loader2, Mail, Wand2 } from 'lucide-react';
import { useRef, useState } from 'react';
import PasswordRequirements from '@/components/password-requirements';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import { t } from '@/lib/i18n';
/** Sterk, leesbaar wachtwoord (zonder verwarrende tekens zoals 0/O en 1/l). */
function generate(): string {
    const sets = [
        'ABCDEFGHJKLMNPQRSTUVWXYZ',
        'abcdefghijkmnpqrstuvwxyz',
        '23456789',
        '!@#$%&*?',
    ];
    const all = sets.join('');
    const rand = (n: number) =>
        crypto.getRandomValues(new Uint32Array(1))[0] % n;
    const chars = [
        ...sets.map((s) => s[rand(s.length)]),
        ...Array.from({ length: 12 }, () => all[rand(all.length)]),
    ];
    for (let i = chars.length - 1; i > 0; i--) {
        const j = rand(i + 1);
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }

    return chars.join('');
}

/**
 * Venster "Wachtwoord" (via de sleutelknop bij de inlognaam):
 * wachtwoord direct instellen of een resetlink mailen. Feedback ter plekke in het venster.
 */
export function OperatorPasswordDialog({
    url,
    email,
    name,
    open,
    onOpenChange,
    audience = 'operator',
    hasPassword = false,
    composeUrl,
    onceOption = false,
}: {
    /** Vinkje "Eenmalig wachtwoord" tonen (behandelaar kiest bij de eerste keer inloggen zelf een nieuw) */
    onceOption?: boolean;
    url: string;
    /** Link mailen opent eerst een mailtabblad (aanpassen, versturen of weggooien) in plaats van direct te versturen */
    composeUrl?: string;
    email: string;
    name?: string;
    /** 'portal' = portaalwachtwoord van een persoon (inloglink i.p.v. resetlink, wachtwoord weghalen) */
    audience?: 'operator' | 'portal';
    hasPassword?: boolean;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [password, setPassword] = useState('');
    const [show, setShow] = useState(false);
    const [once, setOnce] = useState(audience !== 'portal');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [done, setDone] = useState<string | null>(null);
    // Resetlink/inloglink direct mailen: knop laadt, toont een vinkje en het venster sluit
    const [linkState, setLinkState] = useState<'idle' | 'busy' | 'sent'>(
        'idle',
    );
    const input = useRef<HTMLInputElement>(null);

    const change = (o: boolean) => {
        if (!o) {
            setPassword('');
            setShow(false);
            setError(null);
            setDone(null);
            setLinkState('idle');
        }
        onOpenChange(o);
    };

    const portal = audience === 'portal';
    const submit = (mode: 'set' | 'link' | 'clear') => {
        setBusy(true);
        setError(null);
        setDone(null);
        if (mode === 'link') setLinkState('busy');
        router.post(
            url,
            {
                mode,
                password: mode === 'set' ? password : null,
                once: onceOption && once,
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    if (mode === 'link') {
                        setLinkState('sent');
                        window.setTimeout(() => change(false), 900);
                        return;
                    }
                    setDone(
                        mode === 'set'
                            ? onceOption && once
                                ? portal
                                    ? t('One-time password set. Pass it on securely; the user chooses their own password when logging in for the first time.')
                                    : t('One-time password set. Pass it on securely; the operator chooses their own password when logging in for the first time.')
                                : portal
                                  ? t('Password set. Pass it on securely to the user.')
                                  : t('Password set. Pass it on securely to the operator.')
                            : mode === 'clear'
                              ? t('Portal password removed.')
                              : portal
                                ? t('Login link emailed to :email.', { email })
                                : t('Reset link emailed to :email.', { email }),
                    );
                    if (mode === 'set') setShow(true);
                },
                onError: (e) => {
                    setLinkState('idle');
                    setError(e.password ?? e.mode ?? t('That did not work.'));
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={change}>
            <DialogContent
                className="gap-0 p-0 sm:max-w-md"
                onOpenAutoFocus={(e) => {
                    e.preventDefault();
                    input.current?.focus();
                }}
            >
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {portal ? t('Portal password') : t('Password')}
                        {name ? ` – ${name}` : ''}
                    </DialogTitle>
                </DialogHeader>
                <div className="space-y-3 px-5 py-4 text-sm">
                    <div className="grid grid-cols-[140px_minmax(0,1fr)] items-center gap-x-3 gap-y-2">
                        <span className="text-gray-700 dark:text-slate-300">
                            {t('Login name')}
                        </span>
                        <span className="truncate">{email}</span>
                        <label
                            htmlFor="tf-new-password"
                            className="text-gray-700 dark:text-slate-300"
                        >
                            {t('New password')}
                        </label>
                        <div className="flex gap-1">
                            <div className="relative min-w-0 flex-1">
                                <input
                                    id="tf-new-password"
                                    ref={input}
                                    type={show ? 'text' : 'password'}
                                    autoComplete="new-password"
                                    value={password}
                                    onChange={(e) => {
                                        setPassword(e.target.value);
                                        setDone(null);
                                    }}
                                    onKeyDown={(e) =>
                                        e.key === 'Enter' &&
                                        password &&
                                        submit('set')
                                    }
                                    className="h-8 w-full rounded border border-gray-300 bg-white px-2 pr-8 font-mono dark:border-slate-600 dark:bg-slate-800"
                                />
                                <button
                                    type="button"
                                    tabIndex={-1}
                                    className="absolute top-2 right-2 text-gray-500"
                                    onClick={() => setShow((s) => !s)}
                                    title={show ? t('Hide') : t('Show')}
                                >
                                    {show ? (
                                        <EyeOff className="size-4" />
                                    ) : (
                                        <Eye className="size-4" />
                                    )}
                                </button>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                title={t('Generate strong password')}
                                onClick={() => {
                                    setPassword(generate());
                                    setShow(true);
                                    setDone(null);
                                }}
                            >
                                <Wand2 />
                            </Button>
                        </div>
                    </div>
                    {(!portal || onceOption) && (
                        <div className="space-y-2 pl-[152px]">
                            <PasswordRequirements value={password} />
                            {onceOption && (
                                <label className="flex items-start gap-2">
                                    <input
                                        type="checkbox"
                                        className="mt-0.5"
                                        checked={once}
                                        onChange={(e) =>
                                            setOnce(e.target.checked)
                                        }
                                    />
                                    <span>
                                        {t('One-time password: let them choose their own password when logging in for the first time')}
                                    </span>
                                </label>
                            )}
                        </div>
                    )}
                    {error && <p className="text-red-600">{error}</p>}
                    {done && (
                        <p className="text-green-700 dark:text-green-400">
                            {done}
                        </p>
                    )}
                    <p className="text-xs text-gray-500">
                        {portal
                            ? `${hasPassword ? `${t('A password has already been set.')} ` : ''}${t('Log in to the self-service portal with the login name (or email address) and this password. Useful for shared accounts, e.g. a customer\'s outage account.')}`
                            : t('The password policy from Settings → Login applies. After setting it, the operator is no longer automatically logged in on other devices.')}
                    </p>
                </div>
                <DialogFooter className="items-center border-t border-gray-200 px-5 py-3 sm:justify-between dark:border-slate-700">
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={busy}
                        onClick={() => {
                            if (!composeUrl) return submit('link');
                            change(false);
                            window.dispatchEvent(
                                new CustomEvent('tf:open', {
                                    detail: composeUrl,
                                }),
                            );
                        }}
                    >
                        {linkState === 'busy' ? (
                            <Loader2 className="animate-spin" />
                        ) : linkState === 'sent' ? (
                            <Check className="text-green-600" />
                        ) : (
                            <Mail />
                        )}{' '}
                        {portal ? t('Email login link') : t('Email reset link')}
                    </Button>
                    {portal && hasPassword && (
                        <Button
                            variant="ghost"
                            size="sm"
                            disabled={busy}
                            onClick={() => submit('clear')}
                        >
                            {t('Remove')}
                        </Button>
                    )}
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => change(false)}
                        >
                            {t('Close')}
                        </Button>
                        <Button
                            size="sm"
                            disabled={!password || busy}
                            onClick={() => submit('set')}
                        >
                            {t('Set')}
                        </Button>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
