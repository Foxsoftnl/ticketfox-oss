import { router, useForm } from '@inertiajs/react';
import { Download, Loader2, Trash2 } from 'lucide-react';
import { useEffect } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { intlLocale, t } from '@/lib/i18n';

type Export = {
    id: string;
    status: 'pending' | 'running' | 'ready' | 'failed';
    created_at: string;
    by?: string;
    size?: number | null;
    error?: string | null;
    counts?: Record<string, number>;
};

const box =
    'mb-5 overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900';

const size = (bytes?: number | null) =>
    bytes == null
        ? ''
        : bytes > 1073741824
          ? `${(bytes / 1073741824).toFixed(1)} GB`
          : `${Math.max(0.1, bytes / 1048576).toFixed(1)} MB`;

/**
 * Instellingen → Omgeving exporteren: de hele omgeving als één versleuteld bestand, om te verhuizen naar een eigen
 * server of naar ticketfox.cloud. Het maken gebeurt op de achtergrond; de lijst ververst vanzelf tot hij klaar is.
 */
export function EnvironmentExport({
    exports,
    keepDays,
}: {
    exports: Export[];
    keepDays: number;
}) {
    const form = useForm({ password: '', password_confirmation: '' });
    const { ask, dialog } = useConfirm();
    const busy = exports.some(
        (e) => e.status === 'pending' || e.status === 'running',
    );

    // Bezig: elke paar seconden de lijst verversen (alleen de gegevens van deze pagina)
    useEffect(() => {
        if (!busy) return;
        const timer = window.setInterval(
            () =>
                router.reload({
                    only: ['data'],
                }),
            3000,
        );
        return () => window.clearInterval(timer);
    }, [busy]);

    const start = () =>
        form.post('/instellingen/omgeving-exporteren', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });

    const remove = async (e: Export) => {
        if (
            await ask({
                title: t('Delete this export?'),
                confirmLabel: t('Delete'),
                destructive: true,
            })
        ) {
            router.delete(`/instellingen/omgeving-exporteren/${e.id}`, {
                preserveScroll: true,
            });
        }
    };

    const status = (e: Export) =>
        ({
            pending: t('Waiting…'),
            running: t('Being created…'),
            ready: t('Ready'),
            failed: t('Failed'),
        })[e.status];

    return (
        <div className="text-[13px]">
            {dialog}
            <section className={box}>
                <header className="border-b border-gray-300 px-4 py-2 text-sm font-bold dark:border-slate-700">
                    {t('Export environment')}
                </header>
                <div className="space-y-3 p-4">
                    <p className="text-gray-600 dark:text-slate-400">
                        {t(
                            'One file with everything in this environment: tickets, changes, persons, assets, knowledge articles, settings and all attachments. Use it to move to your own server or to ticketfox.cloud. The file is encrypted with the password you choose here; without that password nobody can open it.',
                        )}
                    </p>
                    <div className="grid max-w-md gap-3">
                        <label className="grid gap-1">
                            <span className="font-semibold">
                                {t('Password')}
                            </span>
                            <PasswordInput
                                autoComplete="new-password"
                                value={form.data.password}
                                onChange={(e) =>
                                    form.setData('password', e.target.value)
                                }
                            />
                            {form.errors.password && (
                                <span className="text-xs text-red-600">
                                    {form.errors.password}
                                </span>
                            )}
                        </label>
                        <label className="grid gap-1">
                            <span className="font-semibold">
                                {t('Repeat the password')}
                            </span>
                            <PasswordInput
                                autoComplete="new-password"
                                value={form.data.password_confirmation}
                                onChange={(e) =>
                                    form.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                            />
                        </label>
                    </div>
                    <p className="text-gray-600 dark:text-slate-400">
                        {t(
                            'At least 12 characters. Keep the password safe: you need it when importing.',
                        )}
                    </p>
                    <Button
                        disabled={
                            form.processing ||
                            busy ||
                            form.data.password.length < 12 ||
                            form.data.password !==
                                form.data.password_confirmation
                        }
                        onClick={start}
                    >
                        <Download /> {t('Create export')}
                    </Button>
                </div>
            </section>

            <section className={box}>
                <header className="border-b border-gray-300 px-4 py-2 text-sm font-bold dark:border-slate-700">
                    {t('Exports')}
                </header>
                {exports.length === 0 ? (
                    <p className="p-4 text-gray-500">{t('No exports yet.')}</p>
                ) : (
                    <table className="w-full">
                        <thead className="bg-gray-50 text-left text-[12px] text-gray-600 dark:bg-slate-800 dark:text-slate-400">
                            <tr>
                                <th className="px-4 py-1.5 font-semibold">
                                    {t('Created')}
                                </th>
                                <th className="px-4 py-1.5 font-semibold">
                                    {t('By')}
                                </th>
                                <th className="px-4 py-1.5 font-semibold">
                                    {t('Status')}
                                </th>
                                <th className="px-4 py-1.5 font-semibold">
                                    {t('Size')}
                                </th>
                                <th />
                            </tr>
                        </thead>
                        <tbody>
                            {exports.map((e) => (
                                <tr
                                    key={e.id}
                                    className="border-t border-gray-200 dark:border-slate-700"
                                >
                                    <td className="px-4 py-2 tabular-nums">
                                        {new Date(e.created_at).toLocaleString(
                                            intlLocale(),
                                            {
                                                dateStyle: 'short',
                                                timeStyle: 'short',
                                            },
                                        )}
                                    </td>
                                    <td className="px-4 py-2">{e.by}</td>
                                    <td className="px-4 py-2">
                                        <span className="inline-flex items-center gap-1.5">
                                            {(e.status === 'pending' ||
                                                e.status === 'running') && (
                                                <Loader2 className="size-3.5 animate-spin" />
                                            )}
                                            {status(e)}
                                        </span>
                                        {e.error && (
                                            <div className="text-xs text-red-600">
                                                {e.error}
                                            </div>
                                        )}
                                    </td>
                                    <td className="px-4 py-2 tabular-nums">
                                        {size(e.size)}
                                    </td>
                                    <td className="px-4 py-2 text-right whitespace-nowrap">
                                        {e.status === 'ready' && (
                                            <Button asChild size="sm">
                                                <a
                                                    href={`/instellingen/omgeving-exporteren/${e.id}/downloaden`}
                                                >
                                                    <Download /> {t('Download')}
                                                </a>
                                            </Button>
                                        )}{' '}
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            aria-label={t('Delete')}
                                            onClick={() => remove(e)}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
                <p className="border-t border-gray-200 px-4 py-2 text-gray-500 dark:border-slate-700">
                    {t('Exports are deleted automatically after :days days.', {
                        days: keepDays,
                    })}
                </p>
            </section>
        </div>
    );
}
