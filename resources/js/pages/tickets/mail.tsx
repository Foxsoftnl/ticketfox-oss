import { Head } from '@inertiajs/react';
import { FileText, Paperclip, Send, Trash2, Users } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import { EditableMailFrame, HtmlCodeEditor } from '@/components/mail/html-mail';
import { MailWysiwyg } from '@/components/mail/mail-wysiwyg';
import {
    useCurrentTab,
    useIsActiveTab,
    useTab,
    useTabs,
} from '@/components/operator/tabs';
import { useConfirm } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useShortcut } from '@/hooks/use-shortcut';
import { t, tc } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Draft = {
    templates: { id: number; name: string }[];
    template_id: number | null;
    to: string;
    cc: string;
    subject: string;
    format: 'editor' | 'html';
    body: string;
    attachments: { id: number; name: string; size: number }[];
};
type Props = {
    ticket: { id: number; number: string; subject: string };
    draft: Draft;
    from: string | null;
    linked: {
        id: number;
        number: string;
        caller: string | null;
        email: string | null;
    }[];
    reason: string;
    layout: string;
    /** Gereedmelding vanuit een probleem/bekende fout (in plaats van een major) */
    problem?: { id: number; number: string } | null;
};

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';
const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const size = (b: number) =>
    b > 1048576
        ? `${(b / 1048576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(b / 1024))} kB`;

/**
 * "E-mail versturen voor …": eigen tabblad met adressen, bericht en bijlagen; Verzenden of Weggooien.
 * Met gekoppelde meldingen (major): één bericht, per melding verstuurd met de plaatshouders van die melding.
 */
export default function MailCompose({
    ticket,
    draft: initial,
    from,
    linked,
    problem,
    reason,
    layout,
}: Props) {
    const [draft, setDraft] = useState<Draft>(initial);
    const [chosen, setChosen] = useState<number[]>([]);
    const [showCc, setShowCc] = useState(!!initial.cc);
    const [editHtml, setEditHtml] = useState(false);
    const [busy, setBusy] = useState(false);
    const { ask, dialog } = useConfirm();
    const [error, setError] = useState<string | null>(null);
    const fileRef = useRef<HTMLInputElement>(null);
    const tabs = useTabs();
    const tab = useCurrentTab();
    const active = useIsActiveTab();
    const bulk = linked.length > 0;
    const templateName =
        draft.templates.find((tpl) => tpl.id === draft.template_id)?.name ??
        t('Email');

    useTab({
        title: t('Send email for :number', {
            number: problem ? problem.number : ticket.number,
        }),
        subtitle: templateName,
        icon: 'mail',
        // Mail opstellen kan altijd opnieuw: sluiten (Alt+Q, kruisje) zonder vraag
        dirty: false,
    });

    const closeTab = () => tab && tabs.close(tab.key, true);

    // Teruggehaald na een mislukte verzending: concept terugzetten en uitleggen wat er misging
    useEffect(() => {
        const key = `tf:mail-retry:${ticket.id}`;
        let saved: {
            draft: Draft;
            chosen: number[];
            showCc: boolean;
            failure: { title: string; message: string };
        } | null = null;
        try {
            saved = JSON.parse(sessionStorage.getItem(key) ?? 'null');
            sessionStorage.removeItem(key);
        } catch {
            saved = null;
        }
        if (!saved) return;
        setDraft(saved.draft);
        setChosen(saved.chosen);
        setShowCc(saved.showCc);
        void ask({
            title: saved.failure.title,
            message: (
                <p className="whitespace-pre-line">{saved.failure.message}</p>
            ),
            confirmLabel: t('Close'),
            notice: true,
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const load = (templateId: number) =>
        fetch(
            `/meldingen/${ticket.id}/mail?actie=${templateId}${bulk ? '&ruw=1' : ''}`,
            { headers: { Accept: 'application/json' } },
        )
            .then((r) => r.json())
            .then((d: Draft) =>
                setDraft({ ...d, attachments: draft.attachments }),
            );

    const upload = async (files: File[]) => {
        const body = new FormData();
        files.forEach((f) => body.append('files[]', f));
        body.append('visible', '1');
        const res = await fetch(`/meldingen/${ticket.id}/bijlagen`, {
            method: 'POST',
            body,
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
        });
        if (!res.ok) {
            setError(
                (await res.json().catch(() => null))?.message ??
                    t('Upload failed.'),
            );
            return;
        }
        const added = (await res.json()) as { id: number; name: string }[];
        setDraft((d) => ({
            ...d,
            attachments: [
                ...added.map((a) => ({
                    ...a,
                    size: files.find((f) => f.name === a.name)?.size ?? 0,
                })),
                ...d.attachments,
            ],
        }));
        setChosen((c) => [...c, ...added.map((a) => a.id)]);
    };

    const send = async () => {
        setBusy(true);
        setError(null);
        if (bulk) {
            const res = await fetch(`/meldingen/${ticket.id}/major/mail`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf(),
                },
                body: JSON.stringify({
                    ids: linked.map((l) => l.id),
                    problem_id: problem?.id ?? null,
                    cc: draft.cc,
                    subject: draft.subject,
                    body: draft.body,
                    format: draft.format,
                    template_id: draft.template_id,
                    attachment_ids: chosen,
                }),
            });
            setBusy(false);
            if (!res.ok)
                return setError(
                    (await res.json().catch(() => null))?.message ??
                        t('Sending failed.'),
                );
            const r = await res.json();
            await ask({
                title: t('Resolution email sent'),
                message: r.failed
                    ? t(
                          'Sent to :sent requester(s), :failed not sent (see the tickets).',
                          { sent: r.sent, failed: r.failed },
                      )
                    : t('Sent to :sent requester(s).', { sent: r.sent }),
                notice: true,
            });
            closeTab();
            return;
        }
        // Versturen loopt door als het tabblad al dicht is: lukt het binnen een paar seconden, dan meteen sluiten;
        // duurt het langer, dan toch sluiten en bij een fout het tabblad met dit concept terughalen.
        const payload = {
            to: draft.to,
            cc: draft.cc,
            subject: draft.subject,
            body: draft.body,
            format: draft.format,
            template_id: draft.template_id,
            attachment_ids: chosen,
            reason: reason || null,
        };
        const request = fetch(`/meldingen/${ticket.id}/mail`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrf(),
            },
            body: JSON.stringify(payload),
        })
            .then(async (res) => {
                const r = await res.json().catch(() => null);
                if (res.ok && r?.ok) return null;
                const firstError = r?.errors
                    ? (Object.values(r.errors)[0] as string[])[0]
                    : null;
                return {
                    title: r?.title ?? t('Email not sent'),
                    message:
                        r?.message ??
                        firstError ??
                        t('Sending failed. Please try again.'),
                };
            })
            .catch(() => ({
                title: t('Email not sent'),
                message: t(
                    'There is no connection with TicketFox. Check your internet connection and send again.',
                ),
            }));
        const quick = await Promise.race([
            request.then((failure) => ({ failure })),
            new Promise<null>((r) => window.setTimeout(() => r(null), 3000)),
        ]);
        if (quick) {
            setBusy(false);
            if (!quick.failure) return closeTab();
            await ask({
                title: quick.failure.title,
                message: (
                    <p className="whitespace-pre-line">
                        {quick.failure.message}
                    </p>
                ),
                confirmLabel: t('Close'),
                notice: true,
            });
            return;
        }
        // Duurt lang: tabblad sluiten, bij een fout terughalen met dit concept
        const key = `tf:mail-retry:${ticket.id}`;
        closeTab();
        const failure = await request;
        if (!failure) return;
        try {
            sessionStorage.setItem(
                key,
                JSON.stringify({ draft, chosen, showCc, failure }),
            );
        } catch {
            /* geen opslag: alleen het venster */
        }
        window.dispatchEvent(
            new CustomEvent('tf:open', {
                detail: `/meldingen/${ticket.id}/mail/opstellen?herstel=1${reason ? `&reden=${encodeURIComponent(reason)}` : ''}`,
            }),
        );
    };
    // Weggooien zonder vraag: een mail opstellen kan altijd opnieuw
    const discard = () => closeTab();
    useShortcut('ctrl+enter', () => !busy && void send(), { enabled: active });

    return (
        <>
            {dialog}
            <Head
                title={t('Send email for :number', { number: ticket.number })}
            />
            <div className="flex flex-wrap items-center gap-3 px-6 pt-4 pb-2">
                <h1 className="text-xl">
                    <span className="text-gray-600 dark:text-slate-400">
                        {t('Send email for :number', {
                            number: ticket.number,
                        })}
                    </span>
                    <span className="ml-4 font-bold">{templateName}</span>
                </h1>
                <div className="ml-auto flex gap-2">
                    <Button
                        disabled={busy || (!bulk && !draft.to)}
                        onClick={() => void send()}
                        title={t('Send (Ctrl+Enter)')}
                    >
                        <Send /> {t('Send message')}
                    </Button>
                    <Button variant="outline" disabled={busy} onClick={discard}>
                        <Trash2 /> {t('Discard email')}
                    </Button>
                </div>
            </div>
            {reason && (
                <p className="px-6 text-[12px] text-gray-500">
                    {t('Reason: :reason', { reason })}
                </p>
            )}
            <div className="grid gap-8 px-6 py-4 text-[13px] lg:grid-cols-[minmax(0,1fr)_320px]">
                <div className="space-y-4">
                    <section>
                        <h2 className="mb-2 text-sm font-bold">
                            {t('Addresses')}
                        </h2>
                        <div className="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-2">
                            <span className="text-gray-600">{t('Sender')}</span>
                            <input
                                className={cn(
                                    input,
                                    'bg-gray-50 text-gray-600 dark:bg-slate-800',
                                )}
                                value={from ?? ''}
                                readOnly
                            />
                            <span className="text-gray-600">{t('To')}</span>
                            {bulk ? (
                                <div className="flex min-h-8 items-center gap-2 rounded border border-gray-300 bg-gray-50 px-2 py-1 dark:border-slate-600 dark:bg-slate-800">
                                    <Users className="size-4 text-gray-500" />
                                    {tc(
                                        'The requesters of :count linked ticket (one email each)|The requesters of :count linked tickets (one email each)',
                                        linked.length,
                                    )}
                                </div>
                            ) : (
                                <input
                                    className={input}
                                    value={draft.to}
                                    autoFocus={!draft.to}
                                    onChange={(e) =>
                                        setDraft({
                                            ...draft,
                                            to: e.target.value,
                                        })
                                    }
                                />
                            )}
                            {(showCc || bulk) && (
                                <>
                                    <span className="text-gray-600">
                                        {t('CC')}
                                    </span>
                                    <input
                                        className={input}
                                        value={draft.cc}
                                        onChange={(e) =>
                                            setDraft({
                                                ...draft,
                                                cc: e.target.value,
                                            })
                                        }
                                    />
                                </>
                            )}
                            {!showCc && !bulk && (
                                <>
                                    <span />
                                    <button
                                        type="button"
                                        className="justify-self-start text-[12px] text-primary hover:underline"
                                        onClick={() => setShowCc(true)}
                                    >
                                        {t('Add CC')}
                                    </button>
                                </>
                            )}
                            <span className="text-gray-600">
                                {t('Subject')}
                            </span>
                            <input
                                className={input}
                                value={draft.subject}
                                onChange={(e) =>
                                    setDraft({
                                        ...draft,
                                        subject: e.target.value,
                                    })
                                }
                            />
                            {draft.templates.length > 1 && (
                                <>
                                    <span className="text-gray-600">
                                        {t('Template')}
                                    </span>
                                    <ValueOptionComplete
                                        value={
                                            draft.template_id
                                                ? String(draft.template_id)
                                                : ''
                                        }
                                        options={draft.templates.map((tpl) => ({
                                            value: String(tpl.id),
                                            label: tpl.name,
                                        }))}
                                        onChange={(v) =>
                                            v && void load(Number(v))
                                        }
                                    />
                                </>
                            )}
                        </div>
                    </section>
                    <section>
                        <div className="mb-2 flex items-center">
                            <h2 className="text-sm font-bold">
                                {t('Message')}
                            </h2>
                            {draft.format === 'html' && (
                                <button
                                    type="button"
                                    className="ml-auto text-[12px] text-primary hover:underline"
                                    onClick={() => setEditHtml(!editHtml)}
                                >
                                    {editHtml
                                        ? t('Edit in the email')
                                        : t('Edit HTML')}
                                </button>
                            )}
                        </div>
                        {bulk && (
                            <p className="mb-2 rounded bg-brand-soft px-2 py-1 text-[12px]">
                                {t(
                                    'Placeholders such as [Naam_aanmelder] and [Meldingnummer] are filled in per ticket.',
                                )}
                            </p>
                        )}
                        {draft.format === 'html' ? (
                            editHtml ? (
                                <HtmlCodeEditor
                                    value={draft.body}
                                    onChange={(v) =>
                                        setDraft((cur) => ({ ...cur, body: v }))
                                    }
                                    className="h-[520px]"
                                />
                            ) : (
                                // Altijd aanpasbaar: direct in de mail klikken en typen (ontwerp blijft behouden)
                                <EditableMailFrame
                                    html={draft.body}
                                    onChange={(v) =>
                                        setDraft((cur) => ({ ...cur, body: v }))
                                    }
                                    className="h-[520px]"
                                />
                            )
                        ) : (
                            <MailWysiwyg
                                key={draft.template_id ?? 0}
                                layout={layout}
                                value={draft.body}
                                onChange={(v) =>
                                    setDraft((cur) => ({ ...cur, body: v }))
                                }
                            />
                        )}
                    </section>
                    {error && <p className="text-red-600">{error}</p>}
                </div>
                <aside className="space-y-4">
                    <section>
                        <h2 className="mb-2 text-sm font-bold">
                            {t('Attachments')}
                        </h2>
                        <input
                            ref={fileRef}
                            type="file"
                            multiple
                            hidden
                            onChange={(e) => {
                                const f = [...(e.target.files ?? [])];
                                e.target.value = '';
                                if (f.length) void upload(f);
                            }}
                        />
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => fileRef.current?.click()}
                        >
                            <Paperclip /> {t('Choose files')}
                        </Button>
                        {draft.attachments.length > 0 && (
                            <ul className="mt-2 space-y-1">
                                {draft.attachments.map((a) => (
                                    <li key={a.id}>
                                        <label className="flex items-center gap-2 rounded px-1 py-0.5 hover:bg-gray-50 dark:hover:bg-slate-800">
                                            <Checkbox
                                                checked={chosen.includes(a.id)}
                                                onCheckedChange={(v) =>
                                                    setChosen(
                                                        v === true
                                                            ? [...chosen, a.id]
                                                            : chosen.filter(
                                                                  (x) =>
                                                                      x !==
                                                                      a.id,
                                                              ),
                                                    )
                                                }
                                            />
                                            <FileText className="size-3.5 shrink-0 text-gray-400" />
                                            <span className="min-w-0 flex-1 truncate">
                                                {a.name}
                                            </span>
                                            <span className="text-[11px] text-gray-500">
                                                {size(a.size)}
                                            </span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <p className="mt-1 text-[11px] text-gray-500">
                            {t(
                                'Tick attachments of the ticket to send them along. New files are also added under Attachments of the ticket.',
                            )}
                        </p>
                    </section>
                    {bulk && (
                        <section>
                            <h2 className="mb-2 text-sm font-bold">
                                {t('Recipients (:count)', {
                                    count: linked.length,
                                })}
                            </h2>
                            <ul className="max-h-[360px] space-y-0.5 overflow-auto text-[12px]">
                                {linked.map((l) => (
                                    <li key={l.id} className="flex gap-2">
                                        <span className="w-24 shrink-0 text-gray-500 tabular-nums">
                                            {l.number}
                                        </span>
                                        <span className="min-w-0 flex-1 truncate">
                                            {l.caller}
                                        </span>
                                        <span
                                            className={cn(
                                                'truncate',
                                                !l.email && 'text-red-600',
                                            )}
                                        >
                                            {l.email ?? t('no email')}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                    <p className="text-[11px] text-gray-500">
                        {t(
                            'The email is added under Attachments → Email messages and as a line in the timeline of the ticket.',
                        )}
                    </p>
                </aside>
            </div>
        </>
    );
}
