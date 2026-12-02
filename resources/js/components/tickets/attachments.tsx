import { router } from '@inertiajs/react';
import {
    ExternalLink,
    FileText,
    Image as ImageIcon,
    Link2,
    Trash2,
    Upload,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { FileViewer } from '@/components/file-viewer';
import { ImageLightbox } from '@/components/image-lightbox';
import { MailFrame } from '@/components/mail/html-mail';
import { RichText } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type AttachmentRow = {
    id: number;
    name: string;
    is_url: boolean;
    url: string;
    mime: string | null;
    size: number;
    description: string | null;
    visible: boolean;
    by: string | null;
    at: string;
    /** Gemarkeerd als belangrijk */
    flagged?: boolean;
    /** "Originele aanvraag" (pdf van het selfserviceportal-formulier) */
    is_original?: boolean;
    /** Meegestuurd met de aanvraag (portal/mail) */
    with_request?: boolean;
    /** Originele e-mail van een reactie: hoort bij deze actie in de tijdlijn */
    action_id?: number | null;
};

export const formatSize = (b: number) =>
    b < 1024
        ? `${b} B`
        : b < 1024 * 1024
          ? `${Math.round(b / 1024)} KB`
          : `${(b / 1024 / 1024).toFixed(1)} MB`;

/** Bestanden uploaden naar een melding (knop, slepen of plakken). */
export function uploadFiles(
    ticketId: number,
    files: File[],
    onDone?: () => void,
) {
    if (!files.length) return;
    router.post(
        `/meldingen/${ticketId}/bijlagen`,
        { files },
        { forceFormData: true, preserveScroll: true, onFinish: onDone },
    );
}

/** Tabblad Bijlagen → Documenten: uploaden, URL koppelen, omschrijving, zichtbaarheid voor aanmelder. */
export type EmailRow = {
    id: number;
    direction: string;
    to: string;
    cc: string | null;
    subject: string;
    format?: 'editor' | 'html';
    body: string;
    status: string;
    error: string | null;
    by: string;
    at: string;
};

/** Tabblad Bijlagen met subtabbladen Documenten en E-mailberichten. */
export function AttachmentsTab({
    ticketId,
    rows,
    emails = [],
    canWrite,
}: {
    ticketId: number;
    rows: AttachmentRow[];
    emails?: EmailRow[];
    canWrite: boolean;
}) {
    const [sub, setSub] = useState<'documenten' | 'emails'>('documenten');
    return (
        <div>
            <nav className="mx-6 mt-3 flex gap-1 border-b border-gray-200 dark:border-slate-700">
                {(
                    [
                        ['documenten', t('Documents (:count)', { count: rows.length })],
                        ['emails', t('Email messages (:count)', { count: emails.length })],
                    ] as const
                ).map(([k, label]) => (
                    <button
                        key={k}
                        type="button"
                        onClick={() => setSub(k)}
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
            {sub === 'documenten' ? (
                <DocumentsTab
                    ticketId={ticketId}
                    rows={rows}
                    canWrite={canWrite}
                />
            ) : (
                <EmailsTab emails={emails} />
            )}
        </div>
    );
}

function EmailsTab({ emails }: { emails: EmailRow[] }) {
    const [selected, setSelected] = useState<number | null>(
        emails[0]?.id ?? null,
    );
    const current = emails.find((m) => m.id === selected) ?? emails[0] ?? null;
    const th = 'px-2 py-1.5 text-left font-semibold';
    const status = (m: EmailRow) =>
        m.status === 'sent' ? (
            <span className="text-green-700">{t('Sent (email)')}</span>
        ) : m.status === 'blocked' ? (
            <span className="text-amber-700">{t('Blocked')}</span>
        ) : (
            <span className="text-red-600">{t('Failed')}</span>
        );
    return (
        <div className="px-6 py-4">
            <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                <table className="tf-grid w-full table-fixed text-[13px]">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <th className={cn(th, 'w-36')}>{t('Date / time')}</th>
                            <th className={cn(th, 'w-56')}>{t('To (recipient)')}</th>
                            <th className={th}>{t('Subject')}</th>
                            <th className={cn(th, 'w-28')}>{t('Status')}</th>
                            <th className={cn(th, 'w-40')}>{t('By')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {emails.map((m) => (
                            <tr
                                key={m.id}
                                onClick={() => setSelected(m.id)}
                                className={cn(
                                    'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                    current?.id === m.id && 'bg-brand-soft',
                                )}
                            >
                                <td className="px-2 py-1 tabular-nums">
                                    {m.at}
                                </td>
                                <td className="truncate px-2 py-1">{m.to}</td>
                                <td className="truncate px-2 py-1">
                                    {m.subject}
                                </td>
                                <td className="px-2 py-1">{status(m)}</td>
                                <td className="truncate px-2 py-1">{m.by}</td>
                            </tr>
                        ))}
                        {emails.length === 0 && (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="px-4 py-10 text-center text-gray-500"
                                >
                                    {t('No email for this ticket yet. You can send one via More → Email requester.')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            {current && (
                <div className="mt-3 rounded border border-gray-300 bg-white p-3 text-[13px] dark:border-slate-700 dark:bg-slate-900">
                    <div>
                        <b>{t('To:')}</b> {current.to || '–'}
                        {current.cc && (
                            <>
                                {' '}
                                · <b>{t('CC:')}</b> {current.cc}
                            </>
                        )}
                    </div>
                    <div className="mb-2">
                        <b>{t('Subject:')}</b> {current.subject}
                    </div>
                    {current.error && (
                        <p className="mb-2 text-red-600">{current.error}</p>
                    )}
                    {current.format === 'html' ? (
                        <MailFrame html={current.body} />
                    ) : (
                        <RichText html={current.body} />
                    )}
                </div>
            )}
        </div>
    );
}

function DocumentsTab({
    ticketId,
    rows,
    canWrite,
}: {
    ticketId: number;
    rows: AttachmentRow[];
    canWrite: boolean;
}) {
    const [selected, setSelected] = useState<number | null>(
        rows[0]?.id ?? null,
    );
    const [drag, setDrag] = useState(false);
    const [busy, setBusy] = useState(false);
    const [linking, setLinking] = useState(false);
    const [link, setLink] = useState({ url: '', name: '' });
    const fileInput = useRef<HTMLInputElement>(null);
    const [zoom, setZoom] = useState<string | null>(null);
    const [viewing, setViewing] = useState<AttachmentRow | null>(null);
    const current = rows.find((r) => r.id === selected) ?? rows[0] ?? null;
    const [description, setDescription] = useState(current?.description ?? '');
    useEffect(
        () => setDescription(current?.description ?? ''),
        [current?.id, current?.description],
    );

    const upload = (files: File[]) => {
        setBusy(true);
        uploadFiles(ticketId, files, () => setBusy(false));
    };

    // Plakken (Ctrl+V) van bestanden/schermafbeeldingen terwijl dit tabblad open staat
    useEffect(() => {
        if (!canWrite) return;
        const onPaste = (e: ClipboardEvent) => {
            const files = [...(e.clipboardData?.files ?? [])];
            if (
                files.length &&
                !(e.target as HTMLElement)?.closest?.(
                    '.ProseMirror, input, textarea',
                )
            ) {
                e.preventDefault();
                upload(files);
            }
        };
        window.addEventListener('paste', onPaste);
        return () => window.removeEventListener('paste', onPaste);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [canWrite, ticketId]);

    const th = 'px-2 py-1.5 text-left font-semibold';
    const { ask, dialog } = useConfirm();

    return (
        <div
            className={cn(
                'relative px-6 py-4',
                drag &&
                    'outline-2 outline-offset-[-8px] outline-primary outline-dashed',
            )}
            onDragOver={(e) => {
                if (!canWrite || !e.dataTransfer.types.includes('Files'))
                    return;
                e.preventDefault();
                setDrag(true);
            }}
            onDragLeave={(e) => e.currentTarget === e.target && setDrag(false)}
            onDrop={(e) => {
                if (!canWrite) return;
                e.preventDefault();
                setDrag(false);
                upload([...e.dataTransfer.files]);
            }}
        >
            {dialog}
            <div className="mb-2 flex items-center gap-2">
                <span className="text-[13px] font-semibold tracking-wide text-primary uppercase">
                    Documenten ({rows.length})
                </span>
                {canWrite && (
                    <div className="ml-auto flex items-center gap-2">
                        <span className="text-xs text-gray-500">
                            {t('Drag files here or paste a screenshot (Ctrl+V)')}
                        </span>
                        <input
                            ref={fileInput}
                            type="file"
                            multiple
                            hidden
                            onChange={(e) =>
                                upload([...(e.target.files ?? [])])
                            }
                        />
                        <Button
                            size="sm"
                            disabled={busy}
                            onClick={() => fileInput.current?.click()}
                        >
                            <Upload /> {busy ? t('Uploading…') : t('Upload')}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setLinking(!linking)}
                        >
                            <Link2 /> {t('Link URL')}
                        </Button>
                    </div>
                )}
            </div>

            {linking && (
                <form
                    className="mb-2 flex flex-wrap items-center gap-2 rounded border border-gray-300 bg-gray-50 p-2 dark:border-slate-700 dark:bg-slate-900"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.post(
                            `/meldingen/${ticketId}/bijlagen/url`,
                            link,
                            {
                                preserveScroll: true,
                                onSuccess: () => {
                                    setLink({ url: '', name: '' });
                                    setLinking(false);
                                },
                            },
                        );
                    }}
                >
                    <input
                        autoFocus
                        required
                        type="url"
                        placeholder="https://…"
                        value={link.url}
                        onChange={(e) =>
                            setLink({ ...link, url: e.target.value })
                        }
                        className="h-8 min-w-80 flex-1 rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                    />
                    <input
                        placeholder={t('Name (optional)')}
                        value={link.name}
                        onChange={(e) =>
                            setLink({ ...link, name: e.target.value })
                        }
                        className="h-8 w-56 rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                    />
                    <Button size="sm" type="submit">
                        {t('Link')}
                    </Button>
                </form>
            )}

            <div className="overflow-auto border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                <table className="tf-grid w-full table-fixed text-[13px]">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <th className={th}>{t('Name')}</th>
                            <th className={cn(th, 'w-44')}>{t('Creator')}</th>
                            <th className={cn(th, 'w-36')}>{t('Date / time')}</th>
                            <th className={cn(th, 'w-24')}>{t('Size')}</th>
                            <th className={cn(th, 'w-40')}>
                                {t('Visible to requester')}
                            </th>
                            {canWrite && <th className={cn(th, 'w-12')} />}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((r) => (
                            <tr
                                key={r.id}
                                onClick={() => setSelected(r.id)}
                                className={cn(
                                    'cursor-pointer hover:bg-gray-50 dark:hover:bg-slate-800/60',
                                    current?.id === r.id && 'bg-brand-soft',
                                )}
                            >
                                <td className="truncate px-2 py-1">
                                    <a
                                        href={r.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            // Bestanden in het venster bekijken; links openen in een nieuw tabblad
                                            if (r.is_url) return;
                                            e.preventDefault();
                                            setViewing(r);
                                        }}
                                        className="inline-flex max-w-full items-center gap-1.5 text-primary hover:underline"
                                    >
                                        {r.is_url ? (
                                            <ExternalLink className="size-3.5 shrink-0" />
                                        ) : r.mime?.startsWith('image/') ? (
                                            <ImageIcon className="size-3.5 shrink-0" />
                                        ) : (
                                            <FileText className="size-3.5 shrink-0" />
                                        )}
                                        <span className="truncate">
                                            {r.name}
                                        </span>
                                    </a>
                                </td>
                                <td className="truncate px-2 py-1">{r.by}</td>
                                <td className="px-2 py-1 tabular-nums">
                                    {r.at}
                                </td>
                                <td className="px-2 py-1 tabular-nums">
                                    {r.is_url ? '–' : formatSize(r.size)}
                                </td>
                                <td
                                    className="px-2 py-1"
                                    onClick={(e) => e.stopPropagation()}
                                >
                                    <Checkbox
                                        checked={r.visible}
                                        disabled={!canWrite}
                                        onCheckedChange={(v) =>
                                            router.patch(
                                                `/bijlagen/${r.id}`,
                                                { visible: v === true },
                                                { preserveScroll: true },
                                            )
                                        }
                                    />
                                </td>
                                {canWrite && (
                                    <td
                                        className="px-2 py-1"
                                        onClick={(e) => e.stopPropagation()}
                                    >
                                        <button
                                            type="button"
                                            title={t('Delete')}
                                            className="text-gray-500 hover:text-red-600"
                                            onClick={async () =>
                                                (await ask({
                                                    title: t('Delete ":name"?', { name: r.name }),
                                                    confirmLabel: t('Delete'),
                                                    destructive: true,
                                                })) &&
                                                router.delete(
                                                    `/bijlagen/${r.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Trash2 className="size-4" />
                                        </button>
                                    </td>
                                )}
                            </tr>
                        ))}
                        {rows.length === 0 && (
                            <tr>
                                <td
                                    colSpan={6}
                                    className="px-4 py-10 text-center text-gray-500"
                                >
                                    {t('No documents yet.')}{' '}
                                    {canWrite &&
                                        t('Upload, drag a file here or paste a screenshot.')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            {current && (
                <div className="mt-3 rounded border border-gray-300 bg-gray-50 p-3 dark:border-slate-700 dark:bg-slate-900">
                    <div className="mb-1 text-[13px] font-semibold">
                        {t('Description')}
                    </div>
                    <textarea
                        value={description}
                        disabled={!canWrite}
                        rows={3}
                        onChange={(e) => setDescription(e.target.value)}
                        onBlur={() =>
                            description !== (current.description ?? '') &&
                            router.patch(
                                `/bijlagen/${current.id}`,
                                { description },
                                { preserveScroll: true },
                            )
                        }
                        placeholder={t('Description of this document…')}
                        className="w-full rounded border border-gray-300 bg-white px-2 py-1 text-[13px] dark:border-slate-600 dark:bg-slate-800"
                    />
                    {current.mime?.startsWith('image/') && (
                        // eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-noninteractive-element-interactions
                        <img
                            src={`${current.url}?bekijken=1`}
                            alt={current.name}
                            onClick={() => setZoom(`${current.url}?bekijken=1`)}
                            className="mt-2 max-h-64 cursor-zoom-in rounded border border-gray-200"
                        />
                    )}
                </div>
            )}
            <ImageLightbox
                src={zoom}
                alt={current?.name}
                onClose={() => setZoom(null)}
            />
            <FileViewer file={viewing} onClose={() => setViewing(null)} />
        </div>
    );
}
