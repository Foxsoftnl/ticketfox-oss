import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { PinPad } from '@/components/mobile/pin-pad';
import { OPEN_KEY } from '@/layouts/mobile-layout';
import AppLogoIcon from '@/components/app-logo-icon';
import { initials } from '@/components/mobile/ui';
import { t } from '@/lib/i18n';

/** Ontgrendelen met de pincode van dit apparaat. Pincode vergeten: apparaat vergeten en opnieuw inloggen. */
export default function Ontgrendelen({
    name,
}: {
    name: string;
    attempts_left: number;
}) {
    const [value, setValue] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    // Na ontgrendelen/instellen niet direct opnieuw vergrendelen
    useEffect(() => sessionStorage.setItem(OPEN_KEY, '1'), []);

    return (
        <div className="flex min-h-dvh flex-col items-center px-5 pt-[calc(env(safe-area-inset-top)+40px)] pb-[calc(env(safe-area-inset-bottom)+20px)]">
            <Head title={t('Unlock')} />
            <AppLogoIcon className="mb-6 size-10" />
            <span className="mb-2 flex size-14 items-center justify-center rounded-full bg-navy text-lg font-bold text-white">
                {initials(name)}
            </span>
            <h1 className="text-[18px] font-bold">{name}</h1>
            <p className="mb-8 text-[14px] text-gray-600">{t('Enter your PIN')}</p>
            <PinPad
                value={value}
                onChange={(v) => (setValue(v), setError(null))}
                error={error}
                disabled={busy}
                onComplete={(pin) => {
                    setBusy(true);
                    router.post(
                        '/m/ontgrendelen',
                        { pin },
                        {
                            onError: (e) => {
                                setError(e.pin ?? t('Incorrect PIN.'));
                                setValue('');
                                navigator.vibrate?.(200);
                            },
                            onFinish: () => setBusy(false),
                        },
                    );
                }}
            />
            <button
                type="button"
                onClick={() => router.post('/m/apparaat/vergeten')}
                className="mt-auto pt-6 text-[14px] font-semibold text-primary"
            >
                {t('Forgot your PIN? Sign in again')}
            </button>
        </div>
    );
}
