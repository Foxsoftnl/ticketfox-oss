import { Head, router } from '@inertiajs/react';
import { ChevronLeft, Loader2, Send, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Field, Picker, SelectBox, inputCls } from '@/components/mobile/ui';
import { RichEditor } from '@/components/rich-editor';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Draft = {
    templates: { id: number; name: string }[];
    template_id: number | null;
    to: string;
    cc: string;
    subject: string;
    format: 'editor' | 'html';
    body: string;
};

type Props = {
    ticket: { id: number; number: string; subject: string };
    /** Mailactie die meteen gekozen is (bv. de gereedmelding) */
    actie: number | null;
};

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

/**
 * Mail versturen vanuit de app, zoals op de werkplek: sjabloon kiezen, aan/cc/onderwerp/bericht aanpassen,
 * en versturen of weggooien. Geen mailprogramma van de telefoon: de mail komt bij de melding te staan.
 */
export default function MobileMail({ ticket, actie }: Props) {
    const [draft, setDraft] = useState<Draft | null>(null);
    const [pick, setPick] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const back = `/m/meldingen/${ticket.id}`;

    const load = (id?: number | null) =>
        fetch(`/meldingen/${ticket.id}/mail${id ? `?actie=${id}` : ''}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then((r) => (r.ok ? r.json() : Promise.reject()))
            .then((d: Draft) => setDraft(d))
            .catch(() => setError(t('The email could not be loaded.')));
    useEffect(() => {
        void load(actie);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const send = async () => {
        if (!draft) return;
        setBusy(true);
        setError(null);
        const res = await fetch(`/meldingen/${ticket.id}/mail`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrf(),
            },
            body: JSON.stringify({
                to: draft.to,
                cc: draft.cc,
                subject: draft.subject,
                body: draft.body,
                format: draft.format,
                template_id: draft.template_id,
                attachment_ids: [],
                reason: null,
            }),
        }).catch(() => null);
        const r = res ? await res.json().catch(() => null) : null;
        setBusy(false);
        if (res?.ok && r?.ok) return router.visit(back, { replace: true });
        const first = r?.errors
            ? (Object.values(r.errors)[0] as string[])[0]
            : null;
        setError(
            r?.message ??
                first ??
                t('Sending failed. Check your connection and try again.'),
        );
    };
    // Weggooien zonder vraag: opnieuw opstellen kan altijd
    const discard = () => router.visit(back, { replace: true });

    return (
        <>
            <Head title={t('Mail :number', { number: ticket.number })} />
            <header className="sticky top-0 z-30 bg-navy pt-[env(safe-area-inset-top)] text-white shadow-sm">
                <div className="flex h-13 items-center gap-1 px-1.5">
                    <button
                        type="button"
                        aria-label={t('Back')}
                        onClick={discard}
                        className="flex size-10 items-center justify-center rounded active:bg-navy-light"
                    >
                        <ChevronLeft className="size-6" />
                    </button>
                    <div className="min-w-0 flex-1">
                        <h1 className="truncate text-[16px] font-bold">
                            {t('Send email')}
                        </h1>
                        <div className="truncate text-[12px] text-white/70">
                            {ticket.number} {ticket.subject}
                        </div>
                    </div>
                    <button
                        type="button"
                        disabled={busy || !draft?.to}
                        onClick={() => void send()}
                        className="flex h-9 items-center gap-1.5 rounded bg-white/15 px-3 text-[15px] font-semibold disabled:opacity-40"
                    >
                        {busy ? (
                            <Loader2 className="size-4 animate-spin" />
                        ) : (
                            <Send className="size-4" />
                        )}
                        {t('Send (button)')}
                    </button>
                </div>
            </header>

            {error && (
                <div className="border-b border-red-200 bg-red-50 px-4 py-2 text-[14px] text-red-800">
                    {error}
                </div>
            )}

            {!draft ? (
                <div className="flex justify-center py-16 text-gray-500">
                    {!error && <Loader2 className="size-6 animate-spin" />}
                </div>
            ) : (
                <div className="space-y-3 bg-white p-4 pb-[calc(env(safe-area-inset-bottom)+16px)] dark:bg-slate-900">
                    {draft.templates.length > 1 && (
                        <Field label={t('Template')}>
                            <SelectBox
                                value={
                                    draft.templates.find(
                                        (x) => x.id === draft.template_id,
                                    )?.name
                                }
                                onClick={() => setPick(true)}
                            />
                        </Field>
                    )}
                    <Field label={t('To (recipient)')} required>
                        <input
                            type="email"
                            value={draft.to}
                            onChange={(e) =>
                                setDraft({ ...draft, to: e.target.value })
                            }
                            className={cn(
                                inputCls,
                                !draft.to && 'border-red-500',
                            )}
                        />
                    </Field>
                    <Field label={t('CC')}>
                        <input
                            type="email"
                            value={draft.cc}
                            onChange={(e) =>
                                setDraft({ ...draft, cc: e.target.value })
                            }
                            className={inputCls}
                        />
                    </Field>
                    <Field label={t('Subject')}>
                        <input
                            value={draft.subject}
                            onChange={(e) =>
                                setDraft({ ...draft, subject: e.target.value })
                            }
                            className={inputCls}
                        />
                    </Field>
                    <Field label={t('Message')}>
                        {draft.format === 'html' ? (
                            // Eigen HTML-ontwerp: alleen bekijken (aanpassen kan op de werkplek)
                            <iframe
                                title={t('Message')}
                                sandbox=""
                                srcDoc={draft.body}
                                className="h-[60dvh] w-full rounded border border-gray-300 bg-white"
                            />
                        ) : (
                            <RichEditor
                                portal
                                value={draft.body}
                                onChange={(body) =>
                                    setDraft((d) => (d ? { ...d, body } : d))
                                }
                                minHeight={260}
                            />
                        )}
                    </Field>
                    <button
                        type="button"
                        onClick={discard}
                        className="flex h-11 w-full items-center justify-center gap-2 rounded border border-gray-300 text-[15px] font-semibold text-gray-700"
                    >
                        <Trash2 className="size-4.5" /> {t('Discard email')}
                    </button>
                </div>
            )}

            <Picker
                open={pick}
                onClose={() => setPick(false)}
                title={t('Template')}
                options={(draft?.templates ?? []).map((x) => ({
                    value: x.id,
                    label: x.name,
                }))}
                value={draft?.template_id ?? null}
                onPick={(o) => o && void load(Number(o.value))}
            />
        </>
    );
}
