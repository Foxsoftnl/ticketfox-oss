import type { ReactNode } from 'react';
import { Row } from '@/components/card/form-bits';
import { RelationsMulti } from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';

import { t } from '@/lib/i18n';
export type Audience = {
    specific: boolean;
    organisations: Option[];
    /** Vestigingen (ontbreekt in oudere waarden: dan leeg) */
    locations?: Option[];
    person_groups: Option[];
};

/** Voor het opslaan: ids, of leeg bij "Iedereen". */
export const audiencePayload = (a: Audience) => ({
    organisation_ids: a.specific ? a.organisations.map((o) => o.id) : [],
    location_ids: a.specific ? (a.locations ?? []).map((o) => o.id) : [],
    person_group_ids: a.specific ? a.person_groups.map((o) => o.id) : [],
});

/**
 * "Beschikbaar voor" van een portaaldienst, -formulier of kennisitem: Iedereen, of specifiek per organisatie, vestiging
 * en/of persoonsgroep. Organisaties en vestigingen samen = waar de persoon bij hoort (één ervan is genoeg);
 * een persoonsgroep komt daar bovenop.
 */
export function AudienceRows({
    value,
    onChange,
    disabled,
    everyoneLabel = t('Everyone'),
    stacked,
}: {
    value: Audience;
    onChange: (v: Audience) => void;
    disabled?: boolean;
    everyoneLabel?: string;
    /** Smal paneel (formulierbouwer): labels boven de velden i.p.v. ernaast */
    stacked?: boolean;
}) {
    const L = stacked ? StackedRow : Row;

    return (
        <>
            <L label={t('Who')}>
                <span className="flex min-h-7 items-center gap-4">
                    <label className="flex items-center gap-1.5">
                        <input
                            type="radio"
                            disabled={disabled}
                            checked={!value.specific}
                            onChange={() =>
                                onChange({ ...value, specific: false })
                            }
                        />
                        {everyoneLabel}
                    </label>
                    <label className="flex items-center gap-1.5">
                        <input
                            type="radio"
                            disabled={disabled}
                            checked={value.specific}
                            onChange={() =>
                                onChange({ ...value, specific: true })
                            }
                        />
                        {t('Specific')}
                    </label>
                </span>
            </L>
            {value.specific && (
                <>
                    <L label={t('Organisations')}>
                        <RelationsMulti
                            resource="organisaties"
                            value={value.organisations}
                            disabled={disabled}
                            onChange={(v) =>
                                onChange({ ...value, organisations: v })
                            }
                        />
                    </L>
                    <L label={t('Sites')}>
                        <RelationsMulti
                            resource="vestigingen"
                            value={value.locations ?? []}
                            disabled={disabled}
                            onChange={(v) =>
                                onChange({ ...value, locations: v })
                            }
                        />
                    </L>
                    <L label={t('Person groups')}>
                        <RelationsMulti
                            resource="persoonsgroepen"
                            value={value.person_groups}
                            disabled={disabled}
                            onChange={(v) =>
                                onChange({ ...value, person_groups: v })
                            }
                        />
                    </L>
                    <L label="">
                        <span className="text-[12px] text-gray-500">
                            {t('Empty = no restriction. The person belongs to one of the organisations or sites. If a person group is also chosen, the person must be in it too.')}
                        </span>
                    </L>
                </>
            )}
        </>
    );
}

function StackedRow({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    return (
        <div className="mt-1.5">
            {label && (
                <span className="mb-0.5 block text-[12px] font-semibold text-gray-600 dark:text-slate-400">
                    {label}
                </span>
            )}
            {children}
        </div>
    );
}
