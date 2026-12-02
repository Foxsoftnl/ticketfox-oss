import { router } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import { t } from '@/lib/i18n';
type TypeRow = { id: number; name: string; archived: boolean };
type FileType = {
    name: string;
    layout?: { kind?: string; fields?: { key: string }[] }[];
};
type ExportFile = {
    format?: string;
    source?: string;
    exported_at?: string;
    types?: FileType[];
    fields?: Record<string, { options?: string[] }>;
};

/**
 * Middelsoorten exporteren en importeren (om een sjabloon met een klant te delen). Beide met een venster met
 * vinkjes: welke middelsoorten exporteren, en bij importeren welke mee moeten en of bestaande bijgewerkt worden.
 */
export function TemplateTransfer({
    types,
    canWrite,
}: {
    types: TypeRow[];
    canWrite: boolean;
}) {
    const active = types.filter((tp) => !tp.archived);
    const [exporting, setExporting] = useState(false);
    const [pickExport, setPickExport] = useState<number[]>([]);
    const [file, setFile] = useState<{ raw: string; data: ExportFile } | null>(
        null,
    );
    const [pick, setPick] = useState<string[]>([]);
    const [update, setUpdate] = useState<string[]>([]);
    const [merge, setMerge] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const input = useRef<HTMLInputElement>(null);
    const exists = (name: string) =>
        types.some((tp) => tp.name.toLowerCase() === name.toLowerCase());
    const fieldCount = (tp: FileType) =>
        new Set(
            (tp.layout ?? []).flatMap((b) => (b.fields ?? []).map((f) => f.key)),
        ).size;
    const toggle = <T,>(list: T[], v: T) =>
        list.includes(v) ? list.filter((x) => x !== v) : [...list, v];

    const readFile = async (f: File) => {
        setError(null);
        const raw = await f.text();
        try {
            const data = JSON.parse(raw) as ExportFile;
            if (data.format !== 'ticketfox-middelsoorten' || !data.types)
                throw new Error();
            setFile({ raw, data });
            // Standaard: alle nieuwe aangevinkt, bestaande niet (die worden alleen bijgewerkt als je dat kiest)
            setPick(
                data.types.filter((tp) => !exists(tp.name)).map((tp) => tp.name),
            );
            setUpdate([]);
            setMerge(true);
        } catch {
            setError(
                t('This is not an export file with TicketFox asset types.'),
            );
        }
    };

    return (
        <>
            <button
                type="button"
                title={t('Export asset types')}
                onClick={() => {
                    setPickExport(active.map((tp) => tp.id));
                    setExporting(true);
                }}
                className="rounded p-1 text-primary hover:bg-brand-soft"
            >
                <Download className="size-4" />
            </button>
            {canWrite && (
                <button
                    type="button"
                    title={t('Import asset types')}
                    onClick={() => input.current?.click()}
                    className="rounded p-1 text-primary hover:bg-brand-soft"
                >
                    <Upload className="size-4" />
                </button>
            )}
            <input
                ref={input}
                type="file"
                accept=".json,application/json"
                className="hidden"
                onChange={(e) => {
                    const f = e.target.files?.[0];
                    e.target.value = '';
                    if (f) void readFile(f);
                }}
            />
            {error && (
                <Dialog open onOpenChange={() => setError(null)}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>{t('Import (heading)')}</DialogTitle>
                        </DialogHeader>
                        <p className="text-[13px] text-red-700">{error}</p>
                        <DialogFooter>
                            <Button onClick={() => setError(null)}>OK</Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            )}

            {/* Exporteren: welke middelsoorten */}
            <Dialog open={exporting} onOpenChange={setExporting}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{t('Export asset types')}</DialogTitle>
                    </DialogHeader>
                    <p className="text-[13px] text-gray-600 dark:text-slate-400">
                        {t('You get one file with the chosen asset types, their card layout, the fields with choice lists and the datasets. Assets themselves are not included.')}
                    </p>
                    <label className="flex items-center gap-2 border-b border-gray-200 pb-1.5 text-[13px] font-semibold dark:border-slate-700">
                        <Checkbox
                            checked={pickExport.length === active.length}
                            onCheckedChange={(v) =>
                                setPickExport(
                                    v === true ? active.map((tp) => tp.id) : [],
                                )
                            }
                        />
                        {t('Everything')}
                    </label>
                    <div className="max-h-80 space-y-1 overflow-auto text-[13px]">
                        {active.map((tp) => (
                            <label
                                key={tp.id}
                                className="flex items-center gap-2"
                            >
                                <Checkbox
                                    checked={pickExport.includes(tp.id)}
                                    onCheckedChange={() =>
                                        setPickExport(toggle(pickExport, tp.id))
                                    }
                                />
                                {tp.name}
                            </label>
                        ))}
                    </div>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setExporting(false)}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            disabled={pickExport.length === 0}
                            onClick={() => {
                                const q = new URLSearchParams();
                                pickExport.forEach((id) =>
                                    q.append('ids[]', String(id)),
                                );
                                window.location.href = `/assets/sjablonen/exporteren?${q}`;
                                setExporting(false);
                            }}
                        >
                            <Download /> {t('Export (:count)', { count: pickExport.length })}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Importeren: welke middelsoorten, bestaande wel/niet bijwerken */}
            <Dialog open={!!file} onOpenChange={(o) => !o && setFile(null)}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{t('Import asset types')}</DialogTitle>
                    </DialogHeader>
                    {file && (
                        <>
                            <p className="text-[13px] text-gray-600 dark:text-slate-400">
                                {file.data.source
                                    ? t(':count asset types from :source. Tick what you want to import; the fields of the cards and their choice values are included.', { count: file.data.types?.length ?? 0, source: file.data.source })
                                    : t(':count asset types. Tick what you want to import; the fields of the cards and their choice values are included.', { count: file.data.types?.length ?? 0 })}
                            </p>
                            <div className="max-h-80 space-y-1.5 overflow-auto text-[13px]">
                                {file.data.types?.map((tp) => {
                                    const dup = exists(tp.name);
                                    const on = pick.includes(tp.name);
                                    return (
                                        <div
                                            key={tp.name}
                                            className="flex flex-wrap items-center gap-2"
                                        >
                                            <label className="flex min-w-0 flex-1 items-center gap-2">
                                                <Checkbox
                                                    checked={on}
                                                    onCheckedChange={() =>
                                                        setPick(
                                                            toggle(
                                                                pick,
                                                                tp.name,
                                                            ),
                                                        )
                                                    }
                                                />
                                                <span className="truncate">
                                                    {tp.name}
                                                </span>
                                                <span className="text-[11px] text-gray-500">
                                                    {t(':count fields', { count: fieldCount(tp) })}
                                                </span>
                                            </label>
                                            {dup && (
                                                <label className="flex items-center gap-1.5 text-[12px] text-amber-800 dark:text-amber-300">
                                                    <Checkbox
                                                        checked={update.includes(
                                                            tp.name,
                                                        )}
                                                        disabled={!on}
                                                        onCheckedChange={() =>
                                                            setUpdate(
                                                                toggle(
                                                                    update,
                                                                    tp.name,
                                                                ),
                                                            )
                                                        }
                                                    />
                                                    {t('Already exists – update')}
                                                </label>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                            <label className="flex items-start gap-2 border-t border-gray-200 pt-2 text-[13px] dark:border-slate-700">
                                <Checkbox
                                    checked={merge}
                                    onCheckedChange={(v) =>
                                        setMerge(v === true)
                                    }
                                />
                                <span>
                                    {t('Supplement choice lists of fields you already have with the values from the file')}
                                </span>
                            </label>
                            <p className="text-[12px] text-gray-500">
                                {t('Existing asset types that you do not let update are skipped.')}
                            </p>
                        </>
                    )}
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setFile(null)}>
                            {t('Cancel')}
                        </Button>
                        <Button
                            disabled={!pick.length || busy}
                            onClick={() => {
                                if (!file) return;
                                setBusy(true);
                                router.post(
                                    '/assets/sjablonen/importeren',
                                    {
                                        data: file.raw,
                                        names: pick,
                                        update: update.filter((u) =>
                                            pick.includes(u),
                                        ),
                                        merge_options: merge,
                                    },
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => setFile(null),
                                        onFinish: () => setBusy(false),
                                    },
                                );
                            }}
                        >
                            <Upload /> {t('Import (:count)', { count: pick.length })}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
