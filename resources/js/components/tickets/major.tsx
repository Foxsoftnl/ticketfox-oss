import { router } from '@inertiajs/react';
import { ChevronDown, Link2, Search } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { OptionComplete } from '@/components/fields/inline-complete';
import { RelationsMulti } from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';
import { OperatorIcon, ticketIconName } from '@/components/operator/icons';
import { RichEditor } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

import { t, tc } from '@/lib/i18n';
import { tn } from '@/lib/trans';
export type LinkedRow = {
    id: number;
    number: string;
    line: number;
    subject: string;
    caller: string | null;
    organisation: string | null;
    type: string | null;
    status: string | null;
    operator: string | null;
    group: string | null;
    completed: boolean;
    closed: boolean;
    deadline: string | null;
    impact: string | null;
    category: string | null;
    subcategory: string | null;
};
type StatusOpt = {
    value: number;
    label: string;
    meta?: Record<string, unknown>;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Blok "Major melding" op de kaart van een major: publiceren in de selfserviceportal, zichtbaar voor iedereen of specifieke organisaties. */
export function MajorPublishBlock({
    published,
    organisations,
    disabled,
    onPublished,
    onOrganisations,
}: {
    published: boolean;
    organisations: Option[];
    disabled: boolean;
    onPublished: (v: boolean) => void;
    onOrganisations: (v: Option[]) => void;
}) {
    const [specific, setSpecific] = useState(organisations.length > 0);
    return (
        <div className="space-y-1.5 text-[13px]">
            <label className="flex items-center gap-2">
                <Checkbox
                    checked={published}
                    disabled={disabled}
                    onCheckedChange={(v) => onPublished(v === true)}
                />
                {t('Publish in self-service portal')}
            </label>
            <div className="flex flex-wrap items-center gap-4 pl-6">
                <span className="text-gray-600 dark:text-slate-400">
                    {t('Visible to')}
                </span>
                <label className="flex items-center gap-1.5">
                    <input
                        type="radio"
                        checked={!specific}
                        disabled={disabled}
                        onChange={() => {
                            setSpecific(false);
                            onOrganisations([]);
                        }}
                    />
                    {t('Everyone')}
                </label>
                <label className="flex items-center gap-1.5">
                    <input
                        type="radio"
                        checked={specific}
                        disabled={disabled}
                        onChange={() => setSpecific(true)}
                    />
                    {t('Specific organisations')}
                </label>
            </div>
            {specific && (
                <div className="pl-6">
                    <RelationsMulti
                        resource="organisaties"
                        value={organisations}
                        disabled={disabled}
                        onChange={onOrganisations}
                    />
                </div>
            )}
        </div>
    );
}

/** Venster "Nieuwe major melding" (Aanmaken → Major melding). De huidige melding wordt bij opslaan gekoppeld. */
export function NewMajorDialog({
    open: isOpen,
    onOpenChange,
    ticketId,
    line,
    actionHtml,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    ticketId: number;
    line: number;
    actionHtml: string;
}) {
    const [parts, setParts] = useState({
        aanvraag: true,
        actie: true,
        overig: true,
    });
    const [publish, setPublish] = useState(false);
    const [orgs, setOrgs] = useState<Option[]>([]);

    const ok = () => {
        const mee = (['aanvraag', 'overig'] as const).filter((k) => parts[k]);
        const qs = new URLSearchParams({
            lijn: String(line),
            kopie: String(ticketId),
            mee: mee.join(','),
            major: '1',
        });
        if (publish) qs.set('publiceren', '1');
        if (orgs.length)
            qs.set('organisaties', orgs.map((o) => o.id).join(','));
        if (parts.actie && actionHtml.replace(/<[^>]*>/g, '').trim()) {
            sessionStorage.setItem('tf:copy-action', actionHtml);
            qs.set('actie', '1');
        }
        onOpenChange(false);
        open(`/meldingen/nieuw?${qs.toString()}`);
    };

    return (
        <Dialog open={isOpen} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-2xl">
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {t('New major incident')}
                    </DialogTitle>
                </DialogHeader>
                <div className="grid gap-6 px-5 py-4 text-sm sm:grid-cols-2">
                    <div className="space-y-2">
                        {(
                            [
                                ['aanvraag', t('Copy request')],
                                ['actie', t('Copy data from the action field')],
                                ['overig', t('Copy other details')],
                            ] as const
                        ).map(([k, label]) => (
                            <label key={k} className="flex items-center gap-2">
                                <Checkbox
                                    checked={parts[k]}
                                    onCheckedChange={(v) =>
                                        setParts({ ...parts, [k]: v === true })
                                    }
                                />
                                {label}
                            </label>
                        ))}
                        <p className="pt-1 text-xs text-gray-500">
                            {t('The requester is not copied. After saving, this ticket is linked to the new major incident.')}
                        </p>
                    </div>
                    <div className="min-w-0">
                        <MajorPublishBlock
                            published={publish}
                            organisations={orgs}
                            disabled={false}
                            onPublished={setPublish}
                            onOrganisations={setOrgs}
                        />
                    </div>
                </div>
                <DialogFooter className="border-t border-gray-200 px-5 py-3 dark:border-slate-700">
                    <Button size="sm" autoFocus onClick={ok}>
                        OK
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('Cancel')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Koppelmagiër: open meldingen zoeken en in één keer aan de major koppelen. */
function LinkWizard({
    open: isOpen,
    onOpenChange,
    majorId,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    majorId: number;
}) {
    const [q, setQ] = useState('');
    const [rows, setRows] = useState<
        {
            id: number;
            number: string;
            line: number;
            subject: string;
            caller: string | null;
            status: string | null;
            major: string | null;
        }[]
    >([]);
    const [picked, setPicked] = useState<Set<number>>(new Set());
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        if (!isOpen) return;
        setLoading(true);
        const t = window.setTimeout(() => {
            fetch(
                `/meldingen/${majorId}/major/zoeken?q=${encodeURIComponent(q)}`,
                { headers: { Accept: 'application/json' } },
            )
                .then((r) => r.json())
                .then(setRows)
                .finally(() => setLoading(false));
        }, 200);
        return () => window.clearTimeout(t);
    }, [q, isOpen, majorId]);

    const close = (o: boolean) => {
        if (!o) {
            setQ('');
            setPicked(new Set());
        }
        onOpenChange(o);
    };

    return (
        <Dialog open={isOpen} onOpenChange={close}>
            <DialogContent className="flex h-[min(640px,85vh)] flex-col gap-0 p-0 sm:max-w-3xl">
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {t('Link wizard – link tickets to this major incident')}
                    </DialogTitle>
                </DialogHeader>
                <div className="relative border-b border-gray-200 px-5 py-2.5 dark:border-slate-700">
                    <Search className="absolute top-4.5 left-7 size-4 text-gray-400" />
                    <input
                        autoFocus
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder={t('Search by ticket number, brief description or requester…')}
                        className="h-8 w-full rounded border border-gray-300 bg-white pr-2 pl-8 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                    />
                </div>
                <div className="min-h-0 flex-1 overflow-y-auto">
                    <table className="tf-grid w-full table-fixed text-[13px]">
                        <thead className="sticky top-0 bg-gray-100 text-left dark:bg-slate-800">
                            <tr>
                                <th className="px-2 py-1.5">
                                    <Checkbox
                                        checked={
                                            rows.length > 0 &&
                                            rows.every((r) => picked.has(r.id))
                                        }
                                        onCheckedChange={(v) =>
                                            setPicked(
                                                v === true
                                                    ? new Set(
                                                          rows.map((r) => r.id),
                                                      )
                                                    : new Set(),
                                            )
                                        }
                                    />
                                </th>
                                <th className="w-28 px-2 py-1.5">{t('Number')}</th>
                                <th className="px-2 py-1.5">
                                    {t('Brief description')}
                                </th>
                                <th className="w-40 px-2 py-1.5">{t('Requester')}</th>
                                <th className="w-32 px-2 py-1.5">{t('Status')}</th>
                                <th className="w-32 px-2 py-1.5">
                                    {t('Currently linked to')}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((r) => (
                                <tr
                                    key={r.id}
                                    onClick={() => {
                                        const n = new Set(picked);
                                        if (n.has(r.id)) n.delete(r.id);
                                        else n.add(r.id);
                                        setPicked(n);
                                    }}
                                    className={cn(
                                        'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                        picked.has(r.id) && 'bg-brand-soft',
                                    )}
                                >
                                    <td
                                        className="px-2 py-1"
                                        onClick={(e) => e.stopPropagation()}
                                    >
                                        <Checkbox
                                            checked={picked.has(r.id)}
                                            onCheckedChange={(v) => {
                                                const n = new Set(picked);
                                                if (v === true) n.add(r.id);
                                                else n.delete(r.id);
                                                setPicked(n);
                                            }}
                                        />
                                    </td>
                                    <td className="px-2 py-1 tabular-nums">
                                        {r.number}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.subject}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.caller}
                                    </td>
                                    <td className="truncate px-2 py-1">
                                        {r.status}
                                    </td>
                                    <td className="truncate px-2 py-1 text-gray-500">
                                        {r.major}
                                    </td>
                                </tr>
                            ))}
                            {!loading && rows.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-8 text-center text-gray-500"
                                    >
                                        {t('No open tickets found.')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <DialogFooter className="items-center border-t border-gray-200 px-5 py-3 dark:border-slate-700">
                    <span className="mr-auto text-[13px] text-gray-500">
                        {picked.size} geselecteerd
                    </span>
                    <Button
                        size="sm"
                        disabled={picked.size === 0}
                        onClick={() =>
                            router.post(
                                `/meldingen/${majorId}/major/koppelen`,
                                { ids: [...picked] },
                                {
                                    preserveScroll: true,
                                    onSuccess: () => close(false),
                                },
                            )
                        }
                    >
                        <Link2 /> {t('Link')}
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => close(false)}
                    >
                        {t('Cancel')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Afmeldmagiër: 1 alles/selectie · 2 status · 3 actietekst · 4 voltooien · 5 resultaat. */
export function CloseWizard({
    open: isOpen,
    onOpenChange,
    majorId,
    selected,
    statuses,
    lastAction,
    endpoint,
    composeUrl,
    reloadOnly = ['ticket'],
    intro = t('Which linked tickets do you want to resolve or close?'),
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    majorId?: number;
    selected: number[];
    statuses: StatusOpt[];
    lastAction: string;
    /** Standaard de major; ook te gebruiken voor de meldingen van een probleem/bekende fout */
    endpoint?: string;
    composeUrl?: (ids: number[]) => string;
    reloadOnly?: string[];
    intro?: string;
}) {
    const closing = useMemo(
        () => statuses.filter((s) => s.meta?.completes || s.meta?.closes),
        [statuses],
    );
    const [step, setStep] = useState(1);
    const [scope, setScope] = useState<'all' | 'selection'>(
        selected.length ? 'selection' : 'all',
    );
    const [status, setStatus] = useState<number | null>(
        closing[0]?.value ?? null,
    );
    const [action, setAction] = useState(lastAction);
    // Gereedmelding: zelf één mail opstellen voor alle aanmelders, de standaardmails van actiebeheer, of geen mail
    const [mail, setMail] = useState<'compose' | 'events' | 'none'>('compose');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<{
        changed: number;
        first: number;
        second: number;
        skipped: number;
        ids?: number[];
    } | null>(null);
    const prevOpen = useRef(false);

    useEffect(() => {
        if (isOpen && !prevOpen.current) {
            setStep(1);
            setScope(selected.length ? 'selection' : 'all');
            setStatus(closing[0]?.value ?? null);
            setAction(lastAction);
            setMail('compose');
            setResult(null);
            setError(null);
        }
        prevOpen.current = isOpen;
    }, [isOpen, selected.length, closing, lastAction]);

    const finish = async () => {
        setBusy(true);
        setError(null);
        const token = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );
        const res = await fetch(
            endpoint ?? `/meldingen/${majorId}/major/afmelden`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': token,
                },
                body: JSON.stringify({
                    ids: scope === 'selection' ? selected : null,
                    status_id: status,
                    action,
                    mail,
                }),
            },
        );
        setBusy(false);
        if (!res.ok) {
            setError(
                (await res.json().catch(() => null))?.message ??
                    t('Closing failed.'),
            );
            return;
        }
        const r = await res.json();
        setResult(r);
        setStep(5);
        router.reload({ only: reloadOnly });
        // Direct het mailtabblad met één gereedmelding voor alle aanmelders (aanpassen, bijlagen, verzenden of weggooien)
        if (mail === 'compose' && r.ids?.length)
            window.dispatchEvent(
                new CustomEvent('tf:open', {
                    detail: composeUrl
                        ? composeUrl(r.ids)
                        : `/meldingen/${majorId}/mail/opstellen?gekoppeld=${r.ids.join(',')}`,
                }),
            );
    };

    const title = [
        '',
        t('Tickets'),
        t('Status'),
        t('Action'),
        t('Finish'),
        t('Result'),
    ][step];

    return (
        <Dialog open={isOpen} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-xl">
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {t('Close wizard, step :step – :title', { step, title })}
                    </DialogTitle>
                </DialogHeader>
                <div className="min-h-32 px-5 py-4 text-sm">
                    {step === 1 && (
                        <div className="space-y-2">
                            <p>{intro}</p>
                            <label className="flex items-center gap-2">
                                <input
                                    type="radio"
                                    checked={scope === 'all'}
                                    onChange={() => setScope('all')}
                                />{' '}
                                {t('Everything')}
                            </label>
                            <label
                                className={cn(
                                    'flex items-center gap-2',
                                    !selected.length && 'opacity-50',
                                )}
                            >
                                <input
                                    type="radio"
                                    disabled={!selected.length}
                                    checked={scope === 'selection'}
                                    onChange={() => setScope('selection')}
                                />{' '}
                                {t('Selection (:count)', { count: selected.length })}
                            </label>
                        </div>
                    )}
                    {step === 2 && (
                        <div className="grid grid-cols-[80px_minmax(0,1fr)] items-center gap-3">
                            <span>{t('Status')} *</span>
                            <OptionComplete
                                value={status}
                                options={closing}
                                onChange={(v) => setStatus(v as number | null)}
                            />
                        </div>
                    )}
                    {step === 3 && (
                        <div className="space-y-2">
                            <p>
                                {t('Do you want to add a text to the action field of the linked tickets?')}
                            </p>
                            <RichEditor
                                value={action}
                                onChange={setAction}
                                minHeight={120}
                            />
                            <div className="mt-3 space-y-1.5 border-t border-gray-200 pt-3 dark:border-slate-700">
                                <p className="font-medium">
                                    {t('Resolution notice to the requesters')}
                                </p>
                                {(
                                    [
                                        [
                                            'compose',
                                            t('Compose one resolution notice for everyone (opens after Finish so you can adjust it)'),
                                        ],
                                        [
                                            'events',
                                            t('Send the standard emails from automations immediately'),
                                        ],
                                        ['none', t('No email')],
                                    ] as const
                                ).map(([v, label]) => (
                                    <label
                                        key={v}
                                        className="flex items-start gap-2"
                                    >
                                        <input
                                            type="radio"
                                            className="mt-1"
                                            checked={mail === v}
                                            onChange={() => setMail(v)}
                                        />
                                        {label}
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}
                    {step === 4 && (
                        <p>
                            {tn(
                                scope === 'selection'
                                    ? t('Press Finish to give the :count selected linked tickets the status :status. With many tickets this may take a while.', { count: selected.length })
                                    : t('Press Finish to give the linked tickets the status :status. With many tickets this may take a while.'),
                                {
                                    status: (
                                        <strong>
                                            {closing.find((s) => s.value === status)?.label}
                                        </strong>
                                    ),
                                },
                            )}
                        </p>
                    )}
                    {step === 5 && result && (
                        <div className="space-y-2">
                            <p>{t('Result of the close wizard:')}</p>
                            <p>
                                {t('Number of tickets changed:')}{' '}
                                <strong>{result.changed}</strong>
                            </p>
                            <ul className="list-disc pl-6">
                                <li>{t('First-line tickets: :count', { count: result.first })}</li>
                                <li>{t('Second-line tickets: :count', { count: result.second })}</li>
                                {result.skipped > 0 && (
                                    <li>
                                        {t('Skipped (already closed or no permission): :count', { count: result.skipped })}
                                    </li>
                                )}
                            </ul>
                        </div>
                    )}
                    {error && <p className="mt-2 text-red-600">{error}</p>}
                </div>
                <DialogFooter className="border-t border-gray-200 px-5 py-3 dark:border-slate-700">
                    {step > 1 && step < 5 && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setStep(step - 1)}
                        >
                            {t('< Previous')}
                        </Button>
                    )}
                    {step < 4 && (
                        <Button
                            size="sm"
                            disabled={step === 2 && !status}
                            onClick={() => setStep(step + 1)}
                        >
                            {t('Next >')}
                        </Button>
                    )}
                    {step === 4 && (
                        <Button
                            size="sm"
                            disabled={busy}
                            onClick={() => void finish()}
                        >
                            {busy ? t('Busy…') : t('Finish')}
                        </Button>
                    )}
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {step === 5 ? t('Close') : t('Cancel')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Tabblad "Meldingen" op een major: gekoppelde meldingen, Koppelmagiër, ontkoppelen, Afmeldmagiër, nieuwe gekoppelde melding. */
export function LinkedTicketsTab({
    majorId,
    rows,
    canWrite,
    statuses,
    lastAction,
    wizardOpen,
    onWizardOpen,
}: {
    majorId: number;
    rows: LinkedRow[];
    canWrite: boolean;
    statuses: StatusOpt[];
    lastAction: string;
    wizardOpen: boolean;
    onWizardOpen: (o: boolean) => void;
}) {
    const [picked, setPicked] = useState<Set<number>>(new Set());
    const [linkOpen, setLinkOpen] = useState(false);
    const selected = rows.filter((r) => picked.has(r.id)).map((r) => r.id);
    const newLinked = (line: 1 | 2) =>
        open(
            `/meldingen/nieuw?lijn=${line}&kopie=${majorId}&mee=aanvraag,overig&koppel=1`,
        );
    const th = 'px-2 py-1.5 text-left font-semibold';

    return (
        <div className="px-6 py-4">
            <div className="mb-2 flex items-center gap-2">
                <span className="text-[13px] text-gray-600 dark:text-slate-400">
                    {tc(':count linked ticket|:count linked tickets', rows.length)} ·{' '}
                    {t(':count open', { count: rows.filter((r) => !r.completed).length })}
                </span>
                {canWrite && (
                    <div className="ml-auto flex items-center gap-2">
                        <Button size="sm" onClick={() => setLinkOpen(true)}>
                            <Link2 /> {t('Link wizard')}
                        </Button>
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button size="sm" variant="outline">
                                    {t('More')} <ChevronDown />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem
                                    disabled={!rows.length}
                                    onSelect={() => onWizardOpen(true)}
                                >
                                    {t('Close wizard…')}
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    disabled={!selected.length}
                                    onSelect={() =>
                                        router.post(
                                            `/meldingen/${majorId}/major/koppelen`,
                                            { ids: selected, unlink: true },
                                            {
                                                preserveScroll: true,
                                                onSuccess: () =>
                                                    setPicked(new Set()),
                                            },
                                        )
                                    }
                                >
                                    {t('Unlink')}
                                    {selected.length
                                        ? ` (${selected.length})`
                                        : ''}
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem onSelect={() => newLinked(1)}>
                                    <OperatorIcon name="ticket1" />{' '}
                                    {t('New first-line ticket')}
                                </DropdownMenuItem>
                                <DropdownMenuItem onSelect={() => newLinked(2)}>
                                    <OperatorIcon name="ticket2" />{' '}
                                    {t('New second-line ticket')}
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                )}
            </div>
            <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                <table className="tf-grid w-full table-fixed text-[13px]">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <th className={th}>
                                <Checkbox
                                    checked={
                                        rows.length > 0 &&
                                        selected.length === rows.length
                                    }
                                    onCheckedChange={(v) =>
                                        setPicked(
                                            v === true
                                                ? new Set(rows.map((r) => r.id))
                                                : new Set(),
                                        )
                                    }
                                />
                            </th>
                            <th className={cn(th, 'w-12')}>{t('Line')}</th>
                            <th className={cn(th, 'w-28')}>{t('Ticket number')}</th>
                            <th className={th}>{t('Brief description')}</th>
                            <th className={cn(th, 'w-40')}>{t('Requester')}</th>
                            <th className={cn(th, 'w-36')}>{t('Organisation')}</th>
                            <th className={cn(th, 'w-32')}>{t('Status')}</th>
                            <th className={cn(th, 'w-36')}>{t('Operator')}</th>
                            <th className={cn(th, 'w-16')}>{t('Resolved')}</th>
                            <th className={cn(th, 'w-20')}>{t('Closed')}</th>
                            <th className={cn(th, 'w-36')}>{t('Target date')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((r) => (
                            <tr
                                key={r.id}
                                onDoubleClick={() => open(`/meldingen/${r.id}`)}
                                className={cn(
                                    'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                    picked.has(r.id) && 'bg-brand-soft',
                                )}
                            >
                                <td className="px-2 py-1">
                                    <Checkbox
                                        checked={picked.has(r.id)}
                                        onCheckedChange={(v) => {
                                            const n = new Set(picked);
                                            if (v === true) n.add(r.id);
                                            else n.delete(r.id);
                                            setPicked(n);
                                        }}
                                    />
                                </td>
                                <td className="px-2 py-1">
                                    <OperatorIcon
                                        name={ticketIconName(
                                            r.line,
                                            r.completed,
                                            r.closed,
                                        )}
                                        className="size-4 text-primary"
                                    />
                                </td>
                                <td className="px-2 py-1">
                                    <button
                                        type="button"
                                        className="text-primary tabular-nums hover:underline"
                                        onClick={() =>
                                            open(`/meldingen/${r.id}`)
                                        }
                                    >
                                        {r.number}
                                    </button>
                                </td>
                                <td className="truncate px-2 py-1">
                                    {r.subject}
                                </td>
                                <td className="truncate px-2 py-1">
                                    {r.caller}
                                </td>
                                <td className="truncate px-2 py-1">
                                    {r.organisation}
                                </td>
                                <td className="truncate px-2 py-1">
                                    {r.status}
                                </td>
                                <td className="truncate px-2 py-1">
                                    {r.operator ?? r.group}
                                </td>
                                <td className="px-2 py-1">
                                    {r.completed ? t('Yes') : t('No')}
                                </td>
                                <td className="px-2 py-1">
                                    {r.closed ? t('Yes') : t('No')}
                                </td>
                                <td className="truncate px-2 py-1 tabular-nums">
                                    {r.deadline}
                                </td>
                            </tr>
                        ))}
                        {rows.length === 0 && (
                            <tr>
                                <td
                                    colSpan={11}
                                    className="px-4 py-10 text-center text-gray-500"
                                >
                                    {t('No tickets linked yet. Use the Link wizard, or link from a ticket via Information → Major incident.')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            <LinkWizard
                open={linkOpen}
                onOpenChange={setLinkOpen}
                majorId={majorId}
            />
            <CloseWizard
                open={wizardOpen}
                onOpenChange={onWizardOpen}
                majorId={majorId}
                selected={selected}
                statuses={statuses}
                lastAction={lastAction}
            />
        </div>
    );
}

/** Na afmelden van een major: gekoppelde meldingen worden niet automatisch afgemeld; aanbieden de Afmeldmagiër te openen. */
export function AskCloseLinkedDialog({
    open: isOpen,
    onYes,
    onNo,
    text = t('You have resolved or closed a major incident. Linked tickets are not closed automatically. Do you want to go to the Tickets tab to close them with the Close wizard?'),
}: {
    open: boolean;
    onYes: () => void;
    onNo: () => void;
    text?: string;
}) {
    return (
        <Dialog open={isOpen} onOpenChange={(o) => !o && onNo()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{t('Close linked tickets?')}</DialogTitle>
                </DialogHeader>
                <p className="text-sm">{text}</p>
                <DialogFooter className="gap-2">
                    <Button autoFocus onClick={onYes}>
                        {t('Yes')}
                    </Button>
                    <Button variant="outline" onClick={onNo}>
                        {t('No')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
