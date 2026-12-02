import { Head, router, useForm } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import PasswordRequirements from '@/components/password-requirements';
import { card, field, primaryBtn } from './ui';
import { t } from '@/lib/i18n';
import { CapsLockNote, useCapsLock } from '@/hooks/use-caps-lock';

/** Na inloggen met een eenmalig wachtwoord: eerst een eigen wachtwoord kiezen. */
export default function PortalChoosePassword({ login }: { login: string }) {
    const caps = useCapsLock();
    const form = useForm({ password: '', password_confirmation: '' });

    return (
        <>
            <Head title={t('Choose a new password')} />
            <div className="mx-auto max-w-md">
                <section className={card}>
                    <h1 className="mb-1 flex items-center gap-2 text-xl font-bold">
                        <KeyRound className="size-5" />{' '}
                        {t('Choose a new password')}
                    </h1>
                    <p className="mb-4 text-[14px] text-gray-500">
                        {t(
                            'You are logged in with a one-time password. Choose your own password to continue. You log in with your username (:login).',
                            { login },
                        )}
                    </p>
                    <form
                        className="space-y-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.put('/portaal/wachtwoord-kiezen', {
                                onError: () =>
                                    form.reset(
                                        'password',
                                        'password_confirmation',
                                    ),
                            });
                        }}
                    >
                        <input
                            type="text"
                            name="username"
                            autoComplete="username"
                            value={login}
                            readOnly
                            hidden
                        />
                        <label className="block text-[13px] font-semibold">
                            {t('New password')}
                            <input
                                type="password"
                                {...caps.field('pw1')}
                                autoComplete="new-password"
                                autoFocus
                                className={`${field} mt-1`}
                                value={form.data.password}
                                onChange={(e) =>
                                    form.setData('password', e.target.value)
                                }
                            />
                            <CapsLockNote on={caps.isOn('pw1')} />
                            {form.errors.password && (
                                <span className="mt-1 block text-[13px] font-normal text-red-600">
                                    {form.errors.password}
                                </span>
                            )}
                        </label>
                        <PasswordRequirements value={form.data.password} />
                        <label className="block text-[13px] font-semibold">
                            {t('Repeat new password')}
                            <input
                                type="password"
                                {...caps.field('pw2')}
                                autoComplete="new-password"
                                className={`${field} mt-1`}
                                value={form.data.password_confirmation}
                                onChange={(e) =>
                                    form.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                            />
                            <CapsLockNote on={caps.isOn('pw2')} />
                        </label>
                        <div className="flex items-center justify-between pt-1">
                            <button
                                type="button"
                                className="text-[13px] text-gray-500 hover:underline"
                                onClick={() =>
                                    router.post('/portaal/uitloggen')
                                }
                            >
                                {t('Log out')}
                            </button>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className={primaryBtn}
                            >
                                {t('Save')}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </>
    );
}
