import { FileViewer } from '@/components/file-viewer';

import { t } from '@/lib/i18n';
/** Afbeelding groot bekijken (klik op een afbeelding in een actie/bijlage): het bestandsvenster met kopiëren, downloaden en sluiten. */
export function ImageLightbox({
    src,
    alt,
    onClose,
}: {
    src: string | null;
    alt?: string;
    onClose: () => void;
}) {
    const name =
        alt ||
        decodeURIComponent(
            (src ?? '').split('?')[0].split('/').pop() || t('Image'),
        );
    return (
        <FileViewer
            file={src ? { name, url: src, mime: 'image/*' } : null}
            onClose={onClose}
        />
    );
}
