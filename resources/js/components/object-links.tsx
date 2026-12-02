import { router } from '@inertiajs/react';
import { Link2, Unlink } from 'lucide-react';
import { useState } from 'react';
import { LinkDialog } from '@/components/link-dialog';
import { Button } from '@/components/ui/button';

import { t } from '@/lib/i18n';
export type LinkedObject = {
    id: number;
    number: string;
    type: string | null;
    summary: string;
    archived?: boolean;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/**
 * Gekoppelde objecten (assets) op een probleem, wijzigingsactiviteit of kennisitem: lijst met nummer (opent de
 * asset), soort en omschrijving; koppelen via het koppelvenster, ontkoppelen per regel.
 */
export function ObjectLinks({
    base,
    objects,
    canWrite,
    bare = false,
}: {
    /** In een blok met eigen titel: geen eigen kop, alleen de knop */
    bare?: boolean;
    /** bv. /problemen/12, /activiteiten/57, /kennis/66 */
    base: string;
    objects: LinkedObject[];
    canWrite: boolean;
}) {
    const [dialog, setDialog] = useState(false);
    return (
        <div className="text-[13px]">
            <div className={bare ? 'mb-2 flex' : 'mb-2 flex items-center'}>
                {!bare && (
                    <span className="text-xs font-semibold tracking-wide text-gray-600 uppercase dark:text-slate-400">
                        Objecten ({objects.length})
                    </span>
                )}
                {canWrite && (
                    <Button
                        size="sm"
                        variant="outline"
                        className="ml-auto"
                        onClick={() => setDialog(true)}
                    >
                        <Link2 /> {t('Link object')}
                    </Button>
                )}
            </div>
            <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
                {objects.length === 0 && (
                    <li className="px-3 py-3 text-gray-500">
                        {t('No objects linked yet.')}
                    </li>
                )}
                {objects.map((o) => (
                    <li
                        key={o.id}
                        className="flex items-center gap-3 px-3 py-1.5"
                    >
                        <button
                            type="button"
                            className="shrink-0 text-primary hover:underline"
                            onClick={() => open(`/assets/${o.id}`)}
                        >
                            {o.number}
                        </button>
                        <span className="truncate">{o.summary}</span>
                        <span className="ml-auto shrink-0 text-gray-500">
                            {o.type}
                            {o.archived ? ` · ${t('archived')}` : ''}
                        </span>
                        {canWrite && (
                            <button
                                type="button"
                                title={t('Unlink')}
                                className="rounded p-1 text-gray-500 hover:bg-gray-200 dark:hover:bg-slate-800"
                                onClick={() =>
                                    router.delete(`${base}/objecten/${o.id}`, {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                <Unlink className="size-3.5" />
                            </button>
                        )}
                    </li>
                ))}
            </ul>
            <LinkDialog
                open={dialog}
                onOpenChange={setDialog}
                title={t('Link objects')}
                resource="middelen"
                endpoint="/assets/zoeken"
                exclude={objects.map((o) => o.id)}
                onLink={(ids) => {
                    setDialog(false);
                    router.post(
                        `${base}/objecten`,
                        { ids },
                        { preserveScroll: true },
                    );
                }}
            />
        </div>
    );
}
