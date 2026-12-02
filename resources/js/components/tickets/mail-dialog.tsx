import { router } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ValueOptionComplete } from '@/components/fields/inline-complete';
import { HtmlCodeEditor, MailFrame } from '@/components/mail/html-mail';
import { RichEditor } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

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

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';

/** Mail naar aanmelder: sjabloon kiezen (handmatige e-mailacties), aanpassen, versturen. */
export function MailDialog({
    ticketId,
    open,
    onOpenChange,
}: {
    ticketId: number;
    open: boolean;
    onOpenChange: (o: boolean) => void;
}) {
    const [draft, setDraft] = useState<Draft | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [editHtml, setEditHtml] = useState(false);

    const load = (templateId?: number | null) =>
        fetch(
            `/meldingen/${ticketId}/mail${templateId ? `?actie=${templateId}` : ''}`,
            { headers: { Accept: 'application/json' } },
        )
            .then((r) => r.json())
            .then(setDraft);

    useEffect(() => {
        if (open) {
            setError(null);
            void load();
        } else setDraft(null);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, ticketId]);

    const send = () => {
        if (!draft) return;
        setBusy(true);
        setError(null);
        router.post(
            `/meldingen/${ticketId}/mail`,
            {
                to: draft.to,
                cc: draft.cc,
                subject: draft.subject,
                body: draft.body,
                format: draft.format,
                template_id: draft.template_id,
            },
            {
                preserveScroll: true,
                onSuccess: () => onOpenChange(false),
                onError: (e) =>
                    setError(
                        Object.values(e)[0] ?? t('Sending failed.'),
                    ),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 p-0 sm:max-w-3xl">
                <DialogHeader className="border-b border-gray-200 px-5 py-3 dark:border-slate-700">
                    <DialogTitle className="text-base">
                        {t('Send email')}
                    </DialogTitle>
                </DialogHeader>
                {!draft ? (
                    <p className="px-5 py-8 text-center text-[13px] text-gray-500">
                        {t('Loading…')}
                    </p>
                ) : (
                    <div className="space-y-2 px-5 py-4 text-[13px]">
                        {draft.templates.length > 0 && (
                            <div className="grid grid-cols-[90px_minmax(0,1fr)] items-center gap-2">
                                <span>{t('Template')}</span>
                                <ValueOptionComplete
                                    value={
                                        draft.template_id
                                            ? String(draft.template_id)
                                            : ''
                                    }
                                    options={draft.templates.map((t) => ({
                                        value: String(t.id),
                                        label: t.name,
                                    }))}
                                    onChange={(v) => v && void load(Number(v))}
                                />
                            </div>
                        )}
                        <div className="grid grid-cols-[90px_minmax(0,1fr)] items-center gap-2">
                            <span>{t('To (recipient)')}</span>
                            <input
                                className={input}
                                value={draft.to}
                                onChange={(e) =>
                                    setDraft({ ...draft, to: e.target.value })
                                }
                                autoFocus={!draft.to}
                            />
                            <span>CC</span>
                            <input
                                className={input}
                                value={draft.cc}
                                onChange={(e) =>
                                    setDraft({ ...draft, cc: e.target.value })
                                }
                            />
                            <span>{t('Subject')}</span>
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
                        </div>
                        {draft.format === 'html' ? (
                            <div className="space-y-1">
                                <div className="flex items-center text-xs text-gray-500">
                                    {t('Custom HTML design from the mail action')}
                                    <button
                                        type="button"
                                        className="ml-auto text-primary hover:underline"
                                        onClick={() => setEditHtml(!editHtml)}
                                    >
                                        {editHtml
                                            ? t('Show preview')
                                            : t('Edit HTML')}
                                    </button>
                                </div>
                                {editHtml ? (
                                    <HtmlCodeEditor
                                        value={draft.body}
                                        onChange={(v) =>
                                            setDraft({ ...draft, body: v })
                                        }
                                        className="h-[380px]"
                                    />
                                ) : (
                                    <MailFrame
                                        html={draft.body}
                                        className="h-[380px]"
                                    />
                                )}
                            </div>
                        ) : (
                            <RichEditor
                                key={draft.template_id ?? 0}
                                value={draft.body}
                                onChange={(v) =>
                                    setDraft({ ...draft, body: v })
                                }
                                minHeight={220}
                                autoFocus={!!draft.to}
                            />
                        )}
                        {error && <p className="text-red-600">{error}</p>}
                        <p className="text-xs text-gray-500">
                            {t('The email appears under Attachments → Email messages and as a line in the ticket timeline.')}
                        </p>
                    </div>
                )}
                <DialogFooter className="border-t border-gray-200 px-5 py-3 dark:border-slate-700">
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('Cancel')}
                    </Button>
                    <Button disabled={!draft || busy} onClick={send}>
                        <Send /> {busy ? t('Sending…') : t('Send')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
