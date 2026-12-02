import { Head, Link, useForm } from '@inertiajs/react';
import { Eraser, FileSignature } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { card, field, outlineBtn, primaryBtn } from './ui';
import { t } from '@/lib/i18n';

type Agreement = {
    id: number;
    title: string;
    status: 'to_sign' | 'signed' | 'ended';
    status_label: string;
    body: string;
    signed_at: string | null;
    signed_name: string | null;
    signed_via?: string | null;
    pdf_url?: string | null;
    document_hash?: string | null;
    signature?: string | null;
};

/** Selfserviceportal: een overeenkomst lezen en ondertekenen (akkoord, naam, eventueel handtekening). */
export default function PortalAgreement({
    agreement,
}: {
    agreement: Agreement;
}) {
    const form = useForm({ agree: false, name: '', signature: '' });
    const canvas = useRef<HTMLCanvasElement>(null);
    const drawing = useRef(false);
    const [drawn, setDrawn] = useState(false);

    useEffect(() => {
        const c = canvas.current;
        if (!c) return;
        const ctx = c.getContext('2d');
        if (!ctx) return;
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#111827';
    }, []);

    const point = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const r = e.currentTarget.getBoundingClientRect();
        return {
            x: ((e.clientX - r.left) / r.width) * e.currentTarget.width,
            y: ((e.clientY - r.top) / r.height) * e.currentTarget.height,
        };
    };
    const clear = () => {
        const c = canvas.current;
        c?.getContext('2d')?.clearRect(0, 0, c.width, c.height);
        setDrawn(false);
        form.setData('signature', '');
    };
    const canSign = agreement.status === 'to_sign';

    return (
        <>
            <Head title={agreement.title} />
            <div className="mx-auto max-w-3xl space-y-5">
                <section className={card}>
                    <h1 className="mb-1 flex items-center gap-2 text-xl font-bold">
                        <FileSignature className="size-5" /> {agreement.title}
                    </h1>
                    <p className="mb-4 text-[13px] text-gray-500">
                        {agreement.signed_at
                            ? t('Signed on :date by :name', {
                                  date: agreement.signed_at,
                                  name: agreement.signed_name,
                              })
                            : agreement.status_label}
                    </p>
                    {agreement.pdf_url ? (
                        <iframe
                            title={agreement.title}
                            src={agreement.pdf_url}
                            className="h-[75vh] w-full rounded border border-gray-200 bg-white dark:border-slate-700"
                        />
                    ) : (
                        <div
                            className="prose prose-sm dark:prose-invert max-w-none"
                            dangerouslySetInnerHTML={{ __html: agreement.body }}
                        />
                    )}
                    {agreement.signed_at && (
                        <div className="mt-6 border-t border-gray-200 pt-4 text-[14px] dark:border-slate-700">
                            <h2 className="mb-2 font-semibold">
                                {t('Signing')}
                            </h2>
                            <dl className="grid grid-cols-[140px_minmax(0,1fr)] gap-x-3 gap-y-1">
                                <dt className="text-gray-500">{t('Name')}</dt>
                                <dd>{agreement.signed_name}</dd>
                                <dt className="text-gray-500">
                                    {t('Date and time')}
                                </dt>
                                <dd>{agreement.signed_at}</dd>
                                <dt className="text-gray-500">
                                    {t('Signed')}
                                </dt>
                                <dd>
                                    {agreement.signed_via === 'paper'
                                        ? t('On paper')
                                        : t('In the self-service portal')}
                                </dd>
                                {agreement.document_hash && (
                                    <>
                                        <dt className="text-gray-500">
                                            {t('Fingerprint')}
                                        </dt>
                                        <dd className="font-mono text-[12px] break-all">
                                            {agreement.document_hash}
                                        </dd>
                                    </>
                                )}
                            </dl>
                            {agreement.signature && (
                                <img
                                    src={agreement.signature}
                                    alt={t('Signature')}
                                    className="mt-3 max-h-32 rounded border border-gray-200 bg-white p-2 dark:border-slate-700"
                                />
                            )}
                        </div>
                    )}
                </section>

                {canSign && (
                    <section className={card}>
                        <form
                            className="space-y-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(
                                    `/portaal/overeenkomsten/${agreement.id}`,
                                );
                            }}
                        >
                            <label className="flex items-start gap-2 text-[14px]">
                                <input
                                    type="checkbox"
                                    className="mt-1 size-4"
                                    checked={form.data.agree}
                                    onChange={(e) =>
                                        form.setData('agree', e.target.checked)
                                    }
                                />
                                <span>
                                    {t(
                                        'I have read the agreement and I agree.',
                                    )}
                                </span>
                            </label>
                            {form.errors.agree && (
                                <p className="text-[13px] text-red-600">
                                    {form.errors.agree}
                                </p>
                            )}
                            <label className="block text-[14px]">
                                <span className="mb-1 block font-medium">
                                    {t('Your name')}
                                </span>
                                <input
                                    className={field}
                                    value={form.data.name}
                                    autoComplete="name"
                                    onChange={(e) =>
                                        form.setData('name', e.target.value)
                                    }
                                />
                                {form.errors.name && (
                                    <span className="mt-1 block text-[13px] text-red-600">
                                        {form.errors.name}
                                    </span>
                                )}
                            </label>
                            <div className="text-[14px]">
                                <span className="mb-1 block font-medium">
                                    {t('Signature (optional)')}
                                </span>
                                <canvas
                                    ref={canvas}
                                    width={600}
                                    height={180}
                                    aria-label={t('Draw signature')}
                                    className="h-36 w-full touch-none rounded-lg border border-gray-300 bg-white dark:border-slate-600"
                                    onPointerDown={(e) => {
                                        drawing.current = true;
                                        e.currentTarget.setPointerCapture(
                                            e.pointerId,
                                        );
                                        const ctx =
                                            e.currentTarget.getContext('2d');
                                        const p = point(e);
                                        ctx?.beginPath();
                                        ctx?.moveTo(p.x, p.y);
                                    }}
                                    onPointerMove={(e) => {
                                        if (!drawing.current) return;
                                        const ctx =
                                            e.currentTarget.getContext('2d');
                                        const p = point(e);
                                        ctx?.lineTo(p.x, p.y);
                                        ctx?.stroke();
                                        setDrawn(true);
                                    }}
                                    onPointerUp={(e) => {
                                        drawing.current = false;
                                        form.setData(
                                            'signature',
                                            e.currentTarget.toDataURL(
                                                'image/png',
                                            ),
                                        );
                                    }}
                                />
                                {drawn && (
                                    <button
                                        type="button"
                                        onClick={clear}
                                        className={`${outlineBtn} mt-2`}
                                    >
                                        <Eraser className="size-4" /> {t('Start over')}
                                    </button>
                                )}
                            </div>
                            <div className="flex items-center gap-3">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className={primaryBtn}
                                >
                                    {t('Sign')}
                                </button>
                                <Link
                                    href="/portaal/overeenkomsten"
                                    className="text-[14px] text-gray-600 hover:underline"
                                >
                                    {t('Later')}
                                </Link>
                            </div>
                        </form>
                    </section>
                )}
            </div>
        </>
    );
}
