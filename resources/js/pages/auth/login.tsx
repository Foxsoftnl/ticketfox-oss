import { Form, Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ChevronRight,
    Headset,
    LifeBuoy,
    LogIn,
    Mail,
    ShieldAlert,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { LoginBrandingProps } from '@/layouts/auth/login-shell';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { t } from '@/lib/i18n';

type Props = {
    status?: string;
    canResetPassword: boolean;
    mode: 'behandelaar' | 'portaal' | null;
    sent?: boolean;
    expired?: boolean;
    ssoError?: string | null;
    login: LoginBrandingProps | null;
};

/**
 * Inloggen bij TicketFox: eerst kiezen (behandelaar of selfserviceportal), daarna de mogelijkheden die de omgeving
 * toestaat: wachtwoord + passkey, inloglink per e-mail en/of single sign-on (of alleen SSO).
 */
export default function Login({
    status,
    canResetPassword,
    mode,
    sent,
    expired,
    ssoError,
    login,
}: Props) {
    // Nieuwe sessie: ingeklapte/uitgeklapte instellingen van de vorige keer vergeten
    useEffect(() => {
        sessionStorage.removeItem('tf:settings-nav');
        localStorage.removeItem('tf:settings-nav');
    }, []);
    const portal = login?.portal ?? false;
    const step = mode ?? (portal ? null : 'behandelaar');
    const title =
        step === 'behandelaar'
            ? t('Log in as operator')
            : step === 'portaal'
              ? t('Log in to the self-service portal')
              : t('Log in');

    return (
        <>
            <Head title={title} />
            {step && portal && (
                <Link
                    href="/login"
                    className="mb-6 inline-flex items-center gap-1.5 text-[13px] text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" /> {t('Other choice')}
                </Link>
            )}
            {ssoError && (
                <div className="mb-5 flex gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-[13px] text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                    <ShieldAlert className="mt-0.5 size-4 shrink-0" />{' '}
                    {ssoError}
                </div>
            )}
            {step === null && <Choice login={login} />}
            {step === 'behandelaar' && (
                <Operator
                    login={login}
                    status={status}
                    canResetPassword={canResetPassword}
                />
            )}
            {step === 'portaal' && (
                <Portal login={login} sent={!!sent} expired={!!expired} />
            )}
        </>
    );
}

function Heading({ title, text }: { title: string; text?: string }) {
    return (
        <div className="mb-7">
            <h1 className="text-[26px] leading-tight font-bold tracking-tight">
                {title}
            </h1>
            {text && (
                <p className="mt-2 text-[14px] whitespace-pre-line text-muted-foreground">
                    {text}
                </p>
            )}
        </div>
    );
}

function Choice({ login }: { login: LoginBrandingProps | null }) {
    const option = (
        href: string,
        icon: React.ReactNode,
        title: string,
        text: string,
    ) => (
        <Link
            href={href}
            className="group flex items-center gap-4 rounded-xl border border-border bg-background p-4 transition hover:border-primary hover:shadow-md"
        >
            <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                {icon}
            </span>
            <span className="min-w-0 flex-1">
                <span className="block text-[15px] font-semibold">{title}</span>
                <span className="block text-[13px] text-muted-foreground">
                    {text}
                </span>
            </span>
            <ChevronRight className="size-5 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-primary" />
        </Link>
    );
    return (
        <>
            <Heading
                title={
                    login?.welcome
                        ? login.welcome
                        : login
                          ? t('Welcome to :name', { name: login.name })
                          : t('Welcome')
                }
                text={t('How do you want to log in?')}
            />
            <div className="space-y-3">
                {option(
                    '/portaal/inloggen',
                    <LifeBuoy className="size-6" />,
                    t('Self-service portal'),
                    t(
                        'Report or request something, follow your tickets and the knowledge base',
                    ),
                )}
                {option(
                    '/login?als=behandelaar',
                    <Headset className="size-6" />,
                    t('Operator'),
                    t('For staff who handle tickets'),
                )}
            </div>
        </>
    );
}

function SsoButton({
    audience,
    label,
    primary,
}: {
    audience: 'behandelaar' | 'portaal';
    label: string;
    primary: boolean;
}) {
    return (
        <Button
            asChild
            variant={primary ? 'default' : 'outline'}
            className="h-11 w-full text-[15px]"
        >
            <a href={`/sso/${audience}/start`}>
                <LogIn className="size-4" />{' '}
                {t('Log in with :provider', { provider: label })}
            </a>
        </Button>
    );
}

/** Eigen tekst boven de SSO-knop (Look & Feel), bv. "Medewerkers loggen in met hun werkaccount". */
function SsoText() {
    const text = usePage<{ login?: { sso_text?: string } | null }>().props.login
        ?.sso_text;
    return text ? (
        <p className="mb-2 text-[13px] text-muted-foreground">{text}</p>
    ) : null;
}

function Divider({ text }: { text: string }) {
    return (
        <div className="relative my-6">
            <div className="absolute inset-0 flex items-center">
                <span className="w-full border-t border-border" />
            </div>
            <div className="relative flex justify-center text-[11px] tracking-wide uppercase">
                <span className="bg-background px-2 text-muted-foreground">
                    {text}
                </span>
            </div>
        </div>
    );
}

function Operator({
    login,
    status,
    canResetPassword,
}: {
    login: LoginBrandingProps | null;
    status?: string;
    canResetPassword: boolean;
}) {
    const sso = login?.sso.behandelaar ?? 'off';
    const [emergency, setEmergency] = useState(false);
    const showPassword = sso !== 'only' || emergency;
    return (
        <>
            <Heading
                title={t('Log in as operator')}
                text={
                    sso === 'only'
                        ? t('Your organisation logs in via :provider.', {
                              provider: login?.sso.label,
                          })
                        : (login?.welcome ?? '')
                }
            />
            {sso !== 'off' && (
                <>
                    <SsoText />
                    <SsoButton
                        audience="behandelaar"
                        label={login!.sso.label}
                        primary={sso === 'only'}
                    />
                    {showPassword && <Divider text={t('or')} />}
                </>
            )}
            {sso === 'only' && !emergency && login?.sso.break_glass && (
                <button
                    type="button"
                    onClick={() => setEmergency(true)}
                    className="mt-6 text-[12px] text-muted-foreground underline-offset-2 hover:underline"
                >
                    {t('Emergency access for administrators')}
                </button>
            )}
            {showPassword && (
                <>
                    {sso !== 'only' && (
                        <PasskeyVerify
                            separator={t('Or with email and password')}
                        />
                    )}
                    <Form
                        {...store.form()}
                        resetOnSuccess={['password']}
                        className="grid gap-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        {t('Email address or employee number')}
                                    </Label>
                                    <Input
                                        id="email"
                                        type="text"
                                        name="email"
                                        required
                                        autoFocus
                                        autoComplete="username"
                                        autoCapitalize="none"
                                        placeholder={t(
                                            'name@organisation.com or 0012345',
                                        )}
                                        className="h-11"
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="relative grid gap-2">
                                    <Label htmlFor="password">
                                        {t('Password')}
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="current-password"
                                        placeholder={t('Password')}
                                        className="h-11"
                                    />
                                    {/* Na het wachtwoordveld in de tabvolgorde (Tab vanaf de inlognaam → wachtwoord), wel rechts naast het label */}
                                    {canResetPassword && sso !== 'only' && (
                                        <TextLink
                                            href={request()}
                                            className="absolute top-0 right-0 text-[13px] leading-[14px]"
                                        >
                                            {t('Forgot password?')}
                                        </TextLink>
                                    )}
                                    <InputError message={errors.password} />
                                </div>
                                <label className="flex items-center gap-3 text-[14px]">
                                    <Checkbox id="remember" name="remember" />
                                    {t('Stay logged in')}
                                </label>
                                <Button
                                    type="submit"
                                    className="h-11 w-full text-[15px]"
                                    disabled={processing}
                                    data-test="login-button"
                                >
                                    {processing && <Spinner />}
                                    {t('Log in')}
                                </Button>
                            </>
                        )}
                    </Form>
                </>
            )}
            {status && (
                <div className="mt-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}

function Portal({
    login,
    sent,
    expired,
}: {
    login: LoginBrandingProps | null;
    sent: boolean;
    expired: boolean;
}) {
    const sso = login?.sso.portaal ?? 'off';
    const methods = login?.portal_login ?? 'both';
    const [useLink, setUseLink] = useState(
        methods === 'link' || sent || expired,
    );
    const linkForm = useForm({ email: '' });
    const pwForm = useForm({ login: '', password: '', remember: false });
    const intro =
        sso === 'only'
            ? t('Your organisation logs in via :provider.', {
                  provider: login?.sso.label,
              })
            : useLink
              ? t('No password needed: you will receive a login link by email.')
              : t(
                    'Log in with your username or email address and your password.',
                );
    return (
        <>
            <Heading
                title={t('Log in to the self-service portal')}
                text={intro}
            />
            {expired && (
                <div className="mb-5 rounded-lg bg-amber-50 p-3 text-[13px] text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    {t(
                        'This login link has expired or has already been used. Request a new one below.',
                    )}
                </div>
            )}
            {sso !== 'off' && (
                <>
                    <SsoText />
                    <SsoButton
                        audience="portaal"
                        label={login!.sso.label}
                        primary={sso === 'only'}
                    />
                    {sso !== 'only' && <Divider text={t('or')} />}
                </>
            )}
            {sso !== 'only' && !useLink && (
                <form
                    className="grid gap-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        pwForm.post('/portaal/inloggen/wachtwoord', {
                            onFinish: () => pwForm.reset('password'),
                        });
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="portal-login">
                            {t('Username, employee number or email address')}
                        </Label>
                        <Input
                            id="portal-login"
                            required
                            autoFocus
                            autoComplete="username"
                            className="h-11"
                            value={pwForm.data.login}
                            onChange={(e) =>
                                pwForm.setData('login', e.target.value)
                            }
                        />
                        <InputError message={pwForm.errors.login} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="portal-password">{t('Password')}</Label>
                        <PasswordInput
                            id="portal-password"
                            required
                            autoComplete="current-password"
                            placeholder={t('Password')}
                            className="h-11"
                            value={pwForm.data.password}
                            onChange={(e) =>
                                pwForm.setData('password', e.target.value)
                            }
                        />
                        <InputError message={pwForm.errors.password} />
                    </div>
                    <label className="flex items-center gap-3 text-[14px]">
                        <Checkbox
                            checked={pwForm.data.remember}
                            onCheckedChange={(v) =>
                                pwForm.setData('remember', v === true)
                            }
                        />
                        {t('Stay logged in')}
                    </label>
                    <Button
                        type="submit"
                        className="h-11 w-full text-[15px]"
                        disabled={pwForm.processing}
                    >
                        {pwForm.processing && <Spinner />}
                        {t('Log in')}
                    </Button>
                    {methods === 'both' && (
                        <button
                            type="button"
                            onClick={() => setUseLink(true)}
                            className="text-[13px] text-muted-foreground underline-offset-2 hover:text-foreground hover:underline"
                        >
                            {t(
                                'No password or forgotten it? Send me a login link',
                            )}
                        </button>
                    )}
                </form>
            )}
            {sso !== 'only' &&
                useLink &&
                (sent ? (
                    <div className="flex gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-[14px] text-green-900 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200">
                        <Mail className="mt-0.5 size-5 shrink-0" />
                        <span>
                            <b>{t('Check your mailbox.')}</b>{' '}
                            {t(
                                'If we know your email address, you will receive an email with a login link within a minute. The link works for 20 minutes.',
                            )}
                        </span>
                    </div>
                ) : (
                    <form
                        className="grid gap-5"
                        onSubmit={(e) => {
                            e.preventDefault();
                            linkForm.post('/portaal/inloggen');
                        }}
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="portal-email">
                                {t('Email address')}
                            </Label>
                            <Input
                                id="portal-email"
                                type="email"
                                required
                                autoFocus
                                autoComplete="email"
                                placeholder={t('name@organisation.com')}
                                className="h-11"
                                value={linkForm.data.email}
                                onChange={(e) =>
                                    linkForm.setData('email', e.target.value)
                                }
                            />
                            <InputError message={linkForm.errors.email} />
                        </div>
                        <Button
                            type="submit"
                            className="h-11 w-full text-[15px]"
                            disabled={linkForm.processing}
                        >
                            {linkForm.processing ? (
                                <Spinner />
                            ) : (
                                <Mail className="size-4" />
                            )}
                            {t('Send me a login link')}
                        </Button>
                        {methods === 'both' && (
                            <button
                                type="button"
                                onClick={() => setUseLink(false)}
                                className="text-[13px] text-muted-foreground underline-offset-2 hover:text-foreground hover:underline"
                            >
                                {t('Log in with password')}
                            </button>
                        )}
                    </form>
                ))}
        </>
    );
}
