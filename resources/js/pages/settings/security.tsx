import { Form, Head, router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import PasswordRequirements from '@/components/password-requirements';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { edit } from '@/routes/security';
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';

// oxfmt-ignore
type Props = {
    passwordRules: string;
    mobileDevices: { id: number; kind: 'private' | 'shared'; pin: boolean; name: string; last_used: string | null; current: boolean }[];
} & ManagePasskeysProps &
    ManageTwoFactorProps;

export default function Security(props: Props) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const [newPw, setNewPw] = useState('');
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <>
            <Head title={t('Security')} />

            <h1 className="sr-only">{t('Security')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Change password')}
                    description={t('Use a long, unique password')}
                />

                <Form
                    {...SecurityController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    resetOnError={[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]}
                    resetOnSuccess
                    onError={(errors) => {
                        if (errors.password) {
                            passwordInput.current?.focus();
                        }

                        if (errors.current_password) {
                            currentPasswordInput.current?.focus();
                        }
                    }}
                    className="space-y-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="current_password">
                                    {t('Current password')}
                                </Label>

                                <PasswordInput
                                    id="current_password"
                                    ref={currentPasswordInput}
                                    name="current_password"
                                    className="mt-1 block w-full"
                                    autoComplete="current-password"
                                    placeholder={t('Current password')}
                                />

                                <InputError message={errors.current_password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {t('New password')}
                                </Label>

                                <PasswordInput
                                    id="password"
                                    ref={passwordInput}
                                    name="password"
                                    className="mt-1 block w-full"
                                    autoComplete="new-password"
                                    placeholder={t('New password')}
                                    passwordrules={props.passwordRules}
                                    onChange={(e) => setNewPw(e.target.value)}
                                />

                                <InputError message={errors.password} />
                                <PasswordRequirements value={newPw} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    {t('Confirm password')}
                                </Label>

                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    className="mt-1 block w-full"
                                    autoComplete="new-password"
                                    placeholder={t('Confirm password')}
                                    passwordrules={props.passwordRules}
                                />

                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-password-button"
                                >
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />

            <ManagePasskeys
                canManagePasskeys={props.canManagePasskeys}
                passkeys={props.passkeys}
            />

            {/* TicketFox Mobiel: apparaten en pincode */}
            <div className="space-y-4">
                <Heading
                    variant="small"
                    title={t('Mobile devices')}
                    description={t(
                        'Phones and tablets with TicketFox Mobile. Forget = sign in there again and choose a new PIN (e.g. PIN forgotten or phone lost).',
                    )}
                />
                {props.mobileDevices.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No devices yet.')}
                    </p>
                ) : (
                    <ul className="divide-y rounded-md border">
                        {props.mobileDevices.map((d) => (
                            <li
                                key={d.id}
                                className="flex items-center gap-3 px-3 py-2.5 text-sm"
                            >
                                <div className="min-w-0 flex-1">
                                    <div className="font-medium">
                                        {d.name}
                                        {d.current && (
                                            <span className="ml-2 text-xs text-muted-foreground">
                                                {t('(this device)')}
                                            </span>
                                        )}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {d.kind === 'private'
                                            ? d.pin
                                                ? t('Own device with PIN')
                                                : t('Own device')
                                            : t('Shared device')}
                                        {d.last_used &&
                                            ` · ${t('last used :date', { date: d.last_used })}`}
                                    </div>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.delete(
                                            `/settings/apparaten/${d.id}`,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {t('Forget')}
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: t('Security'),
            href: edit(),
        },
    ],
};
