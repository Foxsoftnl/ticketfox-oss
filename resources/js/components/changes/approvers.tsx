import { router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    Clock,
    Headset,
    ThumbsDown,
    ThumbsUp,
    UserRound,
    Users,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { input } from '@/components/card/form-bits';
import { OptionComplete } from '@/components/fields/inline-complete';
import { PickMenu } from '@/components/fields/pick-menu';
import { RelationSelect, lookup } from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

import { t, tc } from '@/lib/i18n';
type Opt = { value: number; label: string };
export type ApproverPick = {
    user_id: number | null;
    person_id: number | null;
    label: string;
};
export type ApproverRow = {
    id: number;
    kind: 'user' | 'person';
    name: string;
    status: 'pending' | 'approved' | 'rejected';
    note: string | null;
    at: string | null;
    mine: boolean;
};

/**
 * Goedkeurders van een autorisatie-activiteit: eerst kiezen "één persoon" of "meerdere". Bij meerdere een venster
 * zoals "Zijbalk aanpassen": links beschikbaar (behandelaars, groepen, personen via de SSP), rechts gekozen.
 */
export function ApproversEditor({
    value,
    mode,
    onChange,
    onMode,
    operators,
    groups,
    disabled,
}: {
    value: ApproverPick[];
    mode: 'all' | 'any';
    onChange: (v: ApproverPick[]) => void;
    onMode: (m: 'all' | 'any') => void;
    operators: Opt[];
    groups: (Opt & { operators: Opt[] })[];
    disabled?: boolean;
}) {
    const [multi, setMulti] = useState(value.length > 1);
    const [dialog, setDialog] = useState(false);
    const [singleKind, setSingleKind] = useState<'user' | 'person'>(
        value[0]?.person_id ? 'person' : 'user',
    );
    const single = value[0] ?? null;
    return (
        <div className="space-y-1.5">
            <div className="flex items-center gap-4 text-[13px]">
                {([false, true] as const).map((m) => (
                    <label
                        key={String(m)}
                        className="flex items-center gap-1.5"
                    >
                        <input
                            type="radio"
                            disabled={disabled}
                            checked={multi === m}
                            onChange={() => {
                                setMulti(m);
                                if (!m && value.length > 1)
                                    onChange(value.slice(0, 1));
                            }}
                        />
                        {m ? t('Multiple persons') : t('One person')}
                    </label>
                ))}
            </div>
            {!multi ? (
                <div className="grid grid-cols-[130px_minmax(0,1fr)_auto] items-center gap-1.5">
                    <select
                        className={input}
                        disabled={disabled}
                        value={singleKind}
                        onChange={(e) => (
                            setSingleKind(e.target.value as 'user' | 'person'),
                            onChange([])
                        )}
                    >
                        <option value="user">{t('Operator')}</option>
                        <option value="person">{t('Person (SSP)')}</option>
                    </select>
                    {singleKind === 'user' ? (
                        <OptionComplete
                            value={single?.user_id ?? null}
                            options={operators}
                            disabled={disabled}
                            onChange={(id) => {
                                const o = operators.find((x) => x.value === id);
                                onChange(
                                    o
                                        ? [
                                              {
                                                  user_id: o.value,
                                                  person_id: null,
                                                  label: o.label,
                                              },
                                          ]
                                        : [],
                                );
                            }}
                        />
                    ) : (
                        <RelationSelect
                            resource="personen"
                            disabled={disabled}
                            value={
                                single?.person_id
                                    ? {
                                          id: single.person_id,
                                          label: single.label,
                                      }
                                    : null
                            }
                            onChange={(o) =>
                                onChange(
                                    o
                                        ? [
                                              {
                                                  user_id: null,
                                                  person_id: o.id,
                                                  label: o.label,
                                              },
                                          ]
                                        : [],
                                )
                            }
                        />
                    )}
                    <PickMenu
                        kinds={['user', 'person']}
                        groups={groups}
                        operators={operators}
                        mailUserId={single?.user_id ?? null}
                        disabled={disabled}
                        onPick={(p) => {
                            if (p.kind === 'group') return;
                            setSingleKind(
                                p.kind === 'user' ? 'user' : 'person',
                            );
                            onChange([
                                {
                                    user_id: p.kind === 'user' ? p.id : null,
                                    person_id:
                                        p.kind === 'person' ? p.id : null,
                                    label: p.label,
                                },
                            ]);
                        }}
                    />
                </div>
            ) : (
                <>
                    <div className="flex flex-wrap items-center gap-1.5">
                        {value.map((v) => (
                            <span
                                key={
                                    v.user_id
                                        ? `u${v.user_id}`
                                        : `p${v.person_id}`
                                }
                                className="inline-flex items-center gap-1 rounded border border-gray-300 bg-gray-50 px-1.5 py-px text-[12px] dark:border-slate-700 dark:bg-slate-800"
                            >
                                {v.user_id ? (
                                    <Headset className="size-3 text-gray-500" />
                                ) : (
                                    <UserRound className="size-3 text-gray-500" />
                                )}
                                {v.label}
                            </span>
                        ))}
                        {value.length === 0 && (
                            <span className="text-[12px] text-gray-500">
                                {t('Nobody chosen yet.')}
                            </span>
                        )}
                        {!disabled && (
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => setDialog(true)}
                            >
                                <Users />{' '}
                                {value.length ? t('Change…') : t('Choose…')}
                            </Button>
                        )}
                    </div>
                    <div className="flex items-center gap-4 text-[12px]">
                        {(['all', 'any'] as const).map((m) => (
                            <label
                                key={m}
                                className="flex items-center gap-1.5"
                            >
                                <input
                                    type="radio"
                                    disabled={disabled}
                                    checked={mode === m}
                                    onChange={() => onMode(m)}
                                />
                                {m === 'all'
                                    ? t('Everyone must approve')
                                    : t('One approval is enough')}
                            </label>
                        ))}
                    </div>
                    {dialog && (
                        <ApproversDialog
                            value={value}
                            operators={operators}
                            groups={groups}
                            onClose={() => setDialog(false)}
                            onSave={(v) => (onChange(v), setDialog(false))}
                        />
                    )}
                </>
            )}
            <p className="text-[11px] text-gray-500">
                {t('Operators decide on this card (notification), persons via the SSP (email). One rejection = rejected.')}
            </p>
        </div>
    );
}

type Avail = {
    key: string;
    label: string;
    sub?: string;
    picks: ApproverPick[];
};

/** Venster: links beschikbaar (soort + zoeken), rechts gekozen; pijlen of dubbelklik om te verplaatsen. */
function ApproversDialog({
    value,
    operators,
    groups,
    onClose,
    onSave,
}: {
    value: ApproverPick[];
    operators: Opt[];
    groups: (Opt & { operators: Opt[] })[];
    onClose: () => void;
    onSave: (v: ApproverPick[]) => void;
}) {
    const [chosen, setChosen] = useState<ApproverPick[]>(value);
    const [kind, setKind] = useState<'user' | 'group' | 'person'>('user');
    const [q, setQ] = useState('');
    const [persons, setPersons] = useState<Option[]>([]);
    const [selLeft, setSelLeft] = useState<string | null>(null);
    const [selRight, setSelRight] = useState<number | null>(null);
    const keyOf = (p: ApproverPick) =>
        p.user_id ? `u${p.user_id}` : `p${p.person_id}`;
    const isChosen = (p: ApproverPick) =>
        chosen.some((c) => keyOf(c) === keyOf(p));

    useEffect(() => {
        if (kind !== 'person') return;
        const t = setTimeout(
            () => void lookup('personen', q).then(setPersons),
            180,
        );
        return () => clearTimeout(t);
    }, [kind, q]);

    const term = q.trim().toLowerCase();
    const available: Avail[] =
        kind === 'user'
            ? operators
                  .filter((o) => !term || o.label.toLowerCase().includes(term))
                  .map((o) => ({
                      key: `u${o.value}`,
                      label: o.label,
                      picks: [
                          { user_id: o.value, person_id: null, label: o.label },
                      ],
                  }))
                  .filter((a) => !isChosen(a.picks[0]))
            : kind === 'group'
              ? groups
                    .filter(
                        (g) => !term || g.label.toLowerCase().includes(term),
                    )
                    .map((g) => ({
                        key: `g${g.value}`,
                        label: g.label,
                        sub: tc(':count operator|:count operators', g.operators.length),
                        picks: g.operators.map((o) => ({
                            user_id: o.value,
                            person_id: null,
                            label: o.label,
                        })),
                    }))
              : persons
                    .map((p) => ({
                        key: `p${p.id}`,
                        label: p.label,
                        sub: p.sub ?? undefined,
                        picks: [
                            { user_id: null, person_id: p.id, label: p.label },
                        ],
                    }))
                    .filter((a) => !isChosen(a.picks[0]));

    const add = (key?: string) => {
        const a = available.find((x) => x.key === (key ?? selLeft));
        if (!a) return;
        setChosen((c) => [
            ...c,
            ...a.picks.filter((p) => !c.some((x) => keyOf(x) === keyOf(p))),
        ]);
        setSelLeft(null);
    };
    const remove = (i?: number) => {
        const idx = i ?? selRight;
        if (idx == null) return;
        setChosen((c) => c.filter((_, j) => j !== idx));
        setSelRight(null);
    };
    const list =
        'h-72 divide-y divide-gray-100 overflow-auto rounded-md border border-gray-200 dark:divide-slate-800 dark:border-slate-700';
    const row = (on: boolean) =>
        cn(
            'flex w-full cursor-default items-center gap-2 px-2 py-1.5 text-left text-[13px]',
            on ? 'bg-brand-soft' : 'hover:bg-gray-50 dark:hover:bg-slate-800',
        );
    const iconBtn =
        'flex size-8 items-center justify-center rounded-full border border-gray-300 text-gray-600 hover:bg-gray-100 disabled:opacity-30 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800';

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>{t('Approval needed from')}</DialogTitle>
                    <DialogDescription>
                        {t('Choose operators, a whole group (e.g. CAB) or persons who decide via the SSP. Double-click to move.')}
                    </DialogDescription>
                </DialogHeader>
                <div className="grid grid-cols-[1fr_auto_1fr] items-start gap-3">
                    <div>
                        <div className="mb-1.5 flex gap-1.5">
                            <select
                                className={cn(input, 'w-52')}
                                value={kind}
                                onChange={(e) => (
                                    setKind(e.target.value as typeof kind),
                                    setSelLeft(null)
                                )}
                            >
                                <option value="user">{t('Operators')}</option>
                                <option value="group">
                                    {t('Operator groups')}
                                </option>
                                <option value="person">{t('Persons (SSP)')}</option>
                            </select>
                            <input
                                className={input}
                                placeholder={t('Search…')}
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                            />
                        </div>
                        <ul className={list}>
                            {available.map((a) => (
                                <li key={a.key}>
                                    <button
                                        type="button"
                                        className={row(selLeft === a.key)}
                                        onClick={() => setSelLeft(a.key)}
                                        onDoubleClick={() => add(a.key)}
                                    >
                                        {kind === 'group' ? (
                                            <Users className="size-3.5 text-gray-500" />
                                        ) : kind === 'user' ? (
                                            <Headset className="size-3.5 text-gray-500" />
                                        ) : (
                                            <UserRound className="size-3.5 text-gray-500" />
                                        )}
                                        <span className="min-w-0 flex-1 truncate">
                                            {a.label}
                                        </span>
                                        {a.sub && (
                                            <span className="text-[11px] text-gray-500">
                                                {a.sub}
                                            </span>
                                        )}
                                    </button>
                                </li>
                            ))}
                            {available.length === 0 && (
                                <li className="p-3 text-[12px] text-gray-400">
                                    {kind === 'person' && !q
                                        ? t('Type a name to search.')
                                        : t('Nothing found.')}
                                </li>
                            )}
                        </ul>
                    </div>
                    <div className="flex flex-col gap-2 pt-12">
                        <button
                            type="button"
                            className={iconBtn}
                            disabled={!selLeft}
                            onClick={() => add()}
                            title={t('Add')}
                        >
                            <ArrowRight className="size-4" />
                        </button>
                        <button
                            type="button"
                            className={iconBtn}
                            disabled={selRight == null}
                            onClick={() => remove()}
                            title={t('Delete')}
                        >
                            <ArrowLeft className="size-4" />
                        </button>
                    </div>
                    <div>
                        <div className="mb-1.5 flex h-8 items-center text-[12px] font-medium text-gray-500">
                            {t('Chosen (:count)', { count: chosen.length })}
                        </div>
                        <ul className={list}>
                            {chosen.map((c, i) => (
                                <li key={keyOf(c)}>
                                    <button
                                        type="button"
                                        className={row(selRight === i)}
                                        onClick={() => setSelRight(i)}
                                        onDoubleClick={() => remove(i)}
                                    >
                                        {c.user_id ? (
                                            <Headset className="size-3.5 text-gray-500" />
                                        ) : (
                                            <UserRound className="size-3.5 text-gray-500" />
                                        )}
                                        <span className="min-w-0 flex-1 truncate">
                                            {c.label}
                                        </span>
                                        <span className="text-[11px] text-gray-500">
                                            {c.user_id
                                                ? t('operator')
                                                : t('via SSP')}
                                        </span>
                                    </button>
                                </li>
                            ))}
                            {chosen.length === 0 && (
                                <li className="p-3 text-[12px] text-gray-400">
                                    {t('Nobody chosen yet.')}
                                </li>
                            )}
                        </ul>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button onClick={() => onSave(chosen)}>{t('Save')}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Stand van zaken per goedkeurder, met je eigen besluit als je zelf aan de beurt bent. */
export function ApproversStatus({
    activityId,
    rows,
    phaseStarted,
}: {
    activityId: number;
    rows: ApproverRow[];
    phaseStarted: boolean;
}) {
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const mine = rows.find((r) => r.mine);
    const decide = (decision: 'approve' | 'reject') => {
        if (decision === 'reject' && !note.trim())
            return setError(t('Indicate why you are rejecting.'));
        setBusy(true);
        router.post(
            `/activiteiten/${activityId}/besluit`,
            { decision, note },
            {
                preserveScroll: true,
                onError: (e) => setError(Object.values(e)[0] ?? null),
                onFinish: () => setBusy(false),
                onSuccess: () => setNote(''),
            },
        );
    };
    if (!rows.length) return null;
    const done = rows.filter((r) => r.status === 'approved').length;
    return (
        <div className="space-y-2">
            <div className="text-[12px] text-gray-600 dark:text-slate-400">
                {t(':done of :total approved', { done, total: rows.length })}
                {!phaseStarted && ` · ${t('will be requested as soon as the phase starts')}`}
            </div>
            <ul className="divide-y divide-gray-200 rounded border border-gray-200 dark:divide-slate-700 dark:border-slate-700">
                {rows.map((r) => (
                    <li
                        key={r.id}
                        className="flex items-start gap-2 px-2 py-1.5 text-[13px]"
                    >
                        <span
                            className={cn(
                                'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full',
                                r.status === 'approved' &&
                                    'bg-green-100 text-green-700',
                                r.status === 'rejected' &&
                                    'bg-red-100 text-red-700',
                                r.status === 'pending' &&
                                    'bg-gray-100 text-gray-500 dark:bg-slate-800',
                            )}
                        >
                            {r.status === 'approved' ? (
                                <Check className="size-3.5" />
                            ) : r.status === 'rejected' ? (
                                <X className="size-3.5" />
                            ) : (
                                <Clock className="size-3" />
                            )}
                        </span>
                        <span className="min-w-0 flex-1">
                            <span className="font-medium">{r.name}</span>
                            <span className="ml-1 text-[11px] text-gray-500">
                                {r.kind === 'person'
                                    ? t('via SSP')
                                    : t('operator')}
                            </span>
                            {r.at && (
                                <span className="ml-1 text-[11px] text-gray-500">
                                    · {r.at}
                                </span>
                            )}
                            {r.note && (
                                <span className="block text-[12px] text-gray-600 italic dark:text-slate-400">
                                    "{r.note}"
                                </span>
                            )}
                        </span>
                    </li>
                ))}
            </ul>
            {mine && phaseStarted && (
                <div className="space-y-1.5 rounded border border-primary/40 bg-brand-soft p-2">
                    <div className="text-[12px] font-semibold">
                        {t('Your decision')}
                    </div>
                    <textarea
                        rows={2}
                        className={cn(input, 'h-auto py-1')}
                        placeholder={t('Explanation (required when rejecting)')}
                        value={note}
                        onChange={(e) => (
                            setNote(e.target.value),
                            setError(null)
                        )}
                    />
                    {error && (
                        <p className="text-[12px] text-red-600">{error}</p>
                    )}
                    <div className="flex gap-2">
                        <Button
                            size="sm"
                            disabled={busy}
                            onClick={() => decide('approve')}
                        >
                            <ThumbsUp /> {t('Approved')}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={busy}
                            onClick={() => decide('reject')}
                        >
                            <ThumbsDown /> {t('Rejected')}
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
