import {
    HardDriveDownload,
    Star,
    Contact,
    Smartphone,
    BarChart3,
    Bell,
    BookOpen,
    Bug,
    Building2,
    CalendarClock,
    CalendarCheck,
    Repeat,
    CalendarDays,
    ChevronsLeft,
    ChevronsRight,
    CircleHelp,
    ClipboardList,
    Columns3,
    FileSignature,
    FileText,
    Files,
    GitPullRequestArrow,
    Globe,
    Grid3x3,
    Hash,
    Headset,
    Home,
    KeyRound,
    Keyboard,
    LayoutGrid,
    Link2,
    List,
    ListChecks,
    ListTree,
    Mail,
    MapPin,
    MonitorSmartphone,
    Palette,
    Pencil,
    Search,
    Settings,
    ShieldCheck,
    Store,
    Ticket,
    TriangleAlert,
    Truck,
    Users,
    UsersRound,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ComponentType } from 'react';

/** Meldingicoon: kaartje met lijnnummer (1 = eerstelijns, 2 = tweedelijns). */
function TicketLineIcon({
    line,
    className,
    done = 0,
}: {
    line: 1 | 2;
    className?: string;
    /** 1 = gereed (één vinkje), 2 = afgemeld (twee vinkjes) */
    done?: 0 | 1 | 2;
}) {
    return (
        <svg viewBox="0 0 24 24" className={className} aria-hidden="true">
            <path
                d="M5 2.5h10.5L20 7v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 20V4a1.5 1.5 0 0 1 1-1.5Z"
                fill="currentColor"
            />
            <path
                d="M15.5 2.5V7H20"
                fill="none"
                stroke="rgba(255,255,255,.55)"
                strokeWidth="1.2"
            />
            <text
                x="11.6"
                y="18"
                textAnchor="middle"
                fontSize="12.5"
                fontWeight="800"
                fill="var(--tf-icon-num, #fff)"
                fontFamily="ui-sans-serif, system-ui, sans-serif"
            >
                {line}
            </text>
            {done > 0 && (
                <g strokeLinecap="round" strokeLinejoin="round" fill="none">
                    {/* witte rand zodat het vinkje op elke achtergrond leesbaar is */}
                    <path
                        d={
                            done === 2
                                ? 'M9.5 18.5l2.6 2.6 5-5.2M14.2 21.1l5-5.2'
                                : 'M13 18.5l2.6 2.6 5.3-5.4'
                        }
                        stroke="#fff"
                        strokeWidth="4.2"
                    />
                    <path
                        d={
                            done === 2
                                ? 'M9.5 18.5l2.6 2.6 5-5.2M14.2 21.1l5-5.2'
                                : 'M13 18.5l2.6 2.6 5.3-5.4'
                        }
                        stroke="#16a34a"
                        strokeWidth="2.2"
                    />
                </g>
            )}
        </svg>
    );
}

const Ticket1 = ({ className }: { className?: string }) => (
    <TicketLineIcon line={1} className={className} />
);
const Ticket2 = ({ className }: { className?: string }) => (
    <TicketLineIcon line={2} className={className} />
);
const ticketVariant =
    (line: 1 | 2, done: 1 | 2) =>
    ({ className }: { className?: string }) => (
        <TicketLineIcon line={line} done={done} className={className} />
    );

/** Icoon met een markering rechtsonder: groen vinkje (klaar) of rood kruisje (afgewezen). */
const withMark =
    (Base: ComponentType<{ className?: string }>, mark: 'done' | 'rejected') =>
    ({ className }: { className?: string }) => (
        <span className={cn('relative inline-flex', className)}>
            <Base className="size-full" />
            <svg
                viewBox="0 0 12 12"
                className="absolute -right-[18%] -bottom-[18%] size-[62%]"
                aria-hidden
            >
                <circle
                    cx="6"
                    cy="6"
                    r="5.4"
                    fill={mark === 'done' ? '#16a34a' : '#dc2626'}
                    stroke="#fff"
                    strokeWidth="1.2"
                />
                {mark === 'done' ? (
                    <path
                        d="M3.4 6.2l1.8 1.8 3.4-3.6"
                        fill="none"
                        stroke="#fff"
                        strokeWidth="1.5"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                ) : (
                    <path
                        d="M4 4l4 4M8 4l-4 4"
                        stroke="#fff"
                        strokeWidth="1.5"
                        strokeLinecap="round"
                    />
                )}
            </svg>
        </span>
    );

/** Icoon van een wijziging/probleem/activiteit met markering als hij klaar of afgewezen is. */
export const cardIconName = (
    base: 'change' | 'problem' | 'change_activity' | 'task',
    state: 'open' | 'done' | 'rejected',
) => (state === 'open' ? base : `${base}_${state}`) as OperatorIconName;

/** Icoon van een melding: lijn 1/2, met één vinkje als hij gereed is en twee als hij is afgemeld. */
export const ticketIconName = (
    line: number,
    completed?: boolean,
    closed?: boolean,
) =>
    `ticket${line === 2 ? 2 : 1}${closed ? '_closed' : completed ? '_done' : ''}` as OperatorIconName;

export const operatorIcons = {
    ticket1: Ticket1,
    ticket2: Ticket2,
    ticket1_done: ticketVariant(1, 1),
    ticket1_closed: ticketVariant(1, 2),
    ticket2_done: ticketVariant(2, 1),
    ticket2_closed: ticketVariant(2, 2),
    home: Home,
    search: Search,
    ticket: Ticket,
    users: Users,
    organisation: Building2,
    supplier: Truck,
    asset: MonitorSmartphone,
    knowledge: BookOpen,
    change: GitPullRequestArrow,
    problem: Bug,
    planning: CalendarDays,
    settings: Settings,
    download: HardDriveDownload,
    file: FileText,
    operator: Headset,
    operator_group: UsersRound,
    person_group: Contact,
    permission: KeyRound,
    modules: LayoutGrid,
    taskboard: ClipboardList,
    smartphone: Smartphone,
    palette: Palette,
    list: List,
    tree: ListTree,
    grid: Grid3x3,
    hash: Hash,
    location: MapPin,
    contract: FileSignature,
    report: BarChart3,
    help: CircleHelp,
    bookmark: Star,
    star: Star,
    kanban: Columns3,
    link: Link2,
    keyboard: Keyboard,
    pencil: Pencil,
    collapse: ChevronsLeft,
    expand: ChevronsRight,
    mail: Mail,
    globe: Globe,
    shield: ShieldCheck,
    bell: Bell,
    change_calendar: CalendarClock,
    change_activity: ListChecks,
    change_template: Files,
    known_error: TriangleAlert,
    change_done: withMark(GitPullRequestArrow, 'done'),
    change_rejected: withMark(GitPullRequestArrow, 'rejected'),
    problem_done: withMark(Bug, 'done'),
    problem_rejected: withMark(Bug, 'rejected'),
    change_activity_done: withMark(ListChecks, 'done'),
    change_activity_rejected: withMark(ListChecks, 'rejected'),
    task: CalendarCheck,
    task_done: withMark(CalendarCheck, 'done'),
    task_rejected: withMark(CalendarCheck, 'rejected'),
    task_series: Repeat,
    portal: Store,
} satisfies Record<string, ComponentType<{ className?: string }>>;

export type OperatorIconName = keyof typeof operatorIcons;

/**
 * Kleur per proces: meldingen blauw, wijzigingen paars, problemen oranje, taken groen. Alleen voor de
 * werkkaarten; personen, organisaties en dergelijke houden de gewone kleur.
 */
const PROCESS_COLOR: { test: RegExp; color: string }[] = [
    { test: /^ticket/, color: '#3176ab' },
    {
        test: /^(change|change_activity|change_calendar|change_template)(_|$)/,
        color: '#7b4f9e',
    },
    { test: /^(problem|known_error)(_|$)/, color: '#d9752b' },
    { test: /^(task|task_series)(_|$)/, color: '#3f8f5a' },
];

export function processColor(name: string): string | undefined {
    return PROCESS_COLOR.find((p) => p.test.test(name))?.color;
}

export function OperatorIcon({
    name,
    className,
    plain,
}: {
    name: OperatorIconName;
    className?: string;
    /** Zonder proceskleur (bv. op een donkere of gekleurde achtergrond: zijbalk, tegels) */
    plain?: boolean;
}) {
    const Icon = operatorIcons[name] ?? FileText;
    // Grijs (bv. gearchiveerd) of uitdrukkelijk zonder kleur: geen proceskleur
    const color =
        plain || /\btext-(gray|slate)-/.test(className ?? '')
            ? undefined
            : processColor(name);
    // Kleur via een omhullende span: de iconen tekenen met currentColor
    return color ? (
        <span style={{ color, display: 'contents' }}>
            <Icon className={cn(className, '!text-current')} />
        </span>
    ) : (
        <Icon className={className} />
    );
}

/**
 * Icoon van een kaartsoort in een omlijnd vakje: icoon en rand in de proceskleur (meldingen blauw, wijzigingen paars,
 * problemen oranje, taken groen), anders in de huisstijlkleur. Geen gevuld vlak, zodat kleuren elkaar niet bijten.
 */
export function IconBadge({
    name,
    size = 'md',
    className,
}: {
    name: OperatorIconName;
    size?: 'sm' | 'md' | 'lg';
    className?: string;
}) {
    const color = processColor(name);
    return (
        <span
            className={cn(
                'flex shrink-0 items-center justify-center rounded-md border-[1.5px] bg-white dark:bg-slate-900',
                size === 'sm' && 'size-7',
                size === 'md' && 'size-8',
                size === 'lg' && 'size-20',
                !color && 'border-primary text-primary',
                className,
            )}
            style={color ? { borderColor: color, color } : undefined}
        >
            <OperatorIcon
                name={name}
                className={
                    size === 'sm'
                        ? 'size-4'
                        : size === 'lg'
                          ? 'size-8'
                          : 'size-5'
                }
            />
        </span>
    );
}
