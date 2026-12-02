import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import PasskeyVerify from '@/components/passkey-verify';
import { t } from '@/lib/i18n';

export default function ConfirmPassword({
    sso,
}: {
    sso?: { label: string; preferred: boolean } | null;
}) {
    return (
        <>
            <Head title={t('Confirm password')} />

            {sso && (
                // Ingelogd via SSO: bevestigen bij de identity provider (geen TicketFox-wachtwoord nodig)
                <div className="mb-4">
                    <Button
                        type="button"
                        variant={sso.preferred ? 'default' : 'outline'}
                        className="w-full"
                        onClick={() =>
                            (window.location.href =
                                '/sso/behandelaar/start?bevestigen=1')
                        }
                    >
                        {t('Confirm with :provider', { provider: sso.label })}
                    </Button>
                </div>
            )}

            <PasskeyVerify
                routes={{
                    options: confirmOptions(),
                    submit: confirmStore(),
                }}
                label={t('Confirm with passkey')}
                loadingLabel={t('Confirming…')}
                separator={t('Or confirm with your password')}
            />

            <Form {...store.form()} resetOnSuccess={['password']}>
                {({ processing, errors }) => (
                    <div className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="password">{t('Password')}</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                placeholder={t('Password')}
                                autoComplete="current-password"
                                autoFocus
                            />

                            <InputError message={errors.password} />
                        </div>

                        <div className="flex items-center">
                            <Button
                                className="w-full"
                                disabled={processing}
                                data-test="confirm-password-button"
                            >
                                {processing && <Spinner />}
                                {t('Confirm password')}
                            </Button>
                        </div>
                    </div>
                )}
            </Form>
        </>
    );
}

ConfirmPassword.layout = {
    title: t('Confirm password'),
    description: t('This is a secure area. Confirm your password to continue.'),
};
