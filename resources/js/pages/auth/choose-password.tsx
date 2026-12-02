import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import PasswordRequirements from '@/components/password-requirements';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

/** Na inloggen met een eenmalig wachtwoord: eerst een eigen wachtwoord kiezen. */
export default function ChoosePassword({
    email,
    passwordRules,
}: {
    email: string;
    passwordRules: string;
}) {
    const [pw, setPw] = useState('');

    return (
        <>
            <Head title={t('Choose a new password')} />

            <Form
                action="/wachtwoord-kiezen"
                method="put"
                resetOnError={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <Label htmlFor="email">{t('Login name')}</Label>
                            <Input
                                id="email"
                                name="username"
                                autoComplete="username"
                                value={email}
                                readOnly
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">
                                {t('New password')}
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                                placeholder={t('New password')}
                                passwordrules={passwordRules}
                                onChange={(e) => setPw(e.target.value)}
                            />
                            <InputError message={errors.password} />
                            <PasswordRequirements value={pw} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                {t('Confirm password')}
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                placeholder={t('Confirm password')}
                                passwordrules={passwordRules}
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            {t('Save password')}
                        </Button>
                        <button
                            type="button"
                            className="text-sm text-muted-foreground hover:underline"
                            onClick={() => router.post('/logout')}
                        >
                            {t('Log out')}
                        </button>
                    </div>
                )}
            </Form>
        </>
    );
}

ChoosePassword.layout = {
    title: t('Choose a new password'),
    description: t(
        'You signed in with a one-time password. Choose your own password to continue.',
    ),
};
