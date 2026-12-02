import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import { t } from '@/lib/i18n';
/** "Je hebt wijzigingen die nog niet zijn opgeslagen": Opslaan / Weggooien / Annuleren (zoals bij het sluiten van een tab). */
export function UnsavedDialog({
    open,
    title,
    onSave,
    onDiscard,
    onCancel,
}: {
    open: boolean;
    title: string;
    onSave?: () => Promise<boolean>;
    onDiscard: () => void;
    onCancel: () => void;
}) {
    const [saving, setSaving] = useState(false);
    return (
        <Dialog open={open} onOpenChange={(o) => !o && onCancel()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        {t('You have changes that have not been saved yet. Do you want to save, discard the changes or go back?')}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter className="gap-2">
                    {onSave && (
                        <Button
                            autoFocus
                            disabled={saving}
                            onClick={async () => {
                                setSaving(true);
                                await onSave();
                                setSaving(false);
                            }}
                        >
                            {saving ? t('Saving…') : t('Save')}
                        </Button>
                    )}
                    <Button variant="outline" onClick={onDiscard}>
                        {t('Throw away')}
                    </Button>
                    <Button variant="outline" onClick={onCancel}>
                        {t('Cancel')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
