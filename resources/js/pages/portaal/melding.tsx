import { useConfirm } from '@/components/confirm-dialog';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    CircleCheck,
    Download,
    FileText,
    Paperclip,
    Reply,
    Send,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { RichEditor, RichText } from '@/components/rich-editor';
import { cn } from '@/lib/utils';
import { Crumbs, StageLabel, card, primaryBtn } from './ui';
import type { PortalTicket } from './ui';
import { t } from '@/lib/i18n';

/** Tekst veilig in HTML zetten (naam, datum, bestandsnaam in een citaat). */
const esc = (v: string) =>
    v.replace(
        /[&<>"]/g,
        (c) =>
            ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c] ?? c,
    );

type Item =
    | {
          kind: 'message';
          id: string;
          body: string;
          at: string;
          author: string;
          from_caller: boolean;
          request: boolean;
      }
    | {
          kind: 'file';
          id: string;
          name: string;
          size: number;
          url: string;
          image: boolean;
          at: string;
          author: string;
          from_caller: boolean;
      };

type Props = {
    ticket: PortalTicket & {
        operator: string | null;
        mine: boolean;
        can_reply: boolean;
        can_close: boolean;
        can_reopen?: boolean;
        extra?: [string, string][];
        type: string | null;
        category: string | null;
        created_at: string;
        approval: {
            status: string;
            approver: string | null;
            note: string | null;
            at: string | null;
        } | null;
        timeline: Item[];
    };
    created: boolean;
    attachments: boolean;
};

const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const size = (b: number) =>
    b > 1048576
        ? `${(b / 1048576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(b / 1024))} kB`;
/** Tekst met <b>…</b> uit een vertaling als React-knopen (vet blijft vet). */
const withBold = (text: string) =>
    text
        .split(/<b>(.*?)<\/b>/)
        .map((part, i) => (i % 2 ? <b key={i}>{part}</b> : part));
const initials = (name: string) => {
    const parts = name.replace(',', '').split(/\s+/).filter(Boolean);
    return ((parts[0]?.[0] ?? '') + (parts[1]?.[0] ?? '')).toUpperCase() || '?';
};

/** Melding in de selfserviceportal: gesprek als chat (servicedesk links, aanmelder rechts), bijlagen, reageren met opmaak en foto's. */
export default function PortalTicketPage({
    ticket,
    created,
    attachments,
}: Props) {
    const { ask, dialog } = useConfirm();
    const replyRef = useRef<HTMLFormElement>(null);
    // Reageren op één bericht of bestand: citaat bovenaan je reactie, zodat de servicedesk ziet waar het over gaat
    const quote = (it: Item) => {
        const head = `<p><strong>${esc(it.author)} – ${esc(it.at)}</strong></p>`;
        const body =
            it.kind === 'message'
                ? it.body
                : `<p><a href="${esc(it.url)}">${esc(it.name)}</a></p>`;
        form.setData(
            'message',
            `${form.data.message ?? ''}<blockquote>${head}${body}</blockquote><p></p>`,
        );
        replyRef.current?.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
        });
    };
    const form = useForm<{ message: string; files: File[] }>({
        message: '',
        files: [],
    });
    const fileRef = useRef<HTMLInputElement>(null);
    const [dragOver, setDragOver] = useState(false);

    /** Paperclip of geplakte foto in de editor: direct uploaden, de editor zet ze in de tekst of als bijlage. */
    const upload = async (files: File[]) => {
        const body = new FormData();
        files.forEach((f) => body.append('files[]', f));
        const res = await fetch(`/portaal/meldingen/${ticket.id}/bijlagen`, {
            method: 'POST',
            body,
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
        });
        if (!res.ok) {
            await ask({
                title: t('Upload failed'),
                message: (await res.json().catch(() => null))?.message,
                notice: true,
            });
            return [];
        }
        router.reload({ only: ['ticket'] });
        return (await res.json()) as { name: string; url: string }[];
    };

    const send = () =>
        form.post(`/portaal/meldingen/${ticket.id}/reactie`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });

    return (
        <>
            {dialog}
            <Head title={`${ticket.number} ${ticket.subject}`} />
            <Crumbs
                items={[
                    { label: t('My requests'), href: '/portaal/meldingen' },
                    { label: ticket.subject },
                ]}
            />
            {created && (
                <div className="mb-4 rounded-lg bg-green-50 p-4 text-[14px] text-green-900 dark:bg-green-950/40 dark:text-green-200">
                    {withBold(
                        t(
                            '<b>Your request has been received</b> under ticket number :number.',
                            { number: ticket.number },
                        ),
                    )}{' '}
                    {ticket.state === 'approval'
                        ? t(
                              'As soon as your manager approves, we will get started on it.',
                          )
                        : t('We will pick it up as soon as possible.')}
                </div>
            )}
            <div className="mb-6">
                <h1 className="text-2xl font-bold break-words">
                    {ticket.subject}
                </h1>
                <p className="mt-0.5 text-[14px] text-gray-500">
                    {t('Ticket number :number', { number: ticket.number })}
                </p>
            </div>

            <div className="grid gap-6 md:grid-cols-[minmax(0,1fr)_300px]">
                <div>
                    <ol className="space-y-4">
                        {ticket.timeline.map((it) => (
                            <li
                                key={it.id}
                                className={cn(
                                    'flex items-end gap-2.5',
                                    it.from_caller
                                        ? 'flex-row-reverse pl-10 md:pl-16'
                                        : 'pr-10 md:pr-16',
                                )}
                            >
                                <span
                                    className={cn(
                                        'flex size-8 shrink-0 items-center justify-center rounded-full text-[12px] font-semibold',
                                        it.from_caller
                                            ? 'bg-gray-200 text-gray-700 dark:bg-slate-700 dark:text-slate-200'
                                            : 'bg-primary text-white',
                                    )}
                                    title={it.author}
                                >
                                    {initials(it.author)}
                                </span>
                                <div
                                    className={cn(
                                        'flex min-w-0 flex-col',
                                        it.from_caller
                                            ? 'items-end'
                                            : 'items-start',
                                    )}
                                >
                                    <span className="mb-1 flex items-center gap-1.5 px-1 text-[12px] text-gray-500">
                                        <span>
                                            <span className="font-semibold text-gray-700 dark:text-slate-300">
                                                {it.author}
                                            </span>{' '}
                                            · {it.at}
                                            {it.kind === 'message' &&
                                                it.request &&
                                                ` · ${t('ticket (message label)')}`}
                                        </span>
                                    </span>
                                    <div
                                        className={cn(
                                            'group/msg flex max-w-full items-end gap-1.5',
                                            it.from_caller &&
                                                'flex-row-reverse',
                                        )}
                                    >
                                        <div
                                            className={cn(
                                                'max-w-full min-w-0 border border-gray-200 bg-white text-[14px] shadow-sm dark:border-slate-700 dark:bg-slate-900',
                                                it.from_caller
                                                    ? 'rounded-2xl rounded-br-md'
                                                    : 'rounded-2xl rounded-bl-md',
                                                it.kind === 'file' && it.image
                                                    ? 'overflow-hidden p-1'
                                                    : 'px-4 py-3',
                                            )}
                                        >
                                            {it.kind === 'message' ? (
                                                <RichText html={it.body} />
                                            ) : it.image ? (
                                                <a
                                                    href={`${it.url}?bekijken=1`}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    title={it.name}
                                                >
                                                    <img
                                                        src={`${it.url}?bekijken=1`}
                                                        alt={it.name}
                                                        className="max-h-72 rounded-xl object-contain"
                                                    />
                                                </a>
                                            ) : (
                                                <a
                                                    href={it.url}
                                                    className="flex items-center gap-3 hover:text-primary"
                                                >
                                                    <span className="flex size-10 items-center justify-center rounded-lg bg-gray-100 dark:bg-slate-800">
                                                        <FileText className="size-5 text-gray-500" />
                                                    </span>
                                                    <span className="min-w-0">
                                                        <span className="block truncate font-medium">
                                                            {it.name}
                                                        </span>
                                                        <span className="text-[12px] text-gray-500">
                                                            {size(it.size)}
                                                        </span>
                                                    </span>
                                                    <Download className="ml-2 size-4 text-gray-400" />
                                                </a>
                                            )}
                                        </div>
                                        {ticket.can_reply && (
                                            // Reageren op dit bericht (zoals WhatsApp): pijltje naast de ballon
                                            <button
                                                type="button"
                                                title={t('Reply to this message')}
                                                aria-label={t(
                                                    'Reply to this message',
                                                )}
                                                onClick={() => quote(it)}
                                                className="mb-1 flex size-7 shrink-0 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-200 hover:text-gray-700 md:opacity-0 md:group-hover/msg:opacity-100 md:focus-visible:opacity-100 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                            >
                                                <Reply
                                                    className={cn(
                                                        'size-4',
                                                        it.from_caller &&
                                                            '-scale-x-100',
                                                    )}
                                                />
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ol>

                    {ticket.can_reply ? (
                        <form
                            ref={replyRef}
                            className={cn(
                                'mt-6 rounded-xl',
                                dragOver && 'ring-2 ring-primary',
                            )}
                            onSubmit={(e) => (e.preventDefault(), send())}
                            onDragOver={(e) => {
                                if (
                                    attachments &&
                                    [...e.dataTransfer.types].includes('Files')
                                )
                                    (e.preventDefault(), setDragOver(true));
                            }}
                            onDragLeave={() => setDragOver(false)}
                            onDrop={() => setDragOver(false)}
                        >
                            <RichEditor
                                portal
                                value={form.data.message}
                                onChange={(v) => form.setData('message', v)}
                                minHeight={110}
                                placeholder={
                                    ticket.state === 'completed'
                                        ? t(
                                              'Not solved after all? Let us know and we will pick it up again.',
                                          )
                                        : t(
                                              'Reply or give extra information… You can also paste a photo.',
                                          )
                                }
                                onAttach={attachments ? upload : undefined}
                                className="rounded-xl"
                            />
                            {form.data.files.length > 0 && (
                                <ul className="mt-2 flex flex-wrap gap-2">
                                    {form.data.files.map((f, i) => (
                                        <li
                                            key={i}
                                            className="flex items-center gap-1.5 rounded-lg bg-gray-100 px-2 py-1 text-[13px] dark:bg-slate-800"
                                        >
                                            <Paperclip className="size-3.5" />{' '}
                                            {f.name}
                                            <button
                                                type="button"
                                                title={t('Remove')}
                                                onClick={() =>
                                                    form.setData(
                                                        'files',
                                                        form.data.files.filter(
                                                            (_, j) => j !== i,
                                                        ),
                                                    )
                                                }
                                            >
                                                <X className="size-3.5" />
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {form.errors.message && (
                                <p className="mt-1 text-[13px] text-red-600">
                                    {form.errors.message}
                                </p>
                            )}
                            <div className="mt-3 flex items-center gap-3">
                                {attachments && (
                                    <>
                                        <input
                                            ref={fileRef}
                                            type="file"
                                            multiple
                                            className="hidden"
                                            onChange={(e) => {
                                                form.setData('files', [
                                                    ...form.data.files,
                                                    ...(e.target.files ?? []),
                                                ]);
                                                e.target.value = '';
                                            }}
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                fileRef.current?.click()
                                            }
                                            className="inline-flex items-center gap-1.5 text-[14px] text-gray-600 hover:text-primary dark:text-slate-300"
                                        >
                                            <Paperclip className="size-4" />{' '}
                                            {t('Add photo or file')}
                                        </button>
                                    </>
                                )}
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className={`${primaryBtn} ml-auto`}
                                >
                                    <Send className="size-4" /> {t('Send reply')}
                                </button>
                            </div>
                        </form>
                    ) : (
                        <p className="mt-6 rounded-lg bg-gray-100 p-4 text-[14px] text-gray-600 dark:bg-slate-800 dark:text-slate-300">
                            {t(
                                'This ticket has been handled. Do you have another question?',
                            )}{' '}
                            <Link
                                href="/portaal/meldingen/nieuw"
                                className="font-semibold text-primary hover:underline"
                            >
                                {t('Create a new ticket')}
                            </Link>
                            .
                        </p>
                    )}
                </div>

                <aside className="space-y-4">
                    <div className={card}>
                        <h2 className="mb-3 text-[17px] font-semibold">
                            {t('Details (heading)')}
                        </h2>
                        <div className="mb-3 rounded-lg bg-brand-soft px-3 py-2.5">
                            <StageLabel t={ticket} detail={false} />
                            {ticket.operator && ticket.state === 'open' && (
                                <span className="block pl-5 text-[13px] text-gray-600 dark:text-slate-300">
                                    {t('by :name', { name: ticket.operator })}
                                </span>
                            )}
                        </div>
                        {ticket.approval && (
                            <div className="mb-3 flex gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[13px] text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                                <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                                <span>
                                    {ticket.approval.status === 'pending'
                                        ? t('Waiting for approval from :name', {
                                              name:
                                                  ticket.approval.approver ??
                                                  t('your manager'),
                                          })
                                        : (() => {
                                              const vars = {
                                                  name: ticket.approval.approver ?? t('manager'),
                                                  date: ticket.approval.at,
                                              };
                                              if (ticket.approval.status === 'approved')
                                                  return ticket.approval.at
                                                      ? t('Approved by :name on :date', vars)
                                                      : t('Approved by :name', vars);
                                              return ticket.approval.at
                                                  ? t('Rejected by :name on :date', vars)
                                                  : t('Rejected by :name', vars);
                                          })()}
                                    {ticket.approval.note && (
                                        <span className="block italic">
                                            "{ticket.approval.note}"
                                        </span>
                                    )}
                                </span>
                            </div>
                        )}
                        <dl className="space-y-2.5 text-[14px]">
                            <div>
                                <dt className="text-[12px] font-semibold text-gray-500">
                                    {t('Ticket number (portal)')}
                                </dt>
                                <dd>{ticket.number}</dd>
                            </div>
                            <div>
                                <dt className="text-[12px] font-semibold text-gray-500">
                                    {t('Status')}
                                </dt>
                                <dd>{ticket.status ?? '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-[12px] font-semibold text-gray-500">
                                    {t('Reported on')}
                                </dt>
                                <dd>{ticket.created_at}</dd>
                            </div>
                            {!ticket.mine && ticket.caller && (
                                <div>
                                    <dt className="text-[12px] font-semibold text-gray-500">
                                        {t('Requester')}
                                    </dt>
                                    <dd>{ticket.caller}</dd>
                                </div>
                            )}
                            {ticket.type && (
                                <div>
                                    <dt className="text-[12px] font-semibold text-gray-500">
                                        {t('Type')}
                                    </dt>
                                    <dd>{ticket.type}</dd>
                                </div>
                            )}
                            {ticket.category && (
                                <div>
                                    <dt className="text-[12px] font-semibold text-gray-500">
                                        {t('Categorisation')}
                                    </dt>
                                    <dd>{ticket.category}</dd>
                                </div>
                            )}
                            {ticket.extra?.map(([l, v]) => (
                                <div key={l}>
                                    <dt className="text-[12px] font-semibold text-gray-500">
                                        {l}
                                    </dt>
                                    <dd>{v}</dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                    {ticket.can_reopen && <ReopenCard ticketId={ticket.id} />}
                    {ticket.can_close && (
                        <div className={card}>
                            <h2 className="mb-1 text-[15px] font-semibold">
                                {t('Has your question been solved?')}
                            </h2>
                            <p className="mb-3 text-[13px] text-gray-600 dark:text-slate-400">
                                {t(
                                    'Close the ticket if you no longer need help. After that you can no longer reply.',
                                )}
                            </p>
                            <button
                                type="button"
                                className="inline-flex w-full items-center justify-center gap-2 rounded-lg border-2 border-green-600 bg-white px-4 py-2 text-[14px] font-semibold text-green-700 hover:bg-green-600 hover:text-white dark:bg-slate-900 dark:text-green-400"
                                onClick={async () =>
                                    (await ask({
                                        title: t('Close ticket?'),
                                        message:
                                            t('You can no longer reply after that.'),
                                        confirmLabel: t('Close'),
                                    })) &&
                                    router.post(
                                        `/portaal/meldingen/${ticket.id}/sluiten`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <CircleCheck className="size-5" />{' '}
                                {t('Close ticket')}
                            </button>
                        </div>
                    )}
                </aside>
            </div>
        </>
    );
}

/** "Toch niet opgelost?": gereedgemelde melding heropenen met een korte uitleg. */
function ReopenCard({ ticketId }: { ticketId: number }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ reason: '' });
    return (
        <div className="rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/30">
            <h2 className="mb-1 text-[15px] font-semibold">
                {t('Not solved after all?')}
            </h2>
            {!open ? (
                <>
                    <p className="mb-3 text-[13px] text-gray-700 dark:text-slate-300">
                        {t(
                            'This ticket has been resolved. If it still does not work properly, reopen it.',
                        )}
                    </p>
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="w-full rounded-lg border-2 border-amber-500 bg-white px-4 py-2 text-[14px] font-semibold text-amber-800 hover:bg-amber-500 hover:text-white dark:bg-slate-900 dark:text-amber-300"
                    >
                        {t('Reopen ticket')}
                    </button>
                </>
            ) : (
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/portaal/meldingen/${ticketId}/heropenen`, {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                    className="space-y-2"
                >
                    <textarea
                        autoFocus
                        rows={3}
                        value={form.data.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                        placeholder={t('What is still not working?')}
                        className={cn(
                            'w-full rounded-lg border bg-white p-2 text-[14px] dark:bg-slate-900',
                            form.errors.reason
                                ? 'border-red-500'
                                : 'border-gray-300 dark:border-slate-600',
                        )}
                    />
                    <div className="flex gap-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="flex-1 rounded-lg bg-amber-500 px-3 py-2 text-[14px] font-semibold text-white hover:bg-amber-600"
                        >
                            {t('Reopen')}
                        </button>
                        <button
                            type="button"
                            onClick={() => setOpen(false)}
                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-[14px] dark:border-slate-600 dark:bg-slate-900"
                        >
                            {t('Cancel')}
                        </button>
                    </div>
                </form>
            )}
        </div>
    );
}
