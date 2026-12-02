import { Head, router, usePage } from '@inertiajs/react';
import { Camera, ScanLine, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { Scanner } from '@/components/mobile/scanner';
import {
    Card,
    CardAction,
    MobileHeader,
    Picker,
    Row,
    SelectBox,
    groupsFor,
    inputSm,
    searchObjects,
    searchResource,
    toHtml,
    type Group,
    type Opt,
} from '@/components/mobile/ui';
import { OperatorIcon } from '@/components/operator/icons';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Category = {
    value: number;
    label: string;
    children: { value: number; label: string }[];
};
type Props = {
    lines: number[];
    values: Record<string, unknown>;
    asset: {
        id: number;
        number: string;
        type: string | null;
        summary: string | null;
    } | null;
    options: { categories: Category[]; groups: Group[] };
    extra: {
        key: string;
        label: string;
        options: { value: number; label: string }[];
    }[];
    fieldConfig: Record<
        number,
        Record<string, { visible?: boolean; required?: string }>
    >;
    me: { id: number; name: string; groups: number[] };
    canAssets: boolean;
};

/**
 * Nieuwe melding, opgebouwd als de meldingkaart op de werkplek: kaarten Aanmelder, Details, Verzoek, Object, Planning
 * en Afhandeling met label links en veld rechts; verplichte velden die nog leeg zijn staan rood.
 * Wat de app niet vraagt (soort binnenkomst, status) krijgt de standaardwaarde.
 */
export default function Nieuw({
    lines,
    values,
    asset: initialAsset,
    options,
    extra,
    fieldConfig,
    me,
    canAssets,
}: Props) {
    const { errors, mobile } = usePage<{
        errors: Record<string, string>;
        mobile?: { assets_scan: boolean };
    }>().props;
    const [line, setLine] = useState(lines[0]);
    const [caller, setCaller] = useState<Opt | null>(null);
    const [subject, setSubject] = useState('');
    const [request, setRequest] = useState('');
    const [cat, setCat] = useState<number | null>(null);
    const [sub, setSub] = useState<number | null>(null);
    const [group, setGroup] = useState<number | null>(null);
    const [operator, setOperator] = useState<number | null>(null);
    const [asset, setAsset] = useState<{
        id: number;
        label: string;
        sub?: string | null;
    } | null>(
        initialAsset
            ? {
                  id: initialAsset.id,
                  label: initialAsset.number,
                  sub: [initialAsset.type, initialAsset.summary]
                      .filter(Boolean)
                      .join(' · '),
              }
            : null,
    );
    const [photos, setPhotos] = useState<File[]>([]);
    const [more, setMore] = useState<Record<string, number | null>>(() =>
        Object.fromEntries(
            extra.map((f) => [f.key, (values[f.key] as number | null) ?? null]),
        ),
    );
    const [pick, setPick] = useState<string | null>(null);
    const [scan, setScan] = useState(false);
    const [busy, setBusy] = useState(false);
    const camera = useRef<HTMLInputElement>(null);
    const fields = fieldConfig[line] ?? {};
    const shown = (k: string) => fields[k]?.visible !== false;
    const req = (k: string) => fields[k]?.required === 'always';

    const category = options.categories.find((c) => c.value === cat);
    const allSubs = options.categories.flatMap((c) =>
        c.children.map((s) => ({ ...s, sub: c.label })),
    );
    const groups = groupsFor(options.groups, line);
    const g = options.groups.find((x) => x.value === group);
    const myGroup = groups.find(
        (x) =>
            me.groups.includes(x.value) &&
            x.operators.some((o) => o.value === me.id),
    );
    const extraField = (key: string) => extra.find((f) => f.key === key);
    const ready = !!subject.trim() && !!caller;

    const submit = () => {
        setBusy(true);
        router.post(
            '/m/meldingen',
            {
                ...values,
                ...more,
                line,
                caller_id: caller?.value ?? null,
                subject,
                request: request.trim() ? toHtml(request) : '',
                category_id: cat,
                subcategory_id: sub,
                operator_group_id: group,
                operator_id: operator,
                // Negatieve id = object zonder assetkaart
                asset_id: asset && asset.id > 0 ? asset.id : null,
                object_value_id: asset && asset.id < 0 ? -asset.id : null,
                files: photos,
                visible: true,
            } as Parameters<typeof router.post>[1],
            {
                forceFormData: photos.length > 0,
                onFinish: () => setBusy(false),
            },
        );
    };

    const extraRow = (key: string) => {
        const f = extraField(key);
        if (!f || !shown(key)) return null;
        const label = f.options.find((o) => o.value === more[key])?.label;
        return (
            <Row
                key={key}
                label={f.label}
                required={req(key)}
                invalid={req(key) && !label}
            >
                <SelectBox
                    compact
                    value={label}
                    invalid={req(key)}
                    onClick={() => setPick(key)}
                />
            </Row>
        );
    };

    return (
        <>
            <Head title={t('New ticket')} />
            <MobileHeader
                title={t('New ticket')}
                back="/m"
                right={
                    <button
                        type="button"
                        disabled={busy || !ready}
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

            <div className="flex items-center gap-2 px-4 pt-3">
                <OperatorIcon
                    name={line === 2 ? 'ticket2' : 'ticket1'}
                    className="size-6"
                />
                {lines.length > 1 ? (
                    <div className="flex rounded border border-gray-300 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-900">
                        {lines.map((l) => (
                            <button
                                key={l}
                                type="button"
                                onClick={() => {
                                    setLine(l);
                                    setGroup(null);
                                    setOperator(null);
                                }}
                                className={cn(
                                    'rounded-sm px-3 py-1 text-[14px] font-semibold',
                                    line === l
                                        ? 'bg-navy text-white'
                                        : 'text-gray-600',
                                )}
                            >
                                {l === 1 ? t('First-line') : t('Second-line')}
                            </button>
                        ))}
                    </div>
                ) : (
                    <span className="text-[16px] font-bold">
                        {line === 2
                            ? t('Second-line ticket')
                            : t('First-line ticket')}
                    </span>
                )}
            </div>

            <Card title={t('Requester')}>
                <div className="py-1.5">
                    <Row label={t('Requester name')} required invalid={!caller}>
                        <SelectBox
                            compact
                            value={caller?.label}
                            invalid
                            onClick={() => setPick('caller')}
                        />
                    </Row>
                    {caller?.sub && (
                        <p className="px-4 pb-1 text-right text-[13px] text-gray-500">
                            {caller.sub}
                        </p>
                    )}
                </div>
            </Card>

            <Card title={t('Details (section)')}>
                <div className="py-1.5">
                    <Row
                        label={t('Brief description')}
                        required
                        invalid={!subject.trim()}
                    >
                        <input
                            value={subject}
                            maxLength={200}
                            onChange={(e) => setSubject(e.target.value)}
                            className={cn(
                                inputSm,
                                !subject.trim() && 'border-red-400 bg-red-50',
                            )}
                        />
                    </Row>
                    {extraRow('ticket_type_id')}
                    {shown('category_id') && (
                        <Row
                            label={t('Category')}
                            required={req('category_id')}
                            invalid={req('category_id') && !cat}
                        >
                            <SelectBox
                                compact
                                value={category?.label}
                                invalid={req('category_id')}
                                onClick={() => setPick('category')}
                            />
                        </Row>
                    )}
                    {shown('subcategory_id') && (
                        <Row
                            label={t('Subcategory')}
                            required={req('subcategory_id')}
                            invalid={req('subcategory_id') && !sub}
                        >
                            <SelectBox
                                compact
                                value={
                                    allSubs.find((s) => s.value === sub)?.label
                                }
                                invalid={req('subcategory_id')}
                                onClick={() => setPick('sub')}
                            />
                        </Row>
                    )}
                </div>
            </Card>

            <Card
                title={`${t('Request')}${req('request') ? ' *' : ''}`}
                actions={
                    <CardAction onClick={() => camera.current?.click()}>
                        {t('Add photo')}
                    </CardAction>
                }
            >
                <div className="p-3">
                    <textarea
                        value={request}
                        onChange={(e) => setRequest(e.target.value)}
                        rows={5}
                        placeholder={t('Request')}
                        className="w-full resize-none rounded border border-sky-200 bg-sky-50 px-3 py-2 text-[15px] leading-snug outline-none focus:ring-[3px] focus:ring-ring/40 dark:border-sky-900 dark:bg-sky-950"
                    />
                    {photos.length > 0 && (
                        <div className="mt-2 flex flex-wrap gap-1.5">
                            {photos.map((f, i) => (
                                <div
                                    key={i}
                                    className="relative size-16 overflow-hidden rounded border border-gray-300"
                                >
                                    <img
                                        src={URL.createObjectURL(f)}
                                        alt=""
                                        className="size-full object-cover"
                                    />
                                    <button
                                        type="button"
                                        aria-label={t('Remove photo')}
                                        onClick={() =>
                                            setPhotos(
                                                photos.filter(
                                                    (_, j) => j !== i,
                                                ),
                                            )
                                        }
                                        className="absolute top-0.5 right-0.5 rounded-full bg-black/60 p-0.5 text-white"
                                    >
                                        <X className="size-3.5" />
                                    </button>
                                </div>
                            ))}
                            <button
                                type="button"
                                onClick={() => camera.current?.click()}
                                aria-label={t('Another photo')}
                                className="flex size-16 items-center justify-center rounded border border-dashed border-gray-400 text-gray-500"
                            >
                                <Camera className="size-5" />
                            </button>
                        </div>
                    )}
                    <input
                        ref={camera}
                        type="file"
                        accept="image/*"
                        capture="environment"
                        className="hidden"
                        onChange={(e) => {
                            const f = e.target.files;
                            if (f?.length)
                                setPhotos(
                                    [...photos, ...Array.from(f)].slice(0, 10),
                                );
                            e.target.value = '';
                        }}
                    />
                </div>
            </Card>

            {canAssets && shown('asset_id') && (
                <Card title={t('Object')}>
                    <div className="py-1.5">
                        <Row label={t('Object')}>
                            <SelectBox
                                compact
                                value={asset?.label}
                                onClick={() => setPick('asset')}
                                trailing={
                                    // Scannen als extraatje, voor organisaties met labels op hun apparatuur
                                    mobile?.assets_scan ===
                                    false ? undefined : (
                                        <button
                                            type="button"
                                            onClick={() => setScan(true)}
                                            aria-label={t('Scan')}
                                            className="flex size-9 shrink-0 items-center justify-center rounded border border-gray-300 text-gray-600"
                                        >
                                            <ScanLine className="size-4" />
                                        </button>
                                    )
                                }
                            />
                        </Row>
                        {asset?.sub && (
                            <p className="px-4 pb-1 text-right text-[13px] text-gray-500">
                                {asset.sub}
                            </p>
                        )}
                    </div>
                </Card>
            )}

            {(extraField('impact_id') || extraField('urgency_id')) &&
                (shown('impact_id') || shown('urgency_id')) && (
                    <Card title={t('Planning')}>
                        <div className="py-1.5">
                            {extraRow('impact_id')}
                            {extraRow('urgency_id')}
                        </div>
                    </Card>
                )}

            <Card
                title={t('Handling')}
                actions={
                    myGroup && operator !== me.id ? (
                        <CardAction
                            onClick={() => {
                                setGroup(
                                    g?.operators.some((o) => o.value === me.id)
                                        ? group
                                        : myGroup.value,
                                );
                                setOperator(me.id);
                            }}
                        >
                            {t('Assign to me')}
                        </CardAction>
                    ) : undefined
                }
            >
                <div className="py-1.5">
                    <Row label={t('Operator group')}>
                        <SelectBox
                            compact
                            value={g?.label}
                            placeholder={t('By category')}
                            onClick={() => setPick('group')}
                        />
                    </Row>
                    <Row label={t('Operator')}>
                        <SelectBox
                            compact
                            value={
                                g?.operators.find((o) => o.value === operator)
                                    ?.label
                            }
                            onClick={g ? () => setPick('operator') : undefined}
                        />
                    </Row>
                </div>
            </Card>
            <div className="h-4" />

            {extra.map((f) => (
                <Picker
                    key={f.key}
                    open={pick === f.key}
                    onClose={() => setPick(null)}
                    title={f.label}
                    options={f.options}
                    value={more[f.key]}
                    clearable={!req(f.key)}
                    onPick={(o) =>
                        setMore({
                            ...more,
                            [f.key]: o ? Number(o.value) : null,
                        })
                    }
                />
            ))}
            <Picker
                open={pick === 'caller'}
                onClose={() => setPick(null)}
                title={t('Requester')}
                load={(q) => searchResource('personen', q)}
                value={caller?.value}
                onPick={setCaller}
            />
            <Picker
                open={pick === 'asset'}
                onClose={() => setPick(null)}
                title={t('Object')}
                clearable
                value={asset?.id}
                load={searchObjects}
                onPick={(o) =>
                    setAsset(
                        o
                            ? {
                                  id: Number(o.value),
                                  label: o.label,
                                  sub: o.sub,
                              }
                            : null,
                    )
                }
            />
            <Picker
                open={pick === 'category'}
                onClose={() => setPick(null)}
                title={t('Category')}
                options={options.categories}
                value={cat}
                clearable
                onPick={(o) => {
                    setCat(o ? Number(o.value) : null);
                    setSub(null);
                }}
            />
            <Picker
                open={pick === 'sub'}
                onClose={() => setPick(null)}
                title={t('Subcategory')}
                options={category ? category.children : allSubs}
                value={sub}
                clearable
                onPick={(o) => {
                    if (!o) return setSub(null);
                    const parent = options.categories.find((c) =>
                        c.children.some((s) => s.value === o.value),
                    );
                    setCat(parent?.value ?? cat);
                    setSub(Number(o.value));
                }}
            />
            <Picker
                open={pick === 'group'}
                onClose={() => setPick(null)}
                title={t('Operator group')}
                options={groups}
                value={group}
                clearable
                onPick={(o) => {
                    const id = o ? Number(o.value) : null;
                    setGroup(id);
                    if (
                        !options.groups
                            .find((x) => x.value === id)
                            ?.operators.some((u) => u.value === operator)
                    )
                        setOperator(null);
                }}
            />
            <Picker
                open={pick === 'operator'}
                onClose={() => setPick(null)}
                title={t('Operator')}
                options={g?.operators ?? []}
                value={operator}
                clearable
                onPick={(o) => setOperator(o ? Number(o.value) : null)}
            />
            {scan && (
                <Scanner
                    onClose={() => setScan(false)}
                    onFound={(m) =>
                        setAsset({ id: m.id, label: m.number, sub: m.summary })
                    }
                />
            )}
        </>
    );
}
