import { FileUp } from 'lucide-react';
import { forwardRef, useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
/**
 * Een e-mail (volledig HTML-document) veilig tonen: afgeschermd iframe zonder scripts en zonder toegang tot TicketFox.
 */
export function MailFrame({
    html,
    className,
    title = t('Email preview'),
}: {
    html: string;
    className?: string;
    title?: string;
}) {
    return (
        <iframe
            title={title}
            sandbox="allow-popups allow-popups-to-escape-sandbox"
            srcDoc={html}
            className={cn(
                'h-[480px] w-full rounded border border-gray-300 bg-white dark:border-slate-700',
                className,
            )}
        />
    );
}

/**
 * HTML-mail direct in het voorbeeld bewerken (klikken en typen), met behoud van het ontwerp.
 * Scripts in de mail draaien niet (sandbox zonder allow-scripts); de editor leest het document uit.
 */
export function EditableMailFrame({
    html,
    onChange,
    className,
    title = t('Edit email'),
}: {
    html: string;
    onChange: (html: string) => void;
    className?: string;
    title?: string;
}) {
    const frame = useRef<HTMLIFrameElement>(null);
    // Wat we zelf hebben doorgegeven: dan het frame niet opnieuw laden (cursor blijft staan)
    const emitted = useRef<string | null>(null);
    const [src, setSrc] = useState(html);
    useEffect(() => {
        if (html !== emitted.current) setSrc(html);
    }, [html]);
    const doctype = /^\s*<!doctype[^>]*>/i.exec(src)?.[0] ?? '';
    return (
        <iframe
            ref={frame}
            title={title}
            sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
            srcDoc={src}
            onLoad={() => {
                const doc = frame.current?.contentDocument;
                if (!doc) return;
                doc.designMode = 'on';
                doc.addEventListener('input', () => {
                    const out = `${doctype}${doctype ? '\n' : ''}${doc.documentElement.outerHTML}`;
                    emitted.current = out;
                    onChange(out);
                });
            }}
            className={cn(
                'h-[480px] w-full rounded border border-gray-300 bg-white dark:border-slate-700',
                className,
            )}
        />
    );
}

/** HTML-broncode bewerken (Tab = inspringen) met "HTML-bestand openen". */
export const HtmlCodeEditor = forwardRef<
    HTMLTextAreaElement,
    {
        value: string;
        onChange: (v: string) => void;
        disabled?: boolean;
        className?: string;
        onFocus?: () => void;
        invalid?: boolean;
    }
>(function HtmlCodeEditor(
    { value, onChange, disabled, className, onFocus, invalid },
    ref,
) {
    const file = useRef<HTMLInputElement>(null);
    return (
        <div className="space-y-1">
            <textarea
                ref={ref}
                value={value}
                disabled={disabled}
                onFocus={onFocus}
                spellCheck={false}
                onChange={(e) => onChange(e.target.value)}
                onKeyDown={(e) => {
                    if (e.key !== 'Tab' || e.shiftKey) return;
                    e.preventDefault();
                    const el = e.currentTarget;
                    const { selectionStart: a, selectionEnd: b } = el;
                    onChange(value.slice(0, a) + '  ' + value.slice(b));
                    requestAnimationFrame(() =>
                        el.setSelectionRange(a + 2, a + 2),
                    );
                }}
                className={cn(
                    'h-[480px] w-full resize-y rounded border border-gray-300 bg-gray-50 p-2 font-mono text-[12px] leading-[1.45] whitespace-pre dark:border-slate-600 dark:bg-slate-950',
                    invalid && 'border-red-400',
                    className,
                )}
            />
            {!disabled && (
                <div className="flex items-center gap-2">
                    <input
                        ref={file}
                        type="file"
                        accept=".html,.htm,text/html"
                        className="hidden"
                        onChange={(e) => {
                            const f = e.target.files?.[0];
                            if (f) void f.text().then(onChange);
                            e.target.value = '';
                        }}
                    />
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => file.current?.click()}
                    >
                        <FileUp /> {t('Open HTML file')}
                    </Button>
                    <span className="text-xs text-gray-500">
                        {t('Scripts, forms and frames are removed when saving. Images via https.')}
                    </span>
                </div>
            )}
        </div>
    );
});
