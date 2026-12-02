import { useArchive, ArchivedBadge } from '@/components/archive';
import { MailAddressRules } from '@/components/mail/mail-address-rules';
import type { AddressRule } from '@/components/mail/mail-address-rules';
import { MailFolderRules } from '@/components/mail/mail-folder-rules';
import type { FolderRule } from '@/components/mail/mail-folder-rules';
import { Head, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ArchiveRestore,
    ChevronDown,
    KeyRound,
    Link2,
    Plus,
    Trash2,
    Unlink,
    X,
} from 'lucide-react';
import { useState } from 'react';
import {
    RelationSelect,
    RelationsMulti,
} from '@/components/fields/relation-select';
import type { Option } from '@/components/fields/relation-select';
import { PermissionsMatrix } from '@/components/fields/permissions-matrix';
import { OperatorIcon, IconBadge } from '@/components/operator/icons';
import { OperatorPasswordDialog } from '@/components/operator-password-panel';
import type { OperatorIconName } from '@/components/operator/icons';
import {
    useIsActiveTab,
    useTab,
    useTabs,
    useTabSave,
    useDraft,
} from '@/components/operator/tabs';
import { RefreshButton } from '@/components/refresh-button';
import {
    OptionComplete,
    ValueOptionComplete,
} from '@/components/fields/inline-complete';
import { CardHistory } from '@/components/audit-log-view';
import type { AuditRow } from '@/components/audit-log-view';
import { CardTimeline } from '@/components/card-timeline';
import type { CardTimelineEntry } from '@/components/card-timeline';
import { RichEditor } from '@/components/rich-editor';
import { ResourceAttachments } from '@/components/card/resource-attachments';
import type { ResourceAttachment } from '@/components/card/resource-attachments';
import { useConfirm } from '@/components/confirm-dialog';
import { ObjectLinks } from '@/components/object-links';
import type { LinkedObject } from '@/components/object-links';
import { ObjectPicker } from '@/components/tickets/object-picker';
import type { ObjectOption } from '@/components/tickets/object-picker';
import { DateTimeInput } from '@/components/fields/time-input';
import { LinkDialog } from '@/components/link-dialog';
import { SegmentsEditor } from '@/components/planning/segments-editor';
import { ShiftBar } from '@/components/planning/shift-bar';
import type { Segment } from '@/components/planning/segments-editor';
import { SaveButton } from '@/components/save-button';
import { SortableTh, useClientSort } from '@/components/sortable-th';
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
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { isRequiredError } from '@/lib/field-error';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Field, RelatedTab, ResourceMeta, Section } from './types';

type Props = {
    meta: ResourceMeta;
    record: {
        id: number;
        title: string;
        subtitle: string | null;
        archived: boolean;
        archive_reason?: string | null;
        cannotArchive: string | null;
        /** Wat er bij verwijderen meegaat (bv. de locaties van een vestiging) */
        deleteNote?: string | null;
        actions: {
            label: string;
            icon: OperatorIconName;
            url: string;
            button?: boolean;
            panel?: 'password';
            has_password?: boolean;
            /** Soort wachtwoord bij panel 'password' (bv. persoon gekoppeld aan een behandelaar → behandelaarswachtwoord) */
            audience?: 'operator' | 'portal';
            /** 'post' = actie uitvoeren (bv. Verbinding testen) i.p.v. een tabblad openen */
            method?: 'post';
            /** Submenu (bv. E-mail versturen → Nieuwe e-mail, sjablonen): elk opent een tabblad */
            children?: { label: string; url: string }[];
            /** Eerst een waarde vragen in een venster (bv. Verlengen → nieuwe einddatum), daarna posten als {field: waarde} */
            input?: {
                field: string;
                title: string;
                label: string;
                type?: string;
                value?: string;
                message?: string | null;
                confirmLabel?: string;
            };
        }[];
        createActions: { label: string; icon: OperatorIconName; url: string }[];
        /** Vóór opslaan de waarden hierheen sturen; komt er een vraag terug, dan eerst bevestigen in een venster */
        saveCheck?: string | null;
        created_at: string;
        updated_at: string;
    } | null;
    sections: Section[];
    values: Record<string, unknown>;
    labels: Record<string, Option>;
    tabs: RelatedTab[];
    history?: AuditRow[];
};

const inputClass =
    'h-7 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:bg-gray-100 disabled:opacity-70 dark:border-slate-700 dark:bg-slate-900 dark:disabled:bg-slate-800';

export default function ResourceCard({
    meta,
    record,
    sections,
    values,
    labels: initialLabels,
    tabs,
    history,
}: Props) {
    const isNew = !record;
    const canEdit = isNew
        ? meta.can.create
        : meta.can.write && !record.archived;
    const active = useIsActiveTab();
    const { closeActive, close } = useTabs();
    // Definitief verwijderen (recht "Verwijderen"); lukt alleen als de kaart nergens meer gebruikt wordt
    const [confirmDelete, setConfirmDelete] = useState(false);
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const { ask, askText, dialog: inputDialog } = useConfirm();
    /** Kaartactie met eerst een vraag (venster in het tabblad), daarna posten */
    const postAction = async (
        a: NonNullable<Props['record']>['actions'][number],
    ) => {
        if (!a.input) return router.post(a.url, {}, { preserveScroll: true });
        const v = await askText({
            title: a.input.title,
            message: a.input.message ?? undefined,
            confirmLabel: a.input.confirmLabel,
            input: {
                label: a.input.label,
                value: a.input.value,
                type: a.input.type,
            },
        });
        if (v === null) return;
        router.post(a.url, { [a.input.field]: v }, { preserveScroll: true });
    };
    const [deleting, setDeleting] = useState(false);
    // Standaardtabblad voor blokken zonder eigen tabblad (sleutel = naam in kleine letters)
    const generalTab = t('General');
    const [tab, setTab] = useState(generalTab.toLowerCase());
    const [labels, setLabels] =
        useState<Record<string, Option | null>>(initialLabels);
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    // Nieuwe kaart: de server stuurt dan soms [] (lege PHP-array). Een lijst verliest bij setData('naam', …) alle
    // tekstsleutels (kopie van een array), waardoor bv. de naam leeg werd na het kiezen van een organisatie.
    const form = useForm<Record<string, any>>(
        Array.isArray(values) ? {} : values,
    );
    const changes = useRealDirty(
        form.data,
        Array.isArray(values) ? {} : values,
    );
    // Niet-opgeslagen invoer bewaren bij F5 (velden met een eigen weergave niet)
    // Gekozen koppelingen (persoon, organisatie, …) gaan mee mét hun naam, zodat ze na F5 goed in beeld staan
    useDraft(
        { ...form.data, __labels: labels },
        { ...(Array.isArray(values) ? {} : values), __labels: initialLabels },
        ({ __labels, ...c }) => {
            if (__labels)
                setLabels((l) => ({
                    ...l,
                    ...(__labels as Record<string, Option | null>),
                }));
            form.setData((v: typeof form.data) => ({ ...v, ...c }));
        },
    );
    const base = `/${meta.slug}`;

    useTab({
        title: isNew
            ? (meta.newLabel ??
              t('New :name', { name: meta.singular.toLowerCase() }))
            : record.title,
        subtitle: meta.singular,
        icon: meta.icon,
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (!canEdit || form.processing) return resolve(false);
            // Meervoudige relaties als id's versturen
            form.transform((data) => {
                const out: Record<string, unknown> = { ...data };
                for (const s of sections)
                    for (const f of s.fields)
                        if (f.type === 'relations')
                            out[f.name] = (
                                (data[f.name] as Option[]) ?? []
                            ).map((o) => o.id);
                return out;
            });
            if (isNew) {
                form.post(base, {
                    onSuccess: () => resolve(true),
                    onError: () => resolve(false),
                });
            } else {
                void (async () => {
                    // Eerst vragen wat het opslaan doet (bv. toekomstige taken van een reeks opnieuw inplannen)
                    if (record.saveCheck) {
                        const xsrf = decodeURIComponent(
                            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ??
                                '',
                        );
                        const r = await fetch(record.saveCheck, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-XSRF-TOKEN': xsrf,
                            },
                            body: JSON.stringify(form.data),
                        }).catch(() => null);
                        const check = r?.ok
                            ? ((await r.json()) as { message?: string | null })
                            : null;
                        if (
                            check?.message &&
                            !(await ask({
                                title: t('Save?'),
                                message: check.message,
                                confirmLabel: t('Save'),
                            }))
                        )
                            return resolve(false);
                    }
                    put();
                })();
            }
            function put() {
                form.put(`${base}/${record!.id}`, {
                    preserveScroll: true,
                    onSuccess: (page) => {
                        // Tijdlijn: nieuwe actie staat nu in de lijst, het invoerveld wordt weer leeg
                        const fresh = (
                            page.props as { values?: Record<string, unknown> }
                        ).values;
                        if (fresh && '_timeline' in fresh) {
                            const next: Record<string, unknown> = {
                                ...form.data,
                                _timeline: fresh._timeline,
                            };
                            for (const sec of sections)
                                for (const fl of sec.fields)
                                    if (fl.type === 'timeline')
                                        next[fl.name] = '';
                            form.setData(next);
                            form.setDefaults(next);
                            changes.reset(next);
                            resolve(true);
                            return;
                        }
                        form.setDefaults();
                        changes.markSaved();
                        resolve(true);
                    },
                    onError: () => resolve(false),
                });
            }
        });

    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active,
    });
    useTabSave(save);

    const tabOf = (s: Section) => (s.tab ?? generalTab).toLowerCase();
    // Secties die alleen bij een bepaalde waarde horen (bv. mailbox: Microsoft 365 of IMAP)
    const visibleSections = sections.filter(
        (s) =>
            !(isNew && s.existingOnly) &&
            !(
                s.showWhen &&
                Object.entries(s.showWhen).some(([k, v]) =>
                    Array.isArray(v)
                        ? !v.map(String).includes(String(form.data[k] ?? ''))
                        : String(form.data[k] ?? '') !== String(v),
                )
            ),
    );
    // Een blok met dezelfde tabnaam als een groep tabbladen (bv. "Koppelingen") staat in dat groepstabblad
    const groupNames = new Set(tabs.map((t) => t.group).filter(Boolean));
    const sectionTabs = [
        ...new Set(visibleSections.map((s) => s.tab ?? generalTab)),
    ].filter((t) => !groupNames.has(t));
    const errorTabs = new Set(
        sections
            .filter((s) =>
                s.fields.some((f) =>
                    Object.keys(form.errors).some(
                        (k) => k === f.name || k.startsWith(`${f.name}.`),
                    ),
                ),
            )
            .map(tabOf),
    );
    const inTab = visibleSections.filter((s) => tabOf(s) === tab);
    const left = inTab.filter((s) => !s.wide && s.side !== 'right');
    const right = inTab.filter((s) => !s.wide && s.side === 'right');
    const wide = inTab.filter((s) => s.wide);
    const isSectionTab = sectionTabs.some((t) => t.toLowerCase() === tab);
    // Tabbladen met een groep (bv. "Koppelingen") worden één tabblad met subtabbladen
    const topTabs: { key: string; label: string; count: number | null }[] = [];
    for (const t of tabs) {
        if (!t.group)
            topTabs.push({ key: t.key, label: t.label, count: t.count });
        else if (!topTabs.some((x) => x.key === `grp:${t.group}`))
            topTabs.push({
                key: `grp:${t.group}`,
                label: t.group,
                count: tabs
                    .filter((x) => x.group === t.group)
                    .reduce((n, x) => n + x.count, 0),
            });
    }
    const activeGroup = tab.startsWith('grp:') ? tab.slice(4) : null;
    const groupMembers = activeGroup
        ? tabs.filter((t) => t.group === activeGroup)
        : [];
    const [subTab, setSubTab] = useState<string | null>(null);
    const activeSub =
        groupMembers.find((t) => t.key === subTab) ?? groupMembers[0];

    const renderSection = (s: Section) => (
        <section
            key={s.title}
            className="border-b border-gray-200 pb-3 dark:border-slate-800"
        >
            <h2 className="mb-2 flex items-center gap-1.5 text-sm font-bold">
                <ChevronDown className="size-4 text-gray-500" /> {s.title}
            </h2>
            <div className="space-y-1">
                {s.fields
                    .filter((f) => !(f.hiddenWhen && form.data[f.hiddenWhen]))
                    .map((f) => (
                        <FieldRow
                            key={f.name}
                            field={
                                f.passwordButton
                                    ? {
                                          ...f,
                                          passwordAudience:
                                              record?.actions.find(
                                                  (a) => a.panel === 'password',
                                              )?.audience ?? f.passwordAudience,
                                      }
                                    : f
                            }
                            passwordUrl={
                                f.passwordButton
                                    ? record?.actions.find(
                                          (a) => a.panel === 'password',
                                      )?.url
                                    : undefined
                            }
                            hasPassword={
                                record?.actions.find(
                                    (a) => a.panel === 'password',
                                )?.has_password
                            }
                            value={form.data[f.name]}
                            formData={form.data}
                            error={
                                form.errors[f.name] ??
                                Object.entries(form.errors).find(([k]) =>
                                    k.startsWith(`${f.name}.`),
                                )?.[1]
                            }
                            disabled={
                                !canEdit ||
                                !!f.readonly ||
                                (!!f.whereRecord && !record)
                            }
                            label={labels[f.name] ?? null}
                            where={
                                f.dependsOn || f.where || f.whereRecord
                                    ? {
                                          ...f.where,
                                          ...(f.dependsOn
                                              ? {
                                                    [f.dependsOn]:
                                                        form.data[f.dependsOn],
                                                }
                                              : {}),
                                          ...(f.whereRecord
                                              ? {
                                                    [f.whereRecord]:
                                                        record?.id ?? 0,
                                                }
                                              : {}),
                                      }
                                    : undefined
                            }
                            onChange={(v, option) => {
                                if (f.type === 'object') {
                                    form.setData({
                                        ...form.data,
                                        [f.name]: v,
                                        _asset: option ?? null,
                                    });
                                    return;
                                }
                                form.setData(f.name, v);
                                if (f.type === 'relation')
                                    setLabels((l) => ({
                                        ...l,
                                        [f.name]: option ?? null,
                                    }));
                            }}
                        />
                    ))}
            </div>
        </section>
    );

    return (
        <>
            {archiveDialog}
            {inputDialog}
            {!isNew && meta.can.delete && (
                <Dialog
                    open={confirmDelete}
                    onOpenChange={(o) => !deleting && setConfirmDelete(o)}
                >
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>
                                {t('Delete :name?', { name: meta.singular })}
                            </DialogTitle>
                        </DialogHeader>
                        <p className="text-sm">
                            {(() => {
                                // Titel vetgedrukt op de plek van :title in de vertaalde zin
                                const [before, after] = t(
                                    ':title will be permanently deleted. This cannot be undone. If the card is still used somewhere (for example in tickets), it cannot be deleted and you will see where. Archiving is still possible.',
                                ).split(':title');
                                return (
                                    <>
                                        {before}
                                        <strong>{record.title}</strong>
                                        {after}
                                    </>
                                );
                            })()}
                        </p>
                        {record.deleteNote && (
                            <p className="text-sm font-semibold">
                                {record.deleteNote}
                            </p>
                        )}
                        <DialogFooter className="gap-2">
                            <Button
                                variant="outline"
                                autoFocus
                                disabled={deleting}
                                onClick={() => setConfirmDelete(false)}
                            >
                                {t('Cancel')}
                            </Button>
                            <Button
                                variant="destructive"
                                disabled={deleting}
                                onClick={() => {
                                    setDeleting(true);
                                    router.delete(`${base}/${record.id}`, {
                                        preserveScroll: true,
                                        onSuccess: (page) => {
                                            setConfirmDelete(false);
                                            const f = (
                                                page.props as {
                                                    flash?: {
                                                        error?: string;
                                                        notice?: unknown;
                                                    };
                                                }
                                            ).flash;
                                            // Geweigerd (nog in gebruik): tabblad open laten, de melding legt uit waarom
                                            if (!f?.error && !f?.notice)
                                                close(
                                                    `${base}/${record.id}`,
                                                    true,
                                                );
                                        },
                                        onFinish: () => setDeleting(false),
                                    });
                                }}
                            >
                                <Trash2 /> {t('Delete')}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            )}
            <Head
                title={
                    isNew
                        ? (meta.newLabel ??
                          t('New :name', {
                              name: meta.singular.toLowerCase(),
                          }))
                        : record.title
                }
            />
            <div className="flex min-h-full flex-col">
                {/* Kop met nummer, knoppen en tabbladen blijft in beeld bij scrollen */}
                <div className="sticky top-0 z-20 bg-background">
                    {/* Kop */}
                    <div className="flex flex-wrap items-center gap-3 px-6 pt-4">
                        <IconBadge name={meta.icon} />
                        <h1 className="text-xl">
                            <span className="text-gray-600 dark:text-slate-300">
                                {meta.singular}
                            </span>
                            <span className="ml-2.5 font-bold">
                                {isNew ? t('(new)') : record.title}
                            </span>
                        </h1>
                        {record?.archived && (
                            <ArchivedBadge reason={record.archive_reason} />
                        )}

                        <div className="ml-auto flex items-center gap-2">
                            {canEdit && (
                                <SaveButton
                                    dirty={changes.dirty}
                                    processing={form.processing}
                                    isNew={isNew}
                                    onClick={() => void save()}
                                />
                            )}
                            {isNew && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        changes.dirty
                                            ? closeActive()
                                            : close(`${base}/nieuw`, true)
                                    }
                                    title={t('Cancel (Ctrl+Q)')}
                                >
                                    <X /> {t('Cancel')}
                                </Button>
                            )}
                            <div className="tf-button-group">
                                {!isNew && <RefreshButton />}
                                {!isNew &&
                                    record.actions
                                        .filter((a) => a.button)
                                        .map((a) => (
                                            <Button
                                                key={a.url}
                                                variant="outline"
                                                onClick={() =>
                                                    a.method === 'post'
                                                        ? void postAction(a)
                                                        : window.dispatchEvent(
                                                              new CustomEvent(
                                                                  'tf:open',
                                                                  {
                                                                      detail: a.url,
                                                                  },
                                                              ),
                                                          )
                                                }
                                            >
                                                {a.label}
                                            </Button>
                                        ))}
                                {!isNew && record.createActions.length > 0 && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="outline">
                                                {t('Create')} <ChevronDown />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            {record.createActions.map((a) => (
                                                <DropdownMenuItem
                                                    key={a.url}
                                                    onSelect={() =>
                                                        window.dispatchEvent(
                                                            new CustomEvent(
                                                                'tf:open',
                                                                {
                                                                    detail: a.url,
                                                                },
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <OperatorIcon
                                                        name={a.icon}
                                                    />{' '}
                                                    {a.label}
                                                </DropdownMenuItem>
                                            ))}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                                {!isNew &&
                                    (meta.can.archive ||
                                        meta.can.delete ||
                                        record.actions.some(
                                            (a) => !a.button && !a.panel,
                                        )) && (
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <Button variant="outline">
                                                    {t('More')} <ChevronDown />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end">
                                                {record.actions
                                                    .filter(
                                                        (a) =>
                                                            !a.button &&
                                                            !a.panel,
                                                    )
                                                    .map((a) =>
                                                        a.children ? (
                                                            <DropdownMenuSub
                                                                key={a.url}
                                                            >
                                                                <DropdownMenuSubTrigger>
                                                                    <OperatorIcon
                                                                        name={
                                                                            a.icon
                                                                        }
                                                                    />{' '}
                                                                    {a.label}
                                                                </DropdownMenuSubTrigger>
                                                                <DropdownMenuSubContent>
                                                                    {a.children.map(
                                                                        (c) => (
                                                                            <DropdownMenuItem
                                                                                key={
                                                                                    c.url
                                                                                }
                                                                                onSelect={() =>
                                                                                    window.dispatchEvent(
                                                                                        new CustomEvent(
                                                                                            'tf:open',
                                                                                            {
                                                                                                detail: c.url,
                                                                                            },
                                                                                        ),
                                                                                    )
                                                                                }
                                                                            >
                                                                                {
                                                                                    c.label
                                                                                }
                                                                            </DropdownMenuItem>
                                                                        ),
                                                                    )}
                                                                </DropdownMenuSubContent>
                                                            </DropdownMenuSub>
                                                        ) : (
                                                            <DropdownMenuItem
                                                                key={a.url}
                                                                onSelect={() =>
                                                                    a.method ===
                                                                    'post'
                                                                        ? router.post(
                                                                              a.url,
                                                                              {},
                                                                              {
                                                                                  preserveScroll: true,
                                                                              },
                                                                          )
                                                                        : window.dispatchEvent(
                                                                              new CustomEvent(
                                                                                  'tf:open',
                                                                                  {
                                                                                      detail: a.url,
                                                                                  },
                                                                              ),
                                                                          )
                                                                }
                                                            >
                                                                <OperatorIcon
                                                                    name={
                                                                        a.icon
                                                                    }
                                                                />{' '}
                                                                {a.label}
                                                            </DropdownMenuItem>
                                                        ),
                                                    )}
                                                {meta.can.archive &&
                                                    (record.archived ? (
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                router.post(
                                                                    `${base}/${record.id}/herstellen`,
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <ArchiveRestore />{' '}
                                                            {t('Unarchive')}
                                                        </DropdownMenuItem>
                                                    ) : (
                                                        <DropdownMenuItem
                                                            disabled={
                                                                !!record.cannotArchive
                                                            }
                                                            title={
                                                                record.cannotArchive ??
                                                                undefined
                                                            }
                                                            onSelect={() =>
                                                                void archiveCard(
                                                                    {
                                                                        title: t(
                                                                            'Archive :name',
                                                                            {
                                                                                name: meta.singular,
                                                                            },
                                                                        ),
                                                                        url: `${base}/${record.id}/archiveren`,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <Archive />{' '}
                                                            {t('Archive')}
                                                        </DropdownMenuItem>
                                                    ))}
                                                {meta.can.delete && (
                                                    <DropdownMenuItem
                                                        className="text-red-600 focus:text-red-700"
                                                        onSelect={() =>
                                                            setConfirmDelete(
                                                                true,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 /> {t('Delete')}
                                                    </DropdownMenuItem>
                                                )}
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    )}
                            </div>
                        </div>
                    </div>

                    {/* Tabbladen op de kaart */}
                    <nav className="mt-2 flex gap-1 border-b border-gray-300 px-6 dark:border-slate-700">
                        {[
                            ...sectionTabs.map((t) => ({
                                key: t.toLowerCase(),
                                label: t,
                                count: null as number | null,
                            })),
                            ...topTabs,
                            ...(record && history
                                ? [
                                      {
                                          key: 'geschiedenis',
                                          label: t('History'),
                                          count: null as number | null,
                                      },
                                  ]
                                : []),
                        ].map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => setTab(t.key)}
                                className={cn(
                                    '-mb-px border-b-2 px-3 py-1.5 text-xs font-semibold tracking-wide uppercase',
                                    tab === t.key
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-400 dark:hover:text-slate-100',
                                    errorTabs.has(t.key) && 'text-red-600',
                                )}
                            >
                                {t.label}
                                {t.count !== null && ` (${t.count})`}
                                {errorTabs.has(t.key) && ' *'}
                            </button>
                        ))}
                    </nav>
                </div>

                <div className="flex-1 px-6 py-3">
                    {isSectionTab ? (
                        <>
                            <div className="grid gap-x-10 gap-y-3 lg:grid-cols-2">
                                <div className="space-y-3">
                                    {left.map(renderSection)}
                                </div>
                                <div className="space-y-3">
                                    {right.map(renderSection)}
                                </div>
                            </div>
                            {wide.length > 0 && (
                                <div className="mt-3 space-y-3">
                                    {wide.map(renderSection)}
                                </div>
                            )}
                        </>
                    ) : tab === 'geschiedenis' ? (
                        <CardHistory rows={history ?? []} />
                    ) : activeGroup ? (
                        <>
                            {visibleSections
                                .filter((s) => s.tab === activeGroup)
                                .map((s) => (
                                    <div key={s.title} className="mb-4">
                                        {renderSection(s)}
                                    </div>
                                ))}
                            {/* Subtabbladen (bv. Koppelingen → Meldingen) */}
                            <nav className="mb-3 flex gap-1 border-b border-gray-200 dark:border-slate-700">
                                {groupMembers.map((t) => (
                                    <button
                                        key={t.key}
                                        type="button"
                                        onClick={() => setSubTab(t.key)}
                                        className={cn(
                                            '-mb-px border-b-2 px-3 py-1 text-[11px] font-semibold tracking-wide uppercase',
                                            activeSub?.key === t.key
                                                ? 'border-primary text-primary'
                                                : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-400',
                                        )}
                                    >
                                        {t.label} ({t.count})
                                    </button>
                                ))}
                            </nav>
                            {activeSub && (
                                <RelatedTable
                                    key={activeSub.key}
                                    tab={activeSub}
                                    ownerId={record?.id}
                                    ownerUrl={
                                        record
                                            ? `${base}/${record.id}`
                                            : undefined
                                    }
                                />
                            )}
                        </>
                    ) : (
                        <RelatedTable
                            tab={tabs.find((t) => t.key === tab)!}
                            ownerId={record?.id}
                            ownerUrl={
                                record ? `${base}/${record.id}` : undefined
                            }
                        />
                    )}
                </div>

                {record && (
                    <footer className="border-t border-gray-200 px-6 py-2 text-center text-xs text-gray-500 dark:border-slate-800">
                        {t('Created on :created | Modified on :updated', {
                            created: record.created_at,
                            updated: record.updated_at,
                        })}
                    </footer>
                )}
            </div>
        </>
    );
}

function FieldRow({
    field: f,
    value,
    error,
    disabled,
    label,
    where,
    onChange,
    passwordUrl,
    hasPassword,
    formData,
}: {
    passwordUrl?: string;
    hasPassword?: boolean;
    formData?: Record<string, unknown>;
    field: Field;
    value: unknown;
    error?: string;
    disabled: boolean;
    label: Option | null;
    where?: Record<string, unknown>;
    onChange: (value: unknown, option?: Option | null) => void;
}) {
    const id = `f-${f.name}`;
    const [passwordOpen, setPasswordOpen] = useState(false);

    let control: React.ReactNode;
    switch (f.type) {
        case 'textarea':
            control = (
                <textarea
                    id={id}
                    disabled={disabled}
                    rows={f.rows ?? 3}
                    value={(value as string) ?? ''}
                    onChange={(e) => onChange(e.target.value)}
                    className={cn(inputClass, 'h-auto py-1')}
                />
            );
            break;
        case 'select':
            control = (
                <ValueOptionComplete
                    id={id}
                    disabled={disabled}
                    invalid={!!error}
                    value={(value as string) ?? ''}
                    options={f.options ?? []}
                    onChange={(v) => onChange(v)}
                />
            );
            break;
        case 'checkbox':
            control = (
                <label className="flex min-h-7 items-center gap-2 text-[13px]">
                    <Checkbox
                        id={id}
                        disabled={disabled}
                        checked={!!value}
                        onCheckedChange={(v) => onChange(v === true)}
                    />
                    {f.hideLabel ? (
                        f.label
                    ) : (
                        <span className="text-[12px] text-gray-500">
                            {f.help}
                        </span>
                    )}
                </label>
            );
            break;
        case 'checkboxes': {
            const list = (value as string[]) ?? [];
            control = (
                <div className="grid gap-x-4 gap-y-1 pt-0.5 sm:grid-cols-2">
                    {f.options?.map((o) => (
                        <label
                            key={o.value}
                            className="flex items-center gap-2 text-[13px]"
                        >
                            <Checkbox
                                disabled={disabled}
                                checked={list.includes(o.value)}
                                onCheckedChange={(v) =>
                                    onChange(
                                        v === true
                                            ? [...list, o.value]
                                            : list.filter((x) => x !== o.value),
                                    )
                                }
                            />
                            {o.label}
                        </label>
                    ))}
                </div>
            );
            break;
        }
        case 'relation':
            control = (
                <RelationSelect
                    id={id}
                    resource={f.resource!}
                    value={
                        value
                            ? (label ?? {
                                  id: value as number,
                                  label: `#${value}`,
                              })
                            : null
                    }
                    where={where}
                    disabled={disabled}
                    invalid={!!error}
                    onChange={(o) => onChange(o?.id ?? null, o)}
                />
            );
            break;
        case 'relations':
            control = (
                <RelationsMulti
                    resource={f.resource!}
                    value={(value as Option[]) ?? []}
                    disabled={disabled}
                    onChange={(v) => onChange(v)}
                />
            );
            break;
        case 'color':
            control = (
                <div className="flex items-center gap-2">
                    <input
                        id={id}
                        type="color"
                        disabled={disabled}
                        value={(value as string) || '#5b9bc4'}
                        onChange={(e) => onChange(e.target.value)}
                        className="h-7 w-12 cursor-pointer rounded border border-gray-300 bg-white p-0.5 dark:border-slate-700"
                    />
                    <span className="font-mono text-[12px] text-gray-500">
                        {value as string}
                    </span>
                </div>
            );
            break;
        case 'shift':
            control = (
                <ShiftBar
                    userId={
                        (formData?.[f.userField ?? 'user_id'] as
                            | number
                            | null) ?? null
                    }
                    start={
                        (formData?.[f.startField ?? 'starts_at'] as
                            | string
                            | null) ?? null
                    }
                    end={
                        (formData?.[f.endField ?? 'ends_at'] as
                            | string
                            | null) ?? null
                    }
                />
            );
            break;
        case 'segments':
            control = (
                <SegmentsEditor
                    value={(value as Segment[]) ?? []}
                    roles={f.roles ?? []}
                    disabled={disabled}
                    onChange={(v) => onChange(v)}
                />
            );
            break;
        case 'lookup': {
            const parent = f.dependsOn ? formData?.[f.dependsOn] : undefined;
            const opts = (
                (f.options ?? []) as unknown as {
                    value: number;
                    label: string;
                    parent?: number;
                }[]
            ).filter((o) => !f.dependsOn || o.parent === parent);
            control = (
                <OptionComplete
                    value={(value as number | null) ?? null}
                    options={opts}
                    disabled={disabled || (!!f.dependsOn && !parent)}
                    invalid={!!error}
                    onChange={(v) => onChange(v)}
                />
            );
            break;
        }
        case 'richtext':
            control = (
                <RichEditor
                    value={(value as string) ?? ''}
                    onChange={(v) => onChange(v)}
                    minHeight={f.minHeight ?? 90}
                    disabled={disabled}
                />
            );
            break;
        case 'timeline':
            control = (
                <CardTimeline
                    value={(value as string) ?? ''}
                    entries={(formData?._timeline as CardTimelineEntry[]) ?? []}
                    disabled={disabled}
                    onChange={(v) => onChange(v)}
                />
            );
            break;
        case 'attachments':
            control =
                (formData?._record_id ?? formData?._contract_id) ? (
                    <ResourceAttachments
                        base={f.base ?? ''}
                        id={
                            (formData._record_id ??
                                formData._contract_id) as number
                        }
                        files={(value as ResourceAttachment[]) ?? []}
                        canWrite={!disabled}
                        categories={f.options}
                    />
                ) : null;
            break;
        case 'objects':
            control =
                (formData?._record_id ?? formData?._contract_id) ? (
                    <ObjectLinks
                        bare
                        base={`${f.base ?? ''}/${(formData._record_id ?? formData._contract_id) as number}`}
                        objects={(value as LinkedObject[]) ?? []}
                        canWrite={!disabled}
                    />
                ) : null;
            break;
        case 'object':
            control = (
                <ObjectPicker
                    value={(formData?._asset as ObjectOption | null) ?? null}
                    disabled={disabled}
                    onChange={(o) =>
                        onChange(o?.id ?? null, o as unknown as Option)
                    }
                />
            );
            break;
        case 'mailfolders':
            control = (
                <MailFolderRules
                    accountId={(formData?._account_id as number | null) ?? null}
                    value={(value as FolderRule[]) ?? []}
                    groups={f.groups ?? []}
                    categories={f.categories ?? []}
                    disabled={disabled}
                    onChange={(v) => onChange(v)}
                />
            );
            break;
        case 'mailaddresses':
            control = (
                <MailAddressRules
                    accountId={(formData?._account_id as number | null) ?? null}
                    value={(value as AddressRule[]) ?? []}
                    groups={f.groups ?? []}
                    categories={f.categories ?? []}
                    subcategories={f.subcategories ?? []}
                    ticketTypes={f.ticketTypes ?? []}
                    impacts={f.impacts ?? []}
                    urgencies={f.urgencies ?? []}
                    disabled={disabled}
                    onChange={(v) => onChange(v)}
                />
            );
            break;
        case 'permissions':
            control = (
                <>
                    {!!formData?._locked && (
                        <p className="mb-2 rounded bg-gray-100 px-3 py-2 text-[13px] text-gray-700 dark:bg-slate-800 dark:text-slate-300">
                            {t(
                                'All permissions (fixed). The permission group SaaS Admin always has all permissions; this cannot be changed.',
                            )}
                        </p>
                    )}
                    <PermissionsMatrix
                        catalog={f.catalog!}
                        actions={f.actions!}
                        value={(value as Record<string, string[]>) ?? {}}
                        disabled={disabled || !!formData?._locked}
                        onChange={(v) => onChange(v)}
                    />
                </>
            );
            break;
        default:
            if (f.inputType === 'datetime-local') {
                control = (
                    <DateTimeInput
                        id={id}
                        value={(value as string) ?? ''}
                        disabled={disabled}
                        invalid={!!error}
                        onChange={(v) => onChange(v)}
                    />
                );
                break;
            }
            control = (
                <input
                    id={id}
                    type={f.inputType ?? 'text'}
                    autoFocus={f.autofocus}
                    placeholder={f.placeholder}
                    disabled={disabled}
                    value={(value as string) ?? ''}
                    onChange={(e) => onChange(e.target.value)}
                    className={cn(
                        inputClass,
                        error && 'border-red-400 bg-red-50 dark:bg-red-950/30',
                    )}
                />
            );
    }

    const fullWidth =
        f.hideLabel ||
        f.type === 'permissions' ||
        f.type === 'mailfolders' ||
        f.type === 'mailaddresses';

    return (
        <div
            className={cn(
                fullWidth
                    ? 'block'
                    : 'grid items-start gap-x-3 sm:grid-cols-[150px_minmax(0,1fr)]',
            )}
        >
            {!fullWidth && (
                <label
                    htmlFor={id}
                    title={f.help}
                    className={cn(
                        'truncate pt-1 text-[13px]',
                        error
                            ? 'text-red-600'
                            : 'text-gray-700 dark:text-slate-300',
                    )}
                >
                    {f.label}
                    {f.required && <span className="text-red-600"> *</span>}
                </label>
            )}
            <div className={cn('min-w-0', error && 'tf-invalid')}>
                {passwordUrl ? (
                    <div className="flex items-center gap-1">
                        <div className="min-w-0 flex-1">{control}</div>
                        <button
                            type="button"
                            title={t('Password')}
                            onClick={() => setPasswordOpen(true)}
                            className="flex size-7 shrink-0 items-center justify-center rounded border border-gray-300 text-gray-600 hover:bg-gray-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            <KeyRound className="size-4" />
                        </button>
                        <OperatorPasswordDialog
                            url={passwordUrl}
                            composeUrl={
                                f.passwordAudience === 'portal'
                                    ? passwordUrl.replace(
                                          /\/portaalwachtwoord$/,
                                          '/inloglink',
                                      )
                                    : passwordUrl.replace(
                                          /\/wachtwoord$/,
                                          '/uitnodiging?reset=1',
                                      )
                            }
                            audience={f.passwordAudience}
                            onceOption
                            hasPassword={hasPassword}
                            email={
                                (value as string) ||
                                (formData?.email as string) ||
                                ''
                            }
                            open={passwordOpen}
                            onOpenChange={setPasswordOpen}
                        />
                    </div>
                ) : (
                    control
                )}

                {error && !isRequiredError(error) && (
                    <p className="mt-0.5 text-[11px] text-red-600">{error}</p>
                )}
            </div>
        </div>
    );
}

function RelatedTable({
    tab,
    ownerId,
    ownerUrl,
}: {
    tab: RelatedTab;
    ownerId?: number;
    ownerUrl?: string;
}) {
    const { rows, sort, setSort } = useClientSort(tab.rows);
    const [linking, setLinking] = useState(false);
    const link = (targetId: number, unlink = false) =>
        router.post(
            `${ownerUrl}/koppelen/${tab.key}`,
            { target_id: targetId, unlink },
            { preserveScroll: true, preserveState: true },
        );
    const linkMany = (ids: number[]) =>
        router.post(
            `${ownerUrl}/koppelen/${tab.key}`,
            { target_ids: ids },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => setLinking(false),
            },
        );
    const open = (url: string) =>
        window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

    return (
        <div>
            <div className="mb-3 flex items-center">
                <h2 className="font-bold">
                    {tab.label} ({tab.count})
                </h2>
                {(tab.prefill || tab.pivot) &&
                    ownerId &&
                    (!tab.max || tab.rows.length < tab.max) && (
                        <div className="ml-auto flex gap-2">
                            {tab.linkable !== false && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setLinking(true)}
                                >
                                    <Link2 /> {t('Link')}
                                </Button>
                            )}
                            {tab.prefill && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        open(
                                            `/${tab.resource}/nieuw?${tab.prefill}=${ownerId}`,
                                        )
                                    }
                                >
                                    <Plus /> {t('Create new')}
                                </Button>
                            )}
                        </div>
                    )}
            </div>
            <LinkDialog
                open={linking}
                onOpenChange={setLinking}
                title={t('Link :name', { name: tab.label })}
                resource={tab.resource}
                exclude={tab.rows.map((r) => r.id)}
                onLink={linkMany}
            />
            <div className="overflow-hidden rounded-md border border-gray-300 dark:border-slate-700">
                <table className="tf-grid w-full text-sm">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            {tab.columns.map((c) => (
                                <SortableTh
                                    key={c.key}
                                    label={c.label}
                                    sortKey={c.key}
                                    sort={sort}
                                    onSort={setSort}
                                    className="px-3 py-1.5 text-left text-[13px]"
                                />
                            ))}
                            {(tab.prefill || tab.pivot) &&
                                tab.linkable !== false && (
                                    <th className="w-10" />
                                )}
                        </tr>
                    </thead>
                    <tbody>
                        {tab.rows.length === 0 && (
                            <tr>
                                <td
                                    colSpan={tab.columns.length + 1}
                                    className="px-4 py-6 text-center text-gray-500"
                                >
                                    {t('Nothing linked yet.')}
                                </td>
                            </tr>
                        )}
                        {rows.map((r) => (
                            <tr
                                key={r.id}
                                onDoubleClick={() =>
                                    open(`/${tab.resource}/${r.id}`)
                                }
                                className="border-t border-gray-200 odd:bg-white even:bg-gray-50 hover:bg-gray-100 dark:border-slate-800 dark:odd:bg-slate-900 dark:even:bg-slate-900/60"
                            >
                                {tab.columns.map((c, i) => (
                                    <td
                                        key={c.key}
                                        className="px-3 py-1 text-[13px]"
                                    >
                                        {i === 0 ? (
                                            <button
                                                className="font-medium text-primary hover:underline"
                                                onClick={() =>
                                                    open(
                                                        `/${tab.resource}/${r.id}`,
                                                    )
                                                }
                                            >
                                                {(r[c.key] as string) ||
                                                    r.title}
                                            </button>
                                        ) : (
                                            ((r[c.key] as string) ?? '')
                                        )}
                                    </td>
                                ))}
                                {(tab.prefill || tab.pivot) &&
                                    tab.linkable !== false && (
                                        <td className="px-2 text-right">
                                            <button
                                                type="button"
                                                onClick={() => link(r.id, true)}
                                                className="rounded p-1 text-gray-400 hover:bg-gray-200 hover:text-red-600 dark:hover:bg-slate-700"
                                                title={t('Unlink')}
                                            >
                                                <Unlink className="size-3.5" />
                                            </button>
                                        </td>
                                    )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
