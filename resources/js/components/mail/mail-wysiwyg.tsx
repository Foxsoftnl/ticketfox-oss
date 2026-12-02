import {
    Bold,
    Eraser,
    Italic,
    Link2,
    List,
    ListOrdered,
    Redo2,
    Underline,
    Undo2,
} from 'lucide-react';
import { useEffect, useRef } from 'react';
import { useConfirm } from '@/components/confirm-dialog';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/**
 * Mail bewerken zoals de ontvanger hem ziet: de huisstijl van de omgeving eromheen, alleen het
 * bericht zelf is bewerkbaar. De opmaak staat in een iframe (eigen CSS van de mail), zonder scripts.
 */
export function MailWysiwyg({
    layout,
    value,
    onChange,
    className,
}: {
    /** Volledige mail-HTML met <!--TF-CONTENT--> op de plek van het bericht */
    layout: string;
    value: string;
    onChange: (html: string) => void;
    className?: string;
}) {
    const { askText, dialog: askDialog } = useConfirm();
    const frame = useRef<HTMLIFrameElement>(null);
    const edit = useRef<HTMLElement | null>(null);
    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;
    // Alleen bij het (her)laden van het sjabloon de inhoud zetten, anders springt de cursor
    const initial = useRef(value);

    const doc = layout.includes('<!--TF-CONTENT-->')
        ? layout.replace(
              '<!--TF-CONTENT-->',
              '<div id="tf-edit" contenteditable="true" style="outline:none;min-height:160px;cursor:text"></div>',
          )
        : `<div id="tf-edit" contenteditable="true" style="outline:none;min-height:300px;padding:16px;font-family:Arial,sans-serif"></div>`;

    const fit = () => {
        const f = frame.current;
        const d = f?.contentDocument;
        if (f && d?.body)
            f.style.height = `${Math.max(420, d.documentElement.scrollHeight + 4)}px`;
    };

    const onLoad = () => {
        const d = frame.current?.contentDocument;
        const el = d?.getElementById('tf-edit');
        if (!d || !el) return;
        el.innerHTML = initial.current;
        edit.current = el;
        el.addEventListener('input', () => {
            onChangeRef.current(el.innerHTML);
            fit();
        });
        // Plakken: opmaak van Word/websites weghalen behalve de basis
        el.addEventListener('paste', (e) => {
            const html = e.clipboardData?.getData('text/html');
            if (!html) return;
            e.preventDefault();
            const text = e.clipboardData?.getData('text/plain') ?? '';
            d.execCommand('insertText', false, text);
        });
        // Links in de mail niet volgen tijdens bewerken
        d.addEventListener('click', (e) => {
            if ((e.target as HTMLElement).closest('a')) e.preventDefault();
        });
        fit();
        el.focus();
    };

    useEffect(() => {
        initial.current = value;
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [layout]);

    const cmd = (name: string, arg?: string) => {
        const d = frame.current?.contentDocument;
        if (!d) return;
        edit.current?.focus();
        d.execCommand(name, false, arg);
        if (edit.current) onChangeRef.current(edit.current.innerHTML);
        fit();
    };
    const btn =
        'flex size-7 items-center justify-center rounded text-gray-600 hover:bg-gray-100 dark:text-slate-300 dark:hover:bg-slate-800';

    return (
        <div
            className={cn(
                'overflow-hidden rounded-md border border-gray-300 dark:border-slate-700',
                className,
            )}
        >
            {askDialog}
            <div className="flex flex-wrap items-center gap-0.5 border-b border-gray-200 bg-white px-1.5 py-1 dark:border-slate-700 dark:bg-slate-900">
                <button
                    type="button"
                    title={t('Undo')}
                    className={btn}
                    onMouseDown={(e) => (e.preventDefault(), cmd('undo'))}
                >
                    <Undo2 className="size-4" />
                </button>
                <button
                    type="button"
                    title={t('Redo')}
                    className={btn}
                    onMouseDown={(e) => (e.preventDefault(), cmd('redo'))}
                >
                    <Redo2 className="size-4" />
                </button>
                <span className="mx-1 h-5 w-px bg-gray-200 dark:bg-slate-700" />
                <button
                    type="button"
                    title={t('Bold')}
                    className={btn}
                    onMouseDown={(e) => (e.preventDefault(), cmd('bold'))}
                >
                    <Bold className="size-4" />
                </button>
                <button
                    type="button"
                    title={t('Italic')}
                    className={btn}
                    onMouseDown={(e) => (e.preventDefault(), cmd('italic'))}
                >
                    <Italic className="size-4" />
                </button>
                <button
                    type="button"
                    title={t('Underline')}
                    className={btn}
                    onMouseDown={(e) => (e.preventDefault(), cmd('underline'))}
                >
                    <Underline className="size-4" />
                </button>
                <span className="mx-1 h-5 w-px bg-gray-200 dark:bg-slate-700" />
                <button
                    type="button"
                    title={t('Bulleted list')}
                    className={btn}
                    onMouseDown={(e) => (
                        e.preventDefault(),
                        cmd('insertUnorderedList')
                    )}
                >
                    <List className="size-4" />
                </button>
                <button
                    type="button"
                    title={t('Numbered')}
                    className={btn}
                    onMouseDown={(e) => (
                        e.preventDefault(),
                        cmd('insertOrderedList')
                    )}
                >
                    <ListOrdered className="size-4" />
                </button>
                <button
                    type="button"
                    title={t('Hyperlink')}
                    className={btn}
                    onMouseDown={async (e) => {
                        e.preventDefault();
                        const url = await askText({
                            title: t('Insert link'),
                            confirmLabel: t('Insert'),
                            input: {
                                label: t('Link address'),
                                value: 'https://',
                                placeholder: t('https://… or mailto:…'),
                            },
                        });
                        if (url && /^(https?:\/\/|mailto:)/i.test(url))
                            cmd('createLink', url);
                    }}
                >
                    <Link2 className="size-4" />
                </button>
                <button
                    type="button"
                    title={t('Clear formatting')}
                    className={btn}
                    onMouseDown={(e) => (
                        e.preventDefault(),
                        cmd('removeFormat')
                    )}
                >
                    <Eraser className="size-4" />
                </button>
                <span className="ml-auto pr-1 text-[11px] text-gray-500">
                    {t('This is how the recipient sees the email')}
                </span>
            </div>
            <iframe
                ref={frame}
                title={t('Edit email')}
                sandbox="allow-same-origin"
                srcDoc={doc}
                onLoad={onLoad}
                className="block w-full bg-gray-100"
                style={{ height: 520 }}
            />
        </div>
    );
}
