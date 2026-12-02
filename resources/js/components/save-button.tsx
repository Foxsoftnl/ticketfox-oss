import { cn } from '@/lib/utils';
import { Check, Loader2, Save } from 'lucide-react';
import { Button } from '@/components/ui/button';

import { t } from '@/lib/i18n';
/**
 * Opslaan-knop met status: "Opslaan" bij wijzigingen, "Opgeslagen ✓" als alles bewaard is.
 * Geen losse melding onderin beeld; de knop zelf vertelt de status.
 */
export function SaveButton({
    dirty,
    processing,
    isNew,
    onClick,
    blocked,
    readOnly = false,
}: {
    dirty: boolean;
    processing: boolean;
    isNew?: boolean;
    onClick: () => void;
    /** Verplichte velden nog leeg: niet opslaan */
    blocked?: boolean;
    /** Alleen lezen (bv. gearchiveerd): knop zichtbaar maar grijs */
    readOnly?: boolean;
}) {
    const saved = !dirty && !isNew && !processing && !readOnly;
    return (
        <Button
            onClick={onClick}
            disabled={processing || saved || blocked || readOnly}
            title={
                readOnly
                    ? t('Archived: read-only. Unarchive to make changes.')
                    : blocked
                      ? t('First fill in the fields marked in red')
                      : t('Save (Ctrl+S)')
            }
            className={cn(
                'min-w-32 disabled:opacity-100 data-[saved=true]:bg-brand-strong data-[saved=true]:text-white/80',
                readOnly &&
                    'bg-gray-200 text-gray-500 disabled:opacity-100 dark:bg-slate-800 dark:text-slate-500',
            )}
            data-saved={saved}
        >
            {processing ? (
                <Loader2 className="animate-spin" />
            ) : saved ? (
                <Check />
            ) : (
                <Save />
            )}
            {processing ? t('Saving…') : saved ? t('Saved') : t('Save')}
        </Button>
    );
}
