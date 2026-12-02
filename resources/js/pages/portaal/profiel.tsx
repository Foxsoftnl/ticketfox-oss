import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import PasswordRequirements from '@/components/password-requirements';
import { Crumbs, card, field, primaryBtn } from './ui';
import { t } from '@/lib/i18n';
import { CapsLockNote, useCapsLock } from '@/hooks/use-caps-lock';

type Props = {
    profile: {
        name: string;
        email: string | null;
        login: string | null;
        phone: string | null;
        mobile: string | null;
        organisation: string | null;
        location: string | null;
        department: string | null;
        has_password: boolean;
        linked_operator?: boolean;
        password_set_at: string | null;
    };
    canPassword: boolean;
    canEditContact?: boolean;
    agreements?: {
        id: number;
        name: string;
        status: string;
        status_label: string;
        assets: string;
        signed_at: string | null;
    }[];
    contracts?: {
        id: number;
        name: string;
        reference: string | null;
        end_date: string | null;
    }[];
};

/** Mijn profiel: gegevens (wijzigen via de servicedesk) en eigen portaalwachtwoord. */
export default function PortalProfile({
    profile: p,
    canPassword,
    canEditContact = false,
    agreements = [],
    contracts = [],
}: Props) {
    // Eigen telefoon/mobiel wijzigen (als dat mag)
    const contact = useForm({ phone: p.phone ?? '', mobile: p.mobile ?? '' });
    const flash = usePage<{ flash?: { success?: string } }>().props.flash;
    const caps = useCapsLock();
    const form = useForm({
        current: '',
        password: '',
        password_confirmation: '',
    });
    const row = (label: string, value: string | null) =>
        value ? (
            <div className="grid grid-cols-[140px_minmax(0,1fr)] gap-2 py-1.5 text-[14px]">
                <dt className="text-gray-500">{label}</dt>
                <dd>{value}</dd>
            </div>
        ) : null;
    return (
        <>
            <Head title={t('My profile')} />
            <Crumbs items={[{ label: t('My profile') }]} />
            <h1 className="mb-5 text-2xl font-bold">{t('My profile')}</h1>
            <div className="grid gap-5 md:grid-cols-2">
                <section className={card}>
                    <h2 className="mb-2 text-[17px] font-semibold">
                        {t('Personal details')}
                    </h2>
                    <dl>
                        {row(t('Name'), p.name)}
                        {row(t('Email address'), p.email)}
                        {row(t('Login name'), p.login)}
                        {row(t('Phone'), p.phone)}
                        {row(t('Mobile'), p.mobile)}
                        {row(t('Organisation'), p.organisation)}
                        {row(t('Site'), p.location)}
                        {row(t('Department'), p.department)}
                    </dl>
                    {canEditContact && (
                        <form
                            className="mt-3 grid gap-2 border-t border-gray-100 pt-3 sm:grid-cols-[1fr_1fr_auto] dark:border-slate-800"
                            onSubmit={(e) => {
                                e.preventDefault();
                                contact.put('/portaal/profiel/contact', {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            <label className="text-[13px] text-gray-600">
                                {t('Phone')}
                                <input
                                    className={`${field} mt-1`}
                                    value={contact.data.phone}
                                    onChange={(e) =>
                                        contact.setData('phone', e.target.value)
                                    }
                                />
                            </label>
                            <label className="text-[13px] text-gray-600">
                                {t('Mobile')}
                                <input
                                    className={`${field} mt-1`}
                                    value={contact.data.mobile}
                                    onChange={(e) =>
                                        contact.setData(
                                            'mobile',
                                            e.target.value,
                                        )
                                    }
                                />
                            </label>
                            <button
                                type="submit"
                                disabled={
                                    contact.processing || !contact.isDirty
                                }
                                className="self-end rounded-md bg-primary px-4 py-2 text-[14px] font-semibold text-white disabled:opacity-50"
                            >
                                {t('Save')}
                            </button>
                        </form>
                    )}
                    <p className="mt-3 text-[13px] text-gray-500">
                        {t(
                            'Is something wrong? Let the service desk know with a ticket.',
                        )}
                    </p>
                </section>
                {canPassword && (
                    <section className={card}>
                        <h2 className="mb-1 flex items-center gap-2 text-[17px] font-semibold">
                            <KeyRound className="size-4" />{' '}
                            {p.has_password
                                ? t('Change password')
                                : t('Set password')}
                        </h2>
                        <p className="mb-4 text-[13px] text-gray-500">
                            {p.linked_operator
                                ? t(
                                      'This is the same password you use to log in as an operator.',
                                  )
                                : p.has_password
                                  ? t('Set on :date.', {
                                        date: p.password_set_at,
                                    })
                                  : t(
                                        'You now log in with a link by email. With a password you can also log in directly.',
                                    )}{' '}
                            {t('You log in with your login name (:login).', {
                                login: p.login,
                            })}
                        </p>
                        {flash?.success && (
                            <p className="mb-3 rounded-lg bg-green-50 px-3 py-2 text-[13px] text-green-800 dark:bg-green-950/40 dark:text-green-200">
                                {flash.success}
                            </p>
                        )}
                        <form
                            className="space-y-3"
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.put('/portaal/profiel/wachtwoord', {
                                    preserveScroll: true,
                                    onSuccess: () => form.reset(),
                                });
                            }}
                        >
                            {p.has_password && (
                                <label className="block text-[13px] font-semibold">
                                    {t('Current password')}
                                    <input
                                        type="password"
                                        {...caps.field('pw1')}
                                        autoComplete="current-password"
                                        className={`${field} mt-1`}
                                        value={form.data.current}
                                        onChange={(e) =>
                                            form.setData(
                                                'current',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <CapsLockNote on={caps.isOn('pw1')} />
                                    {form.errors.current && (
                                        <span className="mt-1 block text-[13px] font-normal text-red-600">
                                            {form.errors.current}
                                        </span>
                                    )}
                                </label>
                            )}
                            <label className="block text-[13px] font-semibold">
                                {t('New password')}
                                <input
                                    type="password"
                                    {...caps.field('pw2')}
                                    autoComplete="new-password"
                                    className={`${field} mt-1`}
                                    value={form.data.password}
                                    onChange={(e) =>
                                        form.setData('password', e.target.value)
                                    }
                                />
                                <CapsLockNote on={caps.isOn('pw2')} />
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
                                    {...caps.field('pw3')}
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
                                <CapsLockNote on={caps.isOn('pw3')} />
                            </label>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className={primaryBtn}
                            >
                                {t('Save')}
                            </button>
                        </form>
                    </section>
                )}
                {(agreements.length > 0 || contracts.length > 0) && (
                    <section className={card}>
                        <h2 className="mb-2 text-[17px] font-semibold">
                            {t('Agreements and contracts')}
                        </h2>
                        {agreements.map((a) => (
                            <div
                                key={`a${a.id}`}
                                className="flex items-center gap-3 border-b border-gray-100 py-2 text-[14px] last:border-b-0 dark:border-slate-800"
                            >
                                <div className="min-w-0 flex-1">
                                    <div className="font-medium">{a.name}</div>
                                    <div className="text-[13px] text-gray-500">
                                        {[
                                            a.assets,
                                            a.status === 'signed' && a.signed_at
                                                ? t('signed on :date', {
                                                      date: a.signed_at,
                                                  })
                                                : a.status_label,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </div>
                                </div>
                                <Link
                                    href={
                                        a.status === 'to_sign'
                                            ? `/portaal/overeenkomsten/${a.id}`
                                            : '/portaal/overeenkomsten'
                                    }
                                    className="shrink-0 font-medium text-primary hover:underline"
                                >
                                    {a.status === 'to_sign'
                                        ? t('Sign')
                                        : t('View (link)')}
                                </Link>
                            </div>
                        ))}
                        {contracts.map((c) => (
                            <div
                                key={`c${c.id}`}
                                className="flex items-center gap-3 border-b border-gray-100 py-2 text-[14px] last:border-b-0 dark:border-slate-800"
                            >
                                <div className="min-w-0 flex-1">
                                    <div className="font-medium">{c.name}</div>
                                    <div className="text-[13px] text-gray-500">
                                        {[
                                            t('Contract'),
                                            c.reference,
                                            c.end_date
                                                ? t('runs until :date', {
                                                      date: c.end_date,
                                                  })
                                                : null,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </div>
                                </div>
                            </div>
                        ))}
                    </section>
                )}
            </div>
        </>
    );
}
