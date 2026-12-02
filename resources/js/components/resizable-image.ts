import Image from '@tiptap/extension-image';

import { t } from '@/lib/i18n';
/**
 * Afbeelding in de editor die je groter/kleiner sleept aan een hoek of zijkant. Alleen de breedte wordt bewaard
 * (attribuut width), de hoogte volgt altijd vanzelf: nooit uitgerekt of vervormd.
 */
export const ResizableImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            width: {
                default: null,
                parseHTML: (el) => {
                    const w = Number.parseInt(
                        el.getAttribute('width') ?? '',
                        10,
                    );
                    return Number.isFinite(w) && w > 0 ? w : null;
                },
                renderHTML: (attrs) =>
                    attrs.width ? { width: String(attrs.width) } : {},
            },
        };
    },

    addNodeView() {
        return ({ node, getPos, editor }) => {
            const wrap = document.createElement('span');
            wrap.className = 'tf-img-resize';
            wrap.contentEditable = 'false';
            const img = document.createElement('img');
            img.src = node.attrs.src;
            if (node.attrs.alt) img.alt = node.attrs.alt;
            if (node.attrs.width) img.style.width = `${node.attrs.width}px`;
            img.draggable = false;
            wrap.append(img);

            const handles = (['l', 'r', 'bl', 'br'] as const).map((side) => {
                const h = document.createElement('span');
                h.className = `tf-img-handle tf-img-handle-${side}`;
                h.title = t('Drag to resize');
                h.addEventListener('mousedown', (e) => {
                    if (!editor.isEditable) return;
                    e.preventDefault();
                    e.stopPropagation();
                    const startX = e.clientX;
                    const startW = img.getBoundingClientRect().width;
                    const maxW =
                        (editor.view.dom as HTMLElement).clientWidth - 24;
                    const dir = side === 'l' || side === 'bl' ? -1 : 1;
                    wrap.classList.add('is-resizing');
                    const move = (ev: MouseEvent) => {
                        const w = Math.round(
                            Math.min(
                                maxW,
                                Math.max(
                                    40,
                                    startW + dir * (ev.clientX - startX),
                                ),
                            ),
                        );
                        img.style.width = `${w}px`;
                    };
                    const up = () => {
                        window.removeEventListener('mousemove', move);
                        window.removeEventListener('mouseup', up);
                        wrap.classList.remove('is-resizing');
                        const pos =
                            typeof getPos === 'function' ? getPos() : null;
                        if (pos == null) return;
                        const width = Math.round(
                            img.getBoundingClientRect().width,
                        );
                        editor.view.dispatch(
                            editor.view.state.tr.setNodeMarkup(pos, undefined, {
                                ...node.attrs,
                                width,
                            }),
                        );
                    };
                    window.addEventListener('mousemove', move);
                    window.addEventListener('mouseup', up);
                });
                return h;
            });
            wrap.append(...handles);

            return {
                dom: wrap,
                update: (updated) => {
                    if (updated.type.name !== node.type.name) return false;
                    img.src = updated.attrs.src;
                    img.style.width = updated.attrs.width
                        ? `${updated.attrs.width}px`
                        : '';
                    node = updated;
                    return true;
                },
                ignoreMutation: () => true,
            };
        };
    },
});
