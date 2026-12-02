import { Head, Link, router, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    MobileHeader,
    Picker,
    Section,
    SelectBox,
    inputCls,
    searchResource,
} from '@/components/mobile/ui';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type F = {
    key: string;
    label: string;
    type: string;
    required: boolean;
    options: (string | { value: string; label: string })[];
};
type Props = {
    types: { id: number; name: string; icon: string | null }[];
    type: {
        id: number;
        name: string;
        auto_number: boolean;
        example: string | null;
        blocks: { title: string; fields: F[] }[];
    } | null;
};

const opt = (o: F['options'][number]) =>
    typeof o === 'string' ? { value: o, label: o } : o;

/**
 * Asset aanmaken in de app (als dat aan staat): kies de middelsoort, vul de velden van dat sjabloon in.
 * Tabelblokken en koppelingen doe je daarna op de werkplek.
 */
export default function AssetNieuw({ types, type }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [number, setNumber] = useState('');
    const [data, setData] = useState<Record<string, unknown>>({});
    const [pick, setPick] = useState<F | null>(null);
    const [busy, setBusy] = useState(false);
    const set = (k: string, v: unknown) => setData({ ...data, [k]: v });
    const missing = type?.blocks
        .flatMap((b) => b.fields)
        .some(
            (f) =>
                f.required &&
                (data[f.key] === undefined ||
                    data[f.key] === '' ||
                    data[f.key] === null),
        );

    if (!type)
        return (
            <>
                <Head title={t('New asset (app)')} />
                <MobileHeader
                    title={t('New asset (app)')}
                    sub={t('Choose the asset type')}
                    back="/m/assets"
                />
                <section className="mt-2 border-y border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    {types.map((at) => (
                        <Link
                            key={at.id}
                            href={`/m/assets/nieuw?soort=${at.id}`}
                            className="flex items-center gap-3 border-b border-gray-100 px-4 py-3 text-[15px] last:border-b-0 active:bg-gray-50"
                        >
                            <span className="flex-1">{at.name}</span>
                            <ChevronRight className="size-4 text-gray-400" />
                        </Link>
                    ))}
                    {!types.length && (
                        <p className="px-4 py-6 text-center text-[14px] text-gray-500">
                            {t('You are not allowed to create assets.')}
                        </p>
                    )}
                </section>
            </>
        );

    const input = (f: F) => {
        const v = data[f.key];
        switch (f.type) {
            case 'textarea':
                return (
                    <textarea
                        value={(v as string) ?? ''}
                        onChange={(e) => set(f.key, e.target.value)}
                        rows={3}
                        className={cn(inputCls, 'h-auto py-2')}
                    />
                );
            case 'number':
                return (
                    <input
                        type="number"
                        inputMode="decimal"
                        value={(v as string) ?? ''}
                        onChange={(e) => set(f.key, e.target.value)}
                        className={inputCls}
                    />
                );
            case 'date':
                return (
                    <input
                        type="date"
                        value={(v as string) ?? ''}
                        onChange={(e) => set(f.key, e.target.value)}
                        className={inputCls}
                    />
                );
            case 'datetime':
                return (
                    <input
                        type="datetime-local"
                        value={(v as string) ?? ''}
                        onChange={(e) => set(f.key, e.target.value)}
                        className={inputCls}
                    />
                );
            case 'checkbox':
                return (
                    <label className="flex h-10 items-center gap-2 text-[15px]">
                        <Checkbox
                            checked={!!v}
                            onCheckedChange={(c) => set(f.key, c === true)}
                        />{' '}
                        {t('Yes')}
                    </label>
                );
            case 'lookup':
                return (
                    <SelectBox
                        value={
                            f.options.map(opt).find((o) => o.value === v)
                                ?.label ?? (v as string)
                        }
                        onClick={() => setPick(f)}
                    />
                );
            case 'supplier':
                return (
                    <SelectBox
                        value={(data[`${f.key}__label`] as string) ?? undefined}
                        onClick={() => setPick(f)}
                    />
                );
            default:
                return (
                    <input
                        value={(v as string) ?? ''}
                        onChange={(e) => set(f.key, e.target.value)}
                        className={inputCls}
                    />
                );
        }
    };

    const submit = () => {
        setBusy(true);
        const clean = Object.fromEntries(
            Object.entries(data).filter(([k]) => !k.endsWith('__label')),
        );
        router.post(
            '/m/assets',
            {
                asset_type_id: type.id,
                number: number || null,
                data: clean,
            } as Parameters<typeof router.post>[1],
            { onFinish: () => setBusy(false) },
        );
    };

    return (
        <>
            <Head title={t('New :type (asset)', { type: type.name })} />
            <MobileHeader
                title={t('New asset (app)')}
                sub={type.name}
                back="/m/assets/nieuw"
                right={
                    <button
                        type="button"
                        disabled={busy || missing}
                        onClick={submit}
                        className="mr-1 h-9 rounded bg-primary px-3.5 text-[14px] font-semibold text-white disabled:opacity-50"
                    >
                        {t('Save')}
                    </button>
                }
            />
            {Object.keys(errors).length > 0 && (
                <div className="border-b border-red-200 bg-red-50 px-4 py-2 text-[14px] text-red-800">
                    {Object.values(errors).map((e) => (
                        <div key={e}>{e}</div>
                    ))}
                </div>
            )}
            <Section title={t('Asset')}>
                <Field label={t('Asset ID (number)')} required={!type.auto_number}>
                    <input
                        value={number}
                        onChange={(e) => setNumber(e.target.value)}
                        className={inputCls}
                        placeholder={
                            type.auto_number
                                ? type.example
                                    ? t('Automatic (e.g. :example)', {
                                          example: type.example,
                                      })
                                    : t('Automatic')
                                : ''
                        }
                    />
                </Field>
            </Section>
            {type.blocks.map((b) => (
                <Section key={b.title} title={b.title}>
                    {b.fields.map((f) => (
                        <Field
                            key={f.key}
                            label={f.label}
                            required={f.required}
                        >
                            {input(f)}
                        </Field>
                    ))}
                </Section>
            ))}
            <Picker
                open={!!pick}
                onClose={() => setPick(null)}
                title={pick?.label ?? ''}
                {...(pick?.type === 'supplier'
                    ? { load: (q: string) => searchResource('leveranciers', q) }
                    : { options: (pick?.options ?? []).map(opt) })}
                value={pick ? (data[pick.key] as string) : null}
                clearable
                onPick={(o) => {
                    if (!pick) return;
                    setData({
                        ...data,
                        [pick.key]: o ? o.value : null,
                        ...(pick.type === 'supplier'
                            ? { [`${pick.key}__label`]: o?.label }
                            : {}),
                    });
                }}
            />
        </>
    );
}
