import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useState } from 'react';

import { t } from '@/lib/i18n';
type DevError = { title: string; html?: string; text?: string };

/**
 * Fouten die anders schermvullend verschijnen (Inertia toont een onverwacht antwoord, zoals een Laravel-foutpagina,
 * in een venster over alles; Vite toont buildfouten over de hele pagina) komen hier binnen het inhoudsgedeelte van
 * het tabblad. Rail en tabbladen blijven bruikbaar.
 */
export function useDevError() {
    const [error, setError] = useState<DevError | null>(null);

    useEffect(() => {
        const off = router.on('httpException', (e) => {
            const r = e.detail.response;
            // Een Inertia-foutpagina (bv. 404 of 500 als pagina in het tabblad) gewoon laten tonen
            const inertia = Object.keys(r.headers ?? {}).some(
                (h) => h.toLowerCase() === 'x-inertia',
            );
            if (inertia) return;
            e.preventDefault();
            setError({
                title: t('Unexpected response from the server (:status)', { status: r.status }),
                ...(typeof r.data === 'string'
                    ? { html: r.data }
                    : { text: JSON.stringify(r.data, null, 2) }),
            });
        });
        const offStart = router.on('start', () => setError(null));
        return () => {
            off();
            offStart();
        };
    }, []);

    useEffect(() => {
        const hot = import.meta.hot;
        if (!hot) return;
        const onError = (p: {
            err: {
                message: string;
                id?: string;
                frame?: string;
                plugin?: string;
            };
        }) => {
            // Vite zet zijn eigen schermvullende venster neer; in de werkplek tonen we het in het tabblad
            window.setTimeout(
                () =>
                    document
                        .querySelectorAll('vite-error-overlay')
                        .forEach((el) => el.remove()),
                0,
            );
            setError({
                title: 'Buildfout',
                text: [
                    p.err.plugin ? `[${p.err.plugin}]` : null,
                    p.err.message,
                    p.err.id,
                    p.err.frame,
                ]
                    .filter(Boolean)
                    .join('\n\n'),
            });
        };
        const onUpdate = () =>
            setError((cur) => (cur?.title === 'Buildfout' ? null : cur));
        // Alleen lokaal: een buildfout nabootsen om het paneel te bekijken
        const onDemo = (e: Event) => onError((e as CustomEvent).detail);
        // Vite plaatst zijn schermvullende venster soms later of na een herlaadbeurt: steeds direct weghalen
        // (ook al aanwezig bij het laden): de tekst ervan overnemen in het tabblad, zodat de fout niet verdwijnt
        const sweep = () =>
            document.querySelectorAll('vite-error-overlay').forEach((el) => {
                const text = (
                    el.shadowRoot?.querySelector('.window') ?? el.shadowRoot
                )?.textContent
                    ?.replace(/Click outside[\s\S]*$/, '')
                    .trim();
                el.remove();
                if (text)
                    setError((cur) =>
                        cur?.title === 'Buildfout'
                            ? cur
                            : { title: 'Buildfout', text },
                    );
            });
        const obs = new MutationObserver(sweep);
        obs.observe(document.body, { childList: true });
        sweep();
        hot.on('vite:error', onError);
        hot.on('vite:afterUpdate', onUpdate);
        window.addEventListener('tf:dev-build-error', onDemo);
        return () => {
            obs.disconnect();
            hot.off('vite:error', onError);
            hot.off('vite:afterUpdate', onUpdate);
            window.removeEventListener('tf:dev-build-error', onDemo);
        };
    }, []);

    return { error, clear: () => setError(null) };
}

export function DevErrorPanel({
    error,
    onClose,
}: {
    error: DevError;
    onClose: () => void;
}) {
    useEffect(() => {
        const key = (e: KeyboardEvent) => e.key === 'Escape' && onClose();
        window.addEventListener('keydown', key);
        return () => window.removeEventListener('keydown', key);
    }, [onClose]);

    return (
        <div className="absolute inset-0 z-40 flex flex-col bg-white dark:bg-slate-950">
            <div className="flex items-center gap-3 border-b border-gray-300 px-4 py-2 dark:border-slate-700">
                <span className="font-semibold text-red-700 dark:text-red-400">
                    {error.title}
                </span>
                <button
                    type="button"
                    onClick={onClose}
                    className="ml-auto flex items-center gap-1 rounded border border-gray-300 px-2 py-1 text-[13px] hover:bg-gray-100 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    <X className="size-4" /> {t('Close')}
                </button>
            </div>
            {error.html ? (
                <iframe
                    title={error.title}
                    srcDoc={error.html}
                    sandbox="allow-same-origin"
                    className="min-h-0 w-full flex-1 bg-white"
                />
            ) : (
                <pre className="min-h-0 flex-1 overflow-auto p-4 font-mono text-[12px] whitespace-pre-wrap text-gray-800 dark:text-slate-200">
                    {error.text}
                </pre>
            )}
        </div>
    );
}
