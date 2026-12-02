import Link from '@tiptap/extension-link';
import Mention from '@tiptap/extension-mention';
import Placeholder from '@tiptap/extension-placeholder';
import { TableKit } from '@tiptap/extension-table';
import Underline from '@tiptap/extension-underline';
import { EditorContent, mergeAttributes, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Image as ImageIcon,
    Italic,
    Link2,
    List,
    ListOrdered,
    Paperclip,
    Stamp,
    Table as TableIcon,
    Underline as UnderlineIcon,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { cardUrlFor, useHoverCard } from '@/components/hover-card';
import { ImageLightbox } from '@/components/image-lightbox';
import { ResizableImage } from '@/components/resizable-image';
import { mentionSuggestion } from '@/components/mention-list';
import { StandardTextsDialog } from '@/components/standard-texts-dialog';
import { useConfirm } from '@/components/confirm-dialog';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/** Standaardbreedte voor een geplakte afbeelding: max. 480px, en schermafbeeldingen van een Retina-scherm op ware grootte. */
const NICE_MAX = 480;
async function niceWidth(file: File): Promise<number | null> {
    try {
        const bmp = await createImageBitmap(file);
        const natural = bmp.width / Math.max(1, window.devicePixelRatio || 1);
        bmp.close();
        return Math.round(Math.min(NICE_MAX, Math.max(40, natural)));
    } catch {
        return NICE_MAX;
    }
}

/**
 * Rijke-tekst-editor (Paragraaf, B/I/U, lijsten, link, afbeelding, bijlage, stempel).
 * HTML wordt op de server altijd opnieuw gefilterd.
 */
export function RichEditor({
    value,
    onChange,
    placeholder,
    stampName,
    toolbarExtra,
    minHeight = 120,
    className,
    autoFocus,
    disabled,
    onAttach,
    portal = false,
    tables = false,
}: {
    /** Tabellen invoegen en bewerken (bv. kennisitems) */
    tables?: boolean;
    /** Selfserviceportal: geen @-vermeldingen en geen stempel (alleen voor behandelaars) */
    portal?: boolean;
    /** Paperclip: bestanden uploaden; de editor zet daarna een link per bestand in de tekst. */
    onAttach?: (files: File[]) => Promise<{ name: string; url: string }[]>;
    value: string;
    onChange: (html: string) => void;
    placeholder?: string;
    stampName?: string;
    /** Extra knop(pen) achteraan in de werkbalk (bv. actie markeren) */
    toolbarExtra?: React.ReactNode;
    minHeight?: number;
    className?: string;
    autoFocus?: boolean;
    disabled?: boolean;
}) {
    // Link/afbeelding-adres vragen in het tabblad (nooit een browser-popup)
    const { askText, dialog: askDialog } = useConfirm();
    const attachInput = useRef<HTMLInputElement>(null);
    const [textsOpen, setTextsOpen] = useState(false);
    // Geplakte/gesleepte bestanden: eerst vragen of ze in de tekst moeten of als bijlage
    const [pending, setPending] = useState<File[] | null>(null);
    const [busy, setBusy] = useState(false);
    const attachRef = useRef(onAttach);
    attachRef.current = onAttach;
    const takeFiles = (files: File[]) => {
        if (!files.length || !attachRef.current) return false;
        setPending(files);
        return true;
    };
    // Oorspronkelijke waarde en hoe de editor die weergeeft (zie onCreate/onUpdate)
    const base = useRef({ raw: value || '', html: '' });
    const valueRef = useRef(value);
    valueRef.current = value;
    const editor = useEditor({
        extensions: [
            StarterKit.configure({ heading: { levels: [2, 3] } }),
            Underline,
            Link.configure({
                openOnClick: false,
                autolink: true,
                protocols: ['mailto', 'tel'],
            }),
            ResizableImage.configure({ inline: false }),
            Placeholder.configure({ placeholder: placeholder ?? '' }),
            ...(tables
                ? [TableKit.configure({ table: { resizable: false } })]
                : []),
            // @naam: behandelaar (notificatie) of persoon (alleen markering) — niet in het portaal
            ...(portal
                ? []
                : [
                      Mention.configure({
                          renderText: ({ node }) =>
                              `@${node.attrs.label ?? node.attrs.id}`,
                          renderHTML: ({ node }) => [
                              'span',
                              mergeAttributes({
                                  'data-type': 'mention',
                                  'data-id': node.attrs.id,
                                  'data-label': node.attrs.label,
                              }),
                              `@${node.attrs.label ?? node.attrs.id}`,
                          ],
                          suggestion: mentionSuggestion,
                      }),
                  ]),
        ],
        content: value || '',
        editable: !disabled,
        autofocus: autoFocus ? 'end' : false,
        editorProps: {
            handlePaste: (_view, event) =>
                takeFiles([...(event.clipboardData?.files ?? [])]),
            handleDrop: (_view, event, _slice, moved) =>
                !moved &&
                takeFiles([
                    ...((event as DragEvent).dataTransfer?.files ?? []),
                ]),
            attributes: {
                class: 'tf-prose outline-none px-3 py-2 text-[13px] leading-relaxed',
                style: `min-height:${minHeight}px`,
            },
        },
        // De editor zet opgeslagen HTML in zijn eigen vorm (witruimte, <li><p>). Dat is geen wijziging:
        // komt de inhoud overeen met die vorm, dan geven we de oorspronkelijke waarde door (kaart blijft "niet gewijzigd").
        onCreate: ({ editor }) => {
            base.current = { raw: value || '', html: editor.getHTML() };
        },
        onUpdate: ({ editor }) => {
            const html = editor.isEmpty ? '' : editor.getHTML();
            const next = html === base.current.html ? base.current.raw : html;
            if (next === (valueRef.current || '')) return;
            onChange(next);
        },
    });

    // Tabelknoppen (+ rij, + kolom, …) tonen zodra de cursor in een tabel staat
    const [, setTick] = useState(0);
    useEffect(() => {
        if (!editor || !tables) return;
        const update = () => setTick((t) => t + 1);
        editor.on('selectionUpdate', update);
        editor.on('transaction', update);
        return () => {
            editor.off('selectionUpdate', update);
            editor.off('transaction', update);
        };
    }, [editor, tables]);

    // Zodra de editor klaar is: vastleggen hoe hij de oorspronkelijke waarde weergeeft
    useEffect(() => {
        if (
            editor &&
            !base.current.html &&
            (valueRef.current || '') === base.current.raw
        )
            base.current.html = editor.isEmpty ? '' : editor.getHTML();
    }, [editor]);

    // Extern gewijzigd (leeggemaakt na opslaan, of citaat toegevoegd) → editor bijwerken
    useEffect(() => {
        if (!editor) return;
        // Eigen wijziging die terugkomt, of de oorspronkelijke waarde: niets doen (geen herschrijving, niet naar het eind springen)
        const shown = editor.isEmpty ? '' : editor.getHTML();
        if (
            (value || '') === shown ||
            ((value || '') === base.current.raw && shown === base.current.html)
        )
            return;
        if (!value) {
            if (!editor.isEmpty) editor.commands.clearContent();
            base.current = { raw: '', html: '' };
            return;
        }
        if (value !== editor.getHTML()) {
            editor.commands.setContent(value, { emitUpdate: false });
            base.current = { raw: value, html: editor.getHTML() };
            editor.commands.focus('end');
            editor.view.dom.scrollIntoView({
                block: 'center',
                behavior: 'smooth',
            });
        }
    }, [value, editor]);

    useEffect(() => {
        // Zonder update-melding: alleen bewerkbaar maken is geen wijziging van de tekst
        editor?.setEditable(!disabled, false);
    }, [disabled, editor]);

    if (!editor) return null;

    const btn = (active: boolean) =>
        cn(
            'flex size-7 items-center justify-center rounded text-gray-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-slate-800',
            active &&
                'bg-gray-200 text-gray-900 dark:bg-slate-700 dark:text-white',
        );

    const block = editor.isActive('heading', { level: 2 })
        ? 'h2'
        : editor.isActive('heading', { level: 3 })
          ? 'h3'
          : editor.isActive('blockquote')
            ? 'quote'
            : 'p';

    return (
        <div
            className={cn(
                'tf-editor overflow-hidden rounded-md border border-gray-300 bg-white focus-within:ring-[3px] focus-within:ring-ring/30 dark:border-slate-700 dark:bg-slate-900',
                className,
            )}
        >
            {askDialog}
            {!disabled && (
                <div className="tf-editor-toolbar flex flex-wrap items-center gap-0.5 border-b border-gray-200 px-1.5 py-1 dark:border-slate-700">
                    <select
                        value={block}
                        onChange={(e) => {
                            const c = editor.chain().focus();
                            if (e.target.value === 'h2')
                                c.setHeading({ level: 2 }).run();
                            else if (e.target.value === 'h3')
                                c.setHeading({ level: 3 }).run();
                            else if (e.target.value === 'quote')
                                c.setBlockquote().run();
                            else c.setParagraph().unsetBlockquote().run();
                        }}
                        className="mr-1 h-7 rounded border-0 bg-transparent pr-6 text-[13px] hover:bg-gray-100 dark:hover:bg-slate-800"
                    >
                        <option value="p">{t('Paragraph')}</option>
                        <option value="h2">{t('Large heading')}</option>
                        <option value="h3">{t('Subheading')}</option>
                        <option value="quote">{t('Quote')}</option>
                    </select>
                    <span className="mx-1 h-5 w-px bg-gray-200 dark:bg-slate-700" />
                    <button
                        type="button"
                        title={t('Bold (Ctrl+B)')}
                        className={btn(editor.isActive('bold'))}
                        onClick={() =>
                            editor.chain().focus().toggleBold().run()
                        }
                    >
                        <Bold className="size-4" />
                    </button>
                    <button
                        type="button"
                        title={t('Italic (Ctrl+I)')}
                        className={btn(editor.isActive('italic'))}
                        onClick={() =>
                            editor.chain().focus().toggleItalic().run()
                        }
                    >
                        <Italic className="size-4" />
                    </button>
                    <button
                        type="button"
                        title={t('Underline (Ctrl+U)')}
                        className={btn(editor.isActive('underline'))}
                        onClick={() =>
                            editor.chain().focus().toggleUnderline().run()
                        }
                    >
                        <UnderlineIcon className="size-4" />
                    </button>
                    <span className="mx-1 h-5 w-px bg-gray-200 dark:bg-slate-700" />
                    <button
                        type="button"
                        title={t('Bulleted list')}
                        className={btn(editor.isActive('bulletList'))}
                        onClick={() =>
                            editor.chain().focus().toggleBulletList().run()
                        }
                    >
                        <List className="size-4" />
                    </button>
                    <button
                        type="button"
                        title={t('Numbered list')}
                        className={btn(editor.isActive('orderedList'))}
                        onClick={() =>
                            editor.chain().focus().toggleOrderedList().run()
                        }
                    >
                        <ListOrdered className="size-4" />
                    </button>
                    {tables && (
                        <button
                            type="button"
                            title={t('Insert table')}
                            className={btn(editor.isActive('table'))}
                            onClick={() =>
                                editor
                                    .chain()
                                    .focus()
                                    .insertTable({
                                        rows: 3,
                                        cols: 3,
                                        withHeaderRow: true,
                                    })
                                    .run()
                            }
                        >
                            <TableIcon className="size-4" />
                        </button>
                    )}
                    {tables && editor.isActive('table') && (
                        <span className="flex items-center gap-0.5 text-[11px]">
                            {(
                                [
                                    [
                                        t('+ row'),
                                        () =>
                                            editor
                                                .chain()
                                                .focus()
                                                .addRowAfter()
                                                .run(),
                                    ],
                                    [
                                        t('+ column'),
                                        () =>
                                            editor
                                                .chain()
                                                .focus()
                                                .addColumnAfter()
                                                .run(),
                                    ],
                                    [
                                        t('− row'),
                                        () =>
                                            editor
                                                .chain()
                                                .focus()
                                                .deleteRow()
                                                .run(),
                                    ],
                                    [
                                        t('− column'),
                                        () =>
                                            editor
                                                .chain()
                                                .focus()
                                                .deleteColumn()
                                                .run(),
                                    ],
                                    [
                                        t('Remove table'),
                                        () =>
                                            editor
                                                .chain()
                                                .focus()
                                                .deleteTable()
                                                .run(),
                                    ],
                                ] as [string, () => boolean][]
                            ).map(([label, run]) => (
                                <button
                                    key={label}
                                    type="button"
                                    className="rounded px-1.5 py-0.5 text-gray-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                    onClick={() => run()}
                                >
                                    {label}
                                </button>
                            ))}
                        </span>
                    )}
                    <span className="mx-1 h-5 w-px bg-gray-200 dark:bg-slate-700" />
                    <button
                        type="button"
                        title={t('Hyperlink')}
                        className={btn(editor.isActive('link'))}
                        onClick={async () => {
                            const prev = editor.getAttributes('link').href as
                                | string
                                | undefined;
                            const url = await askText({
                                title: prev ? t('Edit link') : t('Insert link'),
                                message: t('Leave empty to remove the link.'),
                                confirmLabel: t('Apply'),
                                input: {
                                    label: t('Address'),
                                    value: prev ?? 'https://',
                                    placeholder: 'https://…',
                                },
                            });
                            if (url === null) return;
                            if (url === '' || url === 'https://')
                                editor.chain().focus().unsetLink().run();
                            else
                                editor
                                    .chain()
                                    .focus()
                                    .extendMarkRange('link')
                                    .setLink({ href: url })
                                    .run();
                        }}
                    >
                        <Link2 className="size-4" />
                    </button>
                    <button
                        type="button"
                        title={t('Image (https address)')}
                        className={btn(false)}
                        onClick={async () => {
                            const url = await askText({
                                title: t('Insert image'),
                                confirmLabel: t('Insert'),
                                input: {
                                    label: t('Image address'),
                                    placeholder: 'https://…',
                                },
                            });
                            if (url && /^https:\/\//i.test(url))
                                editor
                                    .chain()
                                    .focus()
                                    .setImage({ src: url })
                                    .run();
                        }}
                    >
                        <ImageIcon className="size-4" />
                    </button>
                    <input
                        ref={attachInput}
                        type="file"
                        multiple
                        hidden
                        onChange={async (e) => {
                            const files = [...(e.target.files ?? [])];
                            e.target.value = '';
                            if (!files.length || !onAttach) return;
                            const done = await onAttach(files);
                            if (!done.length) return;
                            editor
                                .chain()
                                .focus()
                                .insertContent(
                                    done
                                        .map(
                                            (f) =>
                                                `<a href="${f.url}">📎 ${f.name.replace(/[<>&"]/g, '')}</a>`,
                                        )
                                        .join(' ') + ' ',
                                )
                                .run();
                        }}
                    />
                    <button
                        type="button"
                        title={
                            onAttach
                                ? t('Add attachment (also appears under Attachments)')
                                : t('Attachment: save the ticket first')
                        }
                        className={cn(
                            btn(false),
                            !onAttach && 'cursor-default opacity-40',
                        )}
                        disabled={!onAttach}
                        onClick={() => attachInput.current?.click()}
                    >
                        <Paperclip className="size-4" />
                    </button>
                    {!portal && (
                        <button
                            type="button"
                            title={t('Standard texts')}
                            className={btn(false)}
                            onClick={() => setTextsOpen(true)}
                        >
                            <Stamp className="size-4" />
                        </button>
                    )}
                    {toolbarExtra}
                </div>
            )}
            {pending && (
                <div className="flex flex-wrap items-center gap-2 border-b border-gray-200 bg-brand-soft px-3 py-1.5 text-[12px] dark:border-slate-700">
                    <Paperclip className="size-3.5" />
                    <span className="min-w-0 truncate">
                        {pending.length === 1
                            ? pending[0].name || t('Screenshot')
                            : t(':count files', { count: pending.length })}
                    </span>
                    <span className="text-gray-500">→</span>
                    <button
                        type="button"
                        disabled={busy}
                        autoFocus
                        className="rounded border border-primary bg-white px-2 py-0.5 font-medium text-primary hover:bg-primary hover:text-white dark:bg-slate-900"
                        onClick={async () => {
                            if (!attachRef.current || !editor) return;
                            setBusy(true);
                            const done = await attachRef.current(pending);
                            setBusy(false);
                            setPending(null);
                            const widths = await Promise.all(
                                pending.map((f) =>
                                    f.type.startsWith('image/')
                                        ? niceWidth(f)
                                        : Promise.resolve(null),
                                ),
                            );
                            const html = done
                                .map((f, i) =>
                                    pending[i]?.type.startsWith('image/')
                                        ? `<img src="${f.url}?bekijken=1" alt="${f.name.replace(/[<>&"]/g, '')}"${widths[i] ? ` width="${widths[i]}"` : ''}>`
                                        : `<a href="${f.url}">📎 ${f.name.replace(/[<>&"]/g, '')}</a> `,
                                )
                                .join('');
                            if (html)
                                editor
                                    .chain()
                                    .focus()
                                    .insertContent(html)
                                    .run();
                        }}
                    >
                        {busy ? t('Busy…') : t('In the text')}
                    </button>
                    <button
                        type="button"
                        disabled={busy}
                        className="rounded border border-gray-300 bg-white px-2 py-0.5 hover:bg-gray-50 dark:border-slate-600 dark:bg-slate-900"
                        onClick={async () => {
                            if (!attachRef.current) return;
                            setBusy(true);
                            await attachRef.current(pending);
                            setBusy(false);
                            setPending(null);
                        }}
                    >
                        {t('As attachment')}
                    </button>
                    <button
                        type="button"
                        className="text-gray-500 hover:underline"
                        onClick={() => setPending(null)}
                    >
                        {t('Cancel')}
                    </button>
                </div>
            )}
            <EditorContent editor={editor} />
            {!portal && (
                <StandardTextsDialog
                    open={textsOpen}
                    onOpenChange={setTextsOpen}
                    onInsert={(html) =>
                        editor.chain().focus().insertContent(html).run()
                    }
                />
            )}
        </div>
    );
}

/** Interne kaart openen (vermelding of automatische koppeling). */
function openCard(url: string) {
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));
}

/**
 * Gefilterde HTML (van de server) tonen met dezelfde opmaak als de editor.
 * - @vermeldingen zijn klikbaar (behandelaar- of persoonskaart)
 * - `links`: bekende nummers (personeels-/klantnummer, meldingnummer) worden blauw en klikbaar
 */
export function RichText({
    html,
    className,
    links,
}: {
    html: string;
    className?: string;
    links?: Record<string, string>;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const hover = useHoverCard();
    const [zoom, setZoom] = useState<{ src: string; alt: string } | null>(null);
    const safe = /<[a-z][\s\S]*>/i.test(html)
        ? html
        : // Platte tekst: & alleen escapen als het geen bestaande entiteit is (bv. &quot; uit een besluit), anders zie je "&quot;"
          `<p>${html
              .replace(/&(?!(?:#\d+|#x[0-9a-f]+|[a-z]+);)/gi, '&amp;')
              .replace(/</g, '&lt;')
              .replace(/\n/g, '<br>')}</p>`;
    const linkKey = links ? JSON.stringify(links) : '';

    // Automatische koppelingen: tekstknooppunten doorlopen en bekende nummers omzetten naar klikbare spans
    useEffect(() => {
        const root = ref.current;
        if (!root || !links || Object.keys(links).length === 0) return;
        const keys = Object.keys(links).sort((a, b) => b.length - a.length);
        const pattern = new RegExp(
            `(?<![\\w-])(${keys.map((k) => k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/ /g, '\\s')).join('|')})(?![\\w-])`,
            'gi',
        );
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
            acceptNode: (n) =>
                n.parentElement?.closest(
                    'a, [data-type="mention"], [data-autolink], code, pre',
                )
                    ? NodeFilter.FILTER_REJECT
                    : NodeFilter.FILTER_ACCEPT,
        });
        const nodes: Text[] = [];
        while (walker.nextNode()) nodes.push(walker.currentNode as Text);
        for (const node of nodes) {
            const text = node.nodeValue ?? '';
            pattern.lastIndex = 0;
            if (!pattern.test(text)) continue;
            pattern.lastIndex = 0;
            const frag = document.createDocumentFragment();
            let last = 0;
            for (const m of text.matchAll(pattern)) {
                const url =
                    links[m[0]] ??
                    links[
                        keys.find(
                            (k) =>
                                k.toLowerCase() ===
                                m[0].replace(/\s/g, ' ').toLowerCase(),
                        ) ?? ''
                    ];
                if (!url) continue;
                frag.append(text.slice(last, m.index));
                const span = document.createElement('span');
                span.dataset.autolink = url;
                span.textContent = m[0];
                frag.append(span);
                last = (m.index ?? 0) + m[0].length;
            }
            frag.append(text.slice(last));
            node.replaceWith(frag);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [safe, linkKey]);

    return (
        <>
            {/* eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions, jsx-a11y/mouse-events-have-key-events */}
            <div
                ref={ref}
                onClick={(e) => {
                    const el = e.target as HTMLElement;
                    if (el instanceof HTMLImageElement) {
                        setZoom({ src: el.currentSrc || el.src, alt: el.alt });
                        return;
                    }
                    const url = cardUrlFor(el);
                    if (url) openCard(url);
                }}
                onMouseOver={hover.onMouseOver}
                onMouseLeave={hover.onMouseLeave}
                className={cn(
                    'tf-prose text-[13px] leading-relaxed',
                    className,
                )}
                // eslint-disable-next-line react/no-danger
                dangerouslySetInnerHTML={{ __html: safe }}
            />
            {hover.node}
            <ImageLightbox
                src={zoom?.src ?? null}
                alt={zoom?.alt}
                onClose={() => setZoom(null)}
            />
        </>
    );
}
