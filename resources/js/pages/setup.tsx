import { Head, useForm } from '@inertiajs/react';
import { ArrowLeft, Building2, Loader2, Upload } from 'lucide-react';
import { useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { PoweredBy } from '@/components/powered-by';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Props = {
    unlocked: boolean;
    hasCode: boolean;
    languages: { value: string; label: string }[];
    language: string;
    modes: Record<string, string>;
    address: string;
    maxMb: number;
};

/**
 * Installatiewizard van een eigen installatie: setupcode (van de installer), dan nieuw beginnen of een export
 * importeren. Daarna is deze pagina weg en staat TicketFox klaar op het inlogscherm.
 */
export default function Setup({
    unlocked,
    hasCode,
    languages,
    language,
    modes,
    address,
    maxMb,
}: Props) {
    const [choice, setChoice] = useState<'new' | 'import' | null>(null);

    return (
        <div className="flex min-h-svh flex-col items-center bg-muted/40 px-4 py-10">
            <Head title={t('Set up TicketFox')} />
            <div className="w-full max-w-xl">
                <div className="mb-6 flex items-center gap-3">
                    <span className="flex size-11 items-center justify-center rounded-xl bg-navy">
                        <AppLogoIcon className="h-auto w-7" />
                    </span>
                    <div>
                        <h1 className="text-xl font-bold">
                            {t('Set up TicketFox')}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {address.replace(/^https?:\/\//, '')}
                        </p>
                    </div>
                </div>

                <div className="rounded-lg border bg-background p-6 shadow-sm">
                    {!unlocked ? (
                        <CodeStep hasCode={hasCode} />
                    ) : choice === null ? (
                        <ChoiceStep onChoose={setChoice} />
                    ) : choice === 'new' ? (
                        <NewStep
                            languages={languages}
                            language={language}
                            modes={modes}
                            onBack={() => setChoice(null)}
                        />
                    ) : (
                        <ImportStep
                            maxMb={maxMb}
                            onBack={() => setChoice(null)}
                        />
                    )}
                </div>

                <div className="mt-6 flex justify-center">
                    <PoweredBy />
                </div>
            </div>
        </div>
    );
}

function CodeStep({ hasCode }: { hasCode: boolean }) {
    const form = useForm({ code: '' });

    if (!hasCode) {
        return (
            <p className="text-sm">
                {t(
                    'No setup code has been set. Add TICKETFOX_SETUP_CODE to the .env file of this installation and restart TicketFox, or set it up with php artisan ticketfox:install.',
                )}
            </p>
        );
    }

    return (
        <form
            className="space-y-4"
            onSubmit={(e) => {
                e.preventDefault();
                form.post('/setup/code', { preserveScroll: true });
            }}
        >
            <div>
                <h2 className="font-semibold">{t('Setup code')}</h2>
                <p className="text-sm text-muted-foreground">
                    {t(
                        'The installer showed this code at the end of the installation.',
                    )}
                </p>
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor="code">{t('Setup code')}</Label>
                <Input
                    id="code"
                    autoFocus
                    autoComplete="off"
                    className="max-w-48 font-mono tracking-widest uppercase"
                    value={form.data.code}
                    onChange={(e) => form.setData('code', e.target.value)}
                />
                <InputError message={form.errors.code} />
            </div>
            <Button disabled={form.processing || !form.data.code}>
                {t('Continue')}
            </Button>
        </form>
    );
}

function ChoiceStep({ onChoose }: { onChoose: (c: 'new' | 'import') => void }) {
    const option = (
        key: 'new' | 'import',
        icon: typeof Building2,
        title: string,
        text: string,
    ) => {
        const Icon = icon;
        return (
            <button
                type="button"
                onClick={() => onChoose(key)}
                className="flex w-full items-start gap-3 rounded-md border p-4 text-left hover:border-primary hover:bg-muted/40"
            >
                <Icon className="mt-0.5 size-5 text-primary" />
                <span>
                    <span className="block font-semibold">{title}</span>
                    <span className="block text-sm text-muted-foreground">
                        {text}
                    </span>
                </span>
            </button>
        );
    };

    return (
        <div className="space-y-3">
            <h2 className="font-semibold">{t('How do you want to start?')}</h2>
            {option(
                'new',
                Building2,
                t('Start fresh'),
                t(
                    'A new, empty TicketFox for your organisation with the standard lists and settings.',
                ),
            )}
            {option(
                'import',
                Upload,
                t('Import an export'),
                t(
                    'Move an existing environment here, for example from ticketfox.cloud (Settings → Export environment).',
                ),
            )}
        </div>
    );
}

const fieldset = 'space-y-3 border-t pt-4 first:border-t-0 first:pt-0';

function NewStep({
    languages,
    language,
    modes,
    onBack,
}: {
    languages: { value: string; label: string }[];
    language: string;
    modes: Record<string, string>;
    onBack: () => void;
}) {
    const [withMail, setWithMail] = useState(false);
    const form = useForm({
        name: '',
        mode: 'internal',
        language: languages.some((l) => l.value === language) ? language : 'en',
        first_name: '',
        last_name: '',
        email: '',
        password: '',
        password_confirmation: '',
        mail: {
            host: '',
            port: '587',
            encryption: 'tls',
            username: '',
            password: '',
            from: '',
        },
    });
    const field = (
        key: 'name' | 'first_name' | 'last_name' | 'email',
        label: string,
        type = 'text',
    ) => (
        <div className="grid gap-1.5">
            <Label htmlFor={key}>{label}</Label>
            <Input
                id={key}
                type={type}
                value={form.data[key]}
                onChange={(e) => form.setData(key, e.target.value)}
            />
            <InputError message={form.errors[key]} />
        </div>
    );
    const mail = (
        key: keyof typeof form.data.mail,
        label: string,
        type = 'text',
    ) => (
        <div className="grid gap-1.5">
            <Label htmlFor={`mail-${key}`}>{label}</Label>
            <Input
                id={`mail-${key}`}
                type={type}
                value={form.data.mail[key]}
                onChange={(e) =>
                    form.setData('mail', {
                        ...form.data.mail,
                        [key]: e.target.value,
                    })
                }
            />
            <InputError
                message={
                    (form.errors as Record<string, string | undefined>)[
                        `mail.${key}`
                    ]
                }
            />
        </div>
    );

    return (
        <form
            className="space-y-5"
            onSubmit={(e) => {
                e.preventDefault();
                form.transform((d) => ({
                    ...d,
                    mail: withMail ? d.mail : null,
                }));
                form.post('/setup');
            }}
        >
            <BackButton onClick={onBack} />

            <section className={fieldset}>
                <h2 className="font-semibold">{t('Organisation')}</h2>
                {field('name', t('Organisation name'))}
                <div className="grid gap-1.5">
                    <Label>{t('Main language')}</Label>
                    <Segments
                        value={form.data.language}
                        options={languages}
                        onChange={(v) => form.setData('language', v)}
                    />
                </div>
                <div className="grid gap-1.5">
                    <Label>{t('Who uses TicketFox?')}</Label>
                    <Segments
                        value={form.data.mode}
                        options={Object.entries(modes).map(
                            ([value, label]) => ({
                                value,
                                label,
                            }),
                        )}
                        onChange={(v) => form.setData('mode', v)}
                    />
                </div>
            </section>

            <section className={fieldset}>
                <h2 className="font-semibold">
                    {t('Your administrator account')}
                </h2>
                <div className="grid gap-3 sm:grid-cols-2">
                    {field('first_name', t('First name'))}
                    {field('last_name', t('Last name'))}
                </div>
                {field('email', t('Email address'), 'email')}
                <div className="grid gap-3 sm:grid-cols-2">
                    <div className="grid gap-1.5">
                        <Label htmlFor="password">{t('Password')}</Label>
                        <PasswordInput
                            id="password"
                            autoComplete="new-password"
                            value={form.data.password}
                            onChange={(e) =>
                                form.setData('password', e.target.value)
                            }
                        />
                        <InputError message={form.errors.password} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="password_confirmation">
                            {t('Repeat the password')}
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            autoComplete="new-password"
                            value={form.data.password_confirmation}
                            onChange={(e) =>
                                form.setData(
                                    'password_confirmation',
                                    e.target.value,
                                )
                            }
                        />
                    </div>
                </div>
            </section>

            <section className={fieldset}>
                <h2 className="font-semibold">{t('Outgoing mail')}</h2>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={withMail}
                        onChange={(e) => setWithMail(e.target.checked)}
                    />
                    {t('Set up a mail server now (SMTP)')}
                </label>
                {withMail ? (
                    <>
                        <div className="grid gap-3 sm:grid-cols-[1fr_7rem]">
                            {mail('host', t('Server'))}
                            {mail('port', t('Port'), 'number')}
                        </div>
                        <div className="grid gap-1.5">
                            <Label>{t('Encryption')}</Label>
                            <Segments
                                value={form.data.mail.encryption}
                                options={[
                                    { value: 'tls', label: 'STARTTLS' },
                                    { value: 'ssl', label: 'SSL/TLS' },
                                ]}
                                onChange={(v) =>
                                    form.setData('mail', {
                                        ...form.data.mail,
                                        encryption: v,
                                    })
                                }
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {mail('username', t('Username'))}
                            {mail('password', t('Password'), 'password')}
                        </div>
                        {mail('from', t('Sender address'), 'email')}
                    </>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'Without a mail server TicketFox cannot send email. You can set one up later under Settings → Email settings.',
                        )}
                    </p>
                )}
            </section>

            <Button disabled={form.processing} className="w-full">
                {form.processing && <Loader2 className="animate-spin" />}
                {form.processing
                    ? t('Setting up TicketFox…')
                    : t('Set up TicketFox')}
            </Button>
        </form>
    );
}

function ImportStep({ maxMb, onBack }: { maxMb: number; onBack: () => void }) {
    const form = useForm<{ file: File | null; password: string }>({
        file: null,
        password: '',
    });

    return (
        <form
            className="space-y-4"
            onSubmit={(e) => {
                e.preventDefault();
                form.post('/setup/importeren', { forceFormData: true });
            }}
        >
            <BackButton onClick={onBack} />
            <div>
                <h2 className="font-semibold">{t('Import an export')}</h2>
                <p className="text-sm text-muted-foreground">
                    {t(
                        'Up to :mb MB. Larger exports: copy the file to the server and use php artisan ticketfox:import.',
                        { mb: maxMb },
                    )}
                </p>
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor="file">{t('File (.tfx)')}</Label>
                <Input
                    id="file"
                    type="file"
                    accept=".tfx"
                    onChange={(e) =>
                        form.setData('file', e.target.files?.[0] ?? null)
                    }
                />
                <InputError message={form.errors.file} />
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor="password">{t('Password of the export')}</Label>
                <PasswordInput
                    id="password"
                    autoComplete="off"
                    value={form.data.password}
                    onChange={(e) => form.setData('password', e.target.value)}
                />
                <InputError message={form.errors.password} />
            </div>
            <Button
                disabled={
                    form.processing || !form.data.file || !form.data.password
                }
                className="w-full"
            >
                {form.processing && <Loader2 className="animate-spin" />}
                {form.processing ? t('Importing…') : t('Import')}
            </Button>
        </form>
    );
}

function BackButton({ onClick }: { onClick: () => void }) {
    return (
        <button
            type="button"
            onClick={onClick}
            className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft className="size-4" /> {t('Back')}
        </button>
    );
}

function Segments({
    value,
    options,
    onChange,
}: {
    value: string;
    options: { value: string; label: string }[];
    onChange: (v: string) => void;
}) {
    return (
        <div className="inline-flex w-fit flex-wrap rounded-md border">
            {options.map((o, i) => (
                <button
                    key={o.value}
                    type="button"
                    aria-pressed={o.value === value}
                    onClick={() => onChange(o.value)}
                    className={cn(
                        'px-3 py-1.5 text-sm',
                        i > 0 && 'border-l',
                        o.value === value
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-muted',
                    )}
                >
                    {o.label}
                </button>
            ))}
        </div>
    );
}
