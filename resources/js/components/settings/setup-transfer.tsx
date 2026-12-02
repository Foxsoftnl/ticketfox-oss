import { router } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';

import { intlLocale, t } from '@/lib/i18n';
type Part = { key: string; label: string; count: number };
type SetupFile = {
    format?: string;
    source?: string;
    exported_at?: string;
    categories?: unknown[];
    lookups?: Record<string, unknown[]>;
    matrix?: unknown[];
};

const box =
    'mb-5 overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900';

/**
 * Inrichting exporteren en importeren (categorieën, opzoeklijsten, prioriteitenmatrix): bv. de standaardinrichting
 * van Foxsoft overzetten naar een klant. Beide met vinkjes per onderdeel; importeren voegt toe en werkt bij op naam.
 */
export function SetupTransfer({ parts }: { parts: Part[] }) {
    const [exp, setExp] = useState<string[]>(parts.map((p) => p.key));
    const [file, setFile] = useState<{ raw: string; data: SetupFile } | null>(
        null,
    );
    const [imp, setImp] = useState<string[]>([]);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const input = useRef<HTMLInputElement>(null);
    const toggle = (list: string[], k: string) =>
        list.includes(k) ? list.filter((x) => x !== k) : [...list, k];

    // Wat er in het bestand zit, met aantallen
    const inFile: Part[] = file
        ? parts
              .map((p) => {
                  const d = file.data;
                  const list = p.key.startsWith('lookups.')
                      ? d.lookups?.[p.key.slice(8)]
                      : p.key === 'categories'
                        ? d.categories
                        : d.matrix;
                  return list ? { ...p, count: list.length } : null;
              })
              .filter((p): p is Part => !!p)
        : [];

    const readFile = async (f: File) => {
        setError(null);
        try {
            const raw = await f.text();
            const data = JSON.parse(raw) as SetupFile;
            if (data.format !== 'ticketfox-inrichting') throw new Error();
            setFile({ raw, data });
            setImp([]);
        } catch {
            setFile(null);
            setError(
                t('This is not an export file with the TicketFox configuration.'),
            );
        }
    };
    const checklist = (
        items: Part[],
        picked: string[],
        set: (v: string[]) => void,
    ) => (
        <>
            <label className="flex items-center gap-2 border-b border-gray-200 pb-1.5 font-semibold dark:border-slate-700">
                <Checkbox
                    checked={picked.length === items.length && items.length > 0}
                    onCheckedChange={(v) =>
                        set(v === true ? items.map((p) => p.key) : [])
                    }
                />
                {t('Everything')}
            </label>
            <div className="grid gap-x-6 gap-y-1 pt-1.5 sm:grid-cols-2">
                {items.map((p) => (
                    <label key={p.key} className="flex items-center gap-2">
                        <Checkbox
                            checked={picked.includes(p.key)}
                            onCheckedChange={() => set(toggle(picked, p.key))}
                        />
                        <span className="flex-1">{p.label}</span>
                        <span className="text-[11px] text-gray-500 tabular-nums">
                            {p.count}
                        </span>
                    </label>
                ))}
            </div>
        </>
    );

    return (
        <div className="text-[13px]">
            <section className={box}>
                <header className="border-b border-gray-300 px-4 py-2 text-sm font-bold dark:border-slate-700">
                    {t('Export')}
                </header>
                <div className="space-y-3 p-4">
                    <p className="text-gray-600 dark:text-slate-400">
                        {t('Choose what you want to include. You get one file that you can import into another environment (for example a customer). You export asset types in the template designer.')}
                    </p>
                    {checklist(parts, exp, setExp)}
                    <Button
                        disabled={!exp.length}
                        onClick={() => {
                            const q = new URLSearchParams();
                            exp.forEach((k) => q.append('parts[]', k));
                            window.location.href = `/instellingen/overzetten/exporteren?${q}`;
                        }}
                    >
                        <Download /> {t('Export (:count)', { count: exp.length })}
                    </Button>
                </div>
            </section>

            <section className={box}>
                <header className="border-b border-gray-300 px-4 py-2 text-sm font-bold dark:border-slate-700">
                    {t('Import (heading)')}
                </header>
                <div className="space-y-3 p-4">
                    <p className="text-gray-600 dark:text-slate-400">
                        {t('Choose an export file and tick what you want to take over. Existing values with the same name are updated, new ones added; nothing is ever deleted.')}
                    </p>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="outline"
                            onClick={() => input.current?.click()}
                        >
                            <Upload /> {t('Choose file')}
                        </Button>
                        {file && (
                            <span className="text-gray-600">
                                {file.data.source
                                    ? t('From :source', { source: file.data.source })
                                    : t('File read')}
                                {file.data.exported_at &&
                                    ` · ${new Date(file.data.exported_at).toLocaleDateString(intlLocale())}`}
                            </span>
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
                    </div>
                    {error && <p className="text-red-600">{error}</p>}
                    {file && (
                        <>
                            {checklist(inFile, imp, setImp)}
                            <Button
                                disabled={!imp.length || busy}
                                onClick={() => {
                                    setBusy(true);
                                    router.post(
                                        '/instellingen/overzetten/importeren',
                                        { data: file.raw, parts: imp },
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => setFile(null),
                                            onFinish: () => setBusy(false),
                                        },
                                    );
                                }}
                            >
                                <Upload /> {t('Import (:count)', { count: imp.length })}
                            </Button>
                        </>
                    )}
                </div>
            </section>
        </div>
    );
}
