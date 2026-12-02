import { useConfirm } from '@/components/confirm-dialog';
import { Head, router, useForm } from '@inertiajs/react';
import { Archive, Eye } from 'lucide-react';
import { useRef, useState } from 'react';
import { HtmlCodeEditor, MailFrame } from '@/components/mail/html-mail';
import { ArchivedBanner, useArchive } from '@/components/archive';
import { ActionLinks } from '@/components/actions/action-links';
import type { ActionLinkRow } from '@/components/actions/action-links';
import type { ConditionEditorData } from '@/components/actions/conditions-editor';
import { useIsActiveTab, useTab, useTabSave } from '@/components/operator/tabs';
import { RichEditor } from '@/components/rich-editor';
import { SaveButton } from '@/components/save-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { cn } from '@/lib/utils';
import { t, tc } from '@/lib/i18n';

type Values = {
    name: string;
    lines: number[];
    active: boolean;
    manual: boolean;
    from_address: string | null;
    to: string;
    cc: string | null;
    subject: string;
    format: 'editor' | 'html';
    body: string;
    description: string | null;
};
type Props = {
    action: {
        id: number;
        archived_at: string | null;
        archive_reason?: string | null;
        /** Gebeurtenissen waaraan deze mail hangt, met de ALS-voorwaarde per koppeling */
        events: ActionLinkRow[];
    } | null;
    values: Values;
    placeholders: { key: string; label: string }[];
    /** Standaard mailtemplate (huisstijl) met [Inhoud] */
    template: string;
    canWrite: boolean;
    canRestore: boolean;
    linkEditor: Record<string, ConditionEditorData>;
};

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';

/** E-mailactie: Van/Aan/CC/Onderwerp/Bericht met velden [Meldingnummer] enz., voorbeeld met een echte melding. */
export default function MailActionCard({
    action,
    values,
    placeholders,
    template,
    canWrite,
    canRestore,
    linkEditor,
}: Props) {
    const [tab, setTab] = useState<'algemeen' | 'gebeurtenissen'>('algemeen');
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const isNew = !action;
    const active = useIsActiveTab();
    const form = useForm<Values>(values);
    const changes = useRealDirty(form.data, values);
    const d = form.data;
    const err = form.errors as Record<string, string>;
    const [target, setTarget] = useState<'to' | 'cc' | 'subject' | 'body'>(
        'body',
    );
    const [preview, setPreview] = useState<{
        ticket: string | null;
        to?: string;
        subject?: string;
        body?: string;
        document?: string;
    } | null>(null);
    const code = useRef<HTMLTextAreaElement>(null);
    const html = d.format === 'html';
    const setFormat = async (f: 'editor' | 'html') => {
        if (f === d.format) return;
        if (f === 'html') {
            // Eigen HTML begint met het standaard mailtemplate, met het huidige bericht erin
            form.setData({
                ...d,
                format: 'html',
                body: template.replace('[Inhoud]', d.body),
            });
            return;
        }
        if (
            !(await ask({
                title: t('Use the default email template?'),
                message: t(
                    'The custom design will be dropped; the message itself is kept.',
                ),
                confirmLabel: t('Use'),
            }))
        )
            return;
        const doc = new DOMParser().parseFromString(d.body, 'text/html');
        const content = doc.querySelector('[data-tf-content]') ?? doc.body;
        content
            .querySelectorAll('style,script,table')
            .forEach((n) =>
                n.tagName === 'TABLE'
                    ? n.replaceWith(
                          ...Array.from(n.querySelectorAll('td')).flatMap(
                              (td) => Array.from(td.childNodes),
                          ),
                      )
                    : n.remove(),
            );
        form.setData({
            ...d,
            format: 'editor',
            body: content.innerHTML.trim(),
        });
    };
    const [previewTicket, setPreviewTicket] = useState('');
    const inputs = {
        to: useRef<HTMLInputElement>(null),
        cc: useRef<HTMLInputElement>(null),
        subject: useRef<HTMLInputElement>(null),
    };

    useTab({
        title: isNew ? t('New email action') : d.name,
        subtitle: t('Email action'),
        icon: 'mail',
        dirty: changes.dirty,
    });

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            const opts = {
                preserveScroll: true,
                onSuccess: () => (changes.markSaved(), resolve(true)),
                onError: () => resolve(false),
            };
            if (isNew) form.post('/actiebeheer/acties', opts);
            else form.put(`/actiebeheer/acties/${action.id}`, opts);
        });
    useShortcut('ctrl+s', () => (changes.dirty || isNew) && void save(), {
        enabled: active && canWrite,
    });
    useTabSave(save);

    const insert = (key: string) => {
        const token = `[${key}]`;
        if (target === 'body' && html) {
            const el = code.current;
            const pos = el?.selectionStart ?? d.body.length;
            form.setData(
                'body',
                d.body.slice(0, pos) +
                    token +
                    d.body.slice(el?.selectionEnd ?? pos),
            );
            requestAnimationFrame(() => {
                el?.focus();
                el?.setSelectionRange(pos + token.length, pos + token.length);
            });
            return;
        }
        if (target === 'body') {
            form.setData(
                'body',
                `${d.body}${d.body.endsWith('</p>') ? '' : ' '}${token}`,
            );
            return;
        }
        const el = inputs[target].current;
        const cur = (d[target] ?? '') as string;
        const pos = el?.selectionStart ?? cur.length;
        form.setData(
            target,
            cur.slice(0, pos) + token + cur.slice(el?.selectionEnd ?? pos),
        );
        requestAnimationFrame(() => el?.focus());
    };

    const loadPreview = async () => {
        const token = decodeURIComponent(
            document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );
        const r = await fetch('/actiebeheer/voorbeeld', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': token,
            },
            body: JSON.stringify({
                to: d.to,
                subject: d.subject,
                body: d.body,
                format: d.format,
                ticket: previewTicket || null,
            }),
        });
        setPreview(await r.json());
    };

    const row = (label: string, el: React.ReactNode, error?: string) => (
        <div className="grid grid-cols-[110px_minmax(0,1fr)] items-start gap-2">
            <span className={cn('pt-1.5', error && 'text-red-600')}>
                {label}
            </span>
            <div>
                {el}
                {error && <p className="text-xs text-red-600">{error}</p>}
            </div>
        </div>
    );

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head title={d.name || t('New email action')} />
            <div className="flex flex-wrap items-center gap-3 px-6 pt-4">
                <h1 className="text-xl">
                    <span className="text-gray-600">{t('Email action')}</span>{' '}
                    <span className="ml-2 font-bold">
                        {d.name || t('(new)')}
                    </span>
                </h1>
                <div className="ml-auto flex gap-2">
                    {canWrite && (
                        <SaveButton
                            dirty={changes.dirty}
                            processing={form.processing}
                            isNew={isNew}
                            onClick={() => void save()}
                        />
                    )}
                    {!isNew && canWrite && !action.archived_at && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                void archiveCard({
                                    title: t('Archive email action'),
                                    url: `/actiebeheer/acties/${action.id}/archiveren`,
                                })
                            }
                        >
                            <Archive /> {t('Archive')}
                        </Button>
                    )}
                </div>
            </div>
            <ArchivedBanner
                date={action?.archived_at ?? null}
                reason={action?.archive_reason}
                restoreUrl={`/actiebeheer/acties/${action?.id}/herstellen`}
                canRestore={canRestore}
                what={t('This email action')}
            />
            {/* Tabbladen: de mail zelf en de gebeurtenissen waaraan hij hangt */}
            <nav className="mt-3 flex gap-1 border-b border-gray-300 px-6 dark:border-slate-700">
                {(
                    [
                        ['algemeen', t('General')],
                        [
                            'gebeurtenissen',
                            t('Triggers (:count)', {
                                count: action?.events.length ?? 0,
                            }),
                        ],
                    ] as const
                ).map(([k, l]) => (
                    <button
                        key={k}
                        type="button"
                        disabled={k === 'gebeurtenissen' && isNew}
                        title={
                            k === 'gebeurtenissen' && isNew
                                ? t('Save the email action first')
                                : undefined
                        }
                        onClick={() => setTab(k)}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-2 text-[13px] disabled:opacity-50',
                            tab === k
                                ? 'border-primary font-semibold text-primary'
                                : 'border-transparent text-gray-600 hover:text-gray-900 dark:text-slate-400',
                        )}
                    >
                        {l}
                    </button>
                ))}
            </nav>
            {tab === 'gebeurtenissen' && action && (
                <div className="px-6 py-5 text-[13px]">
                    <ActionLinks
                        kind="events"
                        ownerId={action.id}
                        rows={action.events}
                        editors={linkEditor}
                        canWrite={canWrite && !action.archived_at}
                    />
                </div>
            )}
            <fieldset
                disabled={!canWrite}
                className={cn(
                    'grid gap-6 px-6 py-5 text-[13px] xl:grid-cols-[340px_minmax(0,1fr)]',
                    tab !== 'algemeen' && 'hidden',
                )}
            >
                <div className="space-y-4">
                    <section className="space-y-2">
                        <h2 className="font-bold">{t('Name')}</h2>
                        <input
                            className={cn(input, err.name && 'border-red-400')}
                            value={d.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            autoFocus={isNew}
                        />
                        {err.name && (
                            <p className="text-xs text-red-600">{err.name}</p>
                        )}
                    </section>
                    <section className="space-y-1.5">
                        <h2 className="font-bold">{t('Available')}</h2>
                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={d.active}
                                onCheckedChange={(v) =>
                                    form.setData('active', v === true)
                                }
                            />{' '}
                            {t('Active')}
                        </label>
                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={d.manual}
                                onCheckedChange={(v) =>
                                    form.setData('manual', v === true)
                                }
                            />{' '}
                            {t(
                                'Available in "Email to requester" on the ticket',
                            )}
                        </label>
                        <div className="flex items-center gap-3 pt-1">
                            {[1, 2].map((l) => (
                                <label
                                    key={l}
                                    className="flex items-center gap-1.5"
                                >
                                    <Checkbox
                                        checked={d.lines.includes(l)}
                                        onCheckedChange={(v) =>
                                            form.setData(
                                                'lines',
                                                v === true
                                                    ? [...d.lines, l].sort()
                                                    : d.lines.filter(
                                                          (x) => x !== l,
                                                      ),
                                            )
                                        }
                                    />
                                    {l === 1
                                        ? t('First-line')
                                        : t('Second-line')}
                                </label>
                            ))}
                        </div>
                    </section>
                    {action && (
                        <section className="space-y-1">
                            <h2 className="font-bold">{t('Triggers')}</h2>
                            <p className="text-gray-600 dark:text-slate-400">
                                {action.events.length
                                    ? tc(
                                          'Attached to :count trigger.|Attached to :count triggers.',
                                          action.events.length,
                                      )
                                    : t(
                                          'Attached to no trigger (can only be used manually).',
                                      )}{' '}
                                {t('See the Triggers tab.')}
                            </p>
                        </section>
                    )}
                    <section className="space-y-1">
                        <h2 className="font-bold">{t('Insert fields')}</h2>
                        <p className="text-xs text-gray-500">
                            {target === 'body'
                                ? t('Click to insert into the message.')
                                : target === 'subject'
                                  ? t('Click to insert into the subject.')
                                  : target === 'to'
                                    ? t('Click to insert into To.')
                                    : t('Click to insert into CC.')}
                        </p>
                        <div className="flex flex-wrap gap-1">
                            {placeholders.map((p) => (
                                <button
                                    key={p.key}
                                    type="button"
                                    title={p.label}
                                    onClick={() => insert(p.key)}
                                    className="rounded border border-gray-300 bg-gray-50 px-1.5 py-0.5 text-[12px] hover:border-primary hover:text-primary dark:border-slate-600 dark:bg-slate-800"
                                >
                                    [{p.key}]
                                </button>
                            ))}
                        </div>
                    </section>
                    <section className="space-y-1">
                        <h2 className="font-bold">{t('Description')}</h2>
                        <textarea
                            rows={3}
                            className={cn(input, 'h-auto py-1')}
                            value={d.description ?? ''}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                        />
                    </section>
                </div>

                <div className="space-y-2.5">
                    {row(
                        t('From'),
                        <input
                            className={input}
                            placeholder={t(
                                'Empty = sender from the email settings',
                            )}
                            value={d.from_address ?? ''}
                            onChange={(e) =>
                                form.setData('from_address', e.target.value)
                            }
                        />,
                        err.from_address,
                    )}
                    {row(
                        t('Send to'),
                        <input
                            ref={inputs.to}
                            onFocus={() => setTarget('to')}
                            className={input}
                            value={d.to}
                            onChange={(e) => form.setData('to', e.target.value)}
                        />,
                        err.to,
                    )}
                    {row(
                        'CC',
                        <input
                            ref={inputs.cc}
                            onFocus={() => setTarget('cc')}
                            className={input}
                            value={d.cc ?? ''}
                            onChange={(e) => form.setData('cc', e.target.value)}
                        />,
                    )}
                    {row(
                        t('Subject'),
                        <input
                            ref={inputs.subject}
                            onFocus={() => setTarget('subject')}
                            className={input}
                            value={d.subject}
                            onChange={(e) =>
                                form.setData('subject', e.target.value)
                            }
                        />,
                        err.subject,
                    )}
                    <div className="space-y-0.5 pt-1">
                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={!html}
                                onCheckedChange={(v) =>
                                    setFormat(v === true ? 'editor' : 'html')
                                }
                            />
                            {t('Use the default email template for this email')}
                        </label>
                        <p className="pl-6 text-xs text-gray-500">
                            {html
                                ? t(
                                      'Custom HTML design: the email is sent as shown below, separate from the house style.',
                                  )
                                : t(
                                      'The message is automatically placed in the house style (Automations → Email house style); if that changes, all emails follow.',
                                  )}
                        </p>
                    </div>
                    {html ? (
                        <div className="grid gap-3 2xl:grid-cols-2">
                            <HtmlCodeEditor
                                ref={code}
                                value={d.body}
                                onChange={(v) => form.setData('body', v)}
                                onFocus={() => setTarget('body')}
                                disabled={!canWrite}
                                invalid={!!err.body}
                            />
                            <MailFrame html={d.body} />
                        </div>
                    ) : (
                        // eslint-disable-next-line jsx-a11y/no-static-element-interactions
                        <div onFocus={() => setTarget('body')}>
                            <RichEditor
                                value={d.body}
                                onChange={(v) => form.setData('body', v)}
                                minHeight={260}
                                disabled={!canWrite}
                            />
                        </div>
                    )}
                    {err.body && (
                        <p className="text-xs text-red-600">{err.body}</p>
                    )}
                    <div className="flex flex-wrap items-center gap-2 pt-2">
                        <input
                            className={cn(input, 'w-48')}
                            placeholder={t('Ticket number (empty = newest)')}
                            value={previewTicket}
                            onChange={(e) => setPreviewTicket(e.target.value)}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => void loadPreview()}
                        >
                            <Eye /> {t('Example')}
                        </Button>
                    </div>
                    {preview && (
                        <div className="rounded border border-gray-300 bg-gray-50 p-3 dark:border-slate-700 dark:bg-slate-900">
                            {!preview.ticket ? (
                                <p className="text-gray-500">
                                    {t('No ticket found for the preview.')}
                                </p>
                            ) : (
                                <>
                                    <div className="mb-2 text-xs text-gray-500">
                                        {t('Preview with ticket :number', {
                                            number: preview.ticket,
                                        })}
                                    </div>
                                    <div>
                                        <b>{t('To:')}</b>{' '}
                                        {preview.to || (
                                            <span className="text-red-600">
                                                {t('(empty)')}
                                            </span>
                                        )}
                                    </div>
                                    <div className="mb-2">
                                        <b>{t('Subject:')}</b> {preview.subject}
                                    </div>
                                    <MailFrame html={preview.document ?? ''} />
                                </>
                            )}
                        </div>
                    )}
                </div>
            </fieldset>
        </>
    );
}
