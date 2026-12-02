import { Head, Link } from '@inertiajs/react';
import { Building2, Mail, MapPin, Phone, Smartphone } from 'lucide-react';
import { Card, MobileHeader, initials } from '@/components/mobile/ui';
import { TicketRow, type Item } from '@/pages/mobiel/werk';
import { t } from '@/lib/i18n';

type Props = {
    person: {
        id: number;
        name: string;
        number: string | null;
        email: string | null;
        phone: string | null;
        mobile: string | null;
        job_title: string | null;
        department: string | null;
        organisation: string | null;
        location: string | null;
    };
    tickets: Item[];
};

const tel = (n: string) => `tel:${n.replace(/[^+\d]/g, '')}`;

/** Persoon (bv. de aanmelder van een melding): bellen, mailen, gegevens en zijn meldingen. */
export default function Persoon({ person: p, tickets }: Props) {
    const rows: [React.ReactNode, string | null, string | null][] = [
        [
            <Phone key="t" className="size-4.5" />,
            p.phone,
            p.phone ? tel(p.phone) : null,
        ],
        [
            <Smartphone key="m" className="size-4.5" />,
            p.mobile,
            p.mobile ? tel(p.mobile) : null,
        ],
        [
            <Mail key="e" className="size-4.5" />,
            p.email,
            p.email ? `mailto:${p.email}` : null,
        ],
        [<Building2 key="o" className="size-4.5" />, p.organisation, null],
        [<MapPin key="l" className="size-4.5" />, p.location, null],
    ];
    const call = p.mobile || p.phone;

    return (
        <>
            <Head title={p.name} />
            <MobileHeader title={p.name} back="/m" />

            <div className="bg-white px-4 pt-4 pb-4 dark:bg-slate-900">
                <div className="flex items-center gap-3">
                    <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-navy text-[16px] font-semibold text-white">
                        {initials(p.name)}
                    </span>
                    <div className="min-w-0">
                        <h2 className="truncate text-[19px] font-bold">
                            {p.name}
                        </h2>
                        <p className="truncate text-[14px] text-gray-500">
                            {[p.job_title, p.department, p.number]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    </div>
                </div>
                {(call || p.email) && (
                    <div className="mt-4 grid grid-cols-2 gap-2">
                        {call && (
                            <a
                                href={tel(call)}
                                className="flex h-11 items-center justify-center gap-2 rounded bg-primary text-[15px] font-semibold text-white"
                            >
                                <Phone className="size-4.5" /> {t('Call')}
                            </a>
                        )}
                        {p.email && (
                            <a
                                href={`mailto:${p.email}`}
                                className="flex h-11 items-center justify-center gap-2 rounded border border-gray-300 text-[15px] font-semibold"
                            >
                                <Mail className="size-4.5" /> {t('Email')}
                            </a>
                        )}
                    </div>
                )}
            </div>

            <Card title={t('Contact details (mobile)')}>
                {rows
                    .filter(([, v]) => v)
                    .map(([icon, value, href], i) => {
                        const inner = (
                            <>
                                <span className="text-gray-500">{icon}</span>
                                <span className="min-w-0 flex-1 truncate">
                                    {value}
                                </span>
                            </>
                        );
                        const cls =
                            'flex items-center gap-3 border-b border-gray-200 px-4 py-3 text-[15px] last:border-b-0 dark:border-slate-800';
                        return href ? (
                            <a
                                key={i}
                                href={href}
                                className={`${cls} text-primary`}
                            >
                                {inner}
                            </a>
                        ) : (
                            <div key={i} className={cls}>
                                {inner}
                            </div>
                        );
                    })}
            </Card>

            <Card
                title={t('Tickets (:count)', { count: tickets.length })}
                className="mb-4"
            >
                {tickets.length ? (
                    tickets.map((t) => (
                        <Link
                            key={t.id}
                            href={`/m/meldingen/${t.id}`}
                            className="block border-b border-gray-100 px-4 py-2.5 last:border-b-0 active:bg-gray-50 dark:border-slate-800"
                        >
                            <TicketRow t={t} />
                        </Link>
                    ))
                ) : (
                    <p className="px-4 py-6 text-center text-[14px] text-gray-500">
                        {t('No tickets.')}
                    </p>
                )}
            </Card>
        </>
    );
}
