import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowBigDownDash,
    ArrowBigUpDash,
    Camera,
    CheckCircle2,
    CornerDownRight,
    Eye,
    EyeOff,
    Mail,
    MapPin,
    Paperclip,
    Pencil,
    RefreshCw,
    Phone,
    SendHorizontal,
    UserRound,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    DueBadge,
    Field,
    MobileHeader,
    Picker,
    SelectBox,
    Sheet,
    groupsFor,
    inputCls,
    toHtml,
    type Group,
} from '@/components/mobile/ui';
import { OperatorIcon, ticketIconName } from '@/components/operator/icons';
import { FileViewer } from '@/components/file-viewer';
import { RichText } from '@/components/rich-editor';
import { cn } from '@/lib/utils';
import { intlLocale, t } from '@/lib/i18n';

type Option = { value: number; label: string };
type Category = { value: number; label: string; children: Option[] };
type Entry = {
    id: number;
    iso: string;
    type: 'request' | 'action' | 'system';
    body: string;
    visible: boolean;
    author: string | null;
    created_at: string;
    flagged?: boolean;
    /** Van de aanmelder (verzoek, reactie via portaal of e-mail): links, servicedesk rechts */
    from_caller?: boolean;
};
type Attachment = {
    id: number;
    name: string;
    url: string;
    mime: string | null;
    is_url: boolean;
    by: string | null;
    at: string;
};

type Props = {
    ticket: {
        id: number;
        number: string;
        line: number;
        subject: string;
        status: string | null;
        priority: string | null;
        deadline: string | null;
        overdue: boolean;
        on_hold: boolean;
        completed_at: string | null;
        closed_at: string | null;
        archived: boolean;
        created_at: string;
        timeline: Entry[];
        attachments: Attachment[];
    };
    values: Record<string, unknown> & {
        status_id: number | null;
        operator_id: number | null;
        operator_group_id: number | null;
        category_id: number | null;
        subcategory_id: number | null;
        closure_code_id: number | null;
    };
    caller: {
        id: number | null;
        name: string;
        email: string | null;
        phone: string | null;
        organisation: string | null;
        location: string | null;
    } | null;
    asset: {
        id: number;
        number: string;
        type: string | null;
        summary: string | null;
    } | null;
    options: {
        statuses: Option[];
        groups: Group[];
        categories: Category[];
        closure_codes: Option[];
        escalation_reasons?: string[];
        deescalation_reasons?: string[];
    };
    reasons: { escalate: boolean; deescalate: boolean };
    fieldConfig: Record<
        number,
        Record<string, { visible?: boolean; required?: string }>
    >;
    can: {
        write: boolean;
        close: boolean;
        assets: boolean;
        escalate: boolean;
        deescalate: boolean;
        mail?: boolean;
    };
};

type Pick = null | 'status' | 'category' | 'subcategory';

/**
 * Melding op de telefoon, opgebouwd Mobile (overzichtelijk) in de stijl van TicketFox:
 * nummer en onderwerp, aanmelder met plek, kenmerken als tekst, alleen wat je op locatie wijzigt als veld,
 * dan het gesprek op een grijze band en onderin het actieveld.
 */
export default function Melding({
    ticket,
    values,
    caller,
    asset,
    options,
    reasons,
    fieldConfig,
    can,
}: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [pick, setPick] = useState<Pick>(null);
    const [text, setText] = useState('');
    const [hidden, setHidden] = useState(false);
    const [busy, setBusy] = useState(false);
    const [done, setDone] = useState(false);
    const [escalate, setEscalate] = useState(false);
    const [viewing, setViewing] = useState<Attachment | null>(null);
    const [refreshing, setRefreshing] = useState(false);
    const camera = useRef<HTMLInputElement>(null);
    const files = useRef<HTMLInputElement>(null);
    const fields = fieldConfig[ticket.line] ?? {};
    const shown = (k: string) => fields[k]?.visible !== false;
    const finished = !!ticket.completed_at;
    const writable = can.write && !ticket.archived && !ticket.closed_at;

    const save = (change: Record<string, unknown>, after?: () => void) => {
        setBusy(true);
        router.put(
            `/meldingen/${ticket.id}`,
            { ...values, ...change } as Parameters<typeof router.put>[1],
            {
                headers: { 'X-TF-Changed': Object.keys(change).join(',') },
                preserveScroll: true,
                onSuccess: () => after?.(),
                onFinish: () => setBusy(false),
            },
        );
    };
    const upload = (list: FileList | null) => {
        if (!list?.length) return;
        setBusy(true);
        router.post(
            `/meldingen/${ticket.id}/bijlagen`,
            { files: Array.from(list), visible: !hidden },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setBusy(false),
            },
        );
    };

    const lbl = (list: Option[], v: unknown) =>
        list.find((o) => o.value === v)?.label;
    const group = options.groups.find(
        (g) => g.value === values.operator_group_id,
    );
    const category = options.categories.find(
        (c) => c.value === values.category_id,
    );
    const allSubs = options.categories.flatMap((c) =>
        c.children.map((s) => ({ ...s, sub: c.label })),
    );
    const images = ticket.attachments.filter(
        (a) => !a.is_url && a.mime?.startsWith('image/'),
    );
    const others = ticket.attachments.filter((a) => !images.includes(a));
    const days = ticket.deadline
        ? Math.round(
              (new Date(ticket.deadline).setHours(0, 0, 0, 0) -
                  new Date().setHours(0, 0, 0, 0)) /
                  86_400_000,
          )
        : null;
    const entries = [...ticket.timeline].sort((a, b) => a.iso.localeCompare(b.iso));

    /** Kenmerk als tekst (label boven, waarde eronder); tikken wijzigt als dat mag. */
    const info = (
        label: string,
        value: React.ReactNode,
        onClick?: () => void,
    ) => (
        <button
            type="button"
            disabled={!onClick}
            onClick={onClick}
            className="min-w-0 text-left disabled:cursor-default"
        >
            <span className="block text-[13px] font-semibold text-gray-500">
                {label}
            </span>
            {/* Wijzigbaar: potloodje achter de waarde */}
            <span className="flex items-center gap-1.5">
                <span
                    className={cn(
                        'truncate text-[15px]',
                        !value && 'text-gray-400',
                    )}
                >
                    {value || '–'}
                </span>
                {onClick && (
                    <Pencil className="size-3.5 shrink-0 text-primary" />
                )}
            </span>
        </button>
    );

    return (
        <>
            <Head title={ticket.number} />
            <MobileHeader
                title={
                    ticket.line === 2
                        ? t('Second-line ticket')
                        : t('First-line ticket')
                }
                back="/m"
                right={
                    <button
                        type="button"
                        aria-label={t('Refresh')}
                        onClick={() =>
                            router.reload({
                                onStart: () => setRefreshing(true),
                                onFinish: () => setRefreshing(false),
                            })
                        }
                        className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                    >
                        <RefreshCw
                            className={cn(
                                'size-5',
                                refreshing && 'animate-spin',
                            )}
                        />
                    </button>
                }
            />

            {Object.keys(errors).length > 0 && (
                <div className="border-b border-red-200 bg-red-50 px-4 py-2 text-[14px] text-red-800">
                    {Object.values(errors).map((e) => (
                        <div key={e}>{e}</div>
                    ))}
                </div>
            )}

            <div className="bg-white px-4 pt-4 pb-3 dark:bg-slate-900">
                <div className="flex items-center gap-2 text-[14px] text-gray-500">
                    <OperatorIcon
                        name={ticketIconName(ticket.line, finished, !!ticket.closed_at)}
                        className="size-5"
                    />
                    <span className="tabular-nums">{ticket.number}</span>
                    <span className="flex-1" />
                    {ticket.status && (
                        <span className="rounded bg-gray-100 px-1.5 py-px text-[12px] font-semibold text-gray-700">
                            {ticket.status}
                        </span>
                    )}
                    <DueBadge
                        days={days}
                        overdue={ticket.overdue}
                        completed={finished}
                        onHold={ticket.on_hold}
                    />
                </div>
                <h2 className="mt-1.5 text-[21px] leading-tight font-bold">
                    {ticket.subject}
                </h2>

                {caller && (
                    <div className="mt-3 flex items-start gap-2">
                        <div className="min-w-0 flex-1 text-[15px]">
                            <div className="flex items-center gap-2">
                                <UserRound className="size-4.5 shrink-0 text-gray-500" />
                                {caller.id ? (
                                    <Link
                                        href={`/m/personen/${caller.id}`}
                                        className="truncate font-medium text-primary"
                                    >
                                        {caller.name}
                                    </Link>
                                ) : (
                                    <span className="truncate font-medium">
                                        {caller.name}
                                    </span>
                                )}
                            </div>
                            {(caller.location || caller.organisation) && (
                                <div className="mt-0.5 flex items-center gap-1.5 pl-1.5 text-gray-700 dark:text-slate-300">
                                    <CornerDownRight className="size-3.5 shrink-0 text-gray-400" />
                                    <MapPin className="size-4 shrink-0 text-gray-500" />
                                    <span className="truncate">
                                        {caller.location ?? caller.organisation}
                                    </span>
                                </div>
                            )}
                        </div>
                        {caller.phone && (
                            <a
                                href={`tel:${caller.phone.replace(/[^+\d]/g, '')}`}
                                aria-label={t('Call')}
                                className="flex size-9 items-center justify-center rounded-full border border-gray-300 text-gray-700"
                            >
                                <Phone className="size-4" />
                            </a>
                        )}
                        {can.mail && (
                            <Link
                                href={`/m/meldingen/${ticket.id}/mail`}
                                aria-label={t('Send mail')}
                                className="flex size-9 items-center justify-center rounded-full border border-gray-300 text-gray-700"
                            >
                                <Mail className="size-4" />
                            </Link>
                        )}
                    </div>
                )}

                <div className="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                    {shown('category_id') &&
                        info(
                            t('Category'),
                            category?.label,
                            writable ? () => setPick('category') : undefined,
                        )}
                    {shown('subcategory_id') &&
                        info(
                            t('Subcategory'),
                            lbl(allSubs, values.subcategory_id),
                            writable ? () => setPick('subcategory') : undefined,
                        )}
                    {info(
                        t('Target date'),
                        ticket.deadline
                            ? new Date(ticket.deadline).toLocaleString(intlLocale(), {
                                  day: 'numeric',
                                  month: 'long',
                                  year: 'numeric',
                                  hour: '2-digit',
                                  minute: '2-digit',
                              })
                            : null,
                    )}
                    {ticket.priority && info(t('Priority'), ticket.priority)}
                    {asset && (
                        <Link
                            href={can.assets ? `/m/assets/${asset.id}` : '#'}
                            className="col-span-2 min-w-0"
                        >
                            <span className="block text-[13px] font-semibold text-gray-500">
                                {t('Object')}
                            </span>
                            <span className="block truncate text-[15px] font-medium text-primary">
                                {asset.number}
                                {asset.summary && (
                                    <span className="font-normal text-gray-600">
                                        {' '}
                                        · {asset.summary}
                                    </span>
                                )}
                            </span>
                        </Link>
                    )}
                </div>

                <div className="mt-4 space-y-3">
                    <Field label={t('Status')}>
                        <SelectBox
                            value={lbl(options.statuses, values.status_id)}
                            onClick={
                                writable ? () => setPick('status') : undefined
                            }
                        />
                    </Field>
                    {/* Behandelaarsgroep, behandelaar en (de-)escaleren in één eigen scherm */}
                    <Field label={t('Operator')}>
                        <SelectBox
                            value={
                                group
                                    ? `${group.operators.find((o) => o.value === values.operator_id)?.label ?? ''}${values.operator_id ? ` (${group.label})` : group.label}`
                                    : undefined
                            }
                            onClick={
                                writable ? () => setEscalate(true) : undefined
                            }
                        />
                    </Field>
                    {writable && !finished && (
                        <button
                            type="button"
                            onClick={() => setDone(true)}
                            className="flex h-10 w-full items-center justify-center gap-2 rounded border border-green-600 text-[15px] font-semibold text-green-700 active:bg-green-50"
                        >
                            <CheckCircle2 className="size-4.5" /> {t('Resolve')}
                        </button>
                    )}
                    {finished && (
                        <p className="text-[14px] text-green-700">
                            {t('Resolved on :date', {
                                date: ticket.completed_at,
                            })}
                        </p>
                    )}
                </div>
            </div>

            {ticket.attachments.length > 0 && (
                <div className="border-t border-gray-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
                    <div className="mb-2 text-[13px] font-semibold text-gray-500">
                        {t('Attachments (:count)', {
                            count: ticket.attachments.length,
                        })}
                    </div>
                    {images.length > 0 && (
                        <div className="mb-1.5 flex gap-1.5 overflow-x-auto">
                            {images.map((a) => (
                                <button
                                    key={a.id}
                                    type="button"
                                    onClick={() => setViewing(a)}
                                    className="size-20 shrink-0 overflow-hidden rounded border border-gray-200 bg-gray-50"
                                >
                                    <img
                                        src={`${a.url}?bekijken=1`}
                                        alt={a.name}
                                        loading="lazy"
                                        className="size-full object-cover"
                                    />
                                </button>
                            ))}
                        </div>
                    )}
                    {others.map((a) =>
                        a.is_url ? (
                            <a
                                key={a.id}
                                href={a.url}
                                target="_blank"
                                rel="noreferrer"
                                className="flex items-center gap-2 py-0.5 text-[14px] text-primary"
                            >
                                <Paperclip className="size-4 shrink-0" />
                                <span className="truncate">{a.name}</span>
                            </a>
                        ) : (
                            <button
                                key={a.id}
                                type="button"
                                onClick={() => setViewing(a)}
                                className="flex w-full items-center gap-2 py-0.5 text-left text-[14px] text-primary"
                            >
                                <Paperclip className="size-4 shrink-0" />
                                <span className="truncate">{a.name}</span>
                            </button>
                        ),
                    )}
                </div>
            )}

            {/* Gesprek op een grijze band: verzoek (blauw), acties (wit), onzichtbare acties gemarkeerd */}
            <div
                className={cn(
                    'space-y-2.5 border-t border-gray-200 bg-slate-100 px-3 pt-3 dark:border-slate-800 dark:bg-slate-950',
                    writable ? 'pb-28' : 'pb-6',
                )}
            >
                {entries.map((e) =>
                    e.type === 'system' ? (
                        // Systeemregel: smal en grijs (mail verzonden, geëscaleerd, …)
                        <p
                            key={e.id}
                            className="px-2 text-center text-[12px] text-gray-500"
                        >
                            {e.body.replace(/<[^>]+>/g, '')}
                            {e.author ? ` ${t('by :name', { name: e.author })}` : ''}{' '}
                            ·{' '}
                            {e.created_at}
                        </p>
                    ) : (
                        <div
                            key={e.id}
                            className={cn(
                                // Zoals een chat (en het portaal): aanmelder links, servicedesk rechts
                                'rounded-2xl border px-3 py-2.5',
                                e.from_caller
                                    ? 'mr-8 rounded-bl-md'
                                    : 'ml-8 rounded-br-md',
                                e.type === 'request'
                                    ? 'border-sky-200 bg-sky-100 dark:border-sky-900 dark:bg-sky-950'
                                    : e.visible
                                      ? 'border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900'
                                      : 'border-dashed border-gray-300 bg-gray-50 dark:bg-slate-900',
                                e.flagged && 'border-yellow-300 bg-yellow-50',
                            )}
                        >
                            <div className="flex items-baseline gap-2 text-[13px]">
                                <span className="min-w-0 flex-1 truncate font-bold">
                                    {e.author}
                                </span>
                                {e.type === 'action' && !e.visible && (
                                    <span className="flex items-center gap-1 text-[12px] text-gray-500">
                                        <EyeOff className="size-3.5" />{' '}
                                        {t('Invisible')}
                                    </span>
                                )}
                                <span className="text-[12px] text-gray-500">
                                    {e.created_at}
                                </span>
                            </div>
                            <RichText
                                html={e.body}
                                className="mt-1 text-[15px] break-words [&_img]:max-w-full"
                            />
                        </div>
                    ),
                )}
            </div>

            {writable && (
                <div className="fixed inset-x-0 bottom-[calc(env(safe-area-inset-bottom)+54px)] z-30 border-t border-gray-300 bg-white px-2 py-2 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-end gap-1">
                        <button
                            type="button"
                            onClick={() => setHidden(!hidden)}
                            aria-label={
                                hidden
                                    ? t('Invisible to requester')
                                    : t('Visible to requester')
                            }
                            title={
                                hidden
                                    ? t('Invisible to requester')
                                    : t('Visible to requester')
                            }
                            className={cn(
                                'flex size-10 shrink-0 items-center justify-center rounded-full',
                                hidden
                                    ? 'bg-gray-200 text-gray-600'
                                    : 'text-navy dark:text-sky-300',
                            )}
                        >
                            {hidden ? (
                                <EyeOff className="size-5" />
                            ) : (
                                <Eye className="size-5" />
                            )}
                        </button>
                        <textarea
                            value={text}
                            onChange={(e) => setText(e.target.value)}
                            rows={Math.min(
                                5,
                                Math.max(1, text.split('\n').length),
                            )}
                            placeholder={
                                hidden
                                    ? t('Invisible action')
                                    : t('Add an action')
                            }
                            className={cn(
                                inputCls,
                                'h-auto min-h-10 resize-none rounded-full px-4 py-2 leading-snug',
                                hidden && 'border-dashed bg-gray-50',
                            )}
                        />
                        {text.trim() ? (
                            <button
                                type="button"
                                disabled={busy}
                                onClick={() =>
                                    save(
                                        {
                                            action: toHtml(text),
                                            action_internal: hidden,
                                        },
                                        () => setText(''),
                                    )
                                }
                                aria-label={t('Save')}
                                className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-white disabled:opacity-50"
                            >
                                <SendHorizontal className="size-4.5" />
                            </button>
                        ) : (
                            <>
                                <button
                                    type="button"
                                    disabled={busy}
                                    onClick={() => camera.current?.click()}
                                    aria-label={t('Take photo')}
                                    className="flex size-10 shrink-0 items-center justify-center rounded-full text-gray-600"
                                >
                                    <Camera className="size-5" />
                                </button>
                                <button
                                    type="button"
                                    disabled={busy}
                                    onClick={() => files.current?.click()}
                                    aria-label={t('Add file')}
                                    className="flex size-10 shrink-0 items-center justify-center rounded-full text-gray-600"
                                >
                                    <Paperclip className="size-5" />
                                </button>
                            </>
                        )}
                    </div>
                    <input
                        ref={camera}
                        type="file"
                        accept="image/*"
                        capture="environment"
                        className="hidden"
                        onChange={(e) => {
                            upload(e.target.files);
                            e.target.value = '';
                        }}
                    />
                    <input
                        ref={files}
                        type="file"
                        multiple
                        className="hidden"
                        onChange={(e) => {
                            upload(e.target.files);
                            e.target.value = '';
                        }}
                    />
                </div>
            )}

            <Picker
                open={pick === 'status'}
                onClose={() => setPick(null)}
                title={t('Status')}
                options={options.statuses}
                value={values.status_id}
                onPick={(o) => o && save({ status_id: o.value })}
            />
            <Picker
                open={pick === 'category'}
                onClose={() => setPick(null)}
                title={t('Category')}
                options={options.categories}
                value={values.category_id}
                onPick={(o) =>
                    o && save({ category_id: o.value, subcategory_id: null })
                }
            />
            <Picker
                open={pick === 'subcategory'}
                onClose={() => setPick(null)}
                title={t('Subcategory')}
                // Zonder categorie: alle subcategorieën; de categorie volgt vanzelf
                options={category ? category.children : allSubs}
                value={values.subcategory_id}
                onPick={(o) => {
                    if (!o) return;
                    const parent = options.categories.find((c) =>
                        c.children.some((s) => s.value === o.value),
                    );
                    save({
                        category_id: parent?.value ?? values.category_id,
                        subcategory_id: o.value,
                    });
                }}
            />
            <FileViewer file={viewing} onClose={() => setViewing(null)} />
            <HandlingSheet
                open={escalate}
                onClose={() => setEscalate(false)}
                line={ticket.line as 1 | 2}
                canSwitch={
                    !finished && (ticket.line === 1 ? can.escalate : can.deescalate)
                }
                current={{
                    group: values.operator_group_id,
                    operator: values.operator_id,
                }}
                allGroups={options.groups}
                reasons={
                    (ticket.line === 1
                        ? options.escalation_reasons
                        : options.deescalation_reasons) ?? []
                }
                reasonRequired={
                    ticket.line === 1 ? reasons.escalate : reasons.deescalate
                }
                busy={busy}
                onSave={(change) => save(change, () => setEscalate(false))}
            />
            <DoneSheet
                open={done}
                onClose={() => setDone(false)}
                initial={text}
                codes={shown('closure_code_id') ? options.closure_codes : []}
                codeRequired={['always', 'completed', 'closed'].includes(
                    fields.closure_code_id?.required ?? '',
                )}
                busy={busy}
                onDone={(action, code) =>
                    save(
                        {
                            completed: true,
                            ...(action
                                ? {
                                      action: toHtml(action),
                                      action_internal: false,
                                  }
                                : {}),
                            ...(code ? { closure_code_id: code } : {}),
                        },
                        () => {
                            setDone(false);
                            setText('');
                        },
                    )
                }
            />
        </>
    );
}

function DoneSheet({
    open,
    onClose,
    initial,
    codes,
    codeRequired,
    busy,
    onDone,
}: {
    open: boolean;
    onClose: () => void;
    /** Wat al in "Voeg een actie toe" stond */
    initial: string;
    codes: Option[];
    codeRequired: boolean;
    busy: boolean;
    onDone: (action: string, code: number | null) => void;
}) {
    const [text, setText] = useState('');
    const [code, setCode] = useState<number | null>(null);
    const [pick, setPick] = useState(false);
    useEffect(() => {
        if (open) setText(initial);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);
    const ok = !busy && !(codeRequired && codes.length > 0 && !code);
    return (
        <Sheet
            open={open}
            onClose={onClose}
            title={t('Resolve')}
            action={
                <button
                    type="button"
                    disabled={!ok}
                    onClick={() => onDone(text.trim(), code)}
                    className="h-9 rounded bg-white/15 px-3 text-[15px] font-semibold disabled:opacity-40"
                >
                    {t('Resolved')}
                </button>
            }
        >
            <div className="space-y-4 p-4">
                <p className="text-[15px]">
                    {t(
                        'Are you sure you want to resolve this ticket? You can then send the resolution notice to the requester.',
                    )}
                </p>
                <Field label={t('Action (visible to requester)')}>
                    <textarea
                        value={text}
                        onChange={(e) => setText(e.target.value)}
                        rows={5}
                        className={cn(inputCls, 'h-auto py-2')}
                        placeholder={t('What did you do?')}
                    />
                </Field>
                {codes.length > 0 && (
                    <Field label={t('Closure code')} required={codeRequired}>
                        <SelectBox
                            value={codes.find((c) => c.value === code)?.label}
                            invalid={codeRequired && !code}
                            onClick={() => setPick(true)}
                        />
                    </Field>
                )}
                <button
                    type="button"
                    disabled={!ok}
                    onClick={() => onDone(text.trim(), code)}
                    className="h-11 w-full rounded bg-green-600 text-[15px] font-semibold text-white disabled:opacity-50"
                >
                    {t('Yes, resolve')}
                </button>
            </div>
            <Picker
                open={pick}
                onClose={() => setPick(false)}
                title={t('Closure code')}
                options={codes}
                value={code}
                onPick={(o) => setCode(o ? Number(o.value) : null)}
            />
        </Sheet>
    );
}

/**
 * Behandeling in één scherm: eerstelijns/tweedelijns (escaleren of de-escaleren), behandelaarsgroep en behandelaar,
 * elk met zoeken, en een reden als die bij (de-)escaleren verplicht is. Opslaan rechtsboven.
 */
function HandlingSheet({
    open,
    onClose,
    line,
    canSwitch,
    current,
    allGroups,
    reasons,
    reasonRequired,
    busy,
    onSave,
}: {
    open: boolean;
    onClose: () => void;
    line: 1 | 2;
    canSwitch: boolean;
    current: { group: number | null; operator: number | null };
    allGroups: Group[];
    reasons: string[];
    reasonRequired: boolean;
    busy: boolean;
    onSave: (change: Record<string, unknown>) => void;
}) {
    const [to, setTo] = useState<1 | 2>(line);
    const [group, setGroup] = useState<number | null>(current.group);
    const [operator, setOperator] = useState<number | null>(current.operator);
    const [reason, setReason] = useState('');
    const [pick, setPick] = useState<null | 'group' | 'operator' | 'reason'>(
        null,
    );
    // Bij openen: de huidige stand
    useEffect(() => {
        if (!open) return;
        setTo(line);
        setGroup(current.group);
        setOperator(current.operator);
        setReason('');
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);
    const switching = to !== line;
    const groups = groupsFor(allGroups, to);
    const g = groups.find((x) => x.value === group);
    const needReason = switching && reasonRequired;
    const ok = !!g && (!needReason || !!reason.trim());

    return (
        <Sheet
            open={open}
            onClose={onClose}
            title={t('Handling (operator)')}
            action={
                <button
                    type="button"
                    disabled={busy || !ok}
                    onClick={() =>
                        onSave({
                            ...(switching ? { line: to } : {}),
                            operator_group_id: group,
                            operator_id: operator,
                            ...(switching
                                ? { escalation_reason: reason.trim() || null }
                                : {}),
                        })
                    }
                    className="h-9 rounded bg-white/15 px-3 text-[15px] font-semibold disabled:opacity-40"
                >
                    {t('Save')}
                </button>
            }
        >
            <div className="space-y-4 p-4">
                {canSwitch && (
                    <div>
                        <div className="mb-1.5 text-[13px] font-semibold text-gray-500">
                            {t('Line')}
                        </div>
                        <div className="grid grid-cols-2 gap-1 rounded-md bg-gray-100 p-1 dark:bg-slate-800">
                            {([1, 2] as const).map((l) => (
                                <button
                                    key={l}
                                    type="button"
                                    onClick={() => {
                                        setTo(l);
                                        // Andere lijn: groep opnieuw kiezen als de huidige daar niet bij hoort
                                        if (
                                            !groupsFor(allGroups, l).some(
                                                (x) => x.value === group,
                                            )
                                        ) {
                                            setGroup(null);
                                            setOperator(null);
                                        }
                                    }}
                                    className={cn(
                                        'flex h-10 items-center justify-center gap-1.5 rounded text-[15px] font-semibold',
                                        to === l
                                            ? 'bg-white text-gray-900 shadow-sm dark:bg-slate-900 dark:text-white'
                                            : 'text-gray-500',
                                    )}
                                >
                                    {l === 2 ? (
                                        <ArrowBigUpDash className="size-4" />
                                    ) : (
                                        <ArrowBigDownDash className="size-4" />
                                    )}
                                    {l === 1 ? t('First-line') : t('Second-line')}
                                </button>
                            ))}
                        </div>
                        {switching && (
                            <p className="mt-1.5 text-[13px] text-gray-500">
                                {to === 2
                                    ? t('The ticket will be escalated to second-line.')
                                    : t('The ticket will be de-escalated to first-line.')}
                            </p>
                        )}
                    </div>
                )}
                <Field label={t('Operator group')} required>
                    <SelectBox
                        value={g?.label}
                        invalid={!g}
                        onClick={() => setPick('group')}
                    />
                </Field>
                <Field label={t('Operator')}>
                    <SelectBox
                        value={
                            g?.operators.find((o) => o.value === operator)
                                ?.label
                        }
                        onClick={g ? () => setPick('operator') : undefined}
                    />
                </Field>
                {switching && (needReason || reasons.length > 0) && (
                    <Field label={t('Reason')} required={needReason}>
                        {reasons.length ? (
                            <SelectBox
                                value={reason}
                                invalid={needReason && !reason}
                                onClick={() => setPick('reason')}
                            />
                        ) : (
                            <input
                                value={reason}
                                onChange={(e) => setReason(e.target.value)}
                                maxLength={255}
                                className={inputCls}
                            />
                        )}
                    </Field>
                )}
            </div>
            <Picker
                open={pick === 'group'}
                onClose={() => setPick(null)}
                title={t('Operator group')}
                options={groups}
                value={group}
                onPick={(o) => {
                    const next = o ? Number(o.value) : null;
                    if (next !== group) setOperator(null);
                    setGroup(next);
                }}
            />
            <Picker
                open={pick === 'operator'}
                onClose={() => setPick(null)}
                title={t('Operator')}
                options={g?.operators ?? []}
                value={operator}
                clearable
                onPick={(o) => setOperator(o ? Number(o.value) : null)}
            />
            <Picker
                open={pick === 'reason'}
                onClose={() => setPick(null)}
                title={t('Reason')}
                options={reasons.map((r) => ({ value: r, label: r }))}
                value={reason}
                onPick={(o) => setReason(o ? String(o.value) : '')}
            />
        </Sheet>
    );
}
