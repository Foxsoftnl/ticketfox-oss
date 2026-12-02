import { Link, router } from '@inertiajs/react';
import {
    ChevronRight,
    CircleCheck,
    CircleDashed,
    Clock,
    ShieldQuestion,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

export type PortalTicket = {
    id: number;
    kind?: 'ticket' | 'change';
    url?: string;
    number: string;
    subject: string;
    status: string | null;
    state: 'open' | 'completed' | 'closed' | 'approval';
    created: string;
    updated: string;
    caller: string | null;
};

export const card =
    'rounded-xl border border-gray-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900';
export const field =
    'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-[14px] outline-none focus:border-primary focus:ring-[3px] focus:ring-primary/20 dark:border-slate-600 dark:bg-slate-950';
export const primaryBtn =
    'inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-[14px] font-semibold text-white hover:opacity-90 disabled:opacity-60';
export const outlineBtn =
    'inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-[14px] font-semibold hover:border-primary hover:text-primary disabled:opacity-60 dark:border-slate-600 dark:bg-slate-900';

const STAGES = () =>
    ({
    open: { label: t('In progress (portal)'), icon: Clock, cls: 'text-primary' },
    approval: {
        label: t('Awaiting approval'),
        icon: ShieldQuestion,
        cls: 'text-amber-600',
    },
    completed: { label: t('Resolved (portal)'), icon: CircleCheck, cls: 'text-green-600' },
    closed: { label: t('Closed (portal)'), icon: CircleDashed, cls: 'text-gray-500' },
    }) as const;

/** Fase (bv. "In behandeling") met de echte status eronder. */
export function StageLabel({
    t: ticket,
    detail = true,
}: {
    t: PortalTicket;
    detail?: boolean;
}) {
    const s = STAGES()[ticket.state];
    return (
        <span className="inline-flex flex-col leading-tight">
            <span
                className={cn(
                    'inline-flex items-center gap-1 text-[13px] font-semibold',
                    s.cls,
                )}
            >
                <s.icon className="size-4" /> {s.label}
            </span>
            {detail && ticket.status && ticket.status !== s.label && (
                <span className="pl-5 text-[12px] text-gray-500">
                    {ticket.status}
                </span>
            )}
        </span>
    );
}

/** Kleine badge (lijsten op de startpagina). */
export function StateBadge({ t: ticket }: { t: PortalTicket }) {
    const s = STAGES()[ticket.state];
    return (
        <span
            className={cn(
                'shrink-0 rounded-full px-2.5 py-0.5 text-[12px] font-semibold',
                ticket.state === 'open' && 'bg-brand-soft text-primary',
                ticket.state === 'approval' && 'bg-amber-100 text-amber-800',
                ticket.state === 'completed' && 'bg-green-100 text-green-800',
                ticket.state === 'closed' && 'bg-gray-100 text-gray-600',
            )}
        >
            {s.label}
        </span>
    );
}

export function Crumbs({
    items,
}: {
    items: { label: string; href?: string }[];
}) {
    return (
        <nav className="mb-3 flex flex-wrap items-center gap-1 text-[13px] text-gray-500">
            <Link
                href="/portaal"
                className="hover:text-primary hover:underline"
            >
                {t('Home')}
            </Link>
            {items.map((i) => (
                <span key={i.label} className="flex items-center gap-1">
                    <ChevronRight className="size-3.5" />
                    {i.href ? (
                        <Link
                            href={i.href}
                            className="hover:text-primary hover:underline"
                        >
                            {i.label}
                        </Link>
                    ) : (
                        <span className="text-gray-700 dark:text-slate-300">
                            {i.label}
                        </span>
                    )}
                </span>
            ))}
        </nav>
    );
}

export function Empty({
    title,
    children,
}: {
    title: string;
    children?: React.ReactNode;
}) {
    return (
        <div className="rounded-xl border border-dashed border-gray-300 px-6 py-12 text-center dark:border-slate-700">
            <p className="text-[16px] font-semibold">{title}</p>
            {children && (
                <div className="mt-1 text-[14px] text-gray-500">{children}</div>
            )}
        </div>
    );
}

/** "Ik heb hier last van" bij een bekende storing, of "Gemeld" als de aanmelder dat al deed. */
export function AffectedButton({
    major,
}: {
    major: { id: number; reported: { id: number; number: string } | null };
}) {
    if (major.reported)
        return (
            <Link
                href={`/portaal/meldingen/${major.reported.id}`}
                className="inline-flex items-center gap-1.5 rounded-lg bg-white/70 px-3 py-1.5 text-[13px] font-semibold text-green-800 ring-1 ring-green-300 hover:bg-white dark:bg-slate-900/60 dark:text-green-300"
            >
                ✓{' '}
                {t('You reported this (:number)', {
                    number: major.reported.number,
                })}
            </Link>
        );
    return (
        <button
            type="button"
            onClick={() =>
                router.post(
                    `/portaal/verstoringen/${major.id}/last`,
                    {},
                    { preserveScroll: true },
                )
            }
            className="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-[13px] font-semibold text-white hover:bg-red-700"
        >
            {t('This affects me')}
        </button>
    );
}
