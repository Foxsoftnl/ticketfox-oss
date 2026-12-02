import { ReactRenderer } from '@tiptap/react';
import type { SuggestionOptions, SuggestionProps } from '@tiptap/suggestion';
import { Headset, User } from 'lucide-react';
import { forwardRef, useEffect, useImperativeHandle, useState } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
export type MentionItem = {
    id: string;
    label: string;
    sub: string;
    kind: 'operator' | 'person';
};

type ListProps = {
    items: MentionItem[];
    command: (item: { id: string; label: string }) => void;
};
export type MentionListHandle = { onKeyDown: (e: KeyboardEvent) => boolean };

/** Keuzelijst bij @ in de editor: behandelaars bovenaan (krijgen een notificatie), dan personen. */
const MentionList = forwardRef<MentionListHandle, ListProps>(
    ({ items, command }, ref) => {
        const [hi, setHi] = useState(0);
        useEffect(() => setHi(0), [items]);
        const pick = (i: number) =>
            items[i] && command({ id: items[i].id, label: items[i].label });

        useImperativeHandle(ref, () => ({
            onKeyDown: (e) => {
                if (e.key === 'ArrowDown') {
                    setHi((h) => Math.min(h + 1, items.length - 1));
                    return true;
                }
                if (e.key === 'ArrowUp') {
                    setHi((h) => Math.max(h - 1, 0));
                    return true;
                }
                if (e.key === 'Enter' || e.key === 'Tab') {
                    pick(hi);
                    return items.length > 0;
                }
                return false;
            },
        }));

        if (!items.length) {
            return (
                <div className="rounded-md border border-gray-300 bg-white px-3 py-2 text-[12px] text-gray-500 shadow-lg dark:border-slate-600 dark:bg-slate-800">
                    {t('Nobody found')}
                </div>
            );
        }
        return (
            <ul className="max-h-72 w-72 overflow-auto rounded-md border border-gray-300 bg-white py-1 shadow-lg dark:border-slate-600 dark:bg-slate-800">
                {items.map((it, i) => (
                    <li key={it.id}>
                        <button
                            type="button"
                            onMouseDown={(e) => {
                                e.preventDefault();
                                pick(i);
                            }}
                            onMouseEnter={() => setHi(i)}
                            className={cn(
                                'flex w-full items-center gap-2 px-3 py-1.5 text-left text-[13px]',
                                i === hi && 'bg-brand-soft',
                            )}
                        >
                            {it.kind === 'operator' ? (
                                <Headset className="size-4 shrink-0 text-primary" />
                            ) : (
                                <User className="size-4 shrink-0 text-gray-500" />
                            )}
                            <span className="min-w-0 flex-1 truncate">
                                {it.label}
                            </span>
                            <span className="shrink-0 text-[11px] text-gray-500">
                                {it.sub}
                            </span>
                        </button>
                    </li>
                ))}
            </ul>
        );
    },
);
MentionList.displayName = 'MentionList';

/** Suggestie-configuratie voor @tiptap/extension-mention. */
export const mentionSuggestion: Omit<
    SuggestionOptions<MentionItem>,
    'editor'
> = {
    char: '@',
    // Alleen na een spatie of aan het begin van een regel: e-mailadressen (naam@bedrijf.nl) blijven gewoon typbaar
    allowedPrefixes: [' ', ' '],
    items: async ({ query }) => {
        const res = await fetch(`/tagbaar?q=${encodeURIComponent(query)}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        return res.ok ? res.json() : [];
    },
    render: () => {
        let component: ReactRenderer<MentionListHandle, ListProps> | null =
            null;
        let popup: HTMLDivElement | null = null;
        const place = (props: SuggestionProps<MentionItem>) => {
            const rect = props.clientRect?.();
            if (!popup || !rect) return;
            popup.style.left = `${rect.left}px`;
            popup.style.top = `${rect.bottom + 4}px`;
        };
        return {
            onStart: (props) => {
                component = new ReactRenderer(MentionList, {
                    props,
                    editor: props.editor,
                });
                popup = document.createElement('div');
                popup.style.position = 'fixed';
                popup.style.zIndex = '100';
                popup.appendChild(component.element);
                document.body.appendChild(popup);
                place(props);
            },
            onUpdate: (props) => {
                component?.updateProps(props);
                place(props);
            },
            onKeyDown: (props) => {
                if (props.event.key === 'Escape') {
                    popup?.remove();
                    popup = null;
                    return true;
                }
                return component?.ref?.onKeyDown(props.event) ?? false;
            },
            onExit: () => {
                popup?.remove();
                popup = null;
                component?.destroy();
                component = null;
            },
        };
    },
};
