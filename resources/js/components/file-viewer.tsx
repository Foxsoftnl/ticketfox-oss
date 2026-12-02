import { Check, Copy, Download, FileText, Loader2, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type ViewerFile = {
    name: string;
    /** Adres om te downloaden (bv. /bijlagen/12); bekijken gaat via ?bekijken=1 waar dat kan */
    url: string;
    mime?: string | null;
    size?: number | null;
};

type Kind =
    | 'image'
    | 'pdf'
    | 'email'
    | 'video'
    | 'audio'
    | 'docx'
    | 'sheet'
    | 'text'
    | 'none';

const ext = (name: string) => name.toLowerCase().split('.').pop() ?? '';
function kindOf(f: ViewerFile): Kind {
    const m = (f.mime ?? '').toLowerCase();
    const e = ext(f.name);
    if (
        m.startsWith('image/') ||
        ['png', 'jpg', 'jpeg', 'gif', 'webp'].includes(e)
    )
        return 'image';
    if (m === 'application/pdf' || e === 'pdf') return 'pdf';
    if (m === 'message/rfc822' || e === 'eml') return 'email';
    if (m.startsWith('video/') || ['mp4', 'webm', 'mov'].includes(e))
        return 'video';
    if (m.startsWith('audio/') || ['mp3', 'wav', 'm4a', 'ogg'].includes(e))
        return 'audio';
    if (e === 'docx' || m.includes('wordprocessingml')) return 'docx';
    if (
        ['xlsx', 'xls', 'csv', 'ods'].includes(e) ||
        m.includes('spreadsheet') ||
        m.includes('ms-excel')
    )
        return 'sheet';
    if (
        m.startsWith('text/') ||
        [
            'txt',
            'log',
            'json',
            'xml',
            'md',
            'ini',
            'cfg',
            'yml',
            'yaml',
        ].includes(e)
    )
        return 'text';
    return 'none';
}
const viewUrl = (url: string) =>
    url.startsWith('/bijlagen/') && !url.includes('bekijken')
        ? `${url}${url.includes('?') ? '&' : '?'}bekijken=1`
        : url;
const downloadUrl = (url: string) => url.replace(/[?&]bekijken=1/, '');
const size = (n?: number | null) =>
    !n
        ? ''
        : n > 1024 * 1024
          ? `${(n / 1024 / 1024).toFixed(1)} MB`
          : `${Math.max(1, Math.round(n / 1024))} kB`;

/**
 * Bijlage bekijken in een venster (zoals een bestandsviewer): kop met naam, kopiëren, downloaden en sluiten.
 * Foto's, pdf, video, audio, Word (.docx), Excel/CSV en tekst worden getoond; de rest kun je downloaden.
 */
export function FileViewer({
    file,
    onClose,
    nested,
}: {
    file: ViewerFile | null;
    onClose: () => void;
    /** Geopend vanuit een ander venster (bijlage in een e-mail): geen tweede donkere laag */
    nested?: boolean;
}) {
    const [copied, setCopied] = useState(false);
    const kind = file ? kindOf(file) : 'none';

    // Alleen foto's: de afbeelding zelf naar het klembord (plakken in Teams/Outlook)
    const copy = async () => {
        if (!file || kind !== 'image') return;
        try {
            const blob = await (
                await fetch(viewUrl(file.url), { credentials: 'same-origin' })
            ).blob();
            const png = blob.type === 'image/png' ? blob : await toPng(blob);
            await navigator.clipboard.write([
                new ClipboardItem({ 'image/png': png }),
            ]);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 900);
        } catch {
            // Klembord niet beschikbaar (bv. zonder https)
        }
    };

    return (
        <Dialog open={!!file} onOpenChange={(o) => !o && onClose()}>
            <DialogContent
                showCloseButton={false}
                overlayClassName={nested ? 'bg-transparent' : undefined}
                // Geen focusrand op de eerste knop bij openen
                onOpenAutoFocus={(e) => e.preventDefault()}
                aria-describedby={undefined}
                className="flex h-[88vh] w-[min(1100px,94vw)] max-w-none flex-col gap-0 overflow-hidden p-0 sm:max-w-none"
            >
                <div className="flex items-center gap-2 border-b border-gray-200 px-4 py-2.5 dark:border-slate-700">
                    <FileText className="size-4 shrink-0 text-gray-500" />
                    <DialogTitle className="min-w-0 flex-1 truncate text-[14px] font-semibold">
                        {file?.name ?? ''}
                    </DialogTitle>
                    {file?.size ? (
                        <span className="text-[12px] text-gray-500">
                            {size(file.size)}
                        </span>
                    ) : null}
                    {kind === 'image' && (
                        <button
                            type="button"
                            title={t('Copy image')}
                            onClick={() => void copy()}
                            className="flex size-8 items-center justify-center rounded text-gray-600 hover:bg-gray-100 dark:hover:bg-slate-800"
                        >
                            {copied ? (
                                <Check className="size-4 text-green-600" />
                            ) : (
                                <Copy className="size-4" />
                            )}
                        </button>
                    )}
                    {file && (
                        <a
                            href={downloadUrl(file.url)}
                            download={file.name}
                            title={t('Download')}
                            className="flex size-8 items-center justify-center rounded text-gray-600 hover:bg-gray-100 dark:hover:bg-slate-800"
                        >
                            <Download className="size-4" />
                        </a>
                    )}
                    <button
                        type="button"
                        title={t('Close')}
                        onClick={onClose}
                        className="flex size-8 items-center justify-center rounded text-gray-600 hover:bg-gray-100 dark:hover:bg-slate-800"
                    >
                        <X className="size-4" />
                    </button>
                </div>
                <div className="min-h-0 flex-1 overflow-auto bg-gray-100 dark:bg-slate-950">
                    {file && <Body file={file} kind={kind} />}
                </div>
            </DialogContent>
        </Dialog>
    );
}

function Body({ file, kind }: { file: ViewerFile; kind: Kind }) {
    switch (kind) {
        case 'image':
            return (
                <div className="flex min-h-full items-center justify-center p-4">
                    <img
                        src={viewUrl(file.url)}
                        alt={file.name}
                        className="max-h-full max-w-full rounded bg-white object-contain shadow"
                    />
                </div>
            );
        case 'email':
            return <EmailView file={file} />;
        case 'pdf':
            return (
                <iframe
                    src={viewUrl(file.url)}
                    title={file.name}
                    className="size-full border-0 bg-white"
                />
            );
        case 'video':
            return (
                <div className="flex min-h-full items-center justify-center p-4">
                    <video
                        src={viewUrl(file.url)}
                        controls
                        className="max-h-full max-w-full rounded bg-black"
                    />
                </div>
            );
        case 'audio':
            return (
                <div className="flex min-h-full items-center justify-center p-8">
                    <audio
                        src={viewUrl(file.url)}
                        controls
                        className="w-full max-w-lg"
                    />
                </div>
            );
        case 'docx':
        case 'sheet':
        case 'text':
            return <Rendered file={file} kind={kind} />;
        default:
            return <NoPreview file={file} />;
    }
}

type Email = {
    from: string;
    from_email: string | null;
    to: string;
    cc: string;
    date: string | null;
    subject: string;
    body: string;
    attachments: { index: number; name: string; mime: string; size: number }[];
};

/** Originele e-mail zoals in Outlook: onderwerp, afzender met initialen, aan/cc, datum, bijlagen (klikbaar) en het bericht. */
function EmailView({ file }: { file: ViewerFile }) {
    const base = `${downloadUrl(file.url)}/email`;
    const [mail, setMail] = useState<Email | null>(null);
    const [failed, setFailed] = useState(false);
    const [open, setOpen] = useState<ViewerFile | null>(null);

    useEffect(() => {
        let stop = false;
        fetch(base, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then((r) => (r.ok ? r.json() : Promise.reject()))
            .then((d: Email) => !stop && setMail(d))
            .catch(() => !stop && setFailed(true));
        return () => {
            stop = true;
        };
    }, [base]);

    if (failed)
        return (
            <NoPreview
                file={file}
                text={t('This email could not be displayed.')}
            />
        );
    if (!mail)
        return (
            <div className="flex h-full items-center justify-center text-gray-500">
                <Loader2 className="size-6 animate-spin" />
            </div>
        );
    const initials =
        mail.from
            .replace(/[^\p{L}\s]/gu, '')
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((w) => w[0])
            .join('')
            .toUpperCase() || '?';
    return (
        <div className="p-4">
            <div className="mx-auto max-w-[900px] rounded-lg bg-white px-7 pt-5 pb-7 text-[14px] text-gray-800 shadow-sm ring-1 ring-black/5 dark:bg-slate-900 dark:text-slate-100">
                <h2 className="mb-4 text-[20px] font-semibold">
                    {mail.subject}
                </h2>
                <div className="flex items-start gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-[15px] font-semibold text-indigo-700">
                        {initials}
                    </div>
                    <div className="min-w-0 flex-1">
                        <div className="font-semibold">
                            {mail.from}
                            {mail.from_email && (
                                <span className="font-normal text-gray-500">
                                    {' '}
                                    &lt;{mail.from_email}&gt;
                                </span>
                            )}
                        </div>
                        {mail.to && (
                            <div className="text-[12px] text-gray-500">
                                Aan: {mail.to}
                            </div>
                        )}
                        {mail.cc && (
                            <div className="text-[12px] text-gray-500">
                                Cc: {mail.cc}
                            </div>
                        )}
                    </div>
                    {mail.date && (
                        <div className="shrink-0 pt-0.5 text-[12px] text-gray-500">
                            {mail.date}
                        </div>
                    )}
                </div>
                {mail.attachments.length > 0 && (
                    <div className="mt-4 ml-[52px] flex flex-wrap gap-2">
                        {mail.attachments.map((a) => (
                            <button
                                key={a.index}
                                type="button"
                                title={t('View :name', { name: a.name })}
                                onClick={() =>
                                    setOpen({
                                        name: a.name,
                                        url: `${base}/${a.index}`,
                                        mime: a.mime,
                                        size: a.size,
                                    })
                                }
                                className="flex max-w-[260px] items-center gap-2 rounded border border-gray-200 py-1.5 pr-2.5 pl-1.5 text-left hover:border-primary hover:bg-gray-50 dark:border-slate-700 dark:hover:bg-slate-800"
                            >
                                <span className="min-w-[30px] shrink-0 rounded-sm bg-gray-500 px-1 py-1.5 text-center text-[10px] font-bold text-white">
                                    {(ext(a.name) || 'bestand')
                                        .slice(0, 4)
                                        .toUpperCase()}
                                </span>
                                <span className="flex min-w-0 flex-col">
                                    <span className="truncate text-[13px]">
                                        {a.name}
                                    </span>
                                    <span className="text-[11px] text-gray-500">
                                        {size(a.size)}
                                    </span>
                                </span>
                            </button>
                        ))}
                    </div>
                )}
                <div
                    className="tf-prose mt-5 ml-[52px] [overflow-wrap:anywhere] [&_img]:max-w-full"
                    // Opgeschoond op de server (Html::clean), zoals het verzoek van een melding
                    // eslint-disable-next-line react/no-danger
                    dangerouslySetInnerHTML={{ __html: mail.body }}
                />
            </div>
            <FileViewer file={open} onClose={() => setOpen(null)} nested />
        </div>
    );
}

function NoPreview({ file, text }: { file: ViewerFile; text?: string }) {
    return (
        <div className="flex min-h-full flex-col items-center justify-center gap-3 p-8 text-center text-[14px] text-gray-600">
            <FileText className="size-10 text-gray-400" />
            <p>{text ?? t('No preview available for this file type.')}</p>
            <a
                href={downloadUrl(file.url)}
                download={file.name}
                className="inline-flex items-center gap-1.5 rounded border border-gray-300 bg-white px-3 py-1.5 font-medium text-gray-800 hover:bg-gray-50"
            >
                <Download className="size-4" /> {t('Download')}
            </a>
        </div>
    );
}

/** Word, Excel/CSV en tekst: bestand ophalen en in de browser weergeven (bibliotheken pas laden als het nodig is). */
function Rendered({
    file,
    kind,
}: {
    file: ViewerFile;
    kind: 'docx' | 'sheet' | 'text';
}) {
    const box = useRef<HTMLDivElement>(null);
    const [state, setState] = useState<'loading' | 'ok' | 'error'>('loading');
    const [text, setText] = useState('');
    const [sheets, setSheets] = useState<{ name: string; html: string }[]>([]);
    const [active, setActive] = useState(0);

    useEffect(() => {
        let stop = false;
        setState('loading');
        (async () => {
            const r = await fetch(downloadUrl(file.url), {
                credentials: 'same-origin',
            });
            if (!r.ok) throw new Error();
            if (kind === 'text') {
                const t = await r.text();
                if (!stop)
                    setText(
                        t.length > 1_000_000
                            ? `${t.slice(0, 1_000_000)}\n…`
                            : t,
                    );
            } else if (kind === 'docx') {
                const buf = await r.arrayBuffer();
                const { renderAsync } = await import('docx-preview');
                if (!stop && box.current)
                    await renderAsync(buf, box.current, undefined, {
                        inWrapper: true,
                        ignoreLastRenderedPageBreak: true,
                    });
            } else {
                const buf = await r.arrayBuffer();
                const XLSX = await import('xlsx');
                const wb = XLSX.read(buf, { type: 'array' });
                if (!stop)
                    setSheets(
                        wb.SheetNames.slice(0, 20).map((n) => ({
                            name: n,
                            html: XLSX.utils.sheet_to_html(wb.Sheets[n], {
                                header: '',
                                footer: '',
                            }),
                        })),
                    );
            }
            if (!stop) setState('ok');
        })().catch(() => !stop && setState('error'));
        return () => {
            stop = true;
        };
    }, [file.url, kind]);

    if (state === 'error')
        return (
            <NoPreview
                file={file}
                text={t('This file could not be displayed.')}
            />
        );
    return (
        <div className="relative min-h-full">
            {state === 'loading' && (
                <div className="absolute inset-0 flex items-center justify-center text-gray-500">
                    <Loader2 className="size-6 animate-spin" />
                </div>
            )}
            {kind === 'text' && state === 'ok' && (
                <pre className="m-4 rounded bg-white p-4 text-[12px] whitespace-pre-wrap shadow dark:bg-slate-900">
                    {text}
                </pre>
            )}
            {kind === 'docx' && (
                <div
                    ref={box}
                    className="[&_.docx-wrapper]:bg-gray-100 [&_.docx-wrapper]:p-4"
                />
            )}
            {kind === 'sheet' && state === 'ok' && (
                <div className="flex h-full flex-col">
                    {sheets.length > 1 && (
                        <div className="flex gap-1 border-b border-gray-200 bg-white px-3 pt-2 dark:bg-slate-900">
                            {sheets.map((sh, i) => (
                                <button
                                    key={sh.name}
                                    type="button"
                                    onClick={() => setActive(i)}
                                    className={cn(
                                        'rounded-t border border-b-0 px-3 py-1 text-[12px]',
                                        i === active
                                            ? 'border-gray-300 bg-gray-100 font-semibold'
                                            : 'border-transparent text-gray-600',
                                    )}
                                >
                                    {sh.name}
                                </button>
                            ))}
                        </div>
                    )}
                    <div
                        className="flex-1 overflow-auto bg-white p-3 text-[12px] dark:bg-slate-900 [&_table]:border-collapse [&_td]:border [&_td]:border-gray-200 [&_td]:px-2 [&_td]:py-1"
                        // Uitvoer van SheetJS (alleen tabelcellen met tekst)
                        // eslint-disable-next-line react/no-danger
                        dangerouslySetInnerHTML={{
                            __html: sheets[active]?.html ?? '',
                        }}
                    />
                </div>
            )}
        </div>
    );
}

/** Afbeelding naar PNG (het klembord accepteert alleen PNG). */
async function toPng(blob: Blob): Promise<Blob> {
    const img = await createImageBitmap(blob);
    const c = document.createElement('canvas');
    c.width = img.width;
    c.height = img.height;
    c.getContext('2d')!.drawImage(img, 0, 0);
    return new Promise((res, rej) =>
        c.toBlob((b) => (b ? res(b) : rej(new Error())), 'image/png'),
    );
}
