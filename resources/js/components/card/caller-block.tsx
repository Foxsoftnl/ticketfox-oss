import { ChevronDown, ChevronRight, ExternalLink } from 'lucide-react';
import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { AttentionDots } from '@/components/card/attention-badges';
import type { Attention } from '@/components/card/attention-badges';
import { input } from '@/components/card/form-bits';
import { InlineComplete } from '@/components/fields/inline-complete';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
type Caller = {
    id: number;
    name: string;
    number: string | null;
    email: string | null;
    phone: string | null;
    organisation: string | null;
    organisation_id?: number | null;
    location: string | null;
    department: string | null;
    job_title: string | null;
    /** Attentie van de persoon en/of organisatie (bv. VIP) */
    attention?: Attention[];
};

/**
 * Aanmelder/aanvrager-blok zoals op de meldingkaart: naam, organisatie en nummer met aanvullen per teken,
 * daaronder vaste regels (telefoon, e-mail, vestiging, afdeling, functie) die niet verspringen; inklapbaar met samenvatting.
 */
export function CallerBlock({
    title = t('Applicant'),
    value,
    onChange,
    disabled,
    numberLabel,
}: {
    title?: string;
    value: number | null;
    onChange: (id: number | null) => void;
    disabled?: boolean;
    numberLabel?: string;
}) {
    // Naam van het nummerveld uit Instellingen → Personen (bv. Klantnummer)
    const shared = usePage<{
        tenant?: { person_number_label?: string } | null;
    }>().props;
    numberLabel ??= shared.tenant?.person_number_label || t('Number');
    const [caller, setCaller] = useState<Caller | null>(null);
    const [open, setOpen] = useState(!value);

    useEffect(() => {
        if (!value) return setCaller(null);
        if (caller?.id === value) return;
        const ctrl = new AbortController();
        fetch(`/meldingen/aanmelder/${value}`, {
            headers: { Accept: 'application/json' },
            signal: ctrl.signal,
        })
            .then((r) => (r.ok ? r.json() : null))
            .then((c: Caller | null) => {
                if (!c) return;
                setCaller(c);
            })
            .catch(() => {});
        return () => ctrl.abort();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [value]);

    const pick = (id: number | null) => onChange(id);
    const row = (label: string, control: React.ReactNode) => (
        <div className="grid items-center gap-x-3 sm:grid-cols-[140px_minmax(0,1fr)]">
            <span className="truncate text-[13px] text-gray-700 dark:text-slate-300">
                {label}
            </span>
            <div className="min-w-0">{control}</div>
        </div>
    );
    const ro = (v: string | null | undefined, href?: string) => (
        <div
            className={cn(
                input,
                'flex items-center truncate bg-gray-50 text-gray-700 dark:bg-slate-800/60 dark:text-slate-300',
            )}
        >
            {v ? (
                href ? (
                    <a
                        href={href}
                        className="truncate text-primary hover:underline"
                    >
                        {v}
                    </a>
                ) : (
                    v
                )
            ) : (
                ''
            )}
        </div>
    );

    return (
        <section className="border-b border-gray-200 pb-4 dark:border-slate-800">
            <button
                type="button"
                tabIndex={-1}
                onClick={() => setOpen((o) => !o)}
                className="mb-1.5 flex w-full items-center gap-1.5 text-left"
            >
                {open ? (
                    <ChevronDown className="size-4 text-gray-500" />
                ) : (
                    <ChevronRight className="size-4 text-gray-500" />
                )}
                <h2 className="text-sm font-bold">{title}</h2>
                {caller && (
                    <span
                        role="button"
                        tabIndex={-1}
                        title={t('Open person card')}
                        onClick={(e) => {
                            e.stopPropagation();
                            window.dispatchEvent(
                                new CustomEvent('tf:open', {
                                    detail: `/personen/${caller.id}`,
                                }),
                            );
                        }}
                        className="ml-1 text-gray-400 hover:text-primary"
                    >
                        <ExternalLink className="size-3.5" />
                    </span>
                )}
                {/* Altijd zichtbaar, ook ingeklapt */}
                <AttentionDots items={caller?.attention} className="ml-2" />
            </button>
            {!open ? (
                // eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions
                <div
                    onClick={() =>
                        !window.getSelection()?.toString() && setOpen(true)
                    }
                    title={t('Click to expand')}
                    className="-mx-1 cursor-pointer space-y-0.5 rounded px-1 pl-6 text-[13px] text-gray-600 hover:bg-gray-50 dark:text-slate-400 dark:hover:bg-slate-800/60"
                >
                    {caller ? (
                        <>
                            <div>
                                {[caller.number, caller.name]
                                    .filter(Boolean)
                                    .join(' - ')}
                            </div>
                            {caller.organisation && (
                                <div>{caller.organisation}</div>
                            )}
                            {(caller.email || caller.phone) && (
                                <div>
                                    {[caller.email, caller.phone]
                                        .filter(Boolean)
                                        .join(' - ')}
                                </div>
                            )}
                        </>
                    ) : (
                        <span className="italic">{t('No applicant')}</span>
                    )}
                </div>
            ) : (
                <div className="space-y-1">
                    {row(
                        t('Name'),
                        <InlineComplete
                            field="naam"
                            value={caller?.name ?? ''}
                            disabled={disabled}
                            onPick={(item) => pick(item?.id ?? null)}
                        />,
                    )}
                    {row(t('Organisation'), ro(caller?.organisation))}
                    {row(
                        numberLabel,
                        <InlineComplete
                            field="nummer"
                            value={caller?.number ?? ''}
                            disabled={disabled}
                            onPick={(item) => pick(item?.id ?? null)}
                        />,
                    )}
                    {row(
                        t('Phone'),
                        ro(
                            caller?.phone,
                            caller?.phone ? `tel:${caller.phone}` : undefined,
                        ),
                    )}
                    {row(
                        t('Email'),
                        // Geen mailto (Outlook): mailen gaat in TicketFox
                        ro(caller?.email),
                    )}
                    {row(t('Site'), ro(caller?.location))}
                    {row(t('Department'), ro(caller?.department))}
                    {row(t('Job title'), ro(caller?.job_title))}
                </div>
            )}
        </section>
    );
}
