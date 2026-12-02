import {
    Ellipsis,
    Headset,
    Mail,
    Search,
    UserRound,
    Users,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { input } from '@/components/card/form-bits';
import { lookup } from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';
import { Button } from '@/components/ui/button';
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
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

import { t, tc } from '@/lib/i18n';
type Opt = { value: number; label: string };
type Group = Opt & { operators: Opt[] };
export type PickKind = 'user' | 'group' | 'person';
export type Pick = { kind: PickKind; id: number; label: string };

const KIND_LABEL = (): Record<PickKind, string> => ({
    user: t('Operators'),
    group: t('Operator groups'),
    person: t('Persons (SSP)'),
});

/** Puntjes naast een veld: Zoeken (behandelaar, groep of persoon) en Mail naar behandelaar. */
export function PickMenu({
    kinds,
    groups,
    operators,
    mailUserId,
    composeUrl,
    disabled,
    onPick,
}: {
    /** Mail opstellen in TicketFox (met sjabloon) i.p.v. het mailprogramma, bv. bij een melding */
    composeUrl?: (userId: number) => string;
    kinds: PickKind[];
    groups: Group[];
    operators?: Opt[];
    /** Behandelaar om te mailen (leeg = optie uit) */
    mailUserId?: number | null;
    disabled?: boolean;
    onPick: (p: Pick) => void;
}) {
    const [open, setOpen] = useState(false);
    const allOperators =
        operators ??
        Object.values(
            Object.fromEntries(
                groups.flatMap((g) => g.operators).map((o) => [o.value, o]),
            ),
        ).sort((a, b) => a.label.localeCompare(b.label));
    const mail = async () => {
        if (!mailUserId) return;
        if (composeUrl) {
            window.dispatchEvent(
                new CustomEvent('tf:open', { detail: composeUrl(mailUserId) }),
            );
            return;
        }
        // Mailen in TicketFox (tabblad), nooit Outlook
        window.dispatchEvent(
            new CustomEvent('tf:open', {
                detail: `/behandelaars/${mailUserId}/mail`,
            }),
        );
    };
    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        tabIndex={-1}
                        disabled={disabled}
                        title={t('More options')}
                        className="flex size-7 shrink-0 items-center justify-center rounded-full border border-gray-300 text-gray-500 hover:bg-gray-100 hover:text-gray-900 disabled:opacity-40 dark:border-slate-600 dark:hover:bg-slate-800"
                    >
                        <Ellipsis className="size-4" />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" className="min-w-48">
                    <DropdownMenuItem onSelect={() => setOpen(true)}>
                        <Search className="size-4" /> {t('Search…')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={!mailUserId}
                        onSelect={() => void mail()}
                    >
                        <Mail className="size-4" /> {t('Email operator')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            {open && (
                <PickDialog
                    kinds={kinds}
                    groups={groups}
                    operators={allOperators}
                    onClose={() => setOpen(false)}
                    onPick={(p) => (onPick(p), setOpen(false))}
                />
            )}
        </>
    );
}

function PickDialog({
    kinds,
    groups,
    operators,
    onClose,
    onPick,
}: {
    kinds: PickKind[];
    groups: Group[];
    operators: Opt[];
    onClose: () => void;
    onPick: (p: Pick) => void;
}) {
    const [kind, setKind] = useState<PickKind>(kinds[0]);
    const [q, setQ] = useState('');
    const [persons, setPersons] = useState<Option[]>([]);
    const [found, setFound] = useState<Option[] | null>(null);
    const [sel, setSel] = useState(0);
    const searchRef = useRef<HTMLInputElement>(null);
    useEffect(() => {
        if (kind === 'group') return;
        const t = setTimeout(
            () =>
                void lookup(
                    kind === 'user' ? 'behandelaars' : 'personen',
                    q,
                    {},
                    kind === 'user' ? 200 : undefined,
                ).then(kind === 'user' ? setFound : setPersons),
            180,
        );
        return () => clearTimeout(t);
    }, [kind, q]);
    const term = q.trim().toLowerCase();
    const allowed = new Set(operators.map((o) => o.value));
    const rows: (Pick & { sub?: string })[] =
        kind === 'user'
            ? found
                ? // Server zoekt ook op personeels-/klantnummer en toont dat eronder
                  found
                      .filter((o) => allowed.has(o.id))
                      .map((o) => ({
                          kind,
                          id: o.id,
                          label: o.label,
                          sub: o.sub ?? undefined,
                      }))
                : operators
                      .filter(
                          (o) => !term || o.label.toLowerCase().includes(term),
                      )
                      .map((o) => ({ kind, id: o.value, label: o.label }))
            : kind === 'group'
              ? groups
                    .filter(
                        (g) => !term || g.label.toLowerCase().includes(term),
                    )
                    .map((g) => ({
                        kind,
                        id: g.value,
                        label: g.label,
                        sub: tc(':count operator|:count operators', g.operators.length),
                    }))
              : persons.map((p) => ({
                    kind,
                    id: p.id,
                    label: p.label,
                    sub: p.sub ?? undefined,
                }));
    useEffect(() => setSel(0), [kind, q]);
    const Icon =
        kind === 'group' ? Users : kind === 'user' ? Headset : UserRound;
    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent
                className="sm:max-w-lg"
                onOpenAutoFocus={(e) => (
                    e.preventDefault(),
                    searchRef.current?.focus()
                )}
            >
                <DialogHeader>
                    <DialogTitle>{t('Search')}</DialogTitle>
                </DialogHeader>
                <div className="flex gap-1.5">
                    {kinds.length > 1 && (
                        <select
                            className={cn(input, 'w-52')}
                            value={kind}
                            onChange={(e) =>
                                setKind(e.target.value as PickKind)
                            }
                        >
                            {kinds.map((k) => (
                                <option key={k} value={k}>
                                    {KIND_LABEL()[k]}
                                </option>
                            ))}
                        </select>
                    )}
                    <input
                        ref={searchRef}
                        className={input}
                        placeholder={t('Search…')}
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'ArrowDown')
                                (e.preventDefault(),
                                    setSel((s) =>
                                        Math.min(rows.length - 1, s + 1),
                                    ));
                            if (e.key === 'ArrowUp')
                                (e.preventDefault(),
                                    setSel((s) => Math.max(0, s - 1)));
                            if (e.key === 'Enter' && rows[sel])
                                (e.preventDefault(), onPick(rows[sel]));
                        }}
                    />
                </div>
                <ul className="h-72 divide-y divide-gray-100 overflow-auto rounded-md border border-gray-200 dark:divide-slate-800 dark:border-slate-700">
                    {rows.map((r, i) => (
                        <li key={`${r.kind}${r.id}`}>
                            <button
                                type="button"
                                onClick={() => setSel(i)}
                                onDoubleClick={() => onPick(r)}
                                className={cn(
                                    'flex w-full items-center gap-2 px-2 py-1.5 text-left text-[13px]',
                                    sel === i
                                        ? 'bg-brand-soft'
                                        : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                                )}
                            >
                                <Icon className="size-3.5 text-gray-500" />
                                <span className="min-w-0 flex-1 truncate">
                                    {r.label}
                                </span>
                                {r.sub && (
                                    <span className="text-[11px] text-gray-500">
                                        {r.sub}
                                    </span>
                                )}
                            </button>
                        </li>
                    ))}
                    {rows.length === 0 && (
                        <li className="p-3 text-[12px] text-gray-400">
                            {kind === 'person' && !q
                                ? t('Type a name to search.')
                                : t('Nothing found.')}
                        </li>
                    )}
                </ul>
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button
                        disabled={!rows[sel]}
                        onClick={() => rows[sel] && onPick(rows[sel])}
                    >
                        {t('Choose')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Kies je een behandelaar: groep blijft als die erin zit, anders de eerste groep van die behandelaar. */
export function applyPick(
    p: Pick,
    groups: Group[],
    current: { group: number | null; operator: number | null },
) {
    if (p.kind === 'group') {
        const g = groups.find((x) => x.value === p.id);
        return {
            group: p.id,
            operator: g?.operators.some((o) => o.value === current.operator)
                ? current.operator
                : null,
        };
    }
    const inCurrent = groups
        .find((g) => g.value === current.group)
        ?.operators.some((o) => o.value === p.id);
    const first = groups.find((g) => g.operators.some((o) => o.value === p.id));
    return {
        group: inCurrent ? current.group : (first?.value ?? current.group),
        operator: p.id,
    };
}
