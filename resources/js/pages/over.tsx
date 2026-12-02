import { Head } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useRef, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { copyToClipboard } from '@/components/copy-text';
import { useTab } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import { intlLocale, t } from '@/lib/i18n';
import { PoweredBy } from '@/components/powered-by';

type Props = {
    tenant: { name: string; code: string; url: string };
    license: {
        type: string;
        valid_until: string | null;
        auto_renew: boolean;
        operators?: number | null;
        operators_in_use?: number;
        effective_until: string | null;
        expired: boolean;
        contacts: Record<
            'foxsoft' | 'internal',
            { name: string | null; email: string | null; phone: string | null }
        >;
    } | null;
    /** Eigen installatie: belasting van de server (uptime, processor, geheugen, opslag) */
    resources?: [string, string][];
    version: { version: string; build: string | null; built_at: string | null };
    server: [string, string][];
    year: number;
};

const date = (iso: string | null) =>
    iso
        ? new Date(iso + 'T00:00:00').toLocaleDateString(intlLocale(), {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          })
        : '—';

/** Browser in gewone woorden, bv. "Edge 158 (Mac)". */
function browser(): string {
    const ua = navigator.userAgent;
    const m = ua.match(/Edg\/(\d+)/)
        ? ['Edge', ua.match(/Edg\/(\d+)/)![1]]
        : ua.match(/Firefox\/(\d+)/)
          ? ['Firefox', ua.match(/Firefox\/(\d+)/)![1]]
          : ua.match(/Chrome\/(\d+)/)
            ? ['Chrome', ua.match(/Chrome\/(\d+)/)![1]]
            : ua.match(/Version\/(\d+).*Safari/)
              ? ['Safari', ua.match(/Version\/(\d+)/)![1]]
              : [t('Unknown'), ''];
    const os = /Mac OS X/.test(ua)
        ? 'Mac'
        : /Windows/.test(ua)
          ? 'Windows'
          : /Android/.test(ua)
            ? 'Android'
            : /iPhone|iPad/.test(ua)
              ? 'iOS'
              : /Linux/.test(ua)
                ? 'Linux'
                : '';
    return `${m[0]} ${m[1]}${os ? ` (${os})` : ''}`;
}

/** Help → Over TicketFox: licentie-informatie en technische informatie. */
export default function About({
    tenant,
    license,
    version,
    server,
    resources = [],
    year,
}: Props) {
    useTab({ title: t('About TicketFox'), subtitle: t('Help'), icon: 'help' });
    const [copied, setCopied] = useState(false);
    const timer = useRef<number | undefined>(undefined);

    const licenseRows: [string, string][] = !license
        ? [
              [t('Licence'), t('Open source (AGPL-3.0-only)')],
              [t('Organisation'), tenant.name],
          ]
        : [
              [t('Licence'), license.type],
              [t('Licensed to'), tenant.name],
              [
                  t('Operators'),
                  license.operators
                      ? t(':used of :total in use', {
                            used: license.operators_in_use ?? 0,
                            total: license.operators,
                        })
                      : t(':used (unlimited)', {
                            used: license.operators_in_use ?? 0,
                        }),
              ],
              [t('Customer code'), tenant.code],
              [
                  t('Licence valid until'),
                  license.expired
                      ? t(':date (expired)', {
                            date: date(license.effective_until),
                        })
                      : date(license.effective_until),
              ],
          ];
    const contact = (c: {
        name: string | null;
        email: string | null;
        phone: string | null;
    }) => [c.name, c.email, c.phone].filter(Boolean).join(' · ') || '—';
    const contactRows: [string, string][] = license
        ? [
              [t('Foxsoft contact'), contact(license.contacts.foxsoft)],
              [t('Internal contact'), contact(license.contacts.internal)],
          ]
        : [];
    const techRows: [string, string][] = [
        [t('TicketFox version'), `TicketFox ${version.version}`],
        [
            t('Build'),
            [version.build, version.built_at].filter(Boolean).join(' · ') ||
                '—',
        ],
        [
            t('Address'),
            tenant.url.replace(/^https?:\/\//, '').replace(/\/$/, ''),
        ],
        [t('Browser'), browser()],
        ...server,
    ];
    const copyAll = () => {
        copyToClipboard(
            [...licenseRows, ...contactRows, ...resources, ...techRows]
                .map(([k, v]) => `${k}: ${v}`)
                .join('\n'),
        );
        setCopied(true);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => setCopied(false), 1500);
    };

    const Section = ({
        title,
        rows,
    }: {
        title: string;
        rows: [string, string][];
    }) => (
        <section className="mb-6">
            <h2 className="mb-2 text-[13px] font-semibold tracking-wide text-gray-500 uppercase">
                {title}
            </h2>
            <dl className="divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white text-[13px] dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                {rows.map(([k, v]) => (
                    <div
                        key={k}
                        className="grid grid-cols-[200px_minmax(0,1fr)] gap-4 px-4 py-2"
                    >
                        <dt className="text-gray-600 dark:text-slate-400">
                            {k}
                        </dt>
                        <dd className="break-words text-gray-900 dark:text-slate-100">
                            {v}
                        </dd>
                    </div>
                ))}
            </dl>
        </section>
    );

    return (
        <>
            <Head title={t('About TicketFox')} />
            <div className="h-full overflow-y-auto">
                <div className="mx-auto max-w-2xl px-6 py-8">
                    <div className="mb-8 flex items-center gap-4">
                        <span className="flex size-16 items-center justify-center rounded-2xl bg-navy">
                            <AppLogoIcon className="h-auto w-10" />
                        </span>
                        <div>
                            <h1 className="text-2xl font-extrabold tracking-tight">
                                TicketFox
                            </h1>
                            <p className="text-gray-600 dark:text-slate-400">
                                {t('Service management by Foxsoft')}
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            size="sm"
                            className="ml-auto"
                            onClick={copyAll}
                        >
                            {copied ? <Check /> : <Copy />}{' '}
                            {copied ? t('Copied') : t('Copy details')}
                        </Button>
                    </div>
                    <Section
                        title={t('Licence information')}
                        rows={licenseRows}
                    />
                    {contactRows.length > 0 && (
                        <Section
                            title={t('Points of contact')}
                            rows={contactRows}
                        />
                    )}
                    {resources.length > 0 && (
                        <Section title={t('Server')} rows={resources} />
                    )}
                    <Section
                        title={t('Technical information')}
                        rows={techRows}
                    />
                    <p className="text-center text-[13px]">
                        <a
                            href={`https://ticketfox.cloud/updates#${version.version}`}
                            target="_blank"
                            rel="noreferrer"
                            className="font-medium text-primary hover:underline"
                        >
                            {t('What is new in this version?')}
                        </a>
                    </p>
                    <p className="mt-6 flex flex-col items-center gap-1 text-center text-[12px] text-gray-500">
                        <PoweredBy />
                        <span>
                            {t(
                                'Copyright © :year Foxsoft · Open source under AGPL-3.0-only ·',
                                { year },
                            )}{' '}
                            <a
                                href="https://github.com/Foxsoftnl/ticketfox-oss"
                                target="_blank"
                                rel="noreferrer"
                                className="text-primary hover:underline"
                            >
                                {t('Source code')}
                            </a>
                        </span>
                    </p>
                </div>
            </div>
        </>
    );
}
