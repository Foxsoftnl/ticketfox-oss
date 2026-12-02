import { usePage } from '@inertiajs/react';
import { Check, Circle } from 'lucide-react';

import { t } from '@/lib/i18n';
export type PasswordPolicy = {
    min: number;
    mixed: boolean;
    numbers: boolean;
    symbols: boolean;
    uncompromised: boolean;
};

/** Eisen uit Instellingen → Inloggen → Wachtwoordbeleid; ze vinken af terwijl je typt. */
export function passwordChecks(policy: PasswordPolicy, value: string) {
    const checks = [
        {
            label: t('At least :min characters', { min: policy.min }),
            ok: [...value].length >= policy.min,
        },
        policy.mixed
            ? {
                  label: t('An uppercase and a lowercase letter'),
                  ok: /\p{Lu}/u.test(value) && /\p{Ll}/u.test(value),
              }
            : { label: t('A letter'), ok: /\p{L}/u.test(value) },
    ];
    if (policy.numbers)
        checks.push({ label: t('A digit'), ok: /\p{N}/u.test(value) });
    if (policy.symbols)
        checks.push({
            label: t('A special character (e.g. ! ? # @)'),
            ok: /[\p{Z}\p{S}\p{P}]/u.test(value),
        });

    return checks;
}

export default function PasswordRequirements({
    value,
    className = '',
}: {
    value: string;
    className?: string;
}) {
    const policy = usePage<{ passwordPolicy?: PasswordPolicy | null }>().props
        .passwordPolicy;
    if (!policy) return null;

    return (
        <ul
            className={`space-y-0.5 text-xs ${className}`}
            aria-label={t('Password requirements')}
        >
            {passwordChecks(policy, value).map((c) => (
                <li
                    key={c.label}
                    className={`flex items-center gap-1.5 ${c.ok ? 'text-green-700 dark:text-green-400' : 'text-gray-500 dark:text-slate-400'}`}
                >
                    {c.ok ? (
                        <Check className="size-3.5 shrink-0" />
                    ) : (
                        <Circle className="size-3 shrink-0" />
                    )}
                    {c.label}
                </li>
            ))}
            {policy.uncompromised && (
                <li className="flex items-center gap-1.5 text-gray-500 dark:text-slate-400">
                    <Circle className="size-3 shrink-0" />
                    {t('Not known from a data breach (checked when saving)')}
                </li>
            )}
        </ul>
    );
}
