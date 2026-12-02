import { router } from '@inertiajs/react';
import { Flag, Pencil, ThumbsDown, ThumbsUp, Trash2 } from 'lucide-react';
import { useSystemActions } from '@/hooks/use-system-actions';
import { useState } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { RichEditor, RichText } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import { LinkedText } from '@/components/linked-text';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type CardTimelineEntry = {
    id: number;
    type: 'action' | 'system' | 'decision';
    body: string;
    author: string;
    at: string;
    via_portal?: boolean;
    decision?: 'approved' | 'rejected' | null;
    /** Besluit over een activiteit (op de wijziging): "A2611 014 Akkoord leidinggevende" */
    about?: string | null;
    /** Gemarkeerd (geel), zoals bij meldingen */
    flagged?: boolean;
    edited_at?: string | null;
    /** Eigen actie of toelichting bij een besluit (of applicatiebeheerder): tekst bewerken */
    can_edit?: boolean;
    /** Eigen actie: verwijderen (een besluit blijft altijd staan) */
    can_delete?: boolean;
    /** Bestede tijd bij deze actie (minuten), met reden */
    time?: number | null;
    time_reason?: string | null;
};

/**
 * Actie + tijdlijn op een kaart (probleem, wijziging, activiteit), in dezelfde stijl als de melding:
 * geen kaders, grijze scheidingslijnen, systeemregels klein en grijs.
 */
export function CardTimeline({
    value,
    entries,
    disabled,
    onChange,
    links,
}: {
    /** Nummers in de tijdlijn aanklikbaar (nummer → adres) */
    links?: Record<string, string>;
    value: string;
    entries: CardTimelineEntry[];
    disabled?: boolean;
    onChange: (v: string) => void;
}) {
    // Systeemacties tonen (persoonlijke voorkeur)
    const [showSystem] = useSystemActions();
    const shown = showSystem
        ? entries
        : entries.filter((a) => a.type !== 'system');
    return (
        <div>
            {!disabled && (
                <RichEditor
                    value={value}
                    onChange={onChange}
                    minHeight={80}
                    placeholder={t('Action')}
                />
            )}
            {shown.length > 0 && (
                <ol className="mt-4 border-t border-gray-300 dark:border-slate-600">
                    {shown.map((a) =>
                        a.type === 'decision' ? (
                            <li
                                key={a.id}
                                className="flex gap-2.5 border-b border-gray-300 px-2 py-2.5 dark:border-slate-600"
                            >
                                <span
                                    className={cn(
                                        'mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full',
                                        a.decision === 'approved'
                                            ? 'bg-green-100 text-green-700 dark:bg-green-950/50 dark:text-green-400'
                                            : 'bg-red-100 text-red-700 dark:bg-red-950/50 dark:text-red-400',
                                    )}
                                >
                                    {a.decision === 'approved' ? (
                                        <ThumbsUp className="size-4" />
                                    ) : (
                                        <ThumbsDown className="size-4" />
                                    )}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <div className="text-[12px] text-gray-500">
                                        <span
                                            className={cn(
                                                'font-semibold',
                                                a.decision === 'approved'
                                                    ? 'text-green-700 dark:text-green-400'
                                                    : 'text-red-700 dark:text-red-400',
                                            )}
                                        >
                                            {a.decision === 'approved'
                                                ? t('Approved')
                                                : t('Rejected')}
                                        </span>
                                        {a.about && <> · {a.about}</>} ·{' '}
                                        <span className="font-semibold text-gray-700 dark:text-slate-300">
                                            {a.author}
                                        </span>
                                        {a.via_portal &&
                                            ` (${t('via self-service portal')})`}{' '}
                                        · {a.at}
                                    </div>
                                    <DecisionNote
                                        entry={a}
                                        links={links}
                                        canWrite={!disabled}
                                    />
                                </div>
                            </li>
                        ) : a.type === 'system' ? (
                            <li
                                key={a.id}
                                className="border-b border-gray-300 px-2 py-1.5 text-[11px] text-gray-500 dark:border-slate-600"
                            >
                                <LinkedText
                                    text={a.body.replace(/<[^>]+>/g, '')}
                                    links={links}
                                />
                                {a.author ? ` ${t('by :name', { name: a.author })}` : ''} · {a.at}
                            </li>
                        ) : (
                            <ActionEntry
                                key={a.id}
                                entry={a}
                                links={links}
                                canWrite={!disabled}
                            />
                        ),
                    )}
                </ol>
            )}
        </div>
    );
}

const iconBtn =
    'flex size-5 items-center justify-center rounded text-gray-400 opacity-0 transition group-hover:opacity-100 focus-visible:opacity-100 hover:bg-gray-100 hover:text-gray-700 dark:text-slate-500 dark:hover:bg-slate-800 dark:hover:text-slate-200';

/** Actie in de tijdlijn: markeren, bewerken en verwijderen zoals bij meldingen. */
function ActionEntry({
    entry: a,
    links,
    canWrite,
}: {
    entry: CardTimelineEntry;
    links?: Record<string, string>;
    canWrite: boolean;
}) {
    const [editing, setEditing] = useState(false);
    const [draft, setDraft] = useState(a.body);
    const { ask, dialog } = useConfirm();
    const url = `/kaartacties/${a.id}`;
    return (
        <li
            className={cn(
                'group border-b border-gray-300 px-2 py-2.5 dark:border-slate-600',
                a.flagged && 'bg-yellow-100 dark:bg-yellow-900/30',
            )}
        >
            {dialog}
            <div className="mb-1 flex items-center gap-2 text-[12px] text-gray-500">
                <span className="font-semibold text-gray-700 dark:text-slate-300">
                    {a.author}
                </span>
                {!!a.time && (
                    <span title={a.time_reason ?? undefined}>
                        {t('Time spent :time', { time: `${Math.floor(a.time / 60)}:${String(a.time % 60).padStart(2, '0')}` })}
                        {a.time_reason ? ` · ${a.time_reason}` : ''}
                    </span>
                )}
                <span
                    className="ml-auto"
                    title={
                        a.edited_at ? t('Edited on :date', { date: a.edited_at }) : undefined
                    }
                >
                    {a.at}
                    {a.edited_at && ` (${t('edited')})`}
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
                    <div className="flex justify-end gap-2">
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                setDraft(a.body);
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
                                    { body: draft },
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
                <RichText html={a.body} links={links} />
            )}
            {canWrite && !editing && a.type === 'action' && (
                <div className="mt-1 flex justify-end gap-0.5">
                    <button
                        type="button"
                        className={cn(
                            iconBtn,
                            a.flagged &&
                                'text-yellow-600 opacity-100 dark:text-yellow-400',
                        )}
                        title={
                            a.flagged
                                ? t('Remove marking')
                                : t('Mark action')
                        }
                        onClick={() =>
                            router.patch(
                                url,
                                { flagged: !a.flagged },
                                { preserveScroll: true, preserveState: true },
                            )
                        }
                    >
                        <Flag className="size-3" />
                    </button>
                    {a.can_edit && (
                        <>
                            <button
                                type="button"
                                className={iconBtn}
                                title={t('Edit')}
                                onClick={() => {
                                    setDraft(a.body);
                                    setEditing(true);
                                }}
                            >
                                <Pencil className="size-3" />
                            </button>
                            {a.can_delete !== false && (
                                <button
                                    type="button"
                                    className={cn(
                                        iconBtn,
                                        'hover:text-red-600',
                                    )}
                                    title={t('Delete')}
                                    onClick={async () =>
                                        (await ask({
                                            title: t('Delete this action?'),
                                            confirmLabel: t('Delete'),
                                            destructive: true,
                                        })) &&
                                        router.delete(url, {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    <Trash2 className="size-3" />
                                </button>
                            )}
                        </>
                    )}
                </div>
            )}
        </li>
    );
}

/** Toelichting bij een besluit: tonen, en (eigen toelichting of applicatiebeheerder) aanpassen; het besluit zelf blijft. */
function DecisionNote({
    entry: a,
    links,
    canWrite,
}: {
    entry: CardTimelineEntry;
    links?: Record<string, string>;
    canWrite: boolean;
}) {
    const [editing, setEditing] = useState(false);
    const [draft, setDraft] = useState(a.body);
    if (editing)
        return (
            <div className="mt-1 space-y-2">
                <RichEditor
                    value={draft}
                    onChange={setDraft}
                    minHeight={70}
                    autoFocus
                />
                <div className="flex justify-end gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => setEditing(false)}
                    >
                        {t('Cancel')}
                    </Button>
                    <Button
                        size="sm"
                        onClick={() =>
                            router.patch(
                                `/kaartacties/${a.id}`,
                                { body: draft },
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
        );
    return (
        <div className="group/note flex items-start gap-2">
            {a.body ? (
                <div className="mt-0.5 min-w-0 flex-1 text-[13px] whitespace-pre-line">
                    <RichText html={a.body} links={links} />
                </div>
            ) : (
                <span className="flex-1" />
            )}
            {canWrite && a.can_edit && (
                <button
                    type="button"
                    className={cn(
                        iconBtn,
                        'opacity-0 group-hover/note:opacity-100',
                    )}
                    title={
                        a.body
                            ? t('Edit explanation')
                            : t('Add explanation')
                    }
                    onClick={() => {
                        setDraft(a.body);
                        setEditing(true);
                    }}
                >
                    <Pencil className="size-3" />
                </button>
            )}
            {a.edited_at && (
                <span
                    className="text-[11px] text-gray-400"
                    title={t('Edited on :date', { date: a.edited_at })}
                >
                    (bewerkt)
                </span>
            )}
        </div>
    );
}
