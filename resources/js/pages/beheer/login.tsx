import { Head, useForm } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { PoweredBy } from '@/components/powered-by';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';

/** Inloggen op de beheerpagina van een eigen installatie (wachtwoord uit de installer). */
export default function ManagerLogin({ configured }: { configured: boolean }) {
    const form = useForm({ password: '' });

    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-muted/40 px-4">
            <Head title={t('Management')} />
            <div className="w-full max-w-sm rounded-lg border bg-background p-6 shadow-sm">
                <div className="mb-5 flex items-center gap-3">
                    <span className="flex size-10 items-center justify-center rounded-xl bg-navy">
                        <AppLogoIcon className="h-auto w-6" />
                    </span>
                    <div>
                        <h1 className="font-bold">
                            {t('TicketFox management')}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {t('This installation')}
                        </p>
                    </div>
                </div>
                {configured ? (
                    <form
                        className="space-y-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/beheer/inloggen');
                        }}
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="password">{t('Password')}</Label>
                            <PasswordInput
                                id="password"
                                autoFocus
                                autoComplete="current-password"
                                value={form.data.password}
                                onChange={(e) =>
                                    form.setData('password', e.target.value)
                                }
                            />
                            <InputError message={form.errors.password} />
                        </div>
                        <Button
                            className="w-full"
                            disabled={form.processing || !form.data.password}
                        >
                            {t('Sign in')}
                        </Button>
                    </form>
                ) : (
                    <p className="text-sm">
                        {t(
                            'No password has been set for the management page. Add TICKETFOX_MANAGER_PASSWORD to the .env file and restart TicketFox.',
                        )}
                    </p>
                )}
            </div>
            <div className="mt-6">
                <PoweredBy />
            </div>
        </div>
    );
}
