import { LinkedActivities } from '@/components/changes/linked-activities';
import type { LinkedActivity } from '@/components/changes/linked-activities';
import { router } from '@inertiajs/react';
import { CalendarPlus, Link2, Unlink } from 'lucide-react';
import { useState } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { LinkDialog } from '@/components/link-dialog';
import { ProblemBlock } from '@/components/tickets/problem-link';
import { useModules } from '@/lib/modules';
import type { TicketProblem } from '@/components/tickets/problem-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type LinkPerson = {
    id: number;
    name: string;
    number: string | null;
    organisation: string | null;
    location: string | null;
    phone: string | null;
    department: string | null;
    job_title: string | null;
};
export type LinkAppointment = {
    id: number;
    number: string;
    title: string;
    operator: string | null;
    when: string;
    past: boolean;
};
export type LinkKnowledge = {
    id: number;
    number: string;
    title: string;
    folder: string | null;
    archived: boolean;
};
export type LinkAsset = {
    id: number;
    number: string;
    type: string | null;
    summary: string | null;
    operational: boolean;
    is_object: boolean;
};

export type LinkChange = {
    id: number;
    number: string;
    subject: string;
    phase: string;
    relation: string | null;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Tabblad Koppelingen: subtabbladen Personen en Middelen, met Koppelmagiër en Ontkoppelen. */
export function LinksTab({
    ticketId,
    persons,
    assets,
    knowledge,
    appointments,
    canPlan,
    canWrite,
    problem,
    changes,
    activities,
    canCreateProblem,
    canCreateChange,
    onLinkProblem,
    majorPanel,
    majorCount,
}: {
    /** Major melding: subtabblad "Meldingen" (gekoppelde meldingen) vooraan */
    majorPanel?: React.ReactNode;
    majorCount?: number;
    problem?: TicketProblem | null;
    changes?: LinkChange[];
    /** Gekoppelde wijzigingsactiviteiten (koppelen gebeurt op de activiteit) */
    activities?: LinkedActivity[];
    canCreateProblem?: boolean;
    canCreateChange?: boolean;
    onLinkProblem?: () => void;
    appointments: LinkAppointment[];
    canPlan: boolean;
    ticketId: number;
    persons: LinkPerson[];
    assets: LinkAsset[];
    knowledge: LinkKnowledge[];
    canWrite: boolean;
}) {
    const [sub, setSub] = useState<
        | 'meldingen'
        | 'personen'
        | 'middelen'
        | 'kennisitems'
        | 'afspraken'
        | 'problemen'
        | 'wijzigingen'
        | 'activiteiten'
    >(majorPanel ? 'meldingen' : 'personen');
    const features = useModules();
    const { ask, dialog: confirmDialog } = useConfirm();
    const [changeDialog, setChangeDialog] = useState(false);
    const [picked, setPicked] = useState<Set<number>>(new Set());
    const [dialog, setDialog] = useState(false);
    const rows: { id: number }[] =
        sub === 'personen'
            ? persons
            : sub === 'middelen'
              ? assets
              : sub === 'kennisitems'
                ? knowledge
                : appointments;
    const post = (ids: number[], unlink = false) =>
        router.post(
            `/meldingen/${ticketId}/koppelingen/${sub}`,
            { ids, unlink },
            { preserveScroll: true, onSuccess: () => setPicked(new Set()) },
        );
    const th = 'px-2 py-1.5 text-left font-semibold';
    const toggle = (id: number, on: boolean) => {
        const n = new Set(picked);
        if (on) n.add(id);
        else n.delete(id);
        setPicked(n);
    };

    const nav = (
        <nav className="mb-3 flex gap-1 border-b border-gray-200 dark:border-slate-700">
            {(
                [
                    ...(majorPanel
                        ? ([
                              ['meldingen', t('Tickets (:count)', { count: majorCount ?? 0 })],
                          ] as const)
                        : []),
                    ['personen', t('Persons (:count)', { count: persons.length })],
                    // Instellingen → Functies: uitgeschakelde functies niet tonen
                    ...(features.assets
                        ? ([
                              ['middelen', t('Assets (:count)', { count: assets.length })],
                          ] as const)
                        : []),
                    ...(features.knowledge
                        ? ([
                              [
                                  'kennisitems',
                                  t('Knowledge articles (:count)', { count: knowledge.length }),
                              ],
                          ] as const)
                        : []),
                    ['afspraken', t('Appointments (:count)', { count: appointments.length })],
                    ...(problem !== undefined
                        ? ([
                              ['problemen', t('Problems (:count)', { count: problem ? 1 : 0 })],
                          ] as const)
                        : []),
                    ...(changes !== undefined
                        ? ([
                              [
                                  'wijzigingen',
                                  t('Changes (:count)', { count: changes.length }),
                              ],
                          ] as const)
                        : []),
                    ...(activities !== undefined
                        ? ([
                              [
                                  'activiteiten',
                                  t('Activities (:count)', { count: activities.length }),
                              ],
                          ] as const)
                        : []),
                ] as const
            ).map(([k, label]) => (
                <button
                    key={k}
                    type="button"
                    onClick={() => {
                        setSub(k);
                        setPicked(new Set());
                    }}
                    className={cn(
                        '-mb-px border-b-2 px-3 py-1 text-xs font-semibold tracking-wide uppercase',
                        sub === k
                            ? 'border-primary text-primary'
                            : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-400',
                    )}
                >
                    {label}
                </button>
            ))}
        </nav>
    );

    return (
        <div className="px-6 py-4">
            {confirmDialog}
            {nav}
            {sub === 'meldingen' ? (
                <div className="-mx-6 -mt-3">{majorPanel}</div>
            ) : (
                <>
                    {sub === 'problemen' && (
                        <div>
                            <div className="mb-2 flex justify-end gap-2">
                                {canWrite && (
                                    <Button size="sm" onClick={onLinkProblem}>
                                        <Link2 />{' '}
                                        {problem
                                            ? t('Link another problem')
                                            : t('Link to problem')}
                                    </Button>
                                )}
                                {canWrite && problem && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={async () =>
                                            (await ask({
                                                title: t('Unlink ticket from problem :number?', { number: problem.number }),
                                                confirmLabel: t('Unlink'),
                                                destructive: true,
                                            })) &&
                                            router.delete(
                                                `/meldingen/${ticketId}/probleem`,
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <Unlink /> {t('Unlink')}
                                    </Button>
                                )}
                                {canCreateProblem && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            open(
                                                `/problemen/nieuw?melding=${ticketId}`,
                                            )
                                        }
                                    >
                                        {t('New problem')}
                                    </Button>
                                )}
                            </div>
                            {problem ? (
                                <ProblemBlock
                                    problem={problem}
                                    canWrite={canWrite}
                                />
                            ) : (
                                <p className="rounded border border-gray-300 bg-white px-3 py-3 text-[13px] text-gray-500 dark:border-slate-700 dark:bg-slate-900">
                                    {t('This ticket is not linked to a problem. Link it to an existing problem or create a new problem.')}
                                </p>
                            )}
                        </div>
                    )}
                    {sub === 'activiteiten' && activities && (
                        <LinkedActivities rows={activities} />
                    )}
                    {sub === 'wijzigingen' && changes && (
                        <div>
                            <div className="mb-2 flex justify-end gap-2">
                                {canWrite && (
                                    <Button
                                        size="sm"
                                        onClick={() => setChangeDialog(true)}
                                    >
                                        <Link2 /> {t('Link to change')}
                                    </Button>
                                )}
                                {canCreateChange && (
                                    <>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                open(
                                                    `/wijzigingen/nieuw?melding=${ticketId}`,
                                                )
                                            }
                                        >
                                            {t('New simple change')}
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                open(
                                                    `/wijzigingen/nieuw?melding=${ticketId}&soort=uitgebreid`,
                                                )
                                            }
                                        >
                                            {t('New extended change')}
                                        </Button>
                                    </>
                                )}
                            </div>
                            <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white text-[13px] dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                                {changes.length === 0 && (
                                    <li className="px-3 py-3 text-gray-500">
                                        {t('Not linked to a change.')}
                                    </li>
                                )}
                                {changes.map((c) => (
                                    <li
                                        key={c.id}
                                        className="flex items-center gap-3 px-3 py-1.5"
                                    >
                                        <button
                                            type="button"
                                            className="shrink-0 text-primary hover:underline"
                                            onClick={() =>
                                                open(`/wijzigingen/${c.id}`)
                                            }
                                        >
                                            {c.number}
                                        </button>
                                        <span className="truncate">
                                            {c.subject}
                                        </span>
                                        <span className="ml-auto shrink-0 text-gray-500">
                                            {c.phase}
                                        </span>
                                        <span
                                            className={cn(
                                                'shrink-0 rounded px-1.5 text-[11px]',
                                                c.relation === 'caused'
                                                    ? 'bg-red-50 text-red-700'
                                                    : 'bg-green-50 text-green-700',
                                            )}
                                        >
                                            {c.relation === 'caused'
                                                ? t('Caused by')
                                                : t('Solved by')}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                            <LinkDialog
                                open={changeDialog}
                                onOpenChange={setChangeDialog}
                                title={t('Link ticket to change')}
                                resource="wijzigingen"
                                exclude={changes.map((c) => c.id)}
                                single
                                onLink={(ids) =>
                                    ids[0] &&
                                    router.post(
                                        `/wijzigingen/${ids[0]}/koppelen`,
                                        {
                                            type: 'tickets',
                                            relation: 'solves',
                                            ids: [ticketId],
                                        },
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        </div>
                    )}
                    {sub === 'afspraken' && (
                        <div>
                            {canPlan && (
                                <div className="mb-2 flex justify-end">
                                    <Button
                                        size="sm"
                                        onClick={() =>
                                            open(
                                                `/afspraken/nieuw?ticket_id=${ticketId}`,
                                            )
                                        }
                                    >
                                        <CalendarPlus /> {t('Schedule appointment')}
                                    </Button>
                                </div>
                            )}
                            <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                                <table className="tf-grid w-full table-fixed text-[13px]">
                                    <thead className="bg-gray-100 dark:bg-slate-800">
                                        <tr>
                                            <th className={cn(th, 'w-32')}>
                                                {t('Number')}
                                            </th>
                                            <th className={th}>
                                                {t('Brief description')}
                                            </th>
                                            <th className={cn(th, 'w-48')}>
                                                {t('Operator')}
                                            </th>
                                            <th className={cn(th, 'w-56')}>
                                                {t('When')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {appointments.map((a) => (
                                            <tr
                                                key={a.id}
                                                onDoubleClick={() =>
                                                    open(`/afspraken/${a.id}`)
                                                }
                                                className={cn(
                                                    'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                                    a.past && 'text-gray-400',
                                                )}
                                            >
                                                <td className="px-2 py-1">
                                                    <button
                                                        type="button"
                                                        className="text-primary tabular-nums hover:underline"
                                                        onClick={() =>
                                                            open(
                                                                `/afspraken/${a.id}`,
                                                            )
                                                        }
                                                    >
                                                        {a.number}
                                                    </button>
                                                </td>
                                                <td className="truncate px-2 py-1">
                                                    {a.title}
                                                </td>
                                                <td className="truncate px-2 py-1">
                                                    {a.operator}
                                                </td>
                                                <td className="truncate px-2 py-1 tabular-nums">
                                                    {a.when}
                                                </td>
                                            </tr>
                                        ))}
                                        {appointments.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={4}
                                                    className="px-4 py-10 text-center text-gray-500"
                                                >
                                                    {t('No appointments for this ticket yet.')}
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {canWrite && sub !== 'afspraken' && (
                        <div className="mb-2 flex items-center justify-end gap-2">
                            <Button size="sm" onClick={() => setDialog(true)}>
                                <Link2 /> {t('Link wizard')}
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                disabled={!picked.size}
                                onClick={() => post([...picked], true)}
                            >
                                <Unlink /> {t('Unlink')}
                                {picked.size ? ` (${picked.size})` : ''}
                            </Button>
                        </div>
                    )}

                    {sub === 'kennisitems' && (
                        <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                            <table className="tf-grid w-full table-fixed text-[13px]">
                                <thead className="bg-gray-100 dark:bg-slate-800">
                                    <tr>
                                        <th className={th}>
                                            <Checkbox
                                                checked={
                                                    knowledge.length > 0 &&
                                                    picked.size ===
                                                        knowledge.length
                                                }
                                                onCheckedChange={(v) =>
                                                    setPicked(
                                                        v === true
                                                            ? new Set(
                                                                  knowledge.map(
                                                                      (r) =>
                                                                          r.id,
                                                                  ),
                                                              )
                                                            : new Set(),
                                                    )
                                                }
                                            />
                                        </th>
                                        <th className={cn(th, 'w-28')}>
                                            {t('Number')}
                                        </th>
                                        <th className={th}>{t('Title')}</th>
                                        <th className={cn(th, 'w-48')}>{t('Folder')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {knowledge.map((k) => (
                                        <tr
                                            key={k.id}
                                            onDoubleClick={() =>
                                                open(`/kennis/${k.id}`)
                                            }
                                            className={cn(
                                                'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                                picked.has(k.id) &&
                                                    'bg-brand-soft',
                                                k.archived && 'text-gray-400',
                                            )}
                                        >
                                            <td className="px-2 py-1">
                                                <Checkbox
                                                    checked={picked.has(k.id)}
                                                    onCheckedChange={(v) =>
                                                        toggle(k.id, v === true)
                                                    }
                                                />
                                            </td>
                                            <td className="px-2 py-1">
                                                <button
                                                    type="button"
                                                    className="text-primary tabular-nums hover:underline"
                                                    onClick={() =>
                                                        open(`/kennis/${k.id}`)
                                                    }
                                                >
                                                    {k.number}
                                                </button>
                                            </td>
                                            <td className="truncate px-2 py-1">
                                                {k.title}
                                            </td>
                                            <td className="truncate px-2 py-1">
                                                {k.folder}
                                            </td>
                                        </tr>
                                    ))}
                                    {knowledge.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="px-4 py-10 text-center text-gray-500"
                                            >
                                                {t('No knowledge articles linked yet. Choose "Apply" on a suggestion at the bottom right, or link via the Link wizard.')}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <div
                        className={cn(
                            'overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900',
                            (sub === 'kennisitems' ||
                                sub === 'afspraken' ||
                                sub === 'problemen' ||
                                sub === 'wijzigingen') &&
                                'hidden',
                        )}
                    >
                        <table className="tf-grid w-full table-fixed text-[13px]">
                            <thead className="bg-gray-100 dark:bg-slate-800">
                                {sub === 'personen' ? (
                                    <tr>
                                        <th className={th}>
                                            <Checkbox
                                                checked={
                                                    rows.length > 0 &&
                                                    picked.size === rows.length
                                                }
                                                onCheckedChange={(v) =>
                                                    setPicked(
                                                        v === true
                                                            ? new Set(
                                                                  rows.map(
                                                                      (r) =>
                                                                          r.id,
                                                                  ),
                                                              )
                                                            : new Set(),
                                                    )
                                                }
                                            />
                                        </th>
                                        <th className={th}>{t('Name')}</th>
                                        <th className={cn(th, 'w-28')}>
                                            {t('Number')}
                                        </th>
                                        <th className={cn(th, 'w-44')}>
                                            {t('Organisation')}
                                        </th>
                                        <th className={cn(th, 'w-40')}>
                                            {t('Site')}
                                        </th>
                                        <th className={cn(th, 'w-36')}>
                                            {t('Phone')}
                                        </th>
                                        <th className={cn(th, 'w-36')}>
                                            {t('Department')}
                                        </th>
                                        <th className={cn(th, 'w-36')}>
                                            {t('Job title')}
                                        </th>
                                    </tr>
                                ) : (
                                    <tr>
                                        <th className={th}>
                                            <Checkbox
                                                checked={
                                                    rows.length > 0 &&
                                                    picked.size === rows.length
                                                }
                                                onCheckedChange={(v) =>
                                                    setPicked(
                                                        v === true
                                                            ? new Set(
                                                                  rows.map(
                                                                      (r) =>
                                                                          r.id,
                                                                  ),
                                                              )
                                                            : new Set(),
                                                    )
                                                }
                                            />
                                        </th>
                                        <th className={cn(th, 'w-36')}>
                                            {t('Asset ID')}
                                        </th>
                                        <th className={cn(th, 'w-44')}>
                                            {t('Kind of asset')}
                                        </th>
                                        <th className={th}>{t('Description')}</th>
                                        <th className={cn(th, 'w-32')}>
                                            {t('Status')}
                                        </th>
                                        <th className={cn(th, 'w-28')}>
                                            {t('Object')}
                                        </th>
                                    </tr>
                                )}
                            </thead>
                            <tbody>
                                {sub === 'personen'
                                    ? persons.map((p) => (
                                          <tr
                                              key={p.id}
                                              onDoubleClick={() =>
                                                  open(`/personen/${p.id}`)
                                              }
                                              className={cn(
                                                  'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                                  picked.has(p.id) &&
                                                      'bg-brand-soft',
                                              )}
                                          >
                                              <td className="px-2 py-1">
                                                  <Checkbox
                                                      checked={picked.has(p.id)}
                                                      onCheckedChange={(v) =>
                                                          toggle(
                                                              p.id,
                                                              v === true,
                                                          )
                                                      }
                                                  />
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  <button
                                                      type="button"
                                                      className="text-primary hover:underline"
                                                      onClick={() =>
                                                          open(
                                                              `/personen/${p.id}`,
                                                          )
                                                      }
                                                  >
                                                      {p.name}
                                                  </button>
                                              </td>
                                              <td className="truncate px-2 py-1 tabular-nums">
                                                  {p.number}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {p.organisation}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {p.location}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {p.phone}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {p.department}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {p.job_title}
                                              </td>
                                          </tr>
                                      ))
                                    : assets.map((a) => (
                                          <tr
                                              key={a.id}
                                              onDoubleClick={() =>
                                                  open(`/assets/${a.id}`)
                                              }
                                              className={cn(
                                                  'hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                                  picked.has(a.id) &&
                                                      'bg-brand-soft',
                                              )}
                                          >
                                              <td className="px-2 py-1">
                                                  <Checkbox
                                                      checked={picked.has(a.id)}
                                                      onCheckedChange={(v) =>
                                                          toggle(
                                                              a.id,
                                                              v === true,
                                                          )
                                                      }
                                                  />
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  <button
                                                      type="button"
                                                      className="text-primary tabular-nums hover:underline"
                                                      onClick={() =>
                                                          open(
                                                              `/assets/${a.id}`,
                                                          )
                                                      }
                                                  >
                                                      {a.number}
                                                  </button>
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {a.type}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {a.summary}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {a.operational
                                                      ? t('Operational')
                                                      : t('Not operational')}
                                              </td>
                                              <td className="truncate px-2 py-1">
                                                  {a.is_object ? t('Yes') : ''}
                                              </td>
                                          </tr>
                                      ))}
                                {rows.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-4 py-10 text-center text-gray-500"
                                        >
                                            {sub === 'personen'
                                                ? t('No persons linked yet.')
                                                : t('No assets linked yet.')}
                                            {sub === 'middelen' &&
                                                ` ${t('The Object on the General tab is linked here automatically.')}`}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <LinkDialog
                        open={dialog}
                        onOpenChange={setDialog}
                        title={
                            sub === 'personen'
                                ? t('Link persons to this ticket')
                                : sub === 'middelen'
                                  ? t('Link assets to this ticket')
                                  : t('Link knowledge articles to this ticket')
                        }
                        resource={sub}
                        endpoint={
                            sub === 'middelen'
                                ? '/assets/zoeken'
                                : sub === 'kennisitems'
                                  ? '/kennis/suggesties'
                                  : undefined
                        }
                        exclude={rows.map((r) => r.id)}
                        onLink={(ids) => {
                            setDialog(false);
                            post(ids);
                        }}
                    />
                </>
            )}
        </div>
    );
}
