import { useConfirm } from '@/components/confirm-dialog';
import { Head, router, useForm } from '@inertiajs/react';
import {
    AlignLeft,
    ArrowDown,
    ArrowUp,
    Calendar,
    CheckSquare,
    ChevronDown,
    CircleDot,
    Copy,
    ExternalLink,
    GripVertical,
    Heading,
    Info,
    FolderTree,
    Monitor,
    Paperclip,
    Phone,
    Plus,
    ShieldCheck,
    Tags,
    Trash2,
    Type,
    UserRound,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { input } from '@/components/card/form-bits';
import { OptionComplete } from '@/components/fields/inline-complete';
import { useIsActiveTab, useTab, useTabSave } from '@/components/operator/tabs';
import { AudienceRows, audiencePayload } from '@/components/portal-audience';
import type { Audience } from '@/components/portal-audience';
import { PortalFieldView } from '@/components/portal-form';
import type { FieldType, FormField } from '@/components/portal-form';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Opt = { value: number; label: string };
type GroupOpt = Opt & { first: boolean; second: boolean; changes: boolean };
type Defaults = Partial<{
    ticket_type_id: number;
    change_type_id: number;
    category_id: number;
    subcategory_id: number;
    operator_group_id: number;
    coordinator_id: number;
    change_template_id: number;
    impact_id: number;
    urgency_id: number;
    subject_prefix: boolean;
}>;
type Result = 'ticket1' | 'ticket2' | 'change' | 'link';
type Values = {
    name: string;
    intro: string;
    active: boolean;
    result: Result;
    link_url: string;
    needs_approval: boolean;
    knowledge_item_ids: number[];
    fields: FormField[];
    defaults: Defaults;
    audience: Audience;
};
type Props = {
    service: { id: number; name: string };
    form: { id: number } | null;
    values: Values;
    fieldTypes: Record<FieldType, string>;
    results: Partial<Record<Result, string>>;
    /** Asset Management aan (anders geen objectveld) */
    assetsEnabled?: boolean;
    /** Middelsoorten (sjablonen) om een objectveld tot te beperken */
    assetTypes?: Opt[];
    options: {
        ticket_types: Opt[];
        change_types: Opt[];
        impacts: Opt[];
        urgencies: Opt[];
        categories: (Opt & { children: Opt[] })[];
        groups: GroupOpt[];
        operators: Opt[];
        templates: Opt[];
        knowledge: Opt[];
    };
    canWrite: boolean;
    canDelete: boolean;
};

const ICONS: Record<FieldType, React.ComponentType<{ className?: string }>> = {
    text: Type,
    textarea: AlignLeft,
    date: Calendar,
    select: ChevronDown,
    radio: CircleDot,
    checkbox: CheckSquare,
    file: Paperclip,
    asset: Monitor,
    person: UserRound,
    category: FolderTree,
    ticket_type: Tags,
    phone: Phone,
    heading: Heading,
    info: Info,
};
const PALETTE = (): { title: string; types: FieldType[] }[] => [
    {
        title: t('Questions'),
        types: ['text', 'textarea', 'select', 'radio', 'checkbox', 'date'],
    },
    { title: t('Smart'), types: ['asset', 'person', 'file'] },
    // Gaan rechtstreeks naar de melding
    { title: t('Ticket'), types: ['category', 'ticket_type', 'phone'] },
    { title: t('Formatting'), types: ['heading', 'info'] },
];
/** Standaardtekst van een nieuw veld (de behandelaar past hem meteen aan) */
const DEFAULT_LABEL = (): Record<FieldType, string> => ({
    text: t('New question'),
    textarea: t('Clarification'),
    date: t('Preferred date'),
    select: t('Make a choice'),
    radio: t('Make a choice'),
    checkbox: t('I agree'),
    file: t('Attachment'),
    asset: t('Which object is it about?'),
    person: t('For which colleague?'),
    category: t('Category'),
    ticket_type: t('Ticket type'),
    phone: t('Phone number to call you back'),
    heading: t('Heading'),
    info: t('Type an explanation for the requester here.'),
});
/** label = in de keuzelijst, short = op het veld in het voorbeeld */
const MAPS = (): Record<
    string,
    { label: string; short: string; types: FieldType[] }
> => ({
    subject: {
        label: t('Short description of the card'),
        short: t('Short description'),
        types: ['text', 'select', 'radio', 'asset', 'person'],
    },
    request: {
        label: t('Text at the top of the request'),
        short: t('Text at the top of the request'),
        types: ['textarea', 'text'],
    },
    asset: {
        label: t('Object of the card'),
        short: t('Object'),
        types: ['asset'],
    },
    emergency: {
        label: t('Urgent (emergency change / highest urgency)'),
        short: t('Urgent (emergency change / highest urgency)'),
        types: ['checkbox'],
    },
    urgency: {
        label: t('Urgency of the card (per choice)'),
        short: t('Urgency (per choice)'),
        types: ['radio', 'select'],
    },
    impact: {
        label: t('Impact of the card (per choice)'),
        short: t('Impact (per choice)'),
        types: ['radio', 'select'],
    },
});

/** Urgentie/impact per keuze: in het verzoek als lijst naast de keuzes (keuzeteksten kunnen punten bevatten). */
const forSave = (data: Values) => ({
    ...data,
    ...audiencePayload(data.audience),
    fields: data.fields.map((f) =>
        f.maps_to === 'urgency' || f.maps_to === 'impact'
            ? {
                  ...f,
                  option_values: (f.options ?? []).map(
                      (o) => f.option_values?.[o] ?? null,
                  ),
              }
            : { ...f, option_values: undefined },
    ),
});

const newKey = () => Math.random().toString(36).slice(2, 8);
const isInput = (t: FieldType) => t !== 'heading' && t !== 'info';

/** Formulierbouwer: bouwstenen links, live voorbeeld (zoals in het portaal) in het midden, eigenschappen rechts. */
export default function PortalFormBuilder({
    service,
    form: existing,
    values,
    fieldTypes,
    results,
    assetsEnabled = true,
    assetTypes = [],
    options,
    canWrite,
    canDelete,
}: Props) {
    const { ask, dialog } = useConfirm();
    const isNew = !existing;
    const active = useIsActiveTab();
    const form = useForm<Values>(values);
    const changes = useRealDirty(form.data, values);
    const d = form.data;
    const err = form.errors as Record<string, string>;
    const [sel, setSel] = useState<string | null>(null);
    const [panel, setPanel] = useState<'field' | 'form'>(
        isNew ? 'form' : 'field',
    );
    const [drag, setDrag] = useState<
        { kind: 'new'; type: FieldType } | { kind: 'move'; key: string } | null
    >(null);
    const [dropAt, setDropAt] = useState<number | null>(null);
    const labelRef = useRef<HTMLInputElement>(null);

    useTab({
        title: isNew ? t('New form') : d.name,
        subtitle: t('Form · :service', { service: service.name }),
        icon: 'portal',
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            const opts = {
                preserveScroll: true,
                onSuccess: () => (changes.markSaved(), resolve(true)),
                onError: () => resolve(false),
            };
            form.transform(forSave);
            if (isNew)
                form.post(`/portaaldiensten/${service.id}/formulieren`, opts);
            else
                form.put(
                    `/portaaldiensten/${service.id}/formulieren/${existing.id}`,
                    opts,
                );
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active && canWrite,
    });
    useTabSave(save);

    const fields = d.fields;
    const selected = fields.find((f) => f.key === sel) ?? null;
    const setFields = (next: FormField[]) => form.setData('fields', next);
    const patch = (key: string, p: Partial<FormField>) =>
        setFields(fields.map((f) => (f.key === key ? { ...f, ...p } : f)));
    const add = (type: FieldType, at?: number) => {
        const f: FormField = {
            key: newKey(),
            type,
            label: DEFAULT_LABEL()[type],
            help: null,
            required: false,
            options:
                type === 'select' || type === 'radio'
                    ? [t('Option 1'), t('Option 2')]
                    : null,
            maps_to:
                type === 'asset' && !fields.some((x) => x.maps_to === 'asset')
                    ? 'asset'
                    : null,
            ...(type === 'person'
                ? { scope: 'organisation' as const, confirm_number: true }
                : {}),
        };
        const idx =
            at ?? (selected ? fields.indexOf(selected) + 1 : fields.length);
        const next = [...fields];
        next.splice(idx, 0, f);
        setFields(next);
        setSel(f.key);
        setPanel('field');
        setTimeout(() => labelRef.current?.select(), 30);
    };
    const remove = (key: string) => {
        const i = fields.findIndex((f) => f.key === key);
        const next = fields.filter((f) => f.key !== key);
        setFields(next);
        setSel(next[Math.min(i, next.length - 1)]?.key ?? null);
    };
    const duplicate = (key: string) => {
        const i = fields.findIndex((f) => f.key === key);
        const copy = { ...fields[i], key: newKey(), maps_to: null };
        const next = [...fields];
        next.splice(i + 1, 0, copy);
        setFields(next);
        setSel(copy.key);
    };
    const move = (key: string, to: number) => {
        const from = fields.findIndex((f) => f.key === key);
        if (from < 0) return;
        const next = [...fields];
        const [f] = next.splice(from, 1);
        next.splice(to > from ? to - 1 : to, 0, f);
        setFields(next);
    };
    /** Maar één veld per doel: kiezen bij het ene veld haalt het weg bij het andere. */
    const setMaps = (key: string, maps: FormField['maps_to']) =>
        setFields(
            fields.map((f) =>
                f.key === key
                    ? {
                          ...f,
                          maps_to: maps,
                          option_values:
                              maps === f.maps_to ? f.option_values : null,
                      }
                    : maps &&
                        f.maps_to === maps &&
                        !f.show_if &&
                        !fields.find((x) => x.key === key)?.show_if
                      ? { ...f, maps_to: null }
                      : f,
            ),
        );
    const dropHere = () => {
        if (drag && dropAt !== null) {
            if (drag.kind === 'new') add(drag.type, dropAt);
            else move(drag.key, dropAt);
        }
        setDrag(null);
        setDropAt(null);
    };

    // Toetsenbord: Delete verwijdert het gekozen veld, Alt+↑/↓ verplaatst het
    useEffect(() => {
        if (!active || !canWrite) return;
        const onKey = (e: KeyboardEvent) => {
            const t = e.target as HTMLElement;
            if (
                !selected ||
                t.closest('input,textarea,select,[contenteditable]')
            )
                return;
            const i = fields.indexOf(selected);
            if (e.key === 'Delete') (e.preventDefault(), remove(selected.key));
            if (e.altKey && e.key === 'ArrowUp' && i > 0)
                (e.preventDefault(), move(selected.key, i - 1));
            if (e.altKey && e.key === 'ArrowDown' && i < fields.length - 1)
                (e.preventDefault(), move(selected.key, i + 2));
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    });

    const def = d.defaults ?? {};
    const setDef = (p: Defaults) => form.setData('defaults', { ...def, ...p });
    const subs =
        options.categories.find((c) => c.value === def.category_id)?.children ??
        [];
    const groups = options.groups.filter((g) =>
        d.result === 'change'
            ? g.changes
            : d.result === 'ticket2'
              ? g.second
              : g.first,
    );
    const subjectField = fields.find((f) => f.maps_to === 'subject');

    const lbl =
        'mb-1 block text-[12px] font-semibold text-gray-600 dark:text-slate-400';

    return (
        <>
            {dialog}
            <Head title={d.name || t('New form')} />
            <div className="flex h-full min-h-0 flex-col">
                {/* Kop */}
                <div className="flex flex-wrap items-center gap-3 border-b border-gray-200 px-6 py-3 dark:border-slate-800">
                    <h1 className="text-xl">
                        <span className="text-gray-600">{t('Form')}</span>{' '}
                        <span className="ml-2 font-bold">
                            {d.name || t('(new)')}
                        </span>
                        <span className="ml-2 text-[13px] text-gray-500">
                            · {service.name}
                        </span>
                    </h1>
                    {err.fields && (
                        <span className="text-[13px] text-red-600">
                            {err.fields}
                        </span>
                    )}
                    <div className="ml-auto flex gap-2">
                        {!isNew && (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    window.open(
                                        `/portaal/formulieren/${existing.id}`,
                                        '_blank',
                                    )
                                }
                            >
                                <ExternalLink /> {t('In portal')}
                            </Button>
                        )}
                        {canWrite && (
                            <SaveButton
                                dirty={changes.dirty}
                                processing={form.processing}
                                isNew={isNew}
                                onClick={() => void save()}
                            />
                        )}
                        {canDelete && (
                            <Button
                                variant="outline"
                                onClick={async () =>
                                    (await ask({
                                        title: t('Delete form?'),
                                        message: t(
                                            'Existing tickets will remain.',
                                        ),
                                        confirmLabel: t('Delete'),
                                        destructive: true,
                                    })) &&
                                    router.delete(
                                        `/portaaldiensten/${service.id}/formulieren/${existing!.id}`,
                                    )
                                }
                            >
                                <Trash2 /> {t('Delete')}
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid min-h-0 flex-1 grid-cols-[200px_minmax(0,1fr)_340px]">
                    {/* Bouwstenen */}
                    <aside className="overflow-auto border-r border-gray-200 bg-gray-50 p-3 dark:border-slate-800 dark:bg-slate-900/40">
                        {d.result === 'link' ? (
                            <p className="text-[12px] text-gray-500">
                                {t(
                                    'This form is a link to a website; it has no questions.',
                                )}
                            </p>
                        ) : (
                            PALETTE().map((g) => (
                                <div key={g.title} className="mb-4">
                                    <h3 className="mb-1.5 text-[11px] font-semibold tracking-wide text-gray-500 uppercase">
                                        {g.title}
                                    </h3>
                                    <div className="space-y-1">
                                        {g.types
                                            .filter(
                                                (t) =>
                                                    !(
                                                        t === 'file' &&
                                                        d.result === 'change'
                                                    ) &&
                                                    (t !== 'asset' ||
                                                        assetsEnabled),
                                            )
                                            .map((t) => {
                                                const I = ICONS[t];
                                                return (
                                                    <button
                                                        key={t}
                                                        type="button"
                                                        disabled={!canWrite}
                                                        draggable={canWrite}
                                                        onDragStart={() =>
                                                            setDrag({
                                                                kind: 'new',
                                                                type: t,
                                                            })
                                                        }
                                                        onDragEnd={() => (
                                                            setDrag(null),
                                                            setDropAt(null)
                                                        )}
                                                        onClick={() => add(t)}
                                                        className="flex w-full items-center gap-2 rounded-md border border-gray-300 bg-white px-2 py-1.5 text-left text-[13px] hover:border-primary hover:text-primary dark:border-slate-700 dark:bg-slate-900"
                                                    >
                                                        <I className="size-4 shrink-0" />
                                                        {fieldTypes[t]}
                                                        <Plus className="ml-auto size-3.5 opacity-40" />
                                                    </button>
                                                );
                                            })}
                                    </div>
                                </div>
                            ))
                        )}
                    </aside>

                    {/* Voorbeeld */}
                    <main
                        className="overflow-auto bg-gray-100 px-6 py-6 dark:bg-slate-950"
                        onClick={() => setSel(null)}
                    >
                        <div className="mx-auto max-w-2xl rounded-xl bg-white p-7 shadow-sm dark:bg-slate-900">
                            <p className="text-[12px] text-gray-500">
                                {service.name}
                            </p>
                            <h2 className="text-2xl font-semibold">
                                {d.name || t('Name of the form')}
                            </h2>
                            {d.intro && (
                                <p className="mt-2 text-[14px] whitespace-pre-line text-gray-600 dark:text-slate-300">
                                    {d.intro}
                                </p>
                            )}
                            {d.needs_approval && d.result !== 'link' && (
                                <p className="mt-3 flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-2 text-[13px] text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                                    <ShieldCheck className="size-4" />{' '}
                                    {t(
                                        'After submitting, we first ask your manager for approval.',
                                    )}
                                </p>
                            )}
                            {d.result === 'link' ? (
                                <p className="mt-6 text-[14px] text-gray-600">
                                    {(() => {
                                        const [before, after] = t(
                                            'Clicking this form opens :link.',
                                        ).split(':link');
                                        return (
                                            <>
                                                {before}
                                                <span className="font-medium text-primary">
                                                    {d.link_url ||
                                                        t('(no link yet)')}
                                                </span>
                                                {after}
                                            </>
                                        );
                                    })()}
                                </p>
                            ) : (
                                <div
                                    className="mt-5"
                                    onDragOver={(e) => {
                                        if (!drag) return;
                                        e.preventDefault();
                                        if (fields.length === 0) setDropAt(0);
                                    }}
                                    onDrop={(e) => (
                                        e.preventDefault(),
                                        dropHere()
                                    )}
                                >
                                    {fields.length === 0 && (
                                        <div
                                            className={cn(
                                                'rounded-lg border-2 border-dashed p-8 text-center text-[13px] text-gray-500',
                                                drag
                                                    ? 'border-primary text-primary'
                                                    : 'border-gray-300',
                                            )}
                                        >
                                            {t(
                                                'Drag your first question here, or click a building block on the left.',
                                            )}
                                        </div>
                                    )}
                                    {fields.map((f, i) => {
                                        const isSel = f.key === sel;
                                        return (
                                            <div
                                                key={f.key}
                                                onDragOver={(e) => {
                                                    if (!drag) return;
                                                    e.preventDefault();
                                                    e.stopPropagation();
                                                    const r =
                                                        e.currentTarget.getBoundingClientRect();
                                                    setDropAt(
                                                        e.clientY <
                                                            r.top + r.height / 2
                                                            ? i
                                                            : i + 1,
                                                    );
                                                }}
                                            >
                                                {drag && dropAt === i && (
                                                    <DropLine />
                                                )}
                                                <div
                                                    draggable={canWrite}
                                                    onDragStart={(e) => {
                                                        e.stopPropagation();
                                                        setDrag({
                                                            kind: 'move',
                                                            key: f.key,
                                                        });
                                                    }}
                                                    onDragEnd={() => (
                                                        setDrag(null),
                                                        setDropAt(null)
                                                    )}
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        setSel(f.key);
                                                        setPanel('field');
                                                    }}
                                                    className={cn(
                                                        'group relative -mx-3 my-1 cursor-pointer rounded-lg border-2 px-3 py-2.5 transition',
                                                        isSel
                                                            ? 'border-primary bg-primary/[0.03]'
                                                            : 'border-transparent hover:border-gray-200 dark:hover:border-slate-700',
                                                        drag?.kind === 'move' &&
                                                            drag.key ===
                                                                f.key &&
                                                            'opacity-40',
                                                    )}
                                                >
                                                    <GripVertical className="absolute top-1/2 -left-5 size-4 -translate-y-1/2 text-gray-300 opacity-0 group-hover:opacity-100" />
                                                    {f.maps_to && (
                                                        <span className="absolute -top-2.5 right-2 rounded bg-primary px-1.5 text-[10px] leading-4 font-semibold text-white">
                                                            →{' '}
                                                            {
                                                                MAPS()[
                                                                    f.maps_to
                                                                ].short
                                                            }
                                                        </span>
                                                    )}
                                                    {f.show_if?.value && (
                                                        <span className="absolute -top-2.5 left-2 rounded bg-gray-500 px-1.5 text-[10px] leading-4 font-semibold text-white">
                                                            {t(
                                                                'only for “:value”',
                                                                {
                                                                    value: f
                                                                        .show_if
                                                                        .value,
                                                                },
                                                            )}
                                                        </span>
                                                    )}
                                                    <div className="pointer-events-none">
                                                        <PortalFieldView
                                                            field={f}
                                                            preview
                                                            assets={[
                                                                {
                                                                    value: 1,
                                                                    label: 'LAP-260032 Microsoft Surface Go 2',
                                                                },
                                                            ]}
                                                            categories={
                                                                options.categories
                                                            }
                                                            ticketTypes={
                                                                options.ticket_types
                                                            }
                                                        />
                                                    </div>
                                                    {isSel && canWrite && (
                                                        <div className="absolute top-0 -right-11 flex flex-col gap-0.5">
                                                            <IconBtn
                                                                title={t(
                                                                    'Up (Alt+↑)',
                                                                )}
                                                                disabled={
                                                                    i === 0
                                                                }
                                                                onClick={() =>
                                                                    move(
                                                                        f.key,
                                                                        i - 1,
                                                                    )
                                                                }
                                                            >
                                                                <ArrowUp className="size-3.5" />
                                                            </IconBtn>
                                                            <IconBtn
                                                                title={t(
                                                                    'Down (Alt+↓)',
                                                                )}
                                                                disabled={
                                                                    i ===
                                                                    fields.length -
                                                                        1
                                                                }
                                                                onClick={() =>
                                                                    move(
                                                                        f.key,
                                                                        i + 2,
                                                                    )
                                                                }
                                                            >
                                                                <ArrowDown className="size-3.5" />
                                                            </IconBtn>
                                                            <IconBtn
                                                                title={t(
                                                                    'Duplicate',
                                                                )}
                                                                onClick={() =>
                                                                    duplicate(
                                                                        f.key,
                                                                    )
                                                                }
                                                            >
                                                                <Copy className="size-3.5" />
                                                            </IconBtn>
                                                            <IconBtn
                                                                title={t(
                                                                    'Delete (Delete)',
                                                                )}
                                                                danger
                                                                onClick={() =>
                                                                    remove(
                                                                        f.key,
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 className="size-3.5" />
                                                            </IconBtn>
                                                        </div>
                                                    )}
                                                </div>
                                                {drag &&
                                                    i === fields.length - 1 &&
                                                    dropAt ===
                                                        fields.length && (
                                                        <DropLine />
                                                    )}
                                            </div>
                                        );
                                    })}
                                    {fields.length > 0 && (
                                        <div className="mt-6 flex justify-end border-t border-gray-100 pt-4 dark:border-slate-800">
                                            <span className="rounded-lg bg-primary px-5 py-2 text-[14px] font-semibold text-white">
                                                {d.needs_approval
                                                    ? t('Request (action)')
                                                    : t('Submit')}
                                            </span>
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    </main>

                    {/* Eigenschappen */}
                    <aside className="flex min-h-0 flex-col border-l border-gray-200 dark:border-slate-800">
                        <div className="flex border-b border-gray-200 text-[13px] dark:border-slate-800">
                            {(['field', 'form'] as const).map((p) => (
                                <button
                                    key={p}
                                    type="button"
                                    onClick={() => setPanel(p)}
                                    className={cn(
                                        'flex-1 border-b-2 px-3 py-2 font-semibold',
                                        panel === p
                                            ? 'border-primary text-primary'
                                            : 'border-transparent text-gray-500 hover:text-gray-900',
                                    )}
                                >
                                    {p === 'field'
                                        ? t('Field')
                                        : t('Form and result')}
                                </button>
                            ))}
                        </div>
                        <fieldset
                            disabled={!canWrite}
                            className="min-h-0 flex-1 space-y-4 overflow-auto p-4 text-[13px]"
                        >
                            {panel === 'field' &&
                                (selected ? (
                                    <>
                                        <div className="flex items-center gap-2 text-[12px] text-gray-500">
                                            {(() => {
                                                const I = ICONS[selected.type];
                                                return <I className="size-4" />;
                                            })()}
                                            {fieldTypes[selected.type]}
                                        </div>
                                        <div>
                                            <span className={lbl}>
                                                {selected.type === 'info'
                                                    ? t('Text')
                                                    : selected.type ===
                                                        'heading'
                                                      ? t('Heading')
                                                      : t('Question')}
                                            </span>
                                            {selected.type === 'info' ? (
                                                <textarea
                                                    rows={5}
                                                    className={cn(
                                                        input,
                                                        'h-auto py-1',
                                                    )}
                                                    value={selected.label}
                                                    onChange={(e) =>
                                                        patch(selected.key, {
                                                            label: e.target
                                                                .value,
                                                        })
                                                    }
                                                />
                                            ) : (
                                                <input
                                                    ref={labelRef}
                                                    className={input}
                                                    value={selected.label}
                                                    onChange={(e) =>
                                                        patch(selected.key, {
                                                            label: e.target
                                                                .value,
                                                        })
                                                    }
                                                />
                                            )}
                                        </div>
                                        {isInput(selected.type) && (
                                            <>
                                                <div>
                                                    <span className={lbl}>
                                                        {t(
                                                            'Explanation below the question',
                                                        )}
                                                    </span>
                                                    <input
                                                        className={input}
                                                        value={
                                                            selected.help ?? ''
                                                        }
                                                        placeholder={t(
                                                            'Optional',
                                                        )}
                                                        onChange={(e) =>
                                                            patch(
                                                                selected.key,
                                                                {
                                                                    help:
                                                                        e.target
                                                                            .value ||
                                                                        null,
                                                                },
                                                            )
                                                        }
                                                    />
                                                </div>
                                                <label className="flex items-center gap-2">
                                                    <Checkbox
                                                        checked={
                                                            selected.required
                                                        }
                                                        onCheckedChange={(v) =>
                                                            patch(
                                                                selected.key,
                                                                {
                                                                    required:
                                                                        v ===
                                                                        true,
                                                                },
                                                            )
                                                        }
                                                    />
                                                    {t('Required')}
                                                </label>
                                            </>
                                        )}
                                        {(selected.type === 'select' ||
                                            selected.type === 'radio') && (
                                            <OptionsEditor
                                                options={selected.options ?? []}
                                                onChange={(o) =>
                                                    patch(selected.key, {
                                                        options: o,
                                                        option_values:
                                                            remapValues(
                                                                selected.options ??
                                                                    [],
                                                                o,
                                                                selected.option_values,
                                                            ),
                                                    })
                                                }
                                            />
                                        )}
                                        {isInput(selected.type) &&
                                            (() => {
                                                const idx = fields.findIndex(
                                                    (x) =>
                                                        x.key === selected.key,
                                                );
                                                const earlier = fields
                                                    .slice(0, idx)
                                                    .filter(
                                                        (x) =>
                                                            (x.type ===
                                                                'radio' ||
                                                                x.type ===
                                                                    'select') &&
                                                            (x.options ?? [])
                                                                .length > 0,
                                                    );
                                                if (!earlier.length)
                                                    return null;
                                                const src = earlier.find(
                                                    (x) =>
                                                        x.key ===
                                                        selected.show_if?.key,
                                                );
                                                const opts = (
                                                    src?.options ?? []
                                                ).filter((o) => o.trim());
                                                return (
                                                    <div>
                                                        <span className={lbl}>
                                                            {t('Only show if')}
                                                        </span>
                                                        <OptionComplete
                                                            value={
                                                                src
                                                                    ? earlier.indexOf(
                                                                          src,
                                                                      ) + 1
                                                                    : null
                                                            }
                                                            options={earlier.map(
                                                                (x, i) => ({
                                                                    value:
                                                                        i + 1,
                                                                    label: x.label,
                                                                }),
                                                            )}
                                                            empty={t(
                                                                'Always show',
                                                            )}
                                                            onChange={(v) =>
                                                                patch(
                                                                    selected.key,
                                                                    {
                                                                        show_if:
                                                                            v
                                                                                ? {
                                                                                      key: earlier[
                                                                                          v -
                                                                                              1
                                                                                      ]
                                                                                          .key,
                                                                                      value: '',
                                                                                  }
                                                                                : null,
                                                                    },
                                                                )
                                                            }
                                                            disabled={!canWrite}
                                                        />
                                                        {src && (
                                                            <div className="mt-1">
                                                                <OptionComplete
                                                                    value={
                                                                        opts.indexOf(
                                                                            selected
                                                                                .show_if
                                                                                ?.value ??
                                                                                '',
                                                                        ) + 1 ||
                                                                        null
                                                                    }
                                                                    options={opts.map(
                                                                        (
                                                                            o,
                                                                            i,
                                                                        ) => ({
                                                                            value:
                                                                                i +
                                                                                1,
                                                                            label: t(
                                                                                'is ":option"',
                                                                                {
                                                                                    option: o,
                                                                                },
                                                                            ),
                                                                        }),
                                                                    )}
                                                                    empty={t(
                                                                        'Choose the option',
                                                                    )}
                                                                    onChange={(
                                                                        v,
                                                                    ) =>
                                                                        patch(
                                                                            selected.key,
                                                                            {
                                                                                show_if:
                                                                                    {
                                                                                        key: src.key,
                                                                                        value: v
                                                                                            ? opts[
                                                                                                  v -
                                                                                                      1
                                                                                              ]
                                                                                            : '',
                                                                                    },
                                                                            },
                                                                        )
                                                                    }
                                                                    disabled={
                                                                        !canWrite
                                                                    }
                                                                />
                                                            </div>
                                                        )}
                                                    </div>
                                                );
                                            })()}
                                        {isInput(selected.type) && (
                                            <div>
                                                <span className={lbl}>
                                                    {t('Use answer as')}
                                                </span>
                                                <select
                                                    className={input}
                                                    value={
                                                        selected.maps_to ?? ''
                                                    }
                                                    onChange={(e) =>
                                                        setMaps(
                                                            selected.key,
                                                            (e.target.value ||
                                                                null) as FormField['maps_to'],
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        {t(
                                                            'Only in the request (question + answer)',
                                                        )}
                                                    </option>
                                                    {Object.entries(MAPS())
                                                        .filter(([, m]) =>
                                                            m.types.includes(
                                                                selected.type,
                                                            ),
                                                        )
                                                        .map(([k, m]) => (
                                                            <option
                                                                key={k}
                                                                value={k}
                                                            >
                                                                {m.label}
                                                            </option>
                                                        ))}
                                                </select>
                                                <p className="mt-1 text-[11px] text-gray-500">
                                                    {t(
                                                        'All answers are listed neatly in the request of the card.',
                                                    )}
                                                </p>
                                            </div>
                                        )}
                                        {(selected.maps_to === 'urgency' ||
                                            selected.maps_to === 'impact') && (
                                            <div>
                                                <span className={lbl}>
                                                    {selected.maps_to ===
                                                    'urgency'
                                                        ? t(
                                                              'Urgency per choice',
                                                          )
                                                        : t(
                                                              'Impact per choice',
                                                          )}
                                                </span>
                                                <div className="space-y-1">
                                                    {(selected.options ?? [])
                                                        .filter(
                                                            (o) =>
                                                                o.trim() !== '',
                                                        )
                                                        .map((o) => (
                                                            <div
                                                                key={o}
                                                                className="grid grid-cols-[1fr_9rem] items-center gap-2"
                                                            >
                                                                <span className="truncate text-[13px]">
                                                                    {o}
                                                                </span>
                                                                <OptionComplete
                                                                    value={
                                                                        selected
                                                                            .option_values?.[
                                                                            o
                                                                        ] ??
                                                                        null
                                                                    }
                                                                    options={
                                                                        selected.maps_to ===
                                                                        'urgency'
                                                                            ? options.urgencies
                                                                            : options.impacts
                                                                    }
                                                                    onChange={(
                                                                        v,
                                                                    ) => {
                                                                        const next =
                                                                            {
                                                                                ...(selected.option_values ??
                                                                                    {}),
                                                                            };
                                                                        if (v)
                                                                            next[
                                                                                o
                                                                            ] =
                                                                                v;
                                                                        else
                                                                            delete next[
                                                                                o
                                                                            ];
                                                                        patch(
                                                                            selected.key,
                                                                            {
                                                                                option_values:
                                                                                    next,
                                                                            },
                                                                        );
                                                                    }}
                                                                    disabled={
                                                                        !canWrite
                                                                    }
                                                                />
                                                            </div>
                                                        ))}
                                                </div>
                                                <p className="mt-1 text-[11px] text-gray-500">
                                                    {selected.maps_to ===
                                                    'urgency'
                                                        ? t(
                                                              'Without a value, the urgency of the form applies.',
                                                          )
                                                        : t(
                                                              'Without a value, the impact of the form applies.',
                                                          )}
                                                </p>
                                            </div>
                                        )}
                                        {selected.type === 'asset' && (
                                            <>
                                                <div>
                                                    <span className={lbl}>
                                                        {t(
                                                            'Which objects can the requester choose from?',
                                                        )}
                                                    </span>
                                                    <select
                                                        className={input}
                                                        value={
                                                            selected.asset_scope ??
                                                            'own'
                                                        }
                                                        onChange={(e) =>
                                                            patch(
                                                                selected.key,
                                                                {
                                                                    asset_scope:
                                                                        e.target
                                                                            .value as FormField['asset_scope'],
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <option value="own">
                                                            {t(
                                                                'My objects (own and of the site)',
                                                            )}
                                                        </option>
                                                        <option value="organisation">
                                                            {t(
                                                                'All objects of the own organisation',
                                                            )}
                                                        </option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <span className={lbl}>
                                                        {t(
                                                            'Only these templates',
                                                        )}
                                                    </span>
                                                    <div className="max-h-48 overflow-y-auto rounded-md border border-gray-200 p-1.5 dark:border-slate-700">
                                                        {assetTypes.map((t) => {
                                                            const on = (
                                                                selected.asset_types ??
                                                                []
                                                            ).includes(t.value);

                                                            return (
                                                                <label
                                                                    key={
                                                                        t.value
                                                                    }
                                                                    className="flex items-center gap-2 px-1 py-0.5 text-[13px]"
                                                                >
                                                                    <input
                                                                        type="checkbox"
                                                                        checked={
                                                                            on
                                                                        }
                                                                        onChange={() =>
                                                                            patch(
                                                                                selected.key,
                                                                                {
                                                                                    asset_types:
                                                                                        on
                                                                                            ? (
                                                                                                  selected.asset_types ??
                                                                                                  []
                                                                                              ).filter(
                                                                                                  (
                                                                                                      x,
                                                                                                  ) =>
                                                                                                      x !==
                                                                                                      t.value,
                                                                                              )
                                                                                            : [
                                                                                                  ...(selected.asset_types ??
                                                                                                      []),
                                                                                                  t.value,
                                                                                              ],
                                                                                },
                                                                            )
                                                                        }
                                                                    />
                                                                    {t.label}
                                                                </label>
                                                            );
                                                        })}
                                                    </div>
                                                    <p className="mt-1 text-[11px] text-gray-500">
                                                        {t(
                                                            'Nothing ticked = all templates.',
                                                        )}
                                                    </p>
                                                </div>
                                            </>
                                        )}
                                        {selected.type === 'person' && (
                                            <div>
                                                <span className={lbl}>
                                                    {t(
                                                        'Who can the requester choose?',
                                                    )}
                                                </span>
                                                <select
                                                    className={input}
                                                    value={
                                                        selected.scope ??
                                                        'organisation'
                                                    }
                                                    onChange={(e) =>
                                                        patch(selected.key, {
                                                            scope: e.target
                                                                .value as FormField['scope'],
                                                        })
                                                    }
                                                >
                                                    <option value="organisation">
                                                        {t(
                                                            'Colleagues of the own organisation',
                                                        )}
                                                    </option>
                                                    <option value="location">
                                                        {t(
                                                            'Colleagues of the own site',
                                                        )}
                                                    </option>
                                                    <option value="all">
                                                        {t('Everyone')}
                                                    </option>
                                                </select>
                                                <p className="mt-1 text-[11px] text-gray-500">
                                                    {t(
                                                        'Search field: the requester types a name or employee number.',
                                                    )}
                                                </p>
                                            </div>
                                        )}
                                        {canWrite && (
                                            <div className="flex gap-2 border-t border-gray-200 pt-3 dark:border-slate-800">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        duplicate(selected.key)
                                                    }
                                                >
                                                    <Copy /> {t('Duplicate')}
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        remove(selected.key)
                                                    }
                                                >
                                                    <Trash2 /> {t('Delete')}
                                                </Button>
                                            </div>
                                        )}
                                    </>
                                ) : (
                                    <p className="text-gray-500">
                                        {t(
                                            'Click a question in the preview to edit it.',
                                        )}
                                    </p>
                                ))}

                            {panel === 'form' && (
                                <>
                                    <div>
                                        <span className={lbl}>
                                            {t('Name')}{' '}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </span>
                                        <input
                                            className={cn(
                                                input,
                                                err.name && 'border-red-400',
                                            )}
                                            value={d.name}
                                            autoFocus={isNew}
                                            onChange={(e) =>
                                                form.setData(
                                                    'name',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        {err.name && (
                                            <p className="mt-0.5 text-[11px] text-red-600">
                                                {err.name}
                                            </p>
                                        )}
                                    </div>
                                    <div>
                                        <span className={lbl}>
                                            {t('Introduction')}
                                        </span>
                                        <textarea
                                            rows={3}
                                            className={cn(input, 'h-auto py-1')}
                                            value={d.intro}
                                            placeholder={t(
                                                'Short explanation at the top of the form',
                                            )}
                                            onChange={(e) =>
                                                form.setData(
                                                    'intro',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <label className="flex items-center gap-2">
                                        <Checkbox
                                            checked={d.active}
                                            onCheckedChange={(v) =>
                                                form.setData(
                                                    'active',
                                                    v === true,
                                                )
                                            }
                                        />
                                        {t('Active (visible in the portal)')}
                                    </label>

                                    <div className="border-t border-gray-200 pt-3 dark:border-slate-800">
                                        <span className={lbl}>
                                            {t('On submit, create')}
                                        </span>
                                        <div className="grid grid-cols-2 gap-1.5">
                                            {(
                                                Object.keys(results) as Result[]
                                            ).map((r) => (
                                                <button
                                                    key={r}
                                                    type="button"
                                                    onClick={() =>
                                                        form.setData(
                                                            'result',
                                                            r,
                                                        )
                                                    }
                                                    className={cn(
                                                        'rounded-md border px-2 py-1.5 text-left text-[12px] leading-tight',
                                                        d.result === r
                                                            ? 'border-primary bg-primary/5 font-semibold text-primary'
                                                            : 'border-gray-300 hover:border-gray-400 dark:border-slate-700',
                                                    )}
                                                >
                                                    {results[r]}
                                                </button>
                                            ))}
                                        </div>
                                    </div>

                                    <p className="rounded-md bg-gray-50 p-2 text-[12px] text-gray-600 dark:bg-slate-800 dark:text-slate-300">
                                        {d.result === 'change'
                                            ? t(
                                                  'Simple change: only for authorisations and real IT changes (e.g. extra permissions). Goes to Change management in the chosen operator group.',
                                              )
                                            : d.result === 'link'
                                              ? t(
                                                    'Refers to another website; nothing is created.',
                                                )
                                              : t(
                                                    'Ticket: for incidents, questions and requests such as workplace, hardware or software. Set the type below.',
                                                )}
                                    </p>
                                    {d.result === 'link' && (
                                        <div>
                                            <span className={lbl}>
                                                {t('Link (noun)')}
                                            </span>
                                            <input
                                                className={cn(
                                                    input,
                                                    err.link_url &&
                                                        'border-red-400',
                                                )}
                                                value={d.link_url}
                                                placeholder="https://"
                                                onChange={(e) =>
                                                    form.setData(
                                                        'link_url',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                            {err.link_url && (
                                                <p className="mt-0.5 text-[11px] text-red-600">
                                                    {err.link_url}
                                                </p>
                                            )}
                                        </div>
                                    )}

                                    {d.result !== 'link' && (
                                        <>
                                            <div className="space-y-2">
                                                <span className={lbl}>
                                                    {t('Fills in on the card')}
                                                </span>
                                                {d.result === 'change' && (
                                                    <Field
                                                        label={t(
                                                            'Change template',
                                                        )}
                                                    >
                                                        <OptionComplete
                                                            value={
                                                                def.change_template_id ??
                                                                null
                                                            }
                                                            options={
                                                                options.templates
                                                            }
                                                            onChange={(v) =>
                                                                setDef({
                                                                    change_template_id:
                                                                        v ??
                                                                        undefined,
                                                                })
                                                            }
                                                            disabled={!canWrite}
                                                        />
                                                    </Field>
                                                )}
                                                <Field label={t('Type')}>
                                                    <OptionComplete
                                                        value={
                                                            (d.result ===
                                                            'change'
                                                                ? def.change_type_id
                                                                : def.ticket_type_id) ??
                                                            null
                                                        }
                                                        options={
                                                            d.result ===
                                                            'change'
                                                                ? options.change_types
                                                                : options.ticket_types
                                                        }
                                                        onChange={(v) =>
                                                            setDef(
                                                                d.result ===
                                                                    'change'
                                                                    ? {
                                                                          change_type_id:
                                                                              v ??
                                                                              undefined,
                                                                      }
                                                                    : {
                                                                          ticket_type_id:
                                                                              v ??
                                                                              undefined,
                                                                      },
                                                            )
                                                        }
                                                        disabled={!canWrite}
                                                    />
                                                </Field>
                                                <Field label={t('Category')}>
                                                    <OptionComplete
                                                        value={
                                                            def.category_id ??
                                                            null
                                                        }
                                                        options={
                                                            options.categories
                                                        }
                                                        onChange={(v) =>
                                                            setDef({
                                                                category_id:
                                                                    v ??
                                                                    undefined,
                                                                subcategory_id:
                                                                    undefined,
                                                            })
                                                        }
                                                        disabled={!canWrite}
                                                    />
                                                </Field>
                                                <Field label={t('Subcategory')}>
                                                    <OptionComplete
                                                        value={
                                                            def.subcategory_id ??
                                                            null
                                                        }
                                                        options={subs}
                                                        onChange={(v) =>
                                                            setDef({
                                                                subcategory_id:
                                                                    v ??
                                                                    undefined,
                                                            })
                                                        }
                                                        disabled={
                                                            !canWrite ||
                                                            !def.category_id
                                                        }
                                                    />
                                                </Field>
                                                <Field
                                                    label={t('Operator group')}
                                                >
                                                    <OptionComplete
                                                        value={
                                                            def.operator_group_id ??
                                                            null
                                                        }
                                                        options={groups}
                                                        onChange={(v) =>
                                                            setDef({
                                                                operator_group_id:
                                                                    v ??
                                                                    undefined,
                                                            })
                                                        }
                                                        disabled={!canWrite}
                                                    />
                                                </Field>
                                                {d.result === 'change' ? (
                                                    <Field
                                                        label={t('Coordinator')}
                                                    >
                                                        <OptionComplete
                                                            value={
                                                                def.coordinator_id ??
                                                                null
                                                            }
                                                            options={
                                                                options.operators
                                                            }
                                                            onChange={(v) =>
                                                                setDef({
                                                                    coordinator_id:
                                                                        v ??
                                                                        undefined,
                                                                })
                                                            }
                                                            disabled={!canWrite}
                                                        />
                                                    </Field>
                                                ) : (
                                                    <>
                                                        <Field
                                                            label={t('Impact')}
                                                        >
                                                            <OptionComplete
                                                                value={
                                                                    def.impact_id ??
                                                                    null
                                                                }
                                                                options={
                                                                    options.impacts
                                                                }
                                                                onChange={(v) =>
                                                                    setDef({
                                                                        impact_id:
                                                                            v ??
                                                                            undefined,
                                                                    })
                                                                }
                                                                disabled={
                                                                    !canWrite
                                                                }
                                                            />
                                                        </Field>
                                                        <Field
                                                            label={t('Urgency')}
                                                        >
                                                            <OptionComplete
                                                                value={
                                                                    def.urgency_id ??
                                                                    null
                                                                }
                                                                options={
                                                                    options.urgencies
                                                                }
                                                                onChange={(v) =>
                                                                    setDef({
                                                                        urgency_id:
                                                                            v ??
                                                                            undefined,
                                                                    })
                                                                }
                                                                disabled={
                                                                    !canWrite
                                                                }
                                                            />
                                                        </Field>
                                                    </>
                                                )}
                                                <p className="rounded-md bg-gray-50 p-2 text-[12px] text-gray-600 dark:bg-slate-800 dark:text-slate-300">
                                                    {t('Short description:')}{' '}
                                                    <strong>
                                                        {subjectField
                                                            ? def.subject_prefix ===
                                                              false
                                                                ? `[${subjectField.label}]`
                                                                : `${d.name || t('Form')}: [${subjectField.label}]`
                                                            : d.name ||
                                                              t(
                                                                  'name of the form',
                                                              )}
                                                    </strong>
                                                </p>
                                                {subjectField && (
                                                    <label className="flex items-center gap-2">
                                                        <Checkbox
                                                            checked={
                                                                def.subject_prefix !==
                                                                false
                                                            }
                                                            onCheckedChange={(
                                                                v,
                                                            ) =>
                                                                setDef({
                                                                    subject_prefix:
                                                                        v ===
                                                                        true,
                                                                })
                                                            }
                                                        />
                                                        {t(
                                                            'Put the name of the form in front for a choice',
                                                        )}
                                                    </label>
                                                )}
                                            </div>
                                            <div className="border-t border-gray-200 pt-3 dark:border-slate-800">
                                                <span className="font-semibold">
                                                    {t('Available to')}
                                                </span>
                                                <AudienceRows
                                                    stacked
                                                    everyoneLabel={t(
                                                        'Everyone who sees the service',
                                                    )}
                                                    value={d.audience}
                                                    disabled={!canWrite}
                                                    onChange={(v) =>
                                                        form.setData(
                                                            'audience',
                                                            v,
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="border-t border-gray-200 pt-3 dark:border-slate-800">
                                                <label className="flex items-start gap-2">
                                                    <Checkbox
                                                        className="mt-0.5"
                                                        checked={
                                                            d.needs_approval
                                                        }
                                                        onCheckedChange={(v) =>
                                                            form.setData(
                                                                'needs_approval',
                                                                v === true,
                                                            )
                                                        }
                                                    />
                                                    <span>
                                                        <span className="font-semibold">
                                                            {t(
                                                                'Manager approval first',
                                                            )}
                                                        </span>
                                                        <span className="block text-[12px] text-gray-500">
                                                            {t(
                                                                'E.g. extra permissions or a purchase. The card is set to "Awaiting approval" until the manager (own manager, otherwise a manager of the site) decides in the portal.',
                                                            )}
                                                        </span>
                                                    </span>
                                                </label>
                                            </div>
                                            <div className="border-t border-gray-200 pt-3 dark:border-slate-800">
                                                <span className={lbl}>
                                                    {t(
                                                        'Knowledge articles ("maybe this already helps")',
                                                    )}
                                                </span>
                                                <ul className="mb-1.5 space-y-1">
                                                    {d.knowledge_item_ids.map(
                                                        (id) => (
                                                            <li
                                                                key={id}
                                                                className="flex items-center gap-2 rounded bg-gray-50 px-2 py-1 dark:bg-slate-800"
                                                            >
                                                                <span className="flex-1 truncate">
                                                                    {options.knowledge.find(
                                                                        (k) =>
                                                                            k.value ===
                                                                            id,
                                                                    )?.label ??
                                                                        `#${id}`}
                                                                </span>
                                                                <button
                                                                    type="button"
                                                                    title={t(
                                                                        'Remove',
                                                                    )}
                                                                    onClick={() =>
                                                                        form.setData(
                                                                            'knowledge_item_ids',
                                                                            d.knowledge_item_ids.filter(
                                                                                (
                                                                                    x,
                                                                                ) =>
                                                                                    x !==
                                                                                    id,
                                                                            ),
                                                                        )
                                                                    }
                                                                >
                                                                    <X className="size-3.5" />
                                                                </button>
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                                <OptionComplete
                                                    value={null}
                                                    options={options.knowledge.filter(
                                                        (k) =>
                                                            !d.knowledge_item_ids.includes(
                                                                k.value,
                                                            ),
                                                    )}
                                                    onChange={(v) =>
                                                        v &&
                                                        form.setData(
                                                            'knowledge_item_ids',
                                                            [
                                                                ...d.knowledge_item_ids,
                                                                v,
                                                            ],
                                                        )
                                                    }
                                                    disabled={!canWrite}
                                                />
                                                <p className="mt-1 text-[11px] text-gray-500">
                                                    {t(
                                                        'Only knowledge articles that are public in the portal.',
                                                    )}
                                                </p>
                                            </div>
                                        </>
                                    )}
                                </>
                            )}
                        </fieldset>
                    </aside>
                </div>
            </div>
        </>
    );
}

function Field({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-2">
            <span className="text-gray-600 dark:text-slate-400">{label}</span>
            {children}
        </div>
    );
}

function DropLine() {
    return <div className="my-1 h-1 rounded-full bg-primary" />;
}

function IconBtn({
    children,
    title,
    onClick,
    disabled,
    danger,
}: {
    children: React.ReactNode;
    title: string;
    onClick: () => void;
    disabled?: boolean;
    danger?: boolean;
}) {
    return (
        <button
            type="button"
            title={title}
            disabled={disabled}
            onClick={(e) => (e.stopPropagation(), onClick())}
            className={cn(
                'flex size-7 items-center justify-center rounded-md border border-gray-300 bg-white text-gray-600 shadow-sm hover:text-primary disabled:opacity-30 dark:border-slate-700 dark:bg-slate-900',
                danger && 'hover:text-red-600',
            )}
        >
            {children}
        </button>
    );
}

/** Keuzes bewerken: één regel per keuze, Enter maakt een nieuwe, slepen niet nodig (↑/↓-knoppen). */
/** Waarden per keuze meenemen: bij hernoemen (zelfde aantal) per positie, anders per tekst. */
function remapValues(
    before: string[],
    after: string[],
    values: Record<string, number> | null | undefined,
): Record<string, number> | null | undefined {
    if (!values) return values;
    const next: Record<string, number> = {};
    after.forEach((o, i) => {
        const v =
            values[o] ??
            (before.length === after.length ? values[before[i]] : undefined);
        if (v) next[o] = v;
    });
    return next;
}

function OptionsEditor({
    options,
    onChange,
}: {
    options: string[];
    onChange: (o: string[]) => void;
}) {
    const refs = useRef<(HTMLInputElement | null)[]>([]);
    const [focus, setFocus] = useState<number | null>(null);
    useEffect(() => {
        if (focus !== null) refs.current[focus]?.focus();
    }, [focus, options.length]);
    return (
        <div>
            <span className="mb-1 block text-[12px] font-semibold text-gray-600 dark:text-slate-400">
                {t('Choices')}
            </span>
            <div className="space-y-1">
                {options.map((o, i) => (
                    <div key={i} className="flex items-center gap-1">
                        <input
                            ref={(el) => {
                                refs.current[i] = el;
                            }}
                            className={input}
                            value={o}
                            onChange={(e) =>
                                onChange(
                                    options.map((x, j) =>
                                        j === i ? e.target.value : x,
                                    ),
                                )
                            }
                            onKeyDown={(e) => {
                                if (e.key === 'Enter') {
                                    e.preventDefault();
                                    const next = [...options];
                                    next.splice(i + 1, 0, '');
                                    onChange(next);
                                    setFocus(i + 1);
                                }
                                if (
                                    e.key === 'Backspace' &&
                                    o === '' &&
                                    options.length > 1
                                ) {
                                    e.preventDefault();
                                    onChange(options.filter((_, j) => j !== i));
                                    setFocus(Math.max(0, i - 1));
                                }
                            }}
                        />
                        <button
                            type="button"
                            title={t('Remove choice')}
                            className="p-1 text-gray-400 hover:text-red-600"
                            onClick={() =>
                                onChange(options.filter((_, j) => j !== i))
                            }
                        >
                            <X className="size-3.5" />
                        </button>
                    </div>
                ))}
            </div>
            <button
                type="button"
                className="mt-1 flex items-center gap-1 text-[12px] text-primary hover:underline"
                onClick={() => (
                    onChange([...options, '']),
                    setFocus(options.length)
                )}
            >
                <Plus className="size-3.5" /> {t('Add choice')}
            </button>
            <p className="mt-1 text-[11px] text-gray-500">
                {t('Enter = new choice, Backspace on an empty line = remove.')}
            </p>
        </div>
    );
}
