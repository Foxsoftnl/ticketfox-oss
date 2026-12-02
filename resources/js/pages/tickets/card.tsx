import type { LinkedActivity } from '@/components/changes/linked-activities';
import { AttentionDots } from '@/components/card/attention-badges';
import type { Attention } from '@/components/card/attention-badges';
import { useArchive, ArchivedBadge } from '@/components/archive';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { getCardRev, setCardRev } from '@/components/operator/live-updates';
import { useConfirm } from '@/components/confirm-dialog';
import {
    Check,
    Lightbulb,
    ArrowDownToLine,
    ArrowBigDownDash,
    ArrowBigUpDash,
    ArrowUpFromLine,
    ChevronDown,
    ChevronRight,
    Clock,
    EyeOff,
    Flag,
    Lock,
    Quote,
    MoreHorizontal,
    Pencil,
    Star,
    Trash2,
    UserCheck,
    X,
    ExternalLink,
    FileText,
    ImageIcon,
    Paperclip,
} from 'lucide-react';
import {
    Fragment,
    useEffect,
    useLayoutEffect,
    useRef,
    useState,
    createContext,
    useContext,
} from 'react';
import {
    InlineComplete,
    OptionComplete,
} from '@/components/fields/inline-complete';
import { OperatorIcon, ticketIconName } from '@/components/operator/icons';
import {
    PendingFiles,
    PendingLinks,
    type Pending,
} from '@/components/tickets/pending-links';
import {
    useCurrentTab,
    useIsActiveTab,
    useTab,
    useTabs,
    useTabSave,
    useDraft,
    useTabState,
} from '@/components/operator/tabs';
import { BookmarkButton } from '@/components/bookmark-button';
import { RefreshButton } from '@/components/refresh-button';
import { SupplierMenu } from '@/components/fields/supplier-menu';
import { LinkedText as SharedLinkedText } from '@/components/linked-text';
import { RichEditor, RichText } from '@/components/rich-editor';
import { ObjectInfoTab } from '@/components/tickets/object-info';
import { OpenPartialsDialog, PartialsTab } from '@/components/tickets/partials';
import type { PartialRow } from '@/components/tickets/partials';
import { SaveButton } from '@/components/save-button';
import { SortableTh, useClientSort } from '@/components/sortable-th';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useRealDirty, useSyncFromServer } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import {
    COPY_ACTION_KEY,
    NewTicketDialog,
} from '@/components/new-ticket-dialog';
import {
    AskCloseLinkedDialog,
    LinkedTicketsTab,
    MajorPublishBlock,
    NewMajorDialog,
} from '@/components/tickets/major';
import type { LinkedRow } from '@/components/tickets/major';
import { FileViewer } from '@/components/file-viewer';
import { AttachmentsTab, formatSize } from '@/components/tickets/attachments';
import { useSystemActions } from '@/hooks/use-system-actions';
import { MailDialog } from '@/components/tickets/mail-dialog';
import { MailActionsMenu } from '@/components/tickets/mail-actions-menu';
import { PickMenu, applyPick } from '@/components/fields/pick-menu';
import { ContractLinks } from '@/components/contract-links';
import type { ContractData } from '@/components/contract-links';
import { ObjectPicker } from '@/components/tickets/object-picker';
import { useTimeSpent } from '@/components/tickets/time-spent-dialog';
import type { ObjectOption } from '@/components/tickets/object-picker';
import {
    LinkProblemDialog,
    ProblemBlock,
} from '@/components/tickets/problem-link';
import type { TicketProblem } from '@/components/tickets/problem-link';
import { SolutionsLamp } from '@/components/tickets/solutions-lamp';
import type { Solution } from '@/components/tickets/solutions-lamp';
import { LinksTab } from '@/components/tickets/links';
import type { LinkChange } from '@/components/tickets/links';
import type {
    LinkAppointment,
    LinkAsset,
    LinkKnowledge,
    LinkPerson,
} from '@/components/tickets/links';
import { KnowledgePanel } from '@/components/tickets/knowledge-panel';
import type { AttachmentRow, EmailRow } from '@/components/tickets/attachments';
import { RelationSelect } from '@/components/fields/relation-select';
import type { Option as RelOption } from '@/components/fields/relation-select';
import { isRequiredError } from '@/lib/field-error';
import { useModules } from '@/lib/modules';
import { cn } from '@/lib/utils';
import { intlLocale, t, tc } from '@/lib/i18n';
import { DateTimeInput } from '@/components/fields/time-input';
import { CopyText, copyToClipboard } from '@/components/copy-text';

/* ------------------------------------------------------------------ */
/* Typen                                                               */
/* ------------------------------------------------------------------ */

type Opt = { value: number; label: string; meta?: Record<string, unknown> };
type Cat = Opt & {
    first: number | null;
    second: number | null;
    children: (Opt & { first: number | null; second: number | null })[];
};
type Group = Opt & {
    first_line: boolean;
    second_line: boolean;
    operators: Opt[];
};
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
    mobile?: string | null;
    cost_centre?: string | null;
    /** Attentie van de persoon en/of organisatie (bv. VIP) */
    attention?: Attention[];
    recent?: {
        id: number;
        number: string;
        subject: string;
        open: boolean;
        created_at: string;
    }[];
};
type TimelineItem = {
    id: number;
    type: 'request' | 'action' | 'system';
    body: string;
    visible: boolean;
    author: string | null;
    time_spent: number;
    time_reason?: string | null;
    created_at: string;
    flagged: boolean;
    edited_at: string | null;
    can_edit: boolean;
};
type TicketInfo = {
    id: number;
    number: string;
    line: 1 | 2;
    bookmarked: boolean;
    archived: boolean;
    archive_reason?: string | null;
    overdue: boolean;
    on_hold: boolean;
    created_at: string;
    updated_at: string;
    created_by: string | null;
    updated_by: string | null;
    escalated_at: string | null;
    completed_at: string | null;
    closed_at: string | null;
    feedback?: {
        rating: number;
        comment: string | null;
        at: string;
        operator: string | null;
    } | null;
    time_spent_minutes: number;
    on_hold_minutes: number;
    timeline: TimelineItem[];
    info?: TicketInfoTab;
    linked: LinkedRow[];
    partials: PartialRow[];
    /** Contractbeheer: gekoppelde contracten en suggesties (null = functie uit of geen recht) */
    contracts?: ContractData | null;
    stale_days?: number | null;
    parent: { id: number; number: string; subject: string } | null;
    attachments: AttachmentRow[];
    emails: EmailRow[];
    can_mail: boolean;
    confirmation_action_id?: number | null;
    can_problems: boolean;
    can_create_problem: boolean;
    can_create_change: boolean;
    can_changes: boolean;
    link_changes: LinkChange[];
    /** Gekoppelde wijzigingsactiviteiten */
    link_activities?: LinkedActivity[];
    problem: TicketProblem | null;
    link_persons: LinkPerson[];
    link_assets: LinkAsset[];
    link_knowledge: LinkKnowledge[];
    link_appointments: LinkAppointment[];
    can_plan: boolean;
    major_organisations: RelOption[];
    links?: Record<string, string>;
    history: {
        field: string;
        old: string | null;
        new: string | null;
        user: string | null;
        at: string;
    }[];
};

type Props = {
    ticket: TicketInfo | null;
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    values: Record<string, any>;
    caller: Caller | null;
    options: {
        ticket_types: Opt[];
        entry_types: Opt[];
        impacts: Opt[];
        urgencies: Opt[];
        priorities: Opt[];
        durations: Opt[];
        statuses: Opt[];
        closure_codes: Opt[];
        /** Opzoeklijst Reden voor tijdregistratie (venster Bestede tijd) */
        time_reasons?: Opt[];
        suppliers?: Opt[];
        escalation_reasons?: string[];
        /** Lopende major meldingen (ook te kiezen bij een nieuwe melding) */
        majors?: { value: number; label: string }[];
        deescalation_reasons?: string[];
        categories: Cat[];
        groups: Group[];
    };
    matrix: Record<string, Record<string, number>>;
    fieldConfig?: Record<
        number,
        Record<string, { visible: boolean; required: string }>
    >;
    asset?: ObjectOption | null;
    canAssets?: boolean;
    /** Betreft vestiging */
    location?: RelOption | null;
    /** Nieuwe melding vanuit een probleem (Aanmaken → Melding): wordt bij opslaan gekoppeld */
    pendingProblem?: TicketProblem | null;
    settings: {
        escalation_reason: boolean;
        deescalation_reason?: boolean;
        major_incidents: boolean;
        reported_at_editable?: boolean;
        partials_first_line?: boolean;
        show_external_number: boolean;
        use_on_hold: boolean;
        time_registration: boolean;
        time_ask_escalate?: boolean;
        time_ask_complete?: boolean;
        time_ask_status?: boolean;
        time_required?: boolean;
        time_reason?: boolean;
    };
    labels: { person_number: string };
    callerBlock: {
        show_organisation: boolean;
        show_number: boolean;
        show_phone: boolean;
        show_email: boolean;
        editable_contact: boolean;
        focus_field: 'number' | 'name';
        show_mobile?: boolean;
        show_job_title?: boolean;
        show_department?: boolean;
        show_cost_centre?: boolean;
        show_location?: boolean;
        show_empty?: boolean;
        organisation_first?: boolean;
        allow_unregistered?: boolean;
        default_unregistered?: boolean;
    };
    can: {
        write: boolean;
        escalate: boolean;
        deescalate: boolean;
        close: boolean;
        archive: boolean;
        delete: boolean;
        knowledge: boolean;
    };
    me: { id: number; name: string; groups: number[] };
};

/* ------------------------------------------------------------------ */
/* Werktijd (zelfde regels als de server: ma–vr 08:30–17:00)           */
/* ------------------------------------------------------------------ */

function addBusinessMinutes(from: Date, minutes: number): Date {
    const t = new Date(from);
    t.setSeconds(0, 0);
    let remaining = minutes;
    for (let guard = 0; guard < 3700; guard++) {
        const start = new Date(t);
        start.setHours(8, 30, 0, 0);
        const end = new Date(t);
        end.setHours(17, 0, 0, 0);
        const weekday = t.getDay() >= 1 && t.getDay() <= 5;
        if (!weekday || t >= end) {
            t.setDate(t.getDate() + 1);
            t.setHours(8, 30, 0, 0);
            continue;
        }
        if (t < start) t.setTime(start.getTime());
        const available = Math.round((end.getTime() - t.getTime()) / 60000);
        if (remaining <= available)
            return new Date(t.getTime() + remaining * 60000);
        remaining -= available;
        t.setDate(t.getDate() + 1);
        t.setHours(8, 30, 0, 0);
    }
    return t;
}
const toLocalInput = (d: Date) =>
    new Date(d.getTime() - d.getTimezoneOffset() * 60000)
        .toISOString()
        .slice(0, 16);
const fmt = (iso?: string | null) =>
    iso
        ? new Date(iso).toLocaleString(intlLocale(), {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '';

/* ------------------------------------------------------------------ */
/* Bouwstenen                                                          */
/* ------------------------------------------------------------------ */

const input =
    'h-7 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:bg-gray-100 disabled:opacity-70 dark:border-slate-700 dark:bg-slate-900 dark:disabled:bg-slate-800';

/** Velden per lijn uit de instellingen: label → { zichtbaar, verplicht nu }. */
type FieldRule = { visible: boolean; required: boolean };
const FieldRulesContext = createContext<Record<string, FieldRule>>({});

/** Nieuwe melding (nog geen nummer): geplakte/gesleepte bestanden tijdelijk uploaden; bij opslaan koppelt de server ze. */
async function stageFiles(
    files: File[],
): Promise<{ id: string; name: string; url: string }[] | string> {
    const body = new FormData();
    files.forEach((f) => body.append('files[]', f));
    const res = await fetch('/meldingen/bijlagen/tijdelijk', {
        method: 'POST',
        body,
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(
                document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
            ),
        },
    });
    if (!res.ok)
        return (
            (await res.json().catch(() => null))?.message ??
            t('Upload failed.')
        );
    return res.json();
}

function Field({
    label,
    required: requiredProp,
    missing,
    error,
    children,
}: {
    label: string;
    required?: boolean;
    missing?: boolean;
    error?: string;
    children: React.ReactNode;
}) {
    const rule = useContext(FieldRulesContext)[label];
    const box = useRef<HTMLDivElement>(null);
    const [copied, setCopied] = useState(false);
    if (rule && !rule.visible) return null;
    const required = requiredProp || rule?.required;

    // Klik op het label = waarde van het veld kopiëren (feedback ter plekke in het label)
    const copy = () => {
        const text = [
            ...(box.current?.querySelectorAll<
                HTMLInputElement | HTMLTextAreaElement
            >(
                'input:not([type=hidden]):not([type=checkbox]):not([type=date]):not([aria-hidden]), textarea',
            ) ?? []),
        ]
            .map((el) => el.value.trim())
            .filter(Boolean)
            .join(' ');
        if (!text) return;
        copyToClipboard(text);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 500);
    };

    return (
        <div className="grid items-start gap-x-3 sm:grid-cols-[130px_minmax(0,1fr)]">
            <label
                onClick={copy}
                title={t('Click to copy the value')}
                className={cn(
                    'relative inline-grid cursor-pointer truncate pt-1 text-[13px] select-none',
                    error || (required && missing)
                        ? 'text-red-600'
                        : 'text-gray-700 dark:text-slate-300',
                )}
            >
                <span
                    className={cn(
                        'col-start-1 row-start-1 truncate transition-opacity',
                        copied && 'opacity-0',
                    )}
                >
                    {label}
                    {required && <span className="text-red-600"> *</span>}
                </span>
                <span
                    aria-live="polite"
                    className={cn(
                        'col-start-1 row-start-1 inline-flex items-center gap-1 font-semibold whitespace-nowrap text-primary transition-opacity',
                        copied ? 'opacity-100' : 'opacity-0',
                    )}
                >
                    {copied && (
                        <>
                            <Check className="size-[1em]" /> {t('Copied')}
                        </>
                    )}
                </span>
            </label>
            <div ref={box} className={cn('min-w-0', error && 'tf-invalid')}>
                {children}
                {error && !isRequiredError(error) && (
                    <p className="mt-0.5 text-[11px] text-red-600">{error}</p>
                )}
            </div>
        </div>
    );
}

function Select({
    value,
    options,
    onChange,
    disabled,
    invalid,
    empty,
}: {
    value: number | null;
    options: Opt[];
    onChange: (v: number | null) => void;
    disabled?: boolean;
    invalid?: boolean;
    empty?: string;
}) {
    return (
        <OptionComplete
            value={value}
            options={options}
            onChange={onChange}
            disabled={disabled}
            invalid={invalid}
            empty={empty}
        />
    );
}

const FEEDBACK_WORDS = () => [
    '',
    t('Very dissatisfied'),
    t('Dissatisfied'),
    t('Neutral'),
    t('Satisfied'),
    t('Very satisfied'),
];

/** Sterren van de feedback (1–5), optioneel met de omschrijving erachter. */
function FeedbackStars({
    value,
    withText,
}: {
    value: number;
    withText?: boolean;
}) {
    return (
        <span
            className="inline-flex items-center gap-0.5"
            title={t(':value of 5 stars', { value })}
        >
            {[1, 2, 3, 4, 5].map((n) => (
                <Star
                    key={n}
                    className="size-4"
                    style={{ color: n <= value ? '#f5a400' : '#cbd5e1' }}
                    fill={n <= value ? '#f5a400' : 'none'}
                />
            ))}
            {withText && (
                <span className="ml-2 text-gray-700 dark:text-slate-300">
                    {FEEDBACK_WORDS()[value]}
                </span>
            )}
        </span>
    );
}

function Section({
    title,
    summary,
    open,
    onToggle,
    children,
    extra,
}: {
    /** Iets rechts in de kop (bv. lampje standaardoplossingen) */
    extra?: React.ReactNode;
    title: string;
    summary?: React.ReactNode;
    open: boolean;
    onToggle: () => void;
    children: React.ReactNode;
}) {
    return (
        <section className="border-b border-gray-200 pb-3 dark:border-slate-800">
            <div className="mb-1.5 flex items-center">
                <button
                    type="button"
                    tabIndex={-1}
                    onClick={onToggle}
                    className="flex flex-1 items-center gap-1.5 text-left"
                >
                    {open ? (
                        <ChevronDown className="size-4 text-gray-500" />
                    ) : (
                        <ChevronRight className="size-4 text-gray-500" />
                    )}
                    <h2 className="text-sm font-bold">{title}</h2>
                </button>
                {extra}
            </div>
            {open ? (
                <div className="space-y-1">{children}</div>
            ) : (
                // Ingeklapt: overal in de samenvatting klikken = uitklappen (behalve op knoppen/links, en niet bij tekst selecteren)
                // eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions
                <div
                    onClick={(e) => {
                        const hit = (e.target as HTMLElement).closest(
                            'a, button, input, [role="button"]',
                        );
                        if (hit && hit !== e.currentTarget) return;
                        if (window.getSelection()?.toString()) return;
                        onToggle();
                    }}
                    title={t('Click to expand')}
                    className="-mx-1 cursor-pointer rounded px-1 py-0.5 text-[13px] hover:bg-gray-50 dark:hover:bg-slate-800/60"
                >
                    {summary}
                </div>
            )}
        </section>
    );
}

/**
 * Ingeklapt blok: dezelfde opbouw als de velden (label links, waarde rechts), zodat je in één oogopslag ziet wat er
 * staat. Lege regels weg, behalve de belangrijkste (`keep`), die tonen een streepje.
 */
function Summary({
    rows,
    keep = [],
    prefix = {},
}: {
    rows: [string, string | null | undefined | false, boolean?][];
    keep?: string[];
    /** Iets vóór de waarde van een regel, bv. het attentiebolletje vóór de aanmelder */
    prefix?: Record<string, React.ReactNode>;
}) {
    const shown = rows.filter(([label, v]) => v || keep.includes(label));
    if (!shown.length) return <span className="text-gray-400">—</span>;
    return (
        <div className="space-y-0.5">
            {shown.map(([label, value, alert]) => (
                <div
                    key={label}
                    className="grid items-baseline gap-x-3 sm:grid-cols-[130px_minmax(0,1fr)]"
                >
                    <span className="truncate text-gray-500 dark:text-slate-400">
                        {label}
                    </span>
                    <span
                        className={cn(
                            'min-w-0 truncate',
                            !value
                                ? 'text-gray-400'
                                : alert
                                  ? 'font-medium text-red-600'
                                  : 'text-gray-900 dark:text-slate-100',
                        )}
                    >
                        {prefix[label] && (
                            <span className="mr-1.5 inline-flex align-[-1px]">
                                {prefix[label]}
                            </span>
                        )}
                        {value || '—'}
                    </span>
                </div>
            ))}
        </div>
    );
}

const initials = (name?: string | null) =>
    (name ?? '?')
        .replace(/,/, '')
        .split(/\s+/)
        .filter(Boolean)
        .map((p) => p[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();

/* ------------------------------------------------------------------ */
/* Kaart                                                               */
/* ------------------------------------------------------------------ */

export default function TicketCard({
    ticket,
    values,
    caller: initialCaller,
    options,
    matrix,
    settings,
    labels,
    callerBlock: cb,
    can,
    me,
    fieldConfig,
    asset,
    canAssets,
    location,
    pendingProblem,
}: Props) {
    const isNew = !ticket;
    const { ask, dialog } = useConfirm();
    const { askTime, timeDialog } = useTimeSpent();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    // Pas na een poging tot opslaan het lege verzoek rood omranden
    const [triedSave, setTriedSave] = useState(false);
    const [copyFlash, setCopyFlash] = useState(0);
    const [newOpen, setNewOpen] = useState(false);
    const [mailOpen, setMailOpen] = useState(false);
    // Mail opstellen in een eigen tabblad ("E-mail versturen voor …")
    const openMail = (actionId?: number) =>
        ticket &&
        window.dispatchEvent(
            new CustomEvent('tf:open', {
                detail: `/meldingen/${ticket.id}/mail/opstellen${actionId ? `?actie=${actionId}` : ''}`,
            }),
        );
    const [problemLinkOpen, setProblemLinkOpen] = useState(false);
    const linkCount = ticket
        ? ticket.link_persons.length +
          ticket.link_assets.length +
          ticket.link_knowledge.length +
          ticket.link_appointments.length +
          (ticket.problem ? 1 : 0) +
          ticket.link_changes.length +
          (ticket.link_activities?.length ?? 0)
        : 0;
    const [majorOpen, setMajorOpen] = useState(false);
    const [closeWizard, setCloseWizard] = useState(false);
    const [askCloseLinked, setAskCloseLinked] = useState(false);
    const [majorOrgs, setMajorOrgs] = useState<RelOption[]>(
        ticket?.major_organisations ?? [],
    );
    const isMajor = !isNew && !!ticket && !!values.is_major;
    // Major afgerond terwijl er nog open gekoppelde meldingen zijn → aanbieden de Afmeldmagiër te openen
    const wasDone = useRef(!!ticket?.completed_at);
    useEffect(() => {
        const done = !!ticket?.completed_at;
        if (
            isMajor &&
            done &&
            !wasDone.current &&
            (ticket?.linked ?? []).some((r) => !r.completed)
        )
            setAskCloseLinked(true);
        wasDone.current = done;
    }, [ticket?.completed_at, isMajor, ticket?.linked]);
    const showAvatars =
        usePage<{ ui: { avatars: string } | null }>().props.ui?.avatars !==
        'off';
    const form = useForm(values);
    // Nieuwe melding: bestanden tijdelijk uploaden en onthouden; bij opslaan koppelt de server ze aan de melding
    const stageForNew = async (files: File[]) => {
        const r = await stageFiles(files);
        if (typeof r === 'string') {
            await ask({
                title: t('Upload failed'),
                message: r,
                notice: true,
            });
            return [];
        }
        form.setData((cur: typeof form.data) => ({
            ...cur,
            staged_attachments: [
                ...((cur as { staged_attachments?: string[] })
                    .staged_attachments ?? []),
                ...r.map((f) => f.id),
            ],
        }));
        return r;
    };
    const changes = useRealDirty(form.data, values);
    // Verversen / wijziging van een collega: nieuwe gegevens in de velden die je zelf niet hebt aangeraakt
    useSyncFromServer(
        values,
        form.data,
        (next) => form.setData(next),
        changes.reset,
    );
    // Niet-opgeslagen invoer (actie, velden) bewaren bij F5; object en meldtijd niet (eigen weergave)
    const draft = useDraft(
        form.data,
        values,
        (c) => {
            form.setData((v: typeof form.data) => ({ ...v, ...c }));
            if (c.caller_id) loadCaller(c.caller_id as number);
        },
        [
            'asset_id',
            'object_value_id',
            'location_id',
            'reported_at',
            'deadline_manual',
        ],
    );
    const active = useIsActiveTab();
    const { close } = useTabs();
    const [tab, setTab] = useState<
        | 'algemeen'
        | 'informatie'
        | 'meldingen'
        | 'koppelingen'
        | 'deelmeldingen'
        | 'object'
        | 'bijlagen'
        | 'geschiedenis'
    >('algemeen');
    // Deelmelding (hangt onder een tweedelijns hoofdmelding) en deelmeldingen van deze melding
    const isPartial = !!values.parent_ticket_id;
    const hasPartialsTab =
        !isNew &&
        (ticket.line === 2 || !!settings.partials_first_line) &&
        !isPartial;
    const openPartials = ticket?.partials?.filter((p) => !p.completed) ?? [];
    const [partialWarn, setPartialWarn] = useState(false);
    const partialConfirmed = useRef(false);
    const shownNumber = isNew
        ? (values.reserved_number ??
          (values.parent_number ? `${values.parent_number}-…` : ''))
        : ticket.number;
    // Object info: de assetkaart van het object in een eigen tabblad
    const features = useModules();
    // Ook bij een nieuwe melding: het gekozen object (nog niet opgeslagen) is al te bekijken
    const objectId = features.assets
        ? ((form.data.asset_id as number | null) ?? null)
        : null;
    // Nieuwe melding: koppelingen die bij het opslaan gemaakt worden (met namen voor de weergave)
    const [pendingLinks, setPendingLinks] = useState<Pending>({});
    const [pendingFiles, setPendingFiles] = useState<File[]>([]);
    const [caller, setCaller] = useState<Caller | null>(initialCaller);
    const [unregistered, setUnregistered] = useState(
        (!!values.caller_name && !values.caller_id) ||
            // Nieuwe melding: standaard niet-geregistreerd (instelling aanmelderblok)
            (!ticket &&
                !values.caller_id &&
                !!cb.default_unregistered &&
                cb.allow_unregistered !== false),
    );
    // Openen: nieuwe melding alles open; bestaande melding aanmelder en planning ingeklapt, object alleen als het gevuld is.
    // Blokken met een leeg verplicht veld klappen hieronder altijd uit; opslaan laat alles zoals het staat.
    // Wat je zelf in- of uitklapt blijft zo na F5 (per tabblad)
    const [open, setOpen] = useTabState('blokken', {
        caller: isNew,
        details: true,
        object: isNew || !!values.asset_id || !!values.object_value_id,
        planning: isNew,
        handling: true,
        feedback: true,
    });
    const d = form.data;
    const line = Number(d.line) as 1 | 2;
    const [objectLabel, setObjectLabel] = useState<ObjectOption | null>(
        asset ?? null,
    );
    const [locationLabel, setLocationLabel] = useState<RelOption | null>(
        location ?? null,
    );

    // Zichtbaar/verplicht volgens Instellingen → Meldingenbeheer → Eerstelijns/Tweedelijns meldingen
    const LABELS: Record<string, string> = {
        subject: t('Brief description'),
        entry_type_id: t('Entry type'),
        ticket_type_id: t('Ticket type'),
        category_id: t('Category'),
        subcategory_id: t('Subcategory'),
        external_number: t('External number'),
        impact_id: t('Impact'),
        urgency_id: t('Urgency'),
        priority_id: t('Priority'),
        duration_id: t('Duration'),
        deadline_at: t('Target date'),
        operator_group_id: t('Operator group'),
        operator_id: t('Operator'),
        supplier_id: t('Supplier'),
        asset_id: t('Object'),
        status_id: t('Status'),
        closure_code_id: t('Closure code'),
    };
    const statusMeta = options.statuses.find((o) => o.value === d.status_id)
        ?.meta as { completes?: boolean; closes?: boolean } | undefined;
    const closingNow = !!d.closed || !!statusMeta?.closes;
    const completingNow =
        closingNow || !!d.completed || !!statusMeta?.completes;
    const fieldRules: Record<string, FieldRule> = {};
    for (const [key, cfg] of Object.entries(fieldConfig?.[line] ?? {})) {
        if (!LABELS[key]) continue;
        fieldRules[LABELS[key]] = {
            visible: cfg.visible,
            required:
                cfg.visible &&
                (cfg.required === 'always' ||
                    (cfg.required === 'completed' && completingNow) ||
                    (cfg.required === 'closed' && closingNow)),
        };
    }
    // Actie verplicht (zoals de server: alleen zolang er nog geen actie op de melding staat)
    const actionRule = fieldConfig?.[line]?.action?.required ?? 'never';
    const actionRequired =
        (actionRule === 'always' ||
            (actionRule === 'completed' && completingNow) ||
            (actionRule === 'closed' && closingNow)) &&
        !(ticket?.timeline ?? []).some((a) => a.type === 'action');
    const actionMissing =
        actionRequired &&
        !(d.action ?? '').replace(/<[^>]*>|&nbsp;/g, '').trim();
    const readOnly = !can.write;
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    const { _conflict, ...err } = form.errors as Record<string, string>;

    // Blokken met een leeg verplicht veld altijd uitklappen (bij openen én als een veld later verplicht wordt,
    // bv. status op gereed), zodat je niet pas bij opslaan ziet dat er in een ingeklapt blok iets ontbreekt.
    const emptyRequired = (keys: string[]) =>
        keys.some((k) => {
            const v = (d as Record<string, unknown>)[k];
            return (
                fieldRules[LABELS[k]]?.required &&
                (v === null || v === undefined || v === '')
            );
        });
    const needsOpen = {
        caller: unregistered ? !d.caller_name : !d.caller_id,
        details: emptyRequired([
            'subject',
            'entry_type_id',
            'ticket_type_id',
            'category_id',
            'subcategory_id',
            'external_number',
        ]),
        planning: emptyRequired([
            'impact_id',
            'urgency_id',
            'priority_id',
            'duration_id',
            'deadline_at',
        ]),
        handling: emptyRequired([
            'operator_group_id',
            'operator_id',
            'status_id',
            'closure_code_id',
        ]),
        object: emptyRequired(['asset_id']) && !d.object_value_id,
    };
    // Opslaan pas als alles wat verplicht is, is ingevuld (de knop blijft tot dan uit; rood = ontbreekt nog)
    const emptyHtml = (v: unknown) =>
        !String(v ?? '')
            .replace(/<(?!img)[^>]*>|&nbsp;/g, '')
            .trim();
    const requestMissing = isNew && emptyHtml(d.request);
    const fieldsMissing = Object.entries(LABELS)
        .filter(([k, label]) => {
            // Berekend door TicketFox (matrix / doorlooptijd): houdt opslaan niet tegen
            if (['priority_id', 'duration_id', 'deadline_at'].includes(k))
                return false;
            if (!fieldRules[label]?.required) return false;
            if (k === 'asset_id') return !d.asset_id && !d.object_value_id;
            const v = (d as Record<string, unknown>)[k];
            return v === null || v === undefined || v === '';
        })
        .map(([, label]) => label);
    // Wat nog ontbreekt; bij Opslaan een venster met deze lijst (de knop blijft klikbaar)
    const missingList = [
        ...(needsOpen.caller ? [t('Requester')] : []),
        ...(!String(d.subject ?? '').trim() ? [t('Brief description')] : []),
        ...(requestMissing ? [t('Request')] : []),
        ...(actionMissing ? [t('Action')] : []),
        ...fieldsMissing.filter((l) => l !== t('Brief description')),
    ];
    const blocked = missingList.length > 0;
    const needsOpenKey = Object.entries(needsOpen)
        .filter(([, v]) => v)
        .map(([k]) => k)
        .join(',');
    useEffect(() => {
        if (!needsOpenKey || readOnly) return;
        setOpen((o) => {
            const next = { ...o };
            for (const k of needsOpenKey.split(','))
                next[k as keyof typeof o] = true;
            return next;
        });
    }, [needsOpenKey, readOnly]);

    useTab({
        title: isNew
            ? `${shownNumber} ${d.subject || (isPartial ? t('New sub-ticket') : line === 2 ? t('New second-line ticket') : t('New first-line ticket'))}`
            : `${ticket.number} ${d.subject}`,
        subtitle: isPartial
            ? t('Sub-ticket')
            : (caller?.name ?? (d.caller_name || t('Ticket'))),
        icon: ticketIconName(line, !!ticket?.completed_at, !!ticket?.closed_at),
        dirty: changes.dirty,
        rev: ticket?.updated_at,
    });
    // Balk "gewijzigd door …" pas weg als er echt nieuwe gegevens zijn (verversen of eigen opslaan), niet bij typen
    const { updateMeta: setTabMeta } = useTabs();
    const thisTab = useCurrentTab();
    const shownRev = useRef(ticket?.updated_at);
    useEffect(() => {
        if (shownRev.current === ticket?.updated_at) return;
        shownRev.current = ticket?.updated_at;
        if (thisTab) setTabMeta(thisTab.key, { changedElsewhere: false });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [ticket?.updated_at]);

    // Aanmelder ophalen (bij nieuwe melding met ?aanmelder= of na kiezen)
    const loadCaller = (id: number | null) => {
        if (!id) return setCaller(null);
        fetch(`/meldingen/aanmelder/${id}`, {
            headers: { Accept: 'application/json' },
        })
            .then((r) => r.json())
            .then((c: Caller) => {
                setCaller(c);
                form.setData((cur: Record<string, unknown>) => ({
                    ...cur,
                    caller_id: c.id,
                    caller_phone: c.phone ?? '',
                    caller_email: c.email ?? '',
                }));
            });
    };
    const pickCaller = (id: number | null) => {
        if (!id)
            form.setData((cur: Record<string, unknown>) => ({
                ...cur,
                caller_id: null,
                caller_phone: '',
                caller_email: '',
            }));
        else form.setData('caller_id', id);
        if (id !== caller?.id) loadCaller(id);
    };
    useEffect(() => {
        if (isNew && values.caller_id) loadCaller(values.caller_id);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Prioriteit volgens matrix → doorlooptijd → streefdatum (direct zichtbaar; server rekent definitief)
    const setPlanning = (patch: Record<string, unknown>) => {
        const next = { ...d, ...patch };
        if (
            ('impact_id' in patch || 'urgency_id' in patch) &&
            !('priority_id' in patch)
        ) {
            const p =
                next.urgency_id && next.impact_id
                    ? (matrix[next.urgency_id]?.[next.impact_id] ?? null)
                    : null;
            next.priority_id = p;
        }
        if (
            ('impact_id' in patch ||
                'urgency_id' in patch ||
                'priority_id' in patch) &&
            !('duration_id' in patch)
        ) {
            const prio = options.priorities.find(
                (o) => o.value === next.priority_id,
            );
            next.duration_id =
                (prio?.meta?.duration_id as number) ?? next.duration_id;
        }
        if (
            !('deadline_at' in patch) &&
            ('duration_id' in patch || next.duration_id !== d.duration_id)
        ) {
            const dur = options.durations.find(
                (o) => o.value === next.duration_id,
            );
            const minutes = Number(dur?.meta?.minutes ?? 0);
            next.deadline_at = minutes
                ? toLocalInput(
                      addBusinessMinutes(
                          ticket ? new Date() : new Date(),
                          minutes,
                      ),
                  )
                : next.deadline_at;
            next.deadline_manual = false;
        }
        form.setData(next);
    };

    // Standaardoplossing toepassen: alleen ingevulde velden; verzoek (nieuwe melding) en actie worden aangevuld
    const applySolution = (sol: Solution) => {
        const patch: Record<string, unknown> = { ...sol.fields };
        if (sol.action) patch.action = `${d.action ?? ''}${sol.action}`;
        if (sol.action_internal) patch.action_internal = true;
        if (isNew && sol.request)
            patch.request = `${d.request ?? ''}${sol.request}`;
        if (sol.asset) patch.object_value_id = null;
        if (sol.asset)
            setObjectLabel({
                id: sol.asset.id,
                number: sol.asset.label,
                type: null,
                summary: sol.asset.sub,
            });
        setPlanning(patch);
    };

    const category = options.categories.find((c) => c.value === d.category_id);
    // Zonder categorie: alle subcategorieën kiesbaar (met de categorie erachter); kiezen vult de categorie automatisch in
    const allSubcategories = options.categories.flatMap((c) =>
        c.children.map((sc) => ({
            ...sc,
            label: `${sc.label} (${c.label})`,
            parent: c.value,
        })),
    );
    const groupsForLine = options.groups.filter((g) =>
        line === 2 ? g.second_line : g.first_line,
    );
    const group = options.groups.find((g) => g.value === d.operator_group_id);
    const operators = group?.operators ?? [];
    const priority = options.priorities.find((o) => o.value === d.priority_id);

    // Aanbevolen (sub)categorie op basis van de steekwoorden: vertraagd opgehaald bij het typen
    const [suggestion, setSuggestion] = useState<{
        category_id: number;
        subcategory_id: number | null;
        keyword: string;
    } | null>(null);
    // Alleen het onderwerp (de tekst bevat vaak handtekeningen als "Verzonden vanaf Outlook")
    const suggestText = String(d.subject ?? '')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 4000);
    useEffect(() => {
        if (readOnly || suggestText.length < 3) {
            setSuggestion(null);
            return;
        }
        const t = window.setTimeout(() => {
            fetch(
                `/meldingen/categorie-suggestie?tekst=${encodeURIComponent(suggestText)}`,
                { headers: { Accept: 'application/json' } },
            )
                .then((r) => (r.ok ? r.json() : { suggestion: null }))
                .then((j) => setSuggestion(j.suggestion ?? null))
                .catch(() => setSuggestion(null));
        }, 700);
        return () => window.clearTimeout(t);
    }, [suggestText, readOnly]);
    const suggestedCat = suggestion
        ? options.categories.find((c) => c.value === suggestion.category_id)
        : undefined;
    const suggestedSub = suggestedCat?.children.find(
        (s) => s.value === suggestion?.subcategory_id,
    );
    const showSuggestion =
        !!suggestedCat &&
        (suggestion?.category_id !== d.category_id ||
            (suggestion?.subcategory_id ?? null) !==
                (d.subcategory_id ?? null));

    const chooseCategory = (catId: number | null, subId: number | null) => {
        const cat = options.categories.find((c) => c.value === catId);
        const sub = cat?.children.find((s) => s.value === subId);
        const patch: Record<string, unknown> = {
            category_id: catId,
            subcategory_id: subId,
        };
        // Standaardbak van (sub)categorie, alleen als er nog geen bak gekozen is
        const defaultGroup =
            line === 2
                ? (sub?.second ?? cat?.second)
                : (sub?.first ?? cat?.first);
        if (!d.operator_group_id && defaultGroup)
            patch.operator_group_id = defaultGroup;
        form.setData({ ...d, ...patch });
    };

    const escalate = () => {
        const nextLine = line === 1 ? 2 : 1;
        // Bak leegmaken als die niet past bij de nieuwe lijn (verplicht opnieuw kiezen)
        const keep = options.groups.find(
            (g) =>
                g.value === d.operator_group_id &&
                (nextLine === 2 ? g.second_line : g.first_line),
        );
        form.setData({
            ...d,
            line: nextLine,
            operator_group_id: keep ? d.operator_group_id : null,
            operator_id: keep ? d.operator_id : null,
        });
        setOpen((o) => ({ ...o, handling: true }));
    };

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (readOnly || form.processing) return resolve(false);
            if (blocked) {
                setTriedSave(true);
                void ask({
                    title: t('Not everything has been filled in yet'),
                    message: (
                        <>
                            <p>{t('Fill in these fields first:')}</p>
                            <ul className="mt-1 list-disc pl-5">
                                {missingList.map((l) => (
                                    <li key={l}>{l}</li>
                                ))}
                            </ul>
                        </>
                    ),
                    notice: true,
                });
                return resolve(false);
            }
            // Hoofdmelding gereed/afmelden terwijl er nog deelmeldingen open staan: eerst waarschuwen
            const finishing =
                (d.completed && !values.completed) ||
                (d.closed && !values.closed);
            if (
                !isNew &&
                finishing &&
                openPartials.length > 0 &&
                !partialConfirmed.current
            ) {
                setPartialWarn(true);
                return resolve(false);
            }
            partialConfirmed.current = false;
            // Bestede tijd vragen (Instellingen → Meldingenbeheer → Bestede tijd) als er nog geen tijd is ingevuld
            const moment =
                isNew || !settings.time_registration || Number(d.time_spent) > 0
                    ? null
                    : settings.time_ask_escalate && d.line !== values.line
                      ? d.line === 2
                          ? 'escaleren'
                          : 'de-escaleren'
                      : settings.time_ask_complete &&
                          d.completed &&
                          !values.completed
                        ? 'gereedmelden'
                        : settings.time_ask_status &&
                            (d.status_id ?? null) !== (values.status_id ?? null)
                          ? 'statuswijziging'
                          : null;
            if (moment) {
                void askTime({
                    required: !!settings.time_required,
                    reason: !!settings.time_reason,
                    reasons: options.time_reasons ?? [],
                    moment,
                }).then((answer) => {
                    if (answer === null) return resolve(false);
                    submit(answer === 'skip' ? null : answer);
                });
                return;
            }
            submit(null);

            function submit(
                time: {
                    minutes: number;
                    reason: string;
                    reasonId: number | null;
                } | null,
            ) {
                // Tijd uit het venster meesturen met deze opslag
                form.transform((data) =>
                    time
                        ? {
                              ...data,
                              time_spent: time.minutes,
                              time_reason: time.reason || null,
                              time_reason_id: time.reasonId,
                          }
                        : data,
                );
                const opts = {
                    preserveScroll: true,
                    // Alleen de velden die je echt wijzigde worden opgeslagen (conflictcontrole: zie DetectEditConflict)
                    headers: {
                        'X-TF-Changed': changes.changedKeys().join(','),
                    },
                    onSuccess: (page: { props: Record<string, unknown> }) => {
                        draft.clear();
                        // Nieuwe melding: gekozen bijlagen direct na het eerste opslaan uploaden
                        const newId = (
                            page.props.ticket as { id?: number } | null
                        )?.id;
                        if (isNew && newId && pendingFiles.length) {
                            router.post(
                                `/meldingen/${newId}/bijlagen`,
                                { files: pendingFiles, visible: true },
                                { forceFormData: true, preserveScroll: true },
                            );
                            setPendingFiles([]);
                        }
                        if (!isNew) {
                            // eslint-disable-next-line @typescript-eslint/no-explicit-any
                            form.setData((cur: any) => ({
                                ...cur,
                                action: '',
                                time_spent: null,
                                action_internal: false,
                                action_flagged: false,
                                escalation_reason: null,
                            }));
                            changes.reset({
                                ...form.data,
                                action: '',
                                time_spent: null,
                                action_internal: false,
                                action_flagged: false,
                                escalation_reason: null,
                            });
                        }
                        resolve(true);
                    },
                    onError: () => {
                        setOpen({
                            caller: true,
                            details: true,
                            object: true,
                            planning: true,
                            handling: true,
                            feedback: true,
                        });
                        resolve(false);
                    },
                };
                if (isNew) form.post('/meldingen', opts);
                else form.put(`/meldingen/${ticket.id}`, opts);
            }
        });

    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active,
    });
    useShortcut(
        'ctrl+e',
        () =>
            !isPartial &&
            (line === 1 ? can.escalate : can.deescalate) &&
            escalate(),
        { enabled: active && !readOnly },
    );
    useShortcut('alt+n', () => !isNew && setNewOpen(true), { enabled: active });
    useTabSave(save);

    // Kopie met tekst uit het actieveld (Aanmaken → Melding): eenmalig overnemen
    const pageUrl = usePage().url;
    useEffect(() => {
        if (!isNew || !pageUrl.includes('actie=1')) return;
        const html = sessionStorage.getItem(COPY_ACTION_KEY);
        if (html) {
            sessionStorage.removeItem(COPY_ACTION_KEY);
            form.setData('action', html);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const request = ticket?.timeline.find((a) => a.type === 'request');
    // Systeemacties tonen (persoonlijke voorkeur): uit = geen systeemregels en geen "Originele e-mail"-regels
    const [showSystem] = useSystemActions();
    const actions = (
        ticket?.timeline.filter(
            (a) => a.type !== 'request' && (showSystem || a.type !== 'system'),
        ) ?? []
    )
        .slice()
        .reverse();
    const quote = (item: TimelineItem) =>
        form.setData(
            'action',
            `${d.action ?? ''}<blockquote><p><strong>${item.author ?? ''} – ${item.created_at}</strong></p>${item.body}</blockquote><p></p>`,
        );

    // Escaleren gewijzigd t.o.v. opgeslagen?
    const escalationPending = !isNew && ticket.line !== line;

    return (
        <AutoLinksContext.Provider value={ticket?.links}>
            <FieldRulesContext.Provider value={fieldRules}>
                <>
                    {dialog}
                    {timeDialog}
                    {archiveDialog}
                    {!isNew && settings.major_incidents && !d.is_major && (
                        <NewMajorDialog
                            open={majorOpen}
                            onOpenChange={setMajorOpen}
                            ticketId={ticket.id}
                            line={line}
                            actionHtml={form.data.action ?? ''}
                        />
                    )}
                    <OpenPartialsDialog
                        open={partialWarn}
                        rows={openPartials}
                        onCancel={() => setPartialWarn(false)}
                        onConfirm={() => {
                            setPartialWarn(false);
                            partialConfirmed.current = true;
                            void save();
                        }}
                    />
                    <AskCloseLinkedDialog
                        open={askCloseLinked}
                        onYes={() => {
                            setAskCloseLinked(false);
                            setTab('koppelingen');
                            setCloseWizard(true);
                        }}
                        onNo={() => setAskCloseLinked(false)}
                    />
                    {!isNew && (
                        <LinkProblemDialog
                            ticketId={ticket.id}
                            open={problemLinkOpen}
                            onOpenChange={setProblemLinkOpen}
                        />
                    )}
                    {!isNew && ticket.can_mail && (
                        <MailDialog
                            ticketId={ticket.id}
                            open={mailOpen}
                            onOpenChange={setMailOpen}
                        />
                    )}
                    {!isNew && (
                        <NewTicketDialog
                            open={newOpen}
                            onOpenChange={setNewOpen}
                            ticketId={ticket.id}
                            actionHtml={form.data.action ?? ''}
                            canPartial={hasPartialsTab}
                        />
                    )}
                    <Head
                        title={
                            isNew
                                ? t('New ticket')
                                : `${ticket.number} ${values.subject}`
                        }
                    />
                    <div className="flex min-h-full flex-col">
                        {/* Kop */}
                        {/* Vaste hoogte: lange titel loopt door op een tweede regel (daarna …), knoppen blijven op hun plek */}
                        {/* Kop met nummer, knoppen en tabbladen blijft in beeld bij scrollen */}
                        <div className="sticky top-0 z-20 bg-background">
                            <div className="flex h-[52px] items-center gap-3 px-6 pt-2">
                                <OperatorIcon
                                    name={ticketIconName(
                                        line,
                                        !!ticket?.completed_at,
                                        !!ticket?.closed_at,
                                    )}
                                    className={cn(
                                        'size-8 shrink-0',
                                        ticket?.archived
                                            ? 'text-gray-400 dark:text-slate-500'
                                            : 'text-primary',
                                    )}
                                />
                                {/* Titel loopt op de 2e regel door onder het nummer. Het (klikbare) nummer ligt over een
                                onzichtbare kopie in de tekst, zodat het afkappen op twee regels alleen gewone tekst ziet */}
                                <h1 className="relative min-w-0 flex-1 text-xl leading-[22px]">
                                    <span
                                        className="line-clamp-2 pb-0.5 break-words"
                                        title={d.subject}
                                    >
                                        <span
                                            aria-hidden
                                            className="invisible mr-3 px-1 whitespace-nowrap tabular-nums"
                                        >
                                            {shownNumber}
                                        </span>
                                        <span className="font-bold">
                                            {d.subject ||
                                                (isNew
                                                    ? line === 2
                                                        ? t('Second-line ticket')
                                                        : t('First-line ticket')
                                                    : '')}
                                            {d.is_major
                                                ? ` ${t('(Major incident)')}`
                                                : d.major_ticket_id
                                                  ? ` ${t('(Linked to major incident)')}`
                                                  : ''}
                                        </span>
                                    </span>
                                    <CopyText
                                        text={shownNumber}
                                        title={t('Click to copy the ticket number')}
                                        flash={copyFlash}
                                        className="absolute top-0 left-0 text-gray-600 tabular-nums dark:text-slate-300"
                                    />
                                </h1>
                                {ticket?.archived && (
                                    <ArchivedBadge
                                        reason={ticket.archive_reason}
                                    />
                                )}
                                {isPartial &&
                                    (ticket?.parent ||
                                        values.parent_number) && (
                                        <button
                                            type="button"
                                            title={t('Open parent ticket')}
                                            onClick={() =>
                                                window.dispatchEvent(
                                                    new CustomEvent('tf:open', {
                                                        detail: `/meldingen/${values.parent_ticket_id}`,
                                                    }),
                                                )
                                            }
                                            className="shrink-0 rounded bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-800 hover:underline dark:bg-sky-950 dark:text-sky-300"
                                        >
                                            {t('Sub-ticket of :number', {
                                                number:
                                                    ticket?.parent?.number ??
                                                    values.parent_number,
                                            })}
                                        </button>
                                    )}
                                {ticket?.stale_days != null && (
                                    <span
                                        className="shrink-0 rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-300"
                                        title={t(
                                            'Monitored period: no new action on this second-line ticket for some time',
                                        )}
                                    >
                                        {t('Idle (:days days)', {
                                            days: ticket.stale_days,
                                        })}
                                    </span>
                                )}
                                {ticket?.overdue && (
                                    <span className="shrink-0 rounded bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700 dark:bg-red-950 dark:text-red-300">
                                        {t('Target date passed')}
                                    </span>
                                )}
                                {ticket?.on_hold && (
                                    <span className="shrink-0 rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                        {t('On hold')}
                                    </span>
                                )}
                                {d.closed && (
                                    <span className="shrink-0 rounded bg-gray-200 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-slate-700 dark:text-slate-200">
                                        {t('Closed')}
                                    </span>
                                )}

                                <div className="ml-auto flex shrink-0 items-center gap-2">
                                    {(!readOnly || !!ticket?.archived) && (
                                        <SaveButton
                                            dirty={changes.dirty}
                                            processing={form.processing}
                                            isNew={isNew}
                                            readOnly={readOnly}
                                            onClick={() => void save()}
                                        />
                                    )}
                                    <div className="tf-button-group">
                                        {!isNew && (
                                            <BookmarkButton
                                                url={`/meldingen/${ticket.id}`}
                                                bookmarked={!!ticket.bookmarked}
                                            />
                                        )}
                                        {!isNew && <RefreshButton />}
                                        {!readOnly &&
                                            !isPartial &&
                                            (line === 1
                                                ? can.escalate
                                                : can.deescalate) && (
                                                <Button
                                                    variant="outline"
                                                    onClick={escalate}
                                                    title="Ctrl+E"
                                                >
                                                    {line === 1 ? (
                                                        <ArrowBigUpDash />
                                                    ) : (
                                                        <ArrowBigDownDash />
                                                    )}
                                                    {line === 1
                                                        ? t('Escalate')
                                                        : t('De-escalate')}
                                                </Button>
                                            )}
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <Button variant="outline">
                                                    {t('Create')} <ChevronDown />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end">
                                                {!isNew && (
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            setNewOpen(true)
                                                        }
                                                    >
                                                        <OperatorIcon name="ticket1" />{' '}
                                                        {t('Ticket…')}
                                                        <span className="ml-auto pl-4 text-xs text-gray-400">
                                                            Alt+N
                                                        </span>
                                                    </DropdownMenuItem>
                                                )}
                                                {!isNew &&
                                                    settings.major_incidents &&
                                                    !d.is_major && (
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                setMajorOpen(
                                                                    true,
                                                                )
                                                            }
                                                        >
                                                            <OperatorIcon name="ticket1" />{' '}
                                                            {t('Major incident…')}
                                                        </DropdownMenuItem>
                                                    )}
                                                {!isNew &&
                                                    ticket.can_create_problem && (
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                window.dispatchEvent(
                                                                    new CustomEvent(
                                                                        'tf:open',
                                                                        {
                                                                            detail: `/problemen/nieuw?melding=${ticket.id}`,
                                                                        },
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            <OperatorIcon name="problem" />{' '}
                                                            {t('Problem')}
                                                        </DropdownMenuItem>
                                                    )}
                                                {!isNew &&
                                                    ticket.can_create_change &&
                                                    (
                                                        [
                                                            [
                                                                '',
                                                                t('Simple change'),
                                                            ],
                                                            [
                                                                '&soort=uitgebreid',
                                                                t('Extended change'),
                                                            ],
                                                        ] as [string, string][]
                                                    ).map(([q, label]) => (
                                                        <DropdownMenuItem
                                                            key={label}
                                                            onSelect={() =>
                                                                window.dispatchEvent(
                                                                    new CustomEvent(
                                                                        'tf:open',
                                                                        {
                                                                            detail: `/wijzigingen/nieuw?melding=${ticket.id}${q}`,
                                                                        },
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            <OperatorIcon name="change" />{' '}
                                                            {label}
                                                        </DropdownMenuItem>
                                                    ))}
                                                {isNew && (
                                                    <>
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                window.dispatchEvent(
                                                                    new CustomEvent(
                                                                        'tf:open',
                                                                        {
                                                                            detail: `/meldingen/nieuw?lijn=1${caller ? `&aanmelder=${caller.id}` : ''}`,
                                                                        },
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            <OperatorIcon name="ticket1" />{' '}
                                                            {caller
                                                                ? t('First-line ticket (same requester)')
                                                                : t('First-line ticket')}
                                                        </DropdownMenuItem>
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                window.dispatchEvent(
                                                                    new CustomEvent(
                                                                        'tf:open',
                                                                        {
                                                                            detail: `/meldingen/nieuw?lijn=2${caller ? `&aanmelder=${caller.id}` : ''}`,
                                                                        },
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            <OperatorIcon name="ticket2" />{' '}
                                                            {caller
                                                                ? t('Second-line ticket (same requester)')
                                                                : t('Second-line ticket')}
                                                        </DropdownMenuItem>
                                                    </>
                                                )}
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                        {!isNew && (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button variant="outline">
                                                        {t('More')} <ChevronDown />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent
                                                    align="end"
                                                    className="w-60"
                                                >
                                                    <DropdownMenuItem
                                                        disabled={readOnly}
                                                        onSelect={() => {
                                                            setOpen((o) => ({
                                                                ...o,
                                                                details: true,
                                                            }));
                                                            setTimeout(
                                                                () =>
                                                                    document
                                                                        .getElementById(
                                                                            'tf-solutions-lamp',
                                                                        )
                                                                        ?.click(),
                                                                150,
                                                            );
                                                        }}
                                                    >
                                                        {t('Apply standard solution')}
                                                    </DropdownMenuItem>
                                                    {ticket.can_problems && (
                                                        <DropdownMenuItem
                                                            disabled={readOnly}
                                                            onSelect={() =>
                                                                setProblemLinkOpen(
                                                                    true,
                                                                )
                                                            }
                                                        >
                                                            {ticket.problem
                                                                ? t('Link another problem…')
                                                                : t('Link to problem…')}
                                                        </DropdownMenuItem>
                                                    )}
                                                    <DropdownMenuItem
                                                        disabled={
                                                            !ticket.can_mail
                                                        }
                                                        onSelect={() =>
                                                            openMail()
                                                        }
                                                    >
                                                        {t('Mail to requester')}
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        onSelect={() => {
                                                            copyToClipboard(
                                                                ticket.number,
                                                            );
                                                            setCopyFlash(
                                                                (n) => n + 1,
                                                            );
                                                        }}
                                                    >
                                                        {t('Copy ticket number')}
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            window.open(
                                                                `/meldingen/afdrukken?ids=${ticket.id}`,
                                                                '_blank',
                                                                'noopener',
                                                            )
                                                        }
                                                    >
                                                        {t('Print')}
                                                    </DropdownMenuItem>
                                                    {can.archive && (
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                ticket.archived
                                                                    ? router.post(
                                                                          `/meldingen/${ticket.id}/archiveren`,
                                                                          {},
                                                                          {
                                                                              preserveScroll: true,
                                                                          },
                                                                      )
                                                                    : void archiveCard(
                                                                          {
                                                                              title: t('Archive ticket'),
                                                                              url: `/meldingen/${ticket.id}/archiveren`,
                                                                          },
                                                                      )
                                                            }
                                                        >
                                                            {ticket.archived
                                                                ? t('Unarchive')
                                                                : t('Archive')}
                                                        </DropdownMenuItem>
                                                    )}
                                                    {can.delete && (
                                                        <DropdownMenuItem
                                                            className="text-red-600 focus:text-red-700"
                                                            onSelect={async () =>
                                                                (await ask({
                                                                    title: t('Permanently delete ticket :number?', {
                                                                        number: ticket.number,
                                                                    }),
                                                                    message: t(
                                                                        'This cannot be undone.',
                                                                    ),
                                                                    confirmLabel:
                                                                        t('Delete'),
                                                                    destructive: true,
                                                                })) &&
                                                                router.delete(
                                                                    `/meldingen/${ticket.id}`,
                                                                )
                                                            }
                                                        >
                                                            {t('Delete')}
                                                        </DropdownMenuItem>
                                                    )}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        )}
                                    </div>
                                </div>
                            </div>

                            <nav className="mt-2 flex gap-1 border-b border-gray-300 px-6 dark:border-slate-700">
                                {(
                                    (isMajor
                                        ? [
                                              'algemeen',
                                              'informatie',
                                              'koppelingen',
                                              ...(hasPartialsTab
                                                  ? ['deelmeldingen' as const]
                                                  : []),
                                              ...(objectId
                                                  ? ['object' as const]
                                                  : []),
                                              'bijlagen',
                                              'geschiedenis',
                                          ]
                                        : [
                                              'algemeen',
                                              'informatie',
                                              'koppelingen',
                                              ...(hasPartialsTab
                                                  ? ['deelmeldingen' as const]
                                                  : []),
                                              ...(objectId
                                                  ? ['object' as const]
                                                  : []),
                                              'bijlagen',
                                              'geschiedenis',
                                          ]) as (
                                        | 'algemeen'
                                        | 'informatie'
                                        | 'meldingen'
                                        | 'koppelingen'
                                        | 'deelmeldingen'
                                        | 'object'
                                        | 'bijlagen'
                                        | 'geschiedenis'
                                    )[]
                                ).map((k) => (
                                    <button
                                        key={k}
                                        type="button"
                                        onClick={() => setTab(k)}
                                        className={cn(
                                            '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase disabled:opacity-40',
                                            tab === k
                                                ? 'border-primary text-primary'
                                                : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-400',
                                            k === 'algemeen' &&
                                                Object.keys(err).length > 0 &&
                                                'text-red-600',
                                        )}
                                    >
                                        {k === 'algemeen'
                                            ? t('General')
                                            : k === 'informatie'
                                              ? t('Information')
                                              : k === 'meldingen'
                                                ? `${t('Tickets')} (${ticket?.linked.length ?? 0})`
                                                : k === 'koppelingen'
                                                  ? `${t('Links')}${ticket && linkCount + (isMajor ? ticket.linked.length : 0) ? ` (${linkCount + (isMajor ? ticket.linked.length : 0)})` : ''}`
                                                  : k === 'deelmeldingen'
                                                    ? `${t('Sub-tickets')} (${ticket?.partials.length ?? 0})`
                                                    : k === 'object'
                                                      ? t('Object info')
                                                      : k === 'bijlagen'
                                                        ? `${t('Attachments')}${ticket && ticket.attachments.length + ticket.emails.length ? ` (${ticket.attachments.length + ticket.emails.length})` : ''}`
                                                        : `${t('History')}${ticket ? ` (${ticket.history.length})` : ''}`}
                                        {k === 'algemeen' &&
                                            Object.keys(err).length > 0 &&
                                            ' *'}
                                    </button>
                                ))}
                            </nav>
                        </div>

                        {tab === 'algemeen' && (
                            <div className="grid flex-1 gap-x-8 px-6 pt-3 pb-16 lg:grid-cols-[minmax(440px,30%)_minmax(0,1fr)]">
                                {/* ---------------- Links: velden ---------------- */}
                                <fieldset
                                    disabled={readOnly}
                                    className="min-w-0 space-y-3"
                                >
                                    <Section
                                        title={t('Requester')}
                                        open={open.caller}
                                        onToggle={() =>
                                            setOpen({
                                                ...open,
                                                caller: !open.caller,
                                            })
                                        }
                                        summary={
                                            <Summary
                                                prefix={{
                                                    [t('Requester')]: (
                                                        <AttentionDots
                                                            items={
                                                                caller?.attention
                                                            }
                                                            className="size-2.5 ring-1"
                                                        />
                                                    ),
                                                }}
                                                rows={
                                                    caller
                                                        ? [
                                                              // Zelfde volgorde als uitgeklapt: naam, organisatie, nummer, telefoon, e-mail
                                                              [
                                                                  t('Requester'),
                                                                  caller.name,
                                                              ],
                                                              [
                                                                  t('Organisation'),
                                                                  caller.organisation,
                                                              ],
                                                              [
                                                                  labels.person_number,
                                                                  caller.number,
                                                              ],
                                                              [
                                                                  t('Phone'),
                                                                  d.caller_phone ||
                                                                      caller.phone,
                                                              ],
                                                              [
                                                                  t('Email'),
                                                                  d.caller_email ||
                                                                      caller.email,
                                                              ],
                                                          ]
                                                        : [
                                                              [
                                                                  t('Requester'),
                                                                  d.caller_name,
                                                              ],
                                                              [
                                                                  t('Email'),
                                                                  d.caller_email,
                                                              ],
                                                              [
                                                                  t('Phone'),
                                                                  d.caller_phone,
                                                              ],
                                                          ]
                                                }
                                            />
                                        }
                                    >
                                        <div className="grid grid-cols-[minmax(0,1fr)_auto] gap-x-3">
                                            <div className="space-y-1">
                                                {!unregistered ? (
                                                    <>
                                                        {cb.show_organisation &&
                                                            cb.organisation_first && (
                                                                <Field label={t('Organisation')}>
                                                                    <div className="flex h-7 items-center truncate px-1 text-[13px] text-gray-700 dark:text-slate-300">
                                                                        {caller?.organisation ||
                                                                            '—'}
                                                                    </div>
                                                                </Field>
                                                            )}
                                                        <Field
                                                            label={t('Requester name')}
                                                            required
                                                            missing={
                                                                !d.caller_id
                                                            }
                                                            error={
                                                                err.caller_id
                                                            }
                                                        >
                                                            <div className="flex items-center gap-1.5">
                                                                {!!caller
                                                                    ?.attention
                                                                    ?.length && (
                                                                    <AttentionDots
                                                                        items={
                                                                            caller.attention
                                                                        }
                                                                    />
                                                                )}
                                                                <div className="min-w-0 flex-1">
                                                                    <InlineComplete
                                                                        field="naam"
                                                                        value={
                                                                            caller?.name ??
                                                                            ''
                                                                        }
                                                                        invalid={
                                                                            !d.caller_id
                                                                        }
                                                                        autoFocus={
                                                                            isNew &&
                                                                            !values.caller_id &&
                                                                            cb.focus_field ===
                                                                                'name'
                                                                        }
                                                                        onPick={(
                                                                            item,
                                                                        ) =>
                                                                            pickCaller(
                                                                                item?.id ??
                                                                                    null,
                                                                            )
                                                                        }
                                                                    />
                                                                </div>
                                                            </div>
                                                        </Field>

                                                        {cb.show_organisation &&
                                                            !cb.organisation_first && (
                                                                <Field label={t('Organisation')}>
                                                                    <div className="flex h-7 items-center truncate px-1 text-[13px] text-gray-700 dark:text-slate-300">
                                                                        {caller?.organisation ||
                                                                            '—'}
                                                                    </div>
                                                                </Field>
                                                            )}
                                                        {cb.show_number && (
                                                            <Field
                                                                label={
                                                                    labels.person_number
                                                                }
                                                            >
                                                                <InlineComplete
                                                                    field="nummer"
                                                                    autoFocus={
                                                                        isNew &&
                                                                        !values.caller_id &&
                                                                        cb.focus_field ===
                                                                            'number'
                                                                    }
                                                                    value={
                                                                        caller?.number ??
                                                                        ''
                                                                    }
                                                                    onPick={(
                                                                        item,
                                                                    ) =>
                                                                        pickCaller(
                                                                            item?.id ??
                                                                                null,
                                                                        )
                                                                    }
                                                                />
                                                            </Field>
                                                        )}
                                                        {cb.show_phone && (
                                                            <Field label={t('Phone number')}>
                                                                <input
                                                                    className={
                                                                        input
                                                                    }
                                                                    disabled={
                                                                        !caller ||
                                                                        !cb.editable_contact
                                                                    }
                                                                    value={
                                                                        d.caller_phone ??
                                                                        ''
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        form.setData(
                                                                            'caller_phone',
                                                                            e
                                                                                .target
                                                                                .value,
                                                                        )
                                                                    }
                                                                />
                                                            </Field>
                                                        )}
                                                        {cb.show_email && (
                                                            <Field
                                                                label={t('Email')}
                                                                error={
                                                                    err.caller_email
                                                                }
                                                            >
                                                                <input
                                                                    className={
                                                                        input
                                                                    }
                                                                    type="email"
                                                                    disabled={
                                                                        !caller ||
                                                                        !cb.editable_contact
                                                                    }
                                                                    value={
                                                                        d.caller_email ??
                                                                        ''
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        form.setData(
                                                                            'caller_email',
                                                                            e
                                                                                .target
                                                                                .value,
                                                                        )
                                                                    }
                                                                />
                                                            </Field>
                                                        )}
                                                        {(
                                                            [
                                                                [
                                                                    'show_mobile',
                                                                    t('Mobile'),
                                                                    caller?.mobile,
                                                                ],
                                                                [
                                                                    'show_job_title',
                                                                    t('Job title'),
                                                                    caller?.job_title,
                                                                ],
                                                                [
                                                                    'show_department',
                                                                    t('Department'),
                                                                    caller?.department,
                                                                ],
                                                                [
                                                                    'show_cost_centre',
                                                                    t('Cost centre'),
                                                                    caller?.cost_centre,
                                                                ],
                                                                [
                                                                    'show_location',
                                                                    t('Site'),
                                                                    caller?.location,
                                                                ],
                                                            ] as [
                                                                | 'show_mobile'
                                                                | 'show_job_title'
                                                                | 'show_department'
                                                                | 'show_cost_centre'
                                                                | 'show_location',
                                                                string,
                                                                string | null | undefined,
                                                            ][]
                                                        ).map(
                                                            ([
                                                                key,
                                                                label,
                                                                val,
                                                            ]) =>
                                                                cb[key] &&
                                                                caller &&
                                                                (val ||
                                                                    cb.show_empty) && (
                                                                    <Field
                                                                        key={
                                                                            key
                                                                        }
                                                                        label={
                                                                            label
                                                                        }
                                                                    >
                                                                        <div className="flex h-7 items-center truncate px-1 text-[13px] text-gray-700 dark:text-slate-300">
                                                                            {val ||
                                                                                '—'}
                                                                        </div>
                                                                    </Field>
                                                                ),
                                                        )}
                                                    </>
                                                ) : (
                                                    <>
                                                        <Field
                                                            label={t('Requester name')}
                                                            required
                                                            missing={
                                                                !d.caller_name
                                                            }
                                                            error={
                                                                err.caller_id
                                                            }
                                                        >
                                                            <input
                                                                className={cn(
                                                                    input,
                                                                    !d.caller_name &&
                                                                        'border-red-400 bg-red-50 dark:bg-red-950/30',
                                                                )}
                                                                value={
                                                                    d.caller_name ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    form.setData(
                                                                        'caller_name',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </Field>
                                                        <Field label={t('Phone number')}>
                                                            <input
                                                                className={
                                                                    input
                                                                }
                                                                value={
                                                                    d.caller_phone ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    form.setData(
                                                                        'caller_phone',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </Field>
                                                        <Field
                                                            label={t('Email')}
                                                            error={
                                                                err.caller_email
                                                            }
                                                        >
                                                            <input
                                                                className={
                                                                    input
                                                                }
                                                                type="email"
                                                                value={
                                                                    d.caller_email ??
                                                                    ''
                                                                }
                                                                onChange={(e) =>
                                                                    form.setData(
                                                                        'caller_email',
                                                                        e.target
                                                                            .value,
                                                                    )
                                                                }
                                                            />
                                                        </Field>
                                                    </>
                                                )}
                                            </div>
                                            <div className="flex flex-col items-center gap-1 pt-0.5">
                                                {showAvatars && (
                                                    <button
                                                        type="button"
                                                        tabIndex={-1}
                                                        disabled={!caller}
                                                        title={
                                                            caller
                                                                ? t('Open person card')
                                                                : undefined
                                                        }
                                                        onClick={() =>
                                                            caller &&
                                                            window.dispatchEvent(
                                                                new CustomEvent(
                                                                    'tf:open',
                                                                    {
                                                                        detail: `/personen/${caller.id}`,
                                                                    },
                                                                ),
                                                            )
                                                        }
                                                        className={cn(
                                                            'flex size-[72px] items-center justify-center rounded-full text-xl font-semibold',
                                                            caller
                                                                ? 'bg-primary text-white hover:bg-brand-strong'
                                                                : 'bg-gray-200 text-gray-400 dark:bg-slate-700',
                                                        )}
                                                    >
                                                        {caller ? (
                                                            initials(
                                                                caller.name,
                                                            )
                                                        ) : (
                                                            <UserCheck className="size-8" />
                                                        )}
                                                    </button>
                                                )}
                                                <DropdownMenu>
                                                    <DropdownMenuTrigger
                                                        asChild
                                                    >
                                                        <button
                                                            type="button"
                                                            tabIndex={-1}
                                                            className="rounded p-0.5 text-gray-500 hover:bg-gray-100 dark:hover:bg-slate-800"
                                                            title={t('More')}
                                                        >
                                                            <MoreHorizontal className="size-4" />
                                                        </button>
                                                    </DropdownMenuTrigger>
                                                    <DropdownMenuContent align="end">
                                                        {caller && (
                                                            <DropdownMenuItem
                                                                onSelect={() =>
                                                                    window.dispatchEvent(
                                                                        new CustomEvent(
                                                                            'tf:open',
                                                                            {
                                                                                detail: `/personen/${caller.id}`,
                                                                            },
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                {t('Open person')}
                                                            </DropdownMenuItem>
                                                        )}
                                                        {!isNew &&
                                                            ticket?.can_mail && (
                                                                <>
                                                                    {ticket.confirmation_action_id && (
                                                                        <DropdownMenuItem
                                                                            onSelect={() =>
                                                                                openMail(
                                                                                    ticket.confirmation_action_id ??
                                                                                        undefined,
                                                                                )
                                                                            }
                                                                        >
                                                                            {t('Mail ticket confirmation')}
                                                                        </DropdownMenuItem>
                                                                    )}
                                                                    <DropdownMenuItem
                                                                        onSelect={() =>
                                                                            openMail()
                                                                        }
                                                                    >
                                                                        {t('Mail to customer')}
                                                                    </DropdownMenuItem>
                                                                    <DropdownMenuSeparator />
                                                                </>
                                                            )}
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                window.dispatchEvent(
                                                                    new CustomEvent(
                                                                        'tf:open',
                                                                        {
                                                                            detail: '/personen/nieuw',
                                                                        },
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            {t('New person')}
                                                        </DropdownMenuItem>
                                                        {unregistered &&
                                                            ticket &&
                                                            !readOnly &&
                                                            !values.caller_id &&
                                                            (values.caller_name ||
                                                                values.caller_email) && (
                                                                <DropdownMenuItem
                                                                    onSelect={() =>
                                                                        router.post(
                                                                            `/meldingen/${ticket.id}/aanmelder-registreren`,
                                                                            {},
                                                                            {
                                                                                preserveScroll: true,
                                                                                onSuccess:
                                                                                    () =>
                                                                                        setUnregistered(
                                                                                            false,
                                                                                        ),
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    {t('Make registered requester')}
                                                                </DropdownMenuItem>
                                                            )}
                                                        {(cb.allow_unregistered !==
                                                            false ||
                                                            unregistered) && (
                                                            <DropdownMenuItem
                                                                onSelect={() => {
                                                                    setUnregistered(
                                                                        !unregistered,
                                                                    );
                                                                    pickCaller(
                                                                        null,
                                                                    );
                                                                    form.setData(
                                                                        {
                                                                            ...d,
                                                                            caller_id:
                                                                                null,
                                                                            caller_name:
                                                                                null,
                                                                            caller_email:
                                                                                null,
                                                                            caller_phone:
                                                                                null,
                                                                        },
                                                                    );
                                                                }}
                                                            >
                                                                {unregistered
                                                                    ? t('Registered requester')
                                                                    : t('Unregistered requester')}
                                                            </DropdownMenuItem>
                                                        )}
                                                    </DropdownMenuContent>
                                                </DropdownMenu>
                                            </div>
                                        </div>
                                    </Section>

                                    {(ticket?.problem ??
                                        (!ticket && pendingProblem)) && (
                                        <ProblemBlock
                                            problem={
                                                (ticket?.problem ??
                                                    pendingProblem)!
                                            }
                                            canWrite={!readOnly}
                                            onUseWorkaround={(html) =>
                                                // Workaround als actie, zichtbaar voor de aanmelder
                                                form.setData(
                                                    (v: typeof form.data) => ({
                                                        ...v,
                                                        action: html,
                                                        action_internal: false,
                                                    }),
                                                )
                                            }
                                        />
                                    )}
                                    <Section
                                        title={t('Ticket details')}
                                        extra={
                                            <SolutionsLamp
                                                category={d.category_id}
                                                subcategory={d.subcategory_id}
                                                line={line}
                                                disabled={readOnly}
                                                onApply={applySolution}
                                            />
                                        }
                                        open={open.details}
                                        onToggle={() =>
                                            setOpen({
                                                ...open,
                                                details: !open.details,
                                            })
                                        }
                                        summary={
                                            <Summary
                                                rows={[
                                                    // Zelfde volgorde als uitgeklapt
                                                    [
                                                        t('Entry type'),
                                                        options.entry_types.find(
                                                            (o) =>
                                                                o.value ===
                                                                d.entry_type_id,
                                                        )?.label,
                                                    ],
                                                    [
                                                        t('Ticket type'),
                                                        options.ticket_types.find(
                                                            (o) =>
                                                                o.value ===
                                                                d.ticket_type_id,
                                                        )?.label,
                                                    ],
                                                    [
                                                        t('Category'),
                                                        category?.label,
                                                    ],
                                                    [
                                                        t('Subcategory'),
                                                        category?.children.find(
                                                            (c) =>
                                                                c.value ===
                                                                d.subcategory_id,
                                                        )?.label,
                                                    ],
                                                    [
                                                        t('External number'),
                                                        d.external_number,
                                                    ],
                                                ]}
                                                keep={[
                                                    t('Ticket type'),
                                                    t('Category'),
                                                ]}
                                            />
                                        }
                                    >
                                        <Field
                                            label={t('Brief description')}
                                            required
                                            missing={!d.subject}
                                            error={err.subject}
                                        >
                                            <input
                                                className={cn(
                                                    input,
                                                    !d.subject &&
                                                        'border-red-400 bg-red-50 dark:bg-red-950/30',
                                                )}
                                                value={d.subject}
                                                maxLength={200}
                                                autoFocus={
                                                    isNew && !!values.caller_id
                                                }
                                                onChange={(e) =>
                                                    form.setData(
                                                        'subject',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field label={t('Entry type')}>
                                            <Select
                                                value={d.entry_type_id}
                                                options={options.entry_types}
                                                onChange={(v) =>
                                                    form.setData(
                                                        'entry_type_id',
                                                        v,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label={t('Ticket type')}
                                            required
                                            missing={!d.ticket_type_id}
                                            error={err.ticket_type_id}
                                        >
                                            <Select
                                                value={d.ticket_type_id}
                                                options={options.ticket_types}
                                                invalid={!d.ticket_type_id}
                                                onChange={(v) =>
                                                    form.setData(
                                                        'ticket_type_id',
                                                        v,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label={t('Category')}
                                            required
                                            missing={!d.category_id}
                                            error={err.category_id}
                                        >
                                            <Select
                                                value={d.category_id}
                                                options={options.categories}
                                                invalid={!d.category_id}
                                                onChange={(v) =>
                                                    chooseCategory(v, null)
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label={t('Subcategory')}
                                            error={err.subcategory_id}
                                        >
                                            <Select
                                                value={d.subcategory_id}
                                                options={
                                                    category?.children ??
                                                    allSubcategories
                                                }
                                                onChange={(v) =>
                                                    chooseCategory(
                                                        category
                                                            ? d.category_id
                                                            : (allSubcategories.find(
                                                                  (sc) =>
                                                                      sc.value ===
                                                                      v,
                                                              )?.parent ??
                                                                  null),
                                                        v,
                                                    )
                                                }
                                            />
                                        </Field>
                                        {settings.show_external_number && (
                                            <Field label={t('External number')}>
                                                <input
                                                    className={input}
                                                    value={
                                                        d.external_number ?? ''
                                                    }
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'external_number',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            </Field>
                                        )}
                                        {/* Aanbevolen (sub)categorie op basis van steekwoorden: vaste kleine regel, verspringt niet */}
                                        {!readOnly && (
                                            <div className="grid h-5 gap-x-3 sm:grid-cols-[130px_minmax(0,1fr)]">
                                                <span />
                                                {showSuggestion &&
                                                    suggestion && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                chooseCategory(
                                                                    suggestion.category_id,
                                                                    suggestion.subcategory_id,
                                                                )
                                                            }
                                                            title={t(
                                                                'Recommended based on the keyword ":keyword". Click to apply.',
                                                                {
                                                                    keyword:
                                                                        suggestion.keyword,
                                                                },
                                                            )}
                                                            className="inline-flex max-w-full items-center gap-1 justify-self-start text-[12px] font-medium text-primary hover:underline"
                                                        >
                                                            <Lightbulb className="size-3 shrink-0" />
                                                            <span className="truncate">
                                                                {
                                                                    suggestedCat?.label
                                                                }
                                                                {suggestedSub &&
                                                                    ` › ${suggestedSub.label}`}
                                                            </span>
                                                        </button>
                                                    )}
                                            </div>
                                        )}
                                    </Section>

                                    {
                                        <Section
                                            title={t('Object/location')}
                                            open={open.object}
                                            onToggle={() =>
                                                setOpen({
                                                    ...open,
                                                    object: !open.object,
                                                })
                                            }
                                            summary={
                                                <Summary
                                                    rows={[
                                                        [
                                                            t('Object'),
                                                            objectLabel
                                                                ? [
                                                                      objectLabel.number,
                                                                      [
                                                                          objectLabel.type,
                                                                          objectLabel.summary,
                                                                      ]
                                                                          .filter(
                                                                              Boolean,
                                                                          )
                                                                          .join(
                                                                              ' · ',
                                                                          ),
                                                                  ]
                                                                      .filter(
                                                                          Boolean,
                                                                      )
                                                                      .join(
                                                                          ' – ',
                                                                      )
                                                                : null,
                                                        ],
                                                        [
                                                            t('Site'),
                                                            locationLabel?.label,
                                                        ],
                                                    ]}
                                                    keep={['Object']}
                                                />
                                            }
                                        >
                                            {canAssets && (
                                                <Field label={t('Object')}>
                                                    <ObjectPicker
                                                        value={objectLabel}
                                                        callerId={d.caller_id}
                                                        disabled={readOnly}
                                                        allowFree
                                                        onChange={(o) => {
                                                            setObjectLabel(o);
                                                            form.setData(
                                                                (
                                                                    v: typeof form.data,
                                                                ) => ({
                                                                    ...v,
                                                                    asset_id:
                                                                        o?.free
                                                                            ? null
                                                                            : (o?.id ??
                                                                              null),
                                                                    object_value_id:
                                                                        o?.free
                                                                            ? o.id
                                                                            : null,
                                                                }),
                                                            );
                                                        }}
                                                    />
                                                </Field>
                                            )}
                                            {ticket?.contracts && (
                                                <Field label={t('Contract')}>
                                                    <ContractLinks
                                                        base={`/meldingen/${ticket.id}`}
                                                        data={ticket.contracts}
                                                        canWrite={!readOnly}
                                                    />
                                                </Field>
                                            )}
                                            <Field label={t('Site')}>
                                                <RelationSelect
                                                    resource="vestigingen"
                                                    value={locationLabel}
                                                    disabled={readOnly}
                                                    onChange={(o) => {
                                                        setLocationLabel(o);
                                                        form.setData(
                                                            (
                                                                v: typeof form.data,
                                                            ) => ({
                                                                ...v,
                                                                location_id:
                                                                    o?.id ??
                                                                    null,
                                                            }),
                                                        );
                                                    }}
                                                />
                                            </Field>
                                        </Section>
                                    }

                                    <Section
                                        title={t('Planning')}
                                        open={open.planning}
                                        onToggle={() =>
                                            setOpen({
                                                ...open,
                                                planning: !open.planning,
                                            })
                                        }
                                        summary={
                                            <Summary
                                                rows={[
                                                    // Zelfde volgorde als uitgeklapt
                                                    [
                                                        t('Impact'),
                                                        options.impacts?.find(
                                                            (o) =>
                                                                o.value ===
                                                                d.impact_id,
                                                        )?.label,
                                                    ],
                                                    [
                                                        t('Urgency'),
                                                        options.urgencies?.find(
                                                            (o) =>
                                                                o.value ===
                                                                d.urgency_id,
                                                        )?.label,
                                                    ],
                                                    [
                                                        t('Priority'),
                                                        priority?.label,
                                                    ],
                                                    [
                                                        t('Duration'),
                                                        options.durations?.find(
                                                            (o) =>
                                                                o.value ===
                                                                d.duration_id,
                                                        )?.label,
                                                    ],
                                                    [
                                                        t('Target date'),
                                                        d.deadline_at
                                                            ? fmt(d.deadline_at)
                                                            : null,
                                                        !d.completed &&
                                                            !!d.deadline_at &&
                                                            new Date(
                                                                d.deadline_at,
                                                            ) < new Date(),
                                                    ],
                                                ]}
                                                keep={[
                                                    t('Priority'),
                                                    t('Target date'),
                                                ]}
                                            />
                                        }
                                    >
                                        <Field
                                            label={t('Impact')}
                                            required
                                            missing={!d.impact_id}
                                            error={err.impact_id}
                                        >
                                            <Select
                                                value={d.impact_id}
                                                options={options.impacts}
                                                invalid={!d.impact_id}
                                                onChange={(v) =>
                                                    setPlanning({
                                                        impact_id: v,
                                                    })
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label={t('Urgency')}
                                            required
                                            missing={!d.urgency_id}
                                            error={err.urgency_id}
                                        >
                                            <Select
                                                value={d.urgency_id}
                                                options={options.urgencies}
                                                invalid={!d.urgency_id}
                                                onChange={(v) =>
                                                    setPlanning({
                                                        urgency_id: v,
                                                    })
                                                }
                                            />
                                        </Field>
                                        <Field label={t('Priority')}>
                                            <div className="flex items-center gap-2">
                                                {/* Altijd een bolletje (leeg als er geen prioriteit/kleur is), zodat het veld even breed blijft */}
                                                <span
                                                    className={cn(
                                                        'size-3 shrink-0 rounded-full',
                                                        !priority?.meta
                                                            ?.color &&
                                                            'border-[1.5px] border-gray-400 dark:border-slate-500',
                                                    )}
                                                    style={{
                                                        backgroundColor:
                                                            (priority?.meta
                                                                ?.color as string) ??
                                                            'transparent',
                                                    }}
                                                />
                                                <Select
                                                    value={d.priority_id}
                                                    options={options.priorities}
                                                    onChange={(v) =>
                                                        setPlanning({
                                                            priority_id: v,
                                                        })
                                                    }
                                                />
                                            </div>
                                        </Field>
                                        <Field label={t('Duration')}>
                                            <Select
                                                value={d.duration_id}
                                                options={options.durations}
                                                onChange={(v) =>
                                                    setPlanning({
                                                        duration_id: v,
                                                    })
                                                }
                                            />
                                        </Field>
                                        <Field label={t('Target date')}>
                                            <DateTimeInput
                                                value={d.deadline_at ?? ''}
                                                invalid={!!ticket?.overdue}
                                                onChange={(v) =>
                                                    form.setData({
                                                        ...d,
                                                        deadline_at: v || null,
                                                        deadline_manual: true,
                                                    })
                                                }
                                            />
                                        </Field>
                                    </Section>

                                    <Section
                                        title={t('Handling')}
                                        open={open.handling}
                                        onToggle={() =>
                                            setOpen({
                                                ...open,
                                                handling: !open.handling,
                                            })
                                        }
                                        summary={
                                            <Summary
                                                rows={[
                                                    [
                                                        t('Operator group'),
                                                        group?.label,
                                                    ],
                                                    [
                                                        t('Operator'),
                                                        operators.find(
                                                            (o) =>
                                                                o.value ===
                                                                d.operator_id,
                                                        )?.label,
                                                    ],
                                                    [
                                                        t('Status'),
                                                        options.statuses.find(
                                                            (o) =>
                                                                o.value ===
                                                                d.status_id,
                                                        )?.label,
                                                    ],
                                                ]}
                                                keep={[
                                                    t('Operator group'),
                                                    t('Operator'),
                                                    t('Status'),
                                                ]}
                                            />
                                        }
                                    >
                                        {escalationPending &&
                                            (line === 2
                                                ? settings.escalation_reason
                                                : settings.deescalation_reason) && (
                                                <Field
                                                    label={
                                                        line === 2
                                                            ? t('Escalation reason')
                                                            : t('De-escalation reason')
                                                    }
                                                    required
                                                    missing={
                                                        !d.escalation_reason
                                                    }
                                                    error={
                                                        err.escalation_reason
                                                    }
                                                >
                                                    <OptionComplete
                                                        value={(() => {
                                                            const list =
                                                                (line === 2
                                                                    ? options.escalation_reasons
                                                                    : options.deescalation_reasons) ??
                                                                [];
                                                            const i =
                                                                list.indexOf(
                                                                    d.escalation_reason ??
                                                                        '',
                                                                );
                                                            return i >= 0
                                                                ? i + 1
                                                                : null;
                                                        })()}
                                                        options={(
                                                            (line === 2
                                                                ? options.escalation_reasons
                                                                : options.deescalation_reasons) ??
                                                            []
                                                        ).map(
                                                            (
                                                                r: string,
                                                                i: number,
                                                            ) => ({
                                                                value: i + 1,
                                                                label: r,
                                                            }),
                                                        )}
                                                        invalid={
                                                            !d.escalation_reason
                                                        }
                                                        onChange={(v) => {
                                                            const list =
                                                                (line === 2
                                                                    ? options.escalation_reasons
                                                                    : options.deescalation_reasons) ??
                                                                [];
                                                            form.setData(
                                                                'escalation_reason',
                                                                v
                                                                    ? list[
                                                                          v - 1
                                                                      ]
                                                                    : null,
                                                            );
                                                        }}
                                                    />
                                                </Field>
                                            )}
                                        <Field
                                            label={t('Operator group')}
                                            required={line === 2}
                                            missing={!d.operator_group_id}
                                            error={err.operator_group_id}
                                        >
                                            <div className="flex items-center gap-1">
                                                <div className="min-w-0 flex-1">
                                                    <Select
                                                        value={
                                                            d.operator_group_id
                                                        }
                                                        options={groupsForLine}
                                                        invalid={
                                                            line === 2 &&
                                                            !d.operator_group_id
                                                        }
                                                        onChange={(v) => {
                                                            const g =
                                                                options.groups.find(
                                                                    (x) =>
                                                                        x.value ===
                                                                        v,
                                                                );
                                                            form.setData({
                                                                ...d,
                                                                operator_group_id:
                                                                    v,
                                                                operator_id:
                                                                    g?.operators.some(
                                                                        (o) =>
                                                                            o.value ===
                                                                            d.operator_id,
                                                                    )
                                                                        ? d.operator_id
                                                                        : null,
                                                            });
                                                        }}
                                                    />
                                                </div>
                                                <PickMenu
                                                    kinds={['group', 'user']}
                                                    groups={groupsForLine}
                                                    mailUserId={d.operator_id}
                                                    composeUrl={
                                                        ticket
                                                            ? (u) =>
                                                                  `/meldingen/${ticket.id}/mail/opstellen?behandelaar=${u}`
                                                            : undefined
                                                    }
                                                    disabled={readOnly}
                                                    onPick={(p) => {
                                                        const r = applyPick(
                                                            p,
                                                            groupsForLine,
                                                            {
                                                                group: d.operator_group_id,
                                                                operator:
                                                                    d.operator_id,
                                                            },
                                                        );
                                                        form.setData({
                                                            ...d,
                                                            operator_group_id:
                                                                r.group,
                                                            operator_id:
                                                                r.operator,
                                                        });
                                                    }}
                                                />
                                            </div>
                                        </Field>
                                        <Field
                                            label={t('Operator')}
                                            error={err.operator_id}
                                        >
                                            <div className="flex gap-1.5">
                                                <Select
                                                    value={d.operator_id}
                                                    options={operators}
                                                    disabled={!group}
                                                    empty={
                                                        group
                                                            ? t('— (everyone in the group)')
                                                            : t('Choose a group first')
                                                    }
                                                    onChange={(v) =>
                                                        form.setData(
                                                            'operator_id',
                                                            v,
                                                        )
                                                    }
                                                />
                                                <Button
                                                    type="button"
                                                    tabIndex={-1}
                                                    variant="outline"
                                                    size="sm"
                                                    className="h-7 shrink-0"
                                                    title={t('Assign to me')}
                                                    disabled={
                                                        !operators.some(
                                                            (o) =>
                                                                o.value ===
                                                                me.id,
                                                        )
                                                    }
                                                    onClick={() =>
                                                        form.setData(
                                                            'operator_id',
                                                            me.id,
                                                        )
                                                    }
                                                >
                                                    <UserCheck />
                                                </Button>
                                                <PickMenu
                                                    kinds={['user', 'group']}
                                                    groups={groupsForLine}
                                                    mailUserId={d.operator_id}
                                                    composeUrl={
                                                        ticket
                                                            ? (u) =>
                                                                  `/meldingen/${ticket.id}/mail/opstellen?behandelaar=${u}`
                                                            : undefined
                                                    }
                                                    disabled={readOnly}
                                                    onPick={(p) => {
                                                        const r = applyPick(
                                                            p,
                                                            groupsForLine,
                                                            {
                                                                group: d.operator_group_id,
                                                                operator:
                                                                    d.operator_id,
                                                            },
                                                        );
                                                        form.setData({
                                                            ...d,
                                                            operator_group_id:
                                                                r.group,
                                                            operator_id:
                                                                r.operator,
                                                        });
                                                    }}
                                                />
                                            </div>
                                        </Field>
                                        {((options.suppliers?.length ?? 0) >
                                            0 ||
                                            !!d.supplier_id) && (
                                            <Field
                                                label={t('Supplier')}
                                                error={
                                                    (
                                                        err as Record<
                                                            string,
                                                            string | undefined
                                                        >
                                                    ).supplier_id
                                                }
                                            >
                                                <div className="flex gap-1.5">
                                                    <Select
                                                        value={
                                                            d.supplier_id ??
                                                            null
                                                        }
                                                        options={
                                                            options.suppliers ??
                                                            []
                                                        }
                                                        empty="—"
                                                        onChange={(v) =>
                                                            form.setData(
                                                                'supplier_id',
                                                                v,
                                                            )
                                                        }
                                                    />
                                                    <SupplierMenu
                                                        value={
                                                            d.supplier_id ??
                                                            null
                                                        }
                                                        disabled={readOnly}
                                                        onPick={(id) =>
                                                            form.setData(
                                                                'supplier_id',
                                                                id,
                                                            )
                                                        }
                                                    />
                                                </div>
                                            </Field>
                                        )}
                                        <Field label={t('Status')}>
                                            <div className="flex items-center gap-1">
                                                <div className="min-w-0 flex-1">
                                                    <Select
                                                        value={d.status_id}
                                                        options={
                                                            options.statuses
                                                        }
                                                        onChange={(v) => {
                                                            const completes =
                                                                !!options.statuses.find(
                                                                    (o) =>
                                                                        o.value ===
                                                                        v,
                                                                )?.meta
                                                                    ?.completes;
                                                            form.setData({
                                                                ...d,
                                                                status_id: v,
                                                                completed:
                                                                    completes
                                                                        ? true
                                                                        : d.completed &&
                                                                            !completes
                                                                          ? false
                                                                          : d.completed,
                                                                closed: completes
                                                                    ? d.closed
                                                                    : false,
                                                            });
                                                        }}
                                                    />
                                                </div>
                                                {!isNew && ticket?.can_mail && (
                                                    <MailActionsMenu
                                                        ticketId={ticket.id}
                                                    />
                                                )}
                                            </div>
                                        </Field>
                                        <Field label={t('Resolved')}>
                                            <label className="flex h-7 items-center gap-2 text-[13px]">
                                                <Checkbox
                                                    checked={!!d.completed}
                                                    onCheckedChange={(v) => {
                                                        const done = v === true;
                                                        const doneStatus =
                                                            options.statuses.find(
                                                                (o) =>
                                                                    o.meta
                                                                        ?.completes,
                                                            )?.value;
                                                        const busyStatus =
                                                            options.statuses.find(
                                                                (o) =>
                                                                    o.label ===
                                                                    'In behandeling',
                                                            )?.value ??
                                                            options.statuses.find(
                                                                (o) =>
                                                                    !o.meta
                                                                        ?.completes,
                                                            )?.value;
                                                        const currentCompletes =
                                                            !!options.statuses.find(
                                                                (o) =>
                                                                    o.value ===
                                                                    d.status_id,
                                                            )?.meta?.completes;
                                                        form.setData({
                                                            ...d,
                                                            completed: done,
                                                            closed: done
                                                                ? d.closed
                                                                : false,
                                                            status_id: done
                                                                ? (doneStatus ??
                                                                  d.status_id)
                                                                : currentCompletes
                                                                  ? busyStatus
                                                                  : d.status_id,
                                                        });
                                                    }}
                                                />
                                                {ticket?.completed_at && (
                                                    <span className="text-gray-500">
                                                        {ticket.completed_at}
                                                    </span>
                                                )}
                                            </label>
                                        </Field>
                                        {!isPartial && (
                                            <Field
                                                label={t('Closed')}
                                                error={err.closed}
                                            >
                                                <label className="flex h-7 items-center gap-2 text-[13px]">
                                                    <Checkbox
                                                        disabled={!can.close}
                                                        checked={!!d.closed}
                                                        onCheckedChange={(v) =>
                                                            form.setData({
                                                                ...d,
                                                                closed:
                                                                    v === true,
                                                                completed:
                                                                    v === true
                                                                        ? true
                                                                        : d.completed,
                                                            })
                                                        }
                                                    />
                                                    {!can.close && (
                                                        <Lock className="size-3.5 text-gray-400" />
                                                    )}
                                                    {ticket?.closed_at && (
                                                        <span className="text-gray-500">
                                                            {ticket.closed_at}
                                                        </span>
                                                    )}
                                                </label>
                                            </Field>
                                        )}
                                        {d.closed && (
                                            <Field label={t('Closure code')}>
                                                <Select
                                                    value={d.closure_code_id}
                                                    options={
                                                        options.closure_codes
                                                    }
                                                    onChange={(v) =>
                                                        form.setData(
                                                            'closure_code_id',
                                                            v,
                                                        )
                                                    }
                                                />
                                            </Field>
                                        )}
                                    </Section>
                                    {ticket?.feedback && (
                                        <Section
                                            title={t('Feedback')}
                                            open={open.feedback}
                                            onToggle={() =>
                                                setOpen((o) => ({
                                                    ...o,
                                                    feedback: !o.feedback,
                                                }))
                                            }
                                            summary={
                                                <FeedbackStars
                                                    value={
                                                        ticket.feedback.rating
                                                    }
                                                />
                                            }
                                        >
                                            <div className="space-y-1.5 px-1 py-1 text-[13px]">
                                                <FeedbackStars
                                                    value={
                                                        ticket.feedback.rating
                                                    }
                                                    withText
                                                />
                                                {ticket.feedback.comment && (
                                                    <p className="rounded bg-gray-50 px-2 py-1.5 whitespace-pre-wrap dark:bg-slate-800">
                                                        {
                                                            ticket.feedback
                                                                .comment
                                                        }
                                                    </p>
                                                )}
                                                <p className="text-gray-500">
                                                    {ticket.feedback.operator
                                                        ? t(
                                                              'Given on :date · for :operator',
                                                              {
                                                                  date: ticket
                                                                      .feedback
                                                                      .at,
                                                                  operator:
                                                                      ticket
                                                                          .feedback
                                                                          .operator,
                                                              },
                                                          )
                                                        : t('Given on :date', {
                                                              date: ticket
                                                                  .feedback.at,
                                                          })}
                                                </p>
                                            </div>
                                        </Section>
                                    )}
                                </fieldset>

                                {/* ---------------- Rechts: verzoek bovenaan, dan nieuwe actie, dan acties (nieuwste eerst) ---------------- */}
                                <div className="min-w-0 space-y-3">
                                    {isNew ? (
                                        // Zelfde gekleurde ballon als het opgeslagen verzoek, al tijdens het typen
                                        <div
                                            className={cn(
                                                'tf-request tf-request-ticket rounded-md p-2',
                                                ((triedSave &&
                                                    requestMissing) ||
                                                    err.request) &&
                                                    'ring-2 ring-red-300',
                                            )}
                                        >
                                            <RichEditor
                                                value={d.request ?? ''}
                                                onChange={(html) =>
                                                    form.setData(
                                                        'request',
                                                        html,
                                                    )
                                                }
                                                placeholder={t('Request')}
                                                stampName={me.name}
                                                minHeight={170}
                                                onAttach={stageForNew}
                                            />
                                        </div>
                                    ) : (
                                        request && (
                                            <Vermelding
                                                item={request}
                                                ticketId={ticket.id}
                                                canWrite={can.write}
                                                timeRegistration={
                                                    settings.time_registration
                                                }
                                                onQuote={quote}
                                            />
                                        )
                                    )}

                                    {(!readOnly || !!ticket?.archived) && (
                                        <div
                                            // Gearchiveerd: actieveld wel zichtbaar, maar grijs en niet te gebruiken
                                            inert={readOnly}
                                            className={cn(
                                                'pt-3',
                                                readOnly &&
                                                    'tf-readonly-block select-none',
                                            )}
                                        >
                                            <label className="mb-1.5 flex items-center gap-2 text-[13px]">
                                                <Checkbox
                                                    checked={
                                                        !!d.action_internal
                                                    }
                                                    onCheckedChange={(v) =>
                                                        form.setData(
                                                            'action_internal',
                                                            v === true,
                                                        )
                                                    }
                                                />
                                                {t('Make invisible to requester')}
                                            </label>
                                            <RichEditor
                                                className={cn(
                                                    d.action_internal &&
                                                        'border-dashed border-gray-400 bg-gray-50 dark:bg-slate-800/40',
                                                    d.action_flagged &&
                                                        'bg-yellow-100 dark:bg-yellow-900/30',
                                                    (actionMissing ||
                                                        err.action) &&
                                                        'border-red-400 ring-2 ring-red-200',
                                                )}
                                                value={d.action ?? ''}
                                                onChange={(html) =>
                                                    form.setData('action', html)
                                                }
                                                placeholder={t('Action')}
                                                toolbarExtra={
                                                    <button
                                                        type="button"
                                                        title={
                                                            d.action_flagged
                                                                ? t('Remove highlight')
                                                                : t('Highlight (yellow)')
                                                        }
                                                        onMouseDown={(e) =>
                                                            e.preventDefault()
                                                        }
                                                        onClick={() =>
                                                            form.setData(
                                                                'action_flagged',
                                                                !d.action_flagged,
                                                            )
                                                        }
                                                        className={cn(
                                                            'rounded p-1 text-gray-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-slate-800',
                                                            d.action_flagged &&
                                                                'bg-yellow-300 text-yellow-900 hover:bg-yellow-300',
                                                        )}
                                                    >
                                                        <Flag className="size-4" />
                                                    </button>
                                                }
                                                stampName={me.name}
                                                minHeight={110}
                                                onAttach={
                                                    ticket
                                                        ? async (files) => {
                                                              const body =
                                                                  new FormData();
                                                              files.forEach(
                                                                  (f) =>
                                                                      body.append(
                                                                          'files[]',
                                                                          f,
                                                                      ),
                                                              );
                                                              body.append(
                                                                  'visible',
                                                                  d.action_internal
                                                                      ? '0'
                                                                      : '1',
                                                              );
                                                              const res =
                                                                  await fetch(
                                                                      `/meldingen/${ticket.id}/bijlagen`,
                                                                      {
                                                                          method: 'POST',
                                                                          body,
                                                                          headers:
                                                                              {
                                                                                  'X-TF-Rev':
                                                                                      String(
                                                                                          getCardRev(
                                                                                              `/meldingen/${ticket.id}`,
                                                                                          ) ??
                                                                                              '',
                                                                                      ),
                                                                                  Accept: 'application/json',
                                                                                  'X-XSRF-TOKEN':
                                                                                      decodeURIComponent(
                                                                                          document.cookie.match(
                                                                                              /XSRF-TOKEN=([^;]+)/,
                                                                                          )?.[1] ??
                                                                                              '',
                                                                                      ),
                                                                              },
                                                                      },
                                                                  );
                                                              if (!res.ok) {
                                                                  const msg =
                                                                      (
                                                                          await res
                                                                              .json()
                                                                              .catch(
                                                                                  () =>
                                                                                      null,
                                                                              )
                                                                      )
                                                                          ?.message ??
                                                                      t('Upload failed.');
                                                                  await ask({
                                                                      title: t('Upload failed'),
                                                                      message:
                                                                          msg,
                                                                      notice: true,
                                                                  });
                                                                  return [];
                                                              }
                                                              const newRev =
                                                                  res.headers.get(
                                                                      'X-TF-Rev-New',
                                                                  );
                                                              if (newRev)
                                                                  setCardRev(
                                                                      `/meldingen/${ticket.id}`,
                                                                      Number(
                                                                          newRev,
                                                                      ),
                                                                  );
                                                              router.reload({
                                                                  only: [
                                                                      'ticket',
                                                                  ],
                                                              });
                                                              return res.json();
                                                          }
                                                        : stageForNew
                                                }
                                            />
                                            {settings.time_registration && (
                                                <label className="mt-1.5 flex items-center gap-1.5 text-[12px] text-gray-600 dark:text-slate-400">
                                                    <Clock className="size-3.5" />{' '}
                                                    {t('Time spent')}
                                                    <input
                                                        type="number"
                                                        min={0}
                                                        className="h-6 w-16 rounded border border-gray-300 bg-white px-1 dark:border-slate-700 dark:bg-slate-900"
                                                        value={
                                                            d.time_spent ?? ''
                                                        }
                                                        onChange={(e) =>
                                                            form.setData(
                                                                'time_spent',
                                                                e.target.value
                                                                    ? Number(
                                                                          e
                                                                              .target
                                                                              .value,
                                                                      )
                                                                    : null,
                                                            )
                                                        }
                                                    />{' '}
                                                    {t('min')}
                                                </label>
                                            )}
                                        </div>
                                    )}

                                    {ticket && (
                                        <ol className="mt-4 border-t border-gray-300 dark:border-slate-600">
                                            {actions.map((a) =>
                                                a.type === 'system' ? (
                                                    <li
                                                        key={a.id}
                                                        className="flex items-center gap-2 border-b border-gray-300 px-2 py-1.5 text-[11px] text-gray-500 dark:border-slate-600"
                                                    >
                                                        <span>
                                                            <LinkedText
                                                                text={a.body.replace(
                                                                    /<[^>]+>/g,
                                                                    '',
                                                                )}
                                                            />
                                                            {a.author
                                                                ? ` ${t('by :author', { author: a.author })}`
                                                                : ''}{' '}
                                                            · {a.created_at}
                                                        </span>
                                                    </li>
                                                ) : (
                                                    <Fragment key={a.id}>
                                                        <li className="border-b border-gray-300 dark:border-slate-600">
                                                            <Vermelding
                                                                item={a}
                                                                ticketId={
                                                                    ticket.id
                                                                }
                                                                canWrite={
                                                                    can.write
                                                                }
                                                                timeRegistration={
                                                                    settings.time_registration
                                                                }
                                                                onQuote={quote}
                                                            />
                                                        </li>
                                                        {/* Originele e-mail van deze reactie (volledige mail met het gesprek) */}
                                                        <RequestFiles
                                                            canWrite={can.write}
                                                            onQuote={(f) =>
                                                                form.setData(
                                                                    'action',
                                                                    `${d.action ?? ''}<blockquote><p><strong>${t('Attachment')} – ${f.at}</strong></p><p><a href="/bijlagen/${f.id}">${f.name.replace(/[<>&"]/g, '')}</a></p></blockquote><p></p>`,
                                                                )
                                                            }
                                                            caller={
                                                                a.author ?? null
                                                            }
                                                            files={ticket.attachments.filter(
                                                                (f) =>
                                                                    showSystem &&
                                                                    f.action_id ===
                                                                        a.id,
                                                            )}
                                                        />
                                                    </Fragment>
                                                ),
                                            )}
                                            <RequestFiles
                                                canWrite={can.write}
                                                onQuote={(f) =>
                                                    form.setData(
                                                        'action',
                                                        `${d.action ?? ''}<blockquote><p><strong>${t('Attachment')} – ${f.at}</strong></p><p><a href="/bijlagen/${f.id}">${f.name.replace(/[<>&"]/g, '')}</a></p></blockquote><p></p>`,
                                                    )
                                                }
                                                caller={
                                                    caller?.name ??
                                                    (d.caller_name || null)
                                                }
                                                files={ticket.attachments.filter(
                                                    (f) =>
                                                        !f.action_id &&
                                                        (f.with_request ||
                                                            (f.is_original &&
                                                                showSystem)),
                                                )}
                                            />
                                        </ol>
                                    )}
                                </div>
                            </div>
                        )}

                        {tab === 'deelmeldingen' && ticket && (
                            <PartialsTab
                                ticketId={ticket.id}
                                rows={ticket.partials}
                                canCreate={can.write}
                                onCreate={() => setNewOpen(true)}
                            />
                        )}
                        {tab === 'object' && objectId && (
                            <ObjectInfoTab assetId={objectId} />
                        )}
                        {tab === 'informatie' && ticket?.info && (
                            <InfoTab
                                info={ticket.info}
                                reportedAt={d.reported_at}
                                majorId={d.major_ticket_id}
                                canWrite={!readOnly}
                                reportedEditable={
                                    !!settings.reported_at_editable
                                }
                                onReportedAt={(v) =>
                                    form.setData('reported_at', v)
                                }
                                onMajor={(v) =>
                                    form.setData('major_ticket_id', v)
                                }
                                isMajor={!!d.is_major}
                                majorCheckbox={
                                    settings.major_incidents ? (
                                        <Checkbox
                                            checked={!!d.is_major}
                                            disabled={readOnly}
                                            onCheckedChange={(v) =>
                                                form.setData(
                                                    'is_major',
                                                    v === true,
                                                )
                                            }
                                        />
                                    ) : null
                                }
                                majorPublish={
                                    settings.major_incidents && d.is_major ? (
                                        <MajorPublishBlock
                                            published={!!d.major_published}
                                            organisations={majorOrgs}
                                            disabled={readOnly}
                                            onPublished={(v) =>
                                                form.setData(
                                                    'major_published',
                                                    v,
                                                )
                                            }
                                            onOrganisations={(v) => {
                                                setMajorOrgs(v);
                                                form.setData(
                                                    'major_organisation_ids',
                                                    v.map((o) => o.id),
                                                );
                                            }}
                                        />
                                    ) : null
                                }
                            />
                        )}

                        {tab === 'koppelingen' && !ticket && (
                            <PendingLinks
                                value={pendingLinks}
                                onChange={(v) => {
                                    setPendingLinks(v);
                                    form.setData((cur: typeof form.data) => ({
                                        ...cur,
                                        pending_links: Object.fromEntries(
                                            Object.entries(v).map(
                                                ([k, list]) => [
                                                    k,
                                                    (list ?? []).map(
                                                        (i) => i.id,
                                                    ),
                                                ],
                                            ),
                                        ),
                                    }));
                                }}
                                majors={options.majors ?? []}
                                majorId={
                                    (form.data.major_ticket_id as
                                        | number
                                        | null) ?? null
                                }
                                onMajor={(id) =>
                                    form.setData('major_ticket_id', id)
                                }
                                canPersons
                                canKnowledge={can.knowledge}
                            />
                        )}
                        {tab === 'koppelingen' && ticket && (
                            <LinksTab
                                ticketId={ticket.id}
                                persons={ticket.link_persons}
                                assets={ticket.link_assets}
                                knowledge={ticket.link_knowledge}
                                appointments={ticket.link_appointments}
                                canPlan={ticket.can_plan}
                                canWrite={can.write}
                                problem={
                                    ticket.can_problems
                                        ? ticket.problem
                                        : undefined
                                }
                                changes={
                                    ticket.can_changes
                                        ? ticket.link_changes
                                        : undefined
                                }
                                activities={ticket.link_activities}
                                canCreateProblem={ticket.can_create_problem}
                                canCreateChange={ticket.can_create_change}
                                onLinkProblem={() => setProblemLinkOpen(true)}
                                majorCount={ticket.linked.length}
                                majorPanel={
                                    isMajor ? (
                                        <LinkedTicketsTab
                                            majorId={ticket.id}
                                            rows={ticket.linked}
                                            canWrite={can.write}
                                            statuses={options.statuses}
                                            lastAction={
                                                [...ticket.timeline]
                                                    .reverse()
                                                    .find(
                                                        (a) =>
                                                            a.type === 'action',
                                                    )?.body ?? ''
                                            }
                                            wizardOpen={closeWizard}
                                            onWizardOpen={setCloseWizard}
                                        />
                                    ) : undefined
                                }
                            />
                        )}

                        {tab === 'bijlagen' && !ticket && (
                            <PendingFiles
                                files={pendingFiles}
                                onChange={setPendingFiles}
                            />
                        )}
                        {(tab === 'informatie' || tab === 'geschiedenis') &&
                            !ticket && (
                                <p className="p-6 text-[13px] text-gray-500">
                                    {tab === 'informatie'
                                        ? t(
                                              'The information (durations, escalation, time spent) appears once the ticket has been saved.',
                                          )
                                        : t(
                                              'No history yet: changes are tracked from the first save.',
                                          )}
                                </p>
                            )}
                        {tab === 'bijlagen' && ticket && (
                            <AttachmentsTab
                                ticketId={ticket.id}
                                rows={ticket.attachments}
                                emails={ticket.emails}
                                canWrite={can.write}
                            />
                        )}

                        {tab === 'geschiedenis' && ticket && (
                            <HistoryTable rows={ticket.history} />
                        )}

                        {/* Korte tabbladen (bv. Koppelingen → Wijzigingen): kennisitems en de regel Aangemaakt/Gewijzigd blijven onderin */}
                        <div className="flex-1" />
                        {/* Kennisitems: plakt onderin tijdens scrollen en stopt boven de regel Aangemaakt/Gewijzigd */}
                        {can.knowledge && !readOnly && (
                            <div className="pointer-events-none sticky bottom-4 z-30 mb-3 h-0">
                                <KnowledgePanel
                                    ticketId={ticket?.id ?? null}
                                    text={[
                                        d.subject,
                                        isNew ? d.request : request?.body,
                                        ...(ticket?.timeline ?? [])
                                            .filter((a) => a.type === 'action')
                                            .map((a) => a.body),
                                        d.action,
                                    ]
                                        .filter(Boolean)
                                        .join(' ')}
                                    onApply={(html) =>
                                        form.setData(
                                            'action',
                                            `${d.action ?? ''}${html}`,
                                        )
                                    }
                                />
                            </div>
                        )}

                        {ticket && (
                            <footer className="border-t border-gray-200 px-6 py-2 text-center text-xs text-gray-500 dark:border-slate-800">
                                {t(
                                    'Created on :created_at (:created_by) | Modified on :updated_at (:updated_by)',
                                    {
                                        created_at: ticket.created_at,
                                        created_by: ticket.created_by ?? '—',
                                        updated_at: ticket.updated_at,
                                        updated_by: ticket.updated_by ?? '—',
                                    },
                                )}
                            </footer>
                        )}
                    </div>
                </>
            </FieldRulesContext.Provider>
        </AutoLinksContext.Provider>
    );
}

type TicketInfoTab = {
    reported_at: string | null;
    triage_by: string | null;
    triage_at: string | null;
    realised_minutes: number;
    completed_minutes: number | null;
    time_spent_minutes: number;
    time_by_operator?: { label: string; minutes: number }[];
    time_by_reason?: { label: string; minutes: number }[];
    time_entries?: number;
    on_hold_minutes: number;
    deadline_met: boolean | null;
    escalated: boolean;
    escalated_at: string | null;
    escalation_reason: string | null;
    escalated_by: string | null;
    is_major: boolean;
    major: { id: number; label: string } | null;
    majors: Opt[];
};

/** Werkminuten als "u:mm". */
const hm = (min: number | null | undefined) =>
    min === null || min === undefined
        ? '—'
        : `${Math.floor(min / 60)}:${String(min % 60).padStart(2, '0')}`;

/** Tabblad Informatie: Melding · Totalen · Dienstgegevens · Escalatie · Major melding. */
function InfoTab({
    info,
    reportedAt,
    reportedEditable,
    majorId,
    canWrite,
    onReportedAt,
    onMajor,
    isMajor,
    majorCheckbox,
    majorPublish,
}: {
    info: TicketInfoTab;
    reportedAt: string | null;
    /** Instellingen → Meldingenbeheer: aanmelddatum is wijzigbaar */
    reportedEditable: boolean;
    majorId: number | null;
    canWrite: boolean;
    onReportedAt: (v: string) => void;
    onMajor: (v: number | null) => void;
    /** Vinkje Major melding (huidige waarde op de kaart, nog niet per se opgeslagen) */
    isMajor: boolean;
    /** Vinkje Major melding en publicatie (alleen als major meldingen aan staan) */
    majorCheckbox: React.ReactNode;
    majorPublish: React.ReactNode;
}) {
    const block =
        'rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900';
    const head =
        'border-b border-gray-200 px-4 py-2 text-sm font-bold dark:border-slate-700';
    const row = (label: string, value: React.ReactNode) => (
        <div className="grid grid-cols-[200px_minmax(0,1fr)] items-center gap-3 px-4 py-1.5 text-[13px]">
            <span className="text-gray-600 dark:text-slate-400">{label}</span>
            <span>{value}</span>
        </div>
    );
    return (
        <div className="grid gap-4 px-6 py-4 lg:grid-cols-2">
            <div className="space-y-4">
                <section className={block}>
                    <h3 className={head}>{t('Ticket')}</h3>
                    {row(
                        t('Report date'),
                        <DateTimeInput
                            value={reportedAt}
                            disabled={!canWrite || !reportedEditable}
                            onChange={onReportedAt}
                        />,
                    )}
                    {row(t('Triage by'), info.triage_by ?? '—')}
                    {row(t('Triage performed on'), info.triage_at ?? '—')}
                </section>
                <section className={block}>
                    <h3 className={head}>{t('Totals')}</h3>
                    {row(
                        t('Realised duration'),
                        <span className="tabular-nums">
                            {hm(info.realised_minutes)}
                        </span>,
                    )}
                    {row(
                        t('Duration until resolved'),
                        <span className="tabular-nums">
                            {hm(info.completed_minutes)}
                        </span>,
                    )}
                    {row(
                        t('Time on hold'),
                        <span className="tabular-nums">
                            {hm(info.on_hold_minutes)}
                        </span>,
                    )}
                    {row(
                        t('Registered time'),
                        <span className="tabular-nums">
                            {hm(info.time_spent_minutes)}
                        </span>,
                    )}
                    <p className="px-4 pb-2 text-[11px] text-gray-500">
                        {t(
                            'In working hours (Settings → Country and language), excluding time on hold.',
                        )}
                    </p>
                </section>
                {info.time_spent_minutes > 0 && (
                    <section className={block}>
                        <h3 className={head}>{t('Time spent')}</h3>
                        {row(
                            t('Total'),
                            <span className="font-semibold tabular-nums">
                                {hm(info.time_spent_minutes)}
                                <span className="ml-1 font-normal text-gray-500">
                                    (
                                    {tc(
                                        ':count registration|:count registrations',
                                        info.time_entries ?? 0,
                                    )}
                                    )
                                </span>
                            </span>,
                        )}
                        {(info.time_by_operator ?? []).map((r) =>
                            row(
                                r.label,
                                <span className="tabular-nums">
                                    {hm(r.minutes)}
                                </span>,
                            ),
                        )}
                        {(info.time_by_reason ?? []).length > 0 && (
                            <>
                                <p className="px-4 pt-2 text-[11px] font-semibold text-gray-500 uppercase">
                                    {t('Per reason')}
                                </p>
                                {(info.time_by_reason ?? []).map((r) =>
                                    row(
                                        r.label,
                                        <span className="tabular-nums">
                                            {hm(r.minutes)}
                                        </span>,
                                    ),
                                )}
                            </>
                        )}
                    </section>
                )}
                <section className={block}>
                    <h3 className={head}>{t('Service details')}</h3>
                    {row(
                        t('Target date met?'),
                        info.deadline_met === null ? (
                            t('Not yet known')
                        ) : info.deadline_met ? (
                            t('Yes')
                        ) : (
                            <span className="font-semibold text-red-600">
                                {t('No')}
                            </span>
                        ),
                    )}
                </section>
            </div>
            <div className="space-y-4">
                <section className={block}>
                    <h3 className={head}>{t('Escalation')}</h3>
                    {row(
                        t('Escalated'),
                        <Checkbox checked={info.escalated} disabled />,
                    )}
                    {row(t('Reason for escalation'), info.escalation_reason ?? '—')}
                    {row(
                        t('Operator (de-)escalating'),
                        info.escalated_by ?? '—',
                    )}
                    {row(t('Escalated on'), info.escalated_at ?? '—')}
                </section>
                <section className={block}>
                    <h3 className={head}>{t('Major incident')}</h3>
                    {majorCheckbox && row(t('Major incident'), majorCheckbox)}
                    {majorPublish && (
                        <div className="px-4 pt-1 pb-3">{majorPublish}</div>
                    )}
                    {isMajor
                        ? !majorCheckbox &&
                          row(
                              t('Major incident'),
                              t('This ticket is itself a major incident'),
                          )
                        : row(
                              t('Belongs to major incident'),
                              <div className="flex items-center gap-1">
                                  <div className="min-w-0 flex-1">
                                      <Select
                                          value={majorId}
                                          options={info.majors}
                                          disabled={!canWrite}
                                          empty={t('None')}
                                          onChange={onMajor}
                                      />
                                  </div>
                                  {majorId && (
                                      <button
                                          type="button"
                                          title={t('Open major incident')}
                                          onClick={() =>
                                              window.dispatchEvent(
                                                  new CustomEvent('tf:open', {
                                                      detail: `/meldingen/${majorId}`,
                                                  }),
                                              )
                                          }
                                          className="flex size-7 shrink-0 items-center justify-center rounded text-gray-500 hover:bg-gray-100 hover:text-primary dark:hover:bg-slate-800"
                                      >
                                          <ExternalLink className="size-4" />
                                      </button>
                                  )}
                              </div>,
                          )}
                </section>
            </div>
        </div>
    );
}

/** Eén vermelding (verzoek of actie) met markeren / bewerken / toevoegen / verwijderen, lange tekst inklapbaar. */
/** Bekende nummers in verzoek/acties (persoon, melding) → klikbaar. */
/** Systeemregel met aanklikbare nummers (koppelingen van deze melding). */
function LinkedText({ text }: { text: string }) {
    return (
        <SharedLinkedText text={text} links={useContext(AutoLinksContext)} />
    );
}

const AutoLinksContext = createContext<Record<string, string> | undefined>(
    undefined,
);

function Vermelding({
    item,
    ticketId,
    canWrite,
    timeRegistration,
    onQuote,
}: {
    item: TimelineItem;
    ticketId: number;
    canWrite: boolean;
    timeRegistration: boolean;
    onQuote: (item: TimelineItem) => void;
}) {
    const [editing, setEditing] = useState(false);
    const [draft, setDraft] = useState(item.body);
    const [draftHidden, setDraftHidden] = useState(!item.visible);
    const [expanded, setExpanded] = useState(false);
    const [overflows, setOverflows] = useState(false);
    const body = useRef<HTMLDivElement>(null);
    const url = `/meldingen/${ticketId}/vermeldingen/${item.id}`;
    const { ask, dialog } = useConfirm();

    useLayoutEffect(() => {
        if (body.current) setOverflows(body.current.scrollHeight > 260);
    }, [item.body]);
    // Het verzoek altijd helemaal tonen; lange vermeldingen inklapbaar (zonder vervaging)
    const collapsible = overflows && item.type !== 'request';

    const autoLinks = useContext(AutoLinksContext);
    // Alleen tijd geregistreerd (bv. gebeld of iets nagekeken), geen tekst: één compacte regel
    const timeOnly =
        item.type === 'action' &&
        item.time_spent > 0 &&
        !item.body
            .replace(/<[^>]*>/g, '')
            .replace(/&nbsp;/g, ' ')
            .trim();
    if (timeOnly)
        return (
            <div className="flex items-center gap-2 px-2 py-1 text-[12px] text-gray-500 dark:text-slate-400">
                <Clock className="size-3.5" />
                <span>
                    <span className="font-medium text-gray-700 dark:text-slate-300">
                        {item.author ?? t('Unknown')}
                    </span>{' '}
                    {t('registered :minutes min', {
                        minutes: item.time_spent,
                    })}
                    {item.time_reason ? ` · ${item.time_reason}` : ''}
                </span>
                <span className="ml-auto">{item.created_at}</span>
            </div>
        );

    const iconBtn =
        'flex size-5 items-center justify-center rounded text-gray-400 opacity-0 transition group-hover:opacity-100 focus-visible:opacity-100 hover:bg-gray-100 hover:text-gray-700 dark:text-slate-500 dark:hover:bg-slate-800 dark:hover:text-slate-200';

    return (
        <div
            className={cn(
                // Geen kaders, vermeldingen gescheiden door een lijntje; alleen het verzoek als tekstballon
                'group text-[13px]',
                item.type === 'request'
                    ? cn(
                          'rounded-md px-3 py-2',
                          item.flagged
                              ? 'bg-yellow-100 dark:bg-yellow-900/30'
                              : 'tf-request tf-request-ticket',
                      )
                    : cn(
                          'px-2 py-2.5',
                          item.flagged
                              ? 'bg-yellow-100 dark:bg-yellow-900/30'
                              : !item.visible &&
                                    'bg-gray-50 dark:bg-slate-800/40',
                      ),
            )}
        >
            <div className="mb-1 flex items-center gap-2 text-[12px]">
                <span className="font-semibold">
                    {item.author ?? t('Unknown')}
                </span>
                {!item.visible && (
                    <span className="inline-flex items-center gap-1 rounded bg-gray-200 px-1.5 text-[11px] text-gray-700 dark:bg-slate-700 dark:text-slate-200">
                        <EyeOff className="size-3" />{' '}
                        {t('invisible to requester')}
                    </span>
                )}
                {timeRegistration && item.time_spent > 0 && (
                    <span className="inline-flex items-center gap-1 text-gray-500">
                        <Clock className="size-3" />{' '}
                        {t(':minutes min', { minutes: item.time_spent })}
                        {item.time_reason ? ` · ${item.time_reason}` : ''}
                    </span>
                )}
                <span
                    className="ml-auto text-gray-500"
                    title={
                        item.edited_at
                            ? t('Edited on :date', { date: item.edited_at })
                            : undefined
                    }
                >
                    {item.created_at}
                    {item.edited_at && ` ${t('(edited)')}`}
                </span>
            </div>

            {editing ? (
                <div className="space-y-2">
                    <RichEditor
                        value={draft}
                        onChange={setDraft}
                        minHeight={100}
                        autoFocus
                    />
                    <div className="flex items-center justify-end gap-2">
                        {item.type === 'action' && (
                            <label className="mr-auto flex items-center gap-2 text-[13px]">
                                <Checkbox
                                    checked={draftHidden}
                                    onCheckedChange={(v) =>
                                        setDraftHidden(v === true)
                                    }
                                />
                                {t('Make invisible to requester')}
                            </label>
                        )}
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                setDraft(item.body);
                                setDraftHidden(!item.visible);
                                setEditing(false);
                            }}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            size="sm"
                            onClick={() =>
                                router.patch(
                                    url,
                                    item.type === 'action'
                                        ? { body: draft, visible: !draftHidden }
                                        : { body: draft },
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => setEditing(false),
                                    },
                                )
                            }
                        >
                            {t('Save')}
                        </Button>
                    </div>
                </div>
            ) : (
                <>
                    <div
                        ref={body}
                        className={cn(
                            'relative',
                            collapsible &&
                                !expanded &&
                                'max-h-[260px] overflow-hidden',
                        )}
                    >
                        <RichText html={item.body} links={autoLinks} />
                    </div>
                    {collapsible && (
                        <button
                            type="button"
                            onClick={() => setExpanded(!expanded)}
                            className="mt-1 text-[12px] font-medium text-primary hover:underline"
                        >
                            {expanded ? t('Collapse') : t('Show all')}
                        </button>
                    )}
                </>
            )}

            {canWrite && !editing && (
                <div className="mt-1 flex justify-end gap-0.5">
                    {item.type !== 'request' && (
                        <button
                            type="button"
                            className={cn(
                                iconBtn,
                                item.flagged &&
                                    'text-yellow-600 opacity-100 dark:text-yellow-400',
                            )}
                            title={
                                item.flagged
                                    ? t('Unhighlight')
                                    : t('Highlight entry')
                            }
                            onClick={() =>
                                router.patch(
                                    url,
                                    { flagged: !item.flagged },
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                )
                            }
                        >
                            <Flag className="size-3" />
                        </button>
                    )}
                    {item.can_edit && (
                        <button
                            type="button"
                            className={iconBtn}
                            title={t('Edit')}
                            onClick={() => setEditing(true)}
                        >
                            <Pencil className="size-3" />
                        </button>
                    )}
                    {item.type !== 'request' && (
                        <button
                            type="button"
                            className={iconBtn}
                            title={t('Quote in new action')}
                            onClick={() => onQuote(item)}
                        >
                            <Quote className="size-3" />
                        </button>
                    )}
                    {item.can_edit && item.type === 'action' && (
                        <button
                            type="button"
                            className={cn(iconBtn, 'hover:text-red-600')}
                            title={t('Delete')}
                            onClick={async () =>
                                (await ask({
                                    title: t('Delete this action?'),
                                    confirmLabel: t('Delete'),
                                    destructive: true,
                                })) &&
                                router.delete(url, { preserveScroll: true })
                            }
                        >
                            <Trash2 className="size-3" />
                        </button>
                    )}
                </div>
            )}
            {dialog}
        </div>
    );
}

function HistoryTable({ rows: all }: { rows: TicketInfo['history'] }) {
    const { rows, sort, setSort } = useClientSort(all);
    return (
        <div className="px-6 py-4">
            <div className="overflow-hidden rounded-md border border-gray-300 dark:border-slate-700">
                <table className="tf-grid w-full text-[13px]">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            {[
                                ['at', t('Date')],
                                ['user', t('By')],
                                ['field', t('Field')],
                                ['old', t('Old value')],
                                ['new', t('New value')],
                            ].map(([k, l]) => (
                                <SortableTh
                                    key={k}
                                    label={l}
                                    sortKey={k}
                                    sort={sort}
                                    onSort={setSort}
                                    className="px-3 py-1.5 text-left"
                                />
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length === 0 && (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="px-3 py-6 text-center text-gray-500"
                                >
                                    {t('No changes yet.')}
                                </td>
                            </tr>
                        )}
                        {rows.map((h, i) => (
                            <tr
                                key={i}
                                className="border-t border-gray-200 dark:border-slate-800"
                            >
                                <td className="px-3 py-1 whitespace-nowrap">
                                    {h.at}
                                </td>
                                <td className="px-3 py-1">{h.user}</td>
                                <td className="px-3 py-1 font-medium">
                                    {h.field}
                                </td>
                                <td className="px-3 py-1 text-gray-500 line-through">
                                    {h.old}
                                </td>
                                <td className="px-3 py-1">{h.new}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

/**
 * Onderaan de acties (de oudste regels, zoals systeemregels): de bijlagen die met de aanvraag zijn meegestuurd
 * en daaronder de originele aanvraag (pdf van het portalformulier of de originele e-mail). Klikken = bekijken.
 */
function RequestFiles({
    files,
    caller,
    canWrite,
    onQuote,
}: {
    files: AttachmentRow[];
    caller: string | null;
    canWrite: boolean;
    onQuote: (f: AttachmentRow) => void;
}) {
    const [viewing, setViewing] = useState<AttachmentRow | null>(null);
    const rows = [
        ...files.filter((f) => !f.is_original),
        ...files.filter((f) => f.is_original),
    ];
    if (!rows.length) return null;
    return (
        <>
            {rows.map((f) => (
                <RequestFileRow
                    key={f.id}
                    file={f}
                    caller={caller}
                    canWrite={canWrite}
                    onOpen={() => setViewing(f)}
                    onQuote={() => onQuote(f)}
                />
            ))}
            <FileViewer file={viewing} onClose={() => setViewing(null)} />
        </>
    );
}

/** Eén bijlage onder de acties: bekijken, en (zoals een actie) bewerken, citeren en verwijderen. */
function RequestFileRow({
    file: f,
    caller,
    canWrite,
    onOpen,
    onQuote,
}: {
    file: AttachmentRow;
    caller: string | null;
    canWrite: boolean;
    onOpen: () => void;
    onQuote: () => void;
}) {
    const { ask, dialog } = useConfirm();
    const [editing, setEditing] = useState(false);
    const [hidden, setHidden] = useState(!f.visible);
    const iconBtn =
        'flex size-5 items-center justify-center rounded text-gray-400 opacity-0 transition group-hover:opacity-100 focus-visible:opacity-100 hover:bg-gray-100 hover:text-gray-700 dark:text-slate-500 dark:hover:bg-slate-800 dark:hover:text-slate-200';
    const save = () =>
        router.patch(
            `/bijlagen/${f.id}`,
            { visible: !hidden },
            { preserveScroll: true, onSuccess: () => setEditing(false) },
        );

    return (
        <li
            className={cn(
                'group border-b border-gray-300 px-2 py-1.5 text-[12px] text-gray-500 dark:border-slate-600',
                f.flagged
                    ? 'bg-yellow-100 dark:bg-yellow-900/30'
                    : !f.visible && 'bg-gray-50 dark:bg-slate-800/40',
            )}
        >
            {dialog}
            {editing ? (
                <div className="space-y-2 py-1 text-[13px] text-gray-700 dark:text-slate-200">
                    {/* Gegevens van de bijlage */}
                    <dl className="grid grid-cols-[110px_minmax(0,1fr)] gap-x-3 gap-y-0.5 text-[12px]">
                        <dt className="text-gray-500">{t('File')}</dt>
                        <dd className="truncate">{f.name}</dd>
                        <dt className="text-gray-500">{t('Type')}</dt>
                        <dd>
                            {(f.name.split('.').pop() ?? '').toUpperCase() ||
                                f.mime ||
                                '—'}
                        </dd>
                        <dt className="text-gray-500">{t('Size')}</dt>
                        <dd>{formatSize(f.size)}</dd>
                        <dt className="text-gray-500">{t('Added')}</dt>
                        <dd>
                            {f.at && (f.by ?? caller)
                                ? t(':date by :name', {
                                      date: f.at,
                                      name: f.by ?? caller,
                                  })
                                : f.at || (f.by ?? caller)}
                        </dd>
                    </dl>
                    <div className="flex items-center justify-end gap-2">
                        <label className="mr-auto flex items-center gap-2">
                            <Checkbox
                                checked={hidden}
                                onCheckedChange={(v) => setHidden(v === true)}
                            />
                            {t('Make invisible to requester')}
                        </label>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                setHidden(!f.visible);
                                setEditing(false);
                            }}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button size="sm" onClick={save}>
                            {t('Save')}
                        </Button>
                    </div>
                </div>
            ) : (
                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={onOpen}
                        className="inline-flex min-w-0 items-center gap-1 text-primary hover:underline"
                    >
                        {f.is_original ? (
                            <FileText className="size-3 shrink-0" />
                        ) : f.mime?.startsWith('image/') ? (
                            <ImageIcon className="size-3 shrink-0" />
                        ) : (
                            <Paperclip className="size-3 shrink-0" />
                        )}
                        <span className="truncate">
                            {f.is_original
                                ? f.name.replace(/\.[a-z0-9]+$/i, '')
                                : f.name}
                        </span>
                    </button>
                    {[f.at, f.by ?? caller].filter(Boolean).map((part) => (
                        <span key={part} className="contents">
                            <span className="text-gray-400">·</span>
                            <span className="shrink-0">{part}</span>
                        </span>
                    ))}
                    {!f.visible && (
                        <span className="inline-flex shrink-0 items-center gap-1 rounded bg-gray-200 px-1.5 text-[11px] text-gray-700 dark:bg-slate-700 dark:text-slate-200">
                            <EyeOff className="size-3" />{' '}
                            {t('invisible to requester')}
                        </span>
                    )}
                    {canWrite && (
                        <span className="ml-auto flex shrink-0 gap-0.5">
                            <button
                                type="button"
                                className={cn(
                                    iconBtn,
                                    f.flagged &&
                                        'text-yellow-600 opacity-100 dark:text-yellow-400',
                                )}
                                title={
                                    f.flagged
                                        ? t('Unhighlight')
                                        : t('Mark as important')
                                }
                                onClick={() =>
                                    router.patch(
                                        `/bijlagen/${f.id}`,
                                        { flagged: !f.flagged },
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <Flag className="size-3" />
                            </button>
                            <button
                                type="button"
                                className={iconBtn}
                                title={t('Edit')}
                                onClick={() => setEditing(true)}
                            >
                                <Pencil className="size-3" />
                            </button>
                            <button
                                type="button"
                                className={iconBtn}
                                title={t('Quote in the action')}
                                onClick={onQuote}
                            >
                                <Quote className="size-3" />
                            </button>
                            <button
                                type="button"
                                className={iconBtn}
                                title={t('Delete attachment')}
                                onClick={async () => {
                                    if (
                                        await ask({
                                            title: t('Delete attachment?'),
                                            message: t(
                                                ':name will be removed from the ticket.',
                                                { name: f.name },
                                            ),
                                            confirmLabel: t('Delete'),
                                            destructive: true,
                                        })
                                    )
                                        router.delete(`/bijlagen/${f.id}`, {
                                            preserveScroll: true,
                                        });
                                }}
                            >
                                <Trash2 className="size-3" />
                            </button>
                        </span>
                    )}
                </div>
            )}
        </li>
    );
}
