import { Head, Link, useForm } from '@inertiajs/react';
import { BookOpen, Send, ShieldCheck } from 'lucide-react';
import { PortalFieldView, fieldVisible } from '@/components/portal-form';
import type { Choice, FormField } from '@/components/portal-form';
import { Crumbs, card, primaryBtn } from './ui';
import { t } from '@/lib/i18n';

type Props = {
    service: { id: number; name: string };
    form: {
        id: number;
        name: string;
        intro: string | null;
        fields: FormField[];
        approval: boolean;
        approval_reason: 'manager' | 'none' | null;
        approver: string | null;
        number_label: string;
    };
    knowledge: { id: number; title: string }[];
    /** Keuzes per objectveld (sleutel van het veld) */
    assets: Record<string, Choice[]>;
    /** Keuzes voor de velden Categorie en Soort melding */
    options?: {
        categories: (Choice & { children: Choice[] })[];
        ticket_types: Choice[];
    };
    /** Telefoonnummer van de aanvrager (vooraf ingevuld bij het veld Telefoonnummer) */
    phone?: string | null;
    prefill?: {
        subject: string;
        request: string;
        answers?: Record<string, string>;
    } | null;
};

/** Formulier van een dienst invullen en indienen. */
export default function PortalForm({
    service,
    form: f,
    knowledge,
    assets,
    options,
    phone,
    prefill,
}: Props) {
    // Vooraf ingevuld via het adres: onderwerp in het veld dat het onderwerp vult, omschrijving in de eerste open vraag
    const subjectField = f.fields.find(
        (x) =>
            (x as { maps_to?: string }).maps_to === 'subject' &&
            x.type === 'text',
    );
    const textField = f.fields.find((x) => x.type === 'textarea');
    const form = useForm<{ answers: Record<string, any> }>({
        // Telefoonnummer alvast invullen met wat op de persoonskaart staat
        answers: {
            ...Object.fromEntries(
                f.fields
                    .filter((x) => x.type === 'phone' && phone)
                    .map((x) => [x.key, phone]),
            ),
            ...(prefill?.subject && subjectField
                ? { [subjectField.key]: prefill.subject }
                : {}),
            ...(prefill?.request && textField
                ? { [textField.key]: prefill.request }
                : {}),
            ...(prefill?.answers ?? {}),
        },
    });
    const errors = form.errors as Record<string, string>;
    const hasFiles = f.fields.some((x) => x.type === 'file');
    return (
        <>
            <Head title={f.name} />
            <Crumbs
                items={[
                    // Dienst en formulier met dezelfde naam (zoals "Melding maken"): niet twee keer tonen
                    ...(service.name === f.name
                        ? []
                        : [
                              {
                                  label: service.name,
                                  href: `/portaal/diensten/${service.id}`,
                              },
                          ]),
                    { label: f.name },
                ]}
            />
            <div className="grid gap-6 md:grid-cols-[minmax(0,1fr)_280px]">
                <form
                    className={`${card} space-y-5 p-7`}
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform((d) => {
                            const answers: Record<string, any> = {};
                            const confirm: Record<string, string> = {};
                            for (const [k, v] of Object.entries(d.answers)) {
                                if (
                                    v &&
                                    typeof v === 'object' &&
                                    'value' in v
                                ) {
                                    answers[k] = v.value;
                                    if (v.confirm)
                                        confirm[k] = v.confirmNr ?? '';
                                } else answers[k] = v;
                            }
                            return {
                                answers: { ...answers, __confirm: confirm },
                            };
                        });
                        form.post(`/portaal/formulieren/${f.id}`, {
                            forceFormData: hasFiles,
                            preserveScroll: true,
                        });
                    }}
                >
                    <div>
                        <h1 className="text-2xl font-bold">{f.name}</h1>
                        {f.intro && (
                            <p className="mt-2 text-[14px] whitespace-pre-line text-gray-600 dark:text-slate-300">
                                {f.intro}
                            </p>
                        )}
                    </div>
                    {f.approval && (
                        <p className="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2 text-[13px] text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                            {f.approver
                                ? t(
                                      'After submitting, we will first ask :name for approval.',
                                      { name: f.approver },
                                  )
                                : t(
                                      'This request requires approval from your manager.',
                                  )}
                        </p>
                    )}
                    {f.approval_reason === 'manager' && (
                        <p className="flex items-start gap-2 rounded-lg bg-green-50 px-3 py-2 text-[13px] text-green-900 dark:bg-green-950/40 dark:text-green-200">
                            <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                            <span>
                                {t(
                                    'You are a manager: this request needs no extra approval.',
                                )}
                                {f.fields.some((x) => x.type === 'person') &&
                                    ` ${t('Are you requesting it for an employee? Then fill in below for whom.')}`}
                            </span>
                        </p>
                    )}
                    {f.fields
                        .filter((x) => fieldVisible(x, form.data.answers))
                        .map((x) => (
                            <PortalFieldView
                                key={x.key}
                                field={x}
                                value={form.data.answers[x.key]}
                                onChange={(v) =>
                                    form.setData('answers', {
                                        ...form.data.answers,
                                        [x.key]: v,
                                    })
                                }
                                error={
                                    errors[`answers.${x.key}`] ??
                                    Object.entries(errors).find(([k]) =>
                                        k.startsWith(`answers.${x.key}.`),
                                    )?.[1]
                                }
                                assets={assets[x.key] ?? []}
                                categories={options?.categories ?? []}
                                ticketTypes={options?.ticket_types ?? []}
                                peopleUrl={`/portaal/formulieren/${f.id}/personen?veld=${x.key}`}
                                numberLabel={f.number_label}
                            />
                        ))}
                    <div className="flex items-center gap-3 border-t border-gray-100 pt-4 dark:border-slate-800">
                        <Link
                            href={`/portaal/diensten/${service.id}`}
                            className="text-[14px] text-gray-600 hover:underline"
                        >
                            {t('Cancel')}
                        </Link>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className={`${primaryBtn} ml-auto`}
                        >
                            <Send className="size-4" />{' '}
                            {f.approval ? t('Request (verb)') : t('Submit')}
                        </button>
                    </div>
                </form>
                {knowledge.length > 0 && (
                    <aside className={`${card} h-fit`}>
                        <h2 className="mb-1 flex items-center gap-2 text-[15px] font-semibold">
                            <BookOpen className="size-4" />{' '}
                            {t('Maybe this already helps')}
                        </h2>
                        <ul className="space-y-1.5 text-[14px]">
                            {knowledge.map((k) => (
                                <li key={k.id}>
                                    <Link
                                        href={`/portaal/kennis/${k.id}`}
                                        className="text-primary hover:underline"
                                    >
                                        {k.title}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </aside>
                )}
            </div>
        </>
    );
}
