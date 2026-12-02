import { Head, router, usePage } from '@inertiajs/react';
import { ChevronLeft, Smartphone, Users } from 'lucide-react';
import { useEffect, useState } from 'react';
import { PinPad } from '@/components/mobile/pin-pad';
import { OPEN_KEY } from '@/layouts/mobile-layout';
import AppLogoIcon from '@/components/app-logo-icon';
import { t } from '@/lib/i18n';

/**
 * Na het inloggen in de app: is dit je eigen apparaat (ingelogd blijven, ontgrendelen met pincode) of een gedeeld
 * apparaat (uitloggen als het een tijd niet gebruikt wordt)?
 */
export default function Apparaat({
    pin: usePin,
    name,
}: {
    pin: boolean;
    name: string;
}) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [step, setStep] = useState<'kies' | 'pin' | 'herhaal'>('kies');
    const [first, setFirst] = useState('');
    const [value, setValue] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    // Na ontgrendelen/instellen niet direct opnieuw vergrendelen
    useEffect(() => sessionStorage.setItem(OPEN_KEY, '1'), []);
    const submit = (kind: 'private' | 'shared', pin?: string) => {
        setBusy(true);
        router.post(
            '/m/apparaat',
            { kind, pin: pin ?? null },
            {
                onError: (e) => {
                    setError(e.pin ?? Object.values(e)[0] ?? t('That did not work.'));
                    setStep('pin');
                    setValue('');
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    const option = (
        icon: React.ReactNode,
        title: string,
        text: string,
        onClick: () => void,
    ) => (
        <button
            type="button"
            disabled={busy}
            onClick={onClick}
            className="flex w-full items-start gap-3 rounded-md border border-gray-300 bg-white p-4 text-left shadow-sm active:bg-gray-50 dark:border-slate-700 dark:bg-slate-900"
        >
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-navy text-white">
                {icon}
            </span>
            <span>
                <span className="block text-[16px] font-bold">{title}</span>
                <span className="block text-[14px] text-gray-600 dark:text-slate-400">
                    {text}
                </span>
            </span>
        </button>
    );

    return (
        <div className="flex min-h-dvh flex-col px-5 pt-[calc(env(safe-area-inset-top)+28px)] pb-[calc(env(safe-area-inset-bottom)+20px)]">
            <Head title={t('Device')} />
            {step === 'kies' ? (
                <>
                    <AppLogoIcon className="mb-5 size-12" />
                    <h1 className="text-[22px] font-bold">
                        {t('Welcome, :name', { name: name.split(' ')[0] })}
                    </h1>
                    <p className="mt-1 mb-6 text-[15px] text-gray-600 dark:text-slate-400">
                        {t(
                            'Is this your own phone or tablet, or a device you share with colleagues?',
                        )}
                    </p>
                    <div className="space-y-3">
                        {option(
                            <Smartphone className="size-5" />,
                            t('My own device'),
                            usePin
                                ? t(
                                      'TicketFox stays signed in and you unlock TicketFox with a PIN.',
                                  )
                                : t('TicketFox stays signed in on this device.'),
                            () => (usePin ? setStep('pin') : submit('private')),
                        )}
                        {option(
                            <Users className="size-5" />,
                            t('Shared device'),
                            t(
                                'You sign in with your password and sign out of your session at the end of your shift.',
                            ),
                            () => submit('shared'),
                        )}
                    </div>
                    {errors.kind && (
                        <p className="mt-3 text-[14px] text-red-600">
                            {errors.kind}
                        </p>
                    )}
                </>
            ) : (
                <>
                    <button
                        type="button"
                        onClick={() => (
                            setStep('kies'),
                            setValue(''),
                            setFirst(''),
                            setError(null)
                        )}
                        className="-ml-2 flex items-center gap-1 self-start p-2 text-[15px] text-gray-600"
                    >
                        <ChevronLeft className="size-5" /> {t('Back')}
                    </button>
                    <div className="mt-6 mb-8 text-center">
                        <h1 className="text-[20px] font-bold">
                            {step === 'pin'
                                ? t('Choose a PIN')
                                : t('Repeat your PIN')}
                        </h1>
                        <p className="mt-1 text-[14px] text-gray-600">
                            {t('6 digits, only for TicketFox on this device')}
                        </p>
                    </div>
                    <PinPad
                        value={value}
                        onChange={(v) => (setValue(v), setError(null))}
                        error={error}
                        disabled={busy}
                        onComplete={(v) => {
                            if (step === 'pin') {
                                setFirst(v);
                                setValue('');
                                setStep('herhaal');
                            } else if (v !== first) {
                                setError(
                                    t('The PINs do not match. Try again.'),
                                );
                                setValue('');
                                setFirst('');
                                setStep('pin');
                            } else submit('private', v);
                        }}
                    />
                </>
            )}
        </div>
    );
}
