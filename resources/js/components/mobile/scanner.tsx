import { router } from '@inertiajs/react';
import {
    BrowserMultiFormatReader,
    type IScannerControls,
} from '@zxing/browser';
import { Flashlight, Keyboard, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

import { t } from '@/lib/i18n';
type Match = { id: number; number: string; summary: string | null };

/**
 * Asset scannen met de camera (QR-label van TicketFox, barcode of QR van de leverancier). Werkt op iPhone en Android
 * (zxing in de browser). Een code gaat naar /m/scan: één treffer opent de asset, meerdere laten je kiezen.
 * Typen kan altijd (bv. een sticker die niet scant).
 */
export function Scanner({
    onClose,
    onFound,
}: {
    onClose: () => void;
    onFound?: (m: Match) => void;
}) {
    const video = useRef<HTMLVideoElement>(null);
    const controls = useRef<IScannerControls | null>(null);
    const busy = useRef(false);
    const [error, setError] = useState<string | null>(null);
    const [typing, setTyping] = useState(false);
    const [code, setCode] = useState('');
    const [matches, setMatches] = useState<Match[] | null>(null);
    const [torch, setTorch] = useState<boolean | null>(null);

    const lookup = async (value: string) => {
        if (busy.current || !value.trim()) return;
        busy.current = true;
        setError(null);
        try {
            const r = await fetch(
                `/m/scan?code=${encodeURIComponent(value.trim())}`,
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                },
            );
            const d = (await r.json()) as {
                id: number | null;
                number?: string;
                summary?: string | null;
                matches: Match[];
            };
            if (d.id) {
                navigator.vibrate?.(40);
                controls.current?.stop();
                onClose();
                if (onFound)
                    onFound({
                        id: d.id,
                        number: d.number ?? '',
                        summary: d.summary ?? null,
                    });
                else router.visit(`/m/assets/${d.id}`);
                return;
            }
            if (d.matches.length) {
                controls.current?.stop();
                setMatches(d.matches);
                return;
            }
            setError(
                t('No asset found for ":value".', { value: value.trim().slice(0, 60) }),
            );
        } catch {
            setError(t('Searching is not possible right now. Check your connection.'));
        } finally {
            // Na een mislukte code even wachten, anders blijft hij dezelfde code melden
            window.setTimeout(() => (busy.current = false), 1500);
        }
    };

    useEffect(() => {
        if (typing || matches) return;
        const reader = new BrowserMultiFormatReader();
        let stopped = false;
        reader
            .decodeFromConstraints(
                { video: { facingMode: { ideal: 'environment' } } },
                video.current!,
                (result) => {
                    if (result && !stopped) void lookup(result.getText());
                },
            )
            .then((c) => {
                if (stopped) return c.stop();
                controls.current = c;
                // Zaklamp alleen als de camera het kan
                setTorch(c.switchTorch ? false : null);
            })
            .catch(() =>
                setError(
                    t('No access to the camera. Allow the camera for this site, or type the code.'),
                ),
            );
        return () => {
            stopped = true;
            controls.current?.stop();
            controls.current = null;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [typing, matches]);

    return (
        <div className="fixed inset-0 z-[60] flex flex-col bg-black text-white">
            <div className="flex items-center justify-between px-4 pt-[calc(env(safe-area-inset-top)+12px)] pb-3">
                <button
                    type="button"
                    onClick={onClose}
                    className="-m-2 p-2"
                    aria-label={t('Close')}
                >
                    <X className="size-7" />
                </button>
                <span className="text-base font-semibold">{t('Scan asset')}</span>
                {torch !== null ? (
                    <button
                        type="button"
                        className={cn(
                            '-m-2 rounded-full p-2',
                            torch && 'bg-white text-black',
                        )}
                        aria-label={t('Torch')}
                        onClick={() => {
                            const next = !torch;
                            void controls.current?.switchTorch?.(next);
                            setTorch(next);
                        }}
                    >
                        <Flashlight className="size-6" />
                    </button>
                ) : (
                    <span className="w-7" />
                )}
            </div>

            {matches ? (
                <div className="flex-1 overflow-auto bg-white text-gray-900 dark:bg-slate-900 dark:text-slate-100">
                    <p className="px-4 py-3 text-sm text-gray-600">
                        {t('Multiple assets found. Choose the right one:')}
                    </p>
                    {matches.map((m) => (
                        <button
                            key={m.id}
                            type="button"
                            className="block w-full border-t border-gray-200 px-4 py-3 text-left dark:border-slate-800"
                            onClick={() => {
                                onClose();
                                if (onFound) onFound(m);
                                else router.visit(`/m/assets/${m.id}`);
                            }}
                        >
                            <div className="font-semibold">{m.number}</div>
                            {m.summary && (
                                <div className="text-sm text-gray-500">
                                    {m.summary}
                                </div>
                            )}
                        </button>
                    ))}
                    <button
                        type="button"
                        className="w-full border-t border-gray-200 px-4 py-4 font-semibold text-primary"
                        onClick={() => setMatches(null)}
                    >
                        {t('Scan again')}
                    </button>
                </div>
            ) : typing ? (
                <form
                    className="flex-1 space-y-3 bg-white p-4 text-gray-900 dark:bg-slate-900 dark:text-slate-100"
                    onSubmit={(e) => {
                        e.preventDefault();
                        busy.current = false;
                        void lookup(code);
                    }}
                >
                    <label className="block text-sm font-medium text-gray-600">
                        {t('Asset ID, serial number or name')}
                    </label>
                    <input
                        autoFocus
                        value={code}
                        onChange={(e) => setCode(e.target.value)}
                        className="h-12 w-full rounded-lg border border-gray-300 px-3 text-base dark:border-slate-700 dark:bg-slate-800"
                        enterKeyHint="search"
                    />
                    {error && <p className="text-sm text-red-600">{error}</p>}
                    <button
                        type="submit"
                        className="h-12 w-full rounded-lg bg-primary font-semibold text-white"
                    >
                        {t('Search')}
                    </button>
                </form>
            ) : (
                <div className="relative flex-1 overflow-hidden">
                    <video
                        ref={video}
                        className="absolute inset-0 size-full object-cover"
                        playsInline
                        muted
                    />
                    {/* Kader om op te richten */}
                    <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                        <div className="aspect-square w-[70%] max-w-72 rounded-2xl border-4 border-white/90 shadow-[0_0_0_9999px_rgba(0,0,0,0.45)]" />
                    </div>
                    <p className="absolute inset-x-0 bottom-6 px-6 text-center text-sm text-white/90">
                        {error ??
                            t('Point at the QR label or barcode of the asset')}
                    </p>
                </div>
            )}

            {!matches && (
                <div className="flex justify-center bg-black px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+16px)]">
                    <button
                        type="button"
                        onClick={() => {
                            setError(null);
                            setTyping((v) => !v);
                        }}
                        className="flex items-center gap-2 rounded-full border border-white/40 px-5 py-2.5 text-sm font-medium"
                    >
                        <Keyboard className="size-5" />
                        {typing ? t('Use camera') : t('Type code')}
                    </button>
                </div>
            )}
        </div>
    );
}
