import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    Archive,
    ArchiveRestore,
    ArrowDown,
    ArrowUp,
    ChevronDown,
    ChevronRight,
    Plus,
    Search,
} from 'lucide-react';
import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';
import {
    BrandColorPicker,
    BrandPreview,
} from '@/components/brand-color-picker';
import { SaveButton } from '@/components/save-button';
import { SetupTransfer } from '@/components/settings/setup-transfer';
import { EnvironmentExport } from '@/components/settings/environment-export';
import { OperatorIcon } from '@/components/operator/icons';
import type { OperatorIconName } from '@/components/operator/icons';
import { useIsActiveTab, useTab, useTabSave } from '@/components/operator/tabs';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useRealDirty } from '@/hooks/use-real-dirty';
import { useShortcut } from '@/hooks/use-shortcut';
import { intlLocale, t, tc } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { Th } from '@/components/sortable-th';
import { DateInput, TimeInput } from '@/components/fields/time-input';
import { SegmentsEditor } from '@/components/planning/segments-editor';
import type { RoleOption } from '@/components/planning/segments-editor';

type Page = {
    key: string;
    title: string;
    icon: OperatorIconName;
    type: string;
    keywords?: string;
    group?: string;
    list?: string;
};
type NavGroup = { key: string; title: string; items: NavNode[] };
type NavNode = NavGroup | Page;
const isGroup = (n: NavNode): n is NavGroup => 'items' in n;
type Option = { value: number; label: string };
// eslint-disable-next-line @typescript-eslint/no-explicit-any
type Data = any;

type Props = {
    navigation: NavGroup[];
    page: Page;
    canWrite: boolean;
    data: Data;
};

const input =
    'h-7 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900';

/** Onopgeslagen wijzigingen per instellingenpagina (blijven bewaard bij wisselen van pagina). */
type Draft = { title: string; group: string; values: Record<string, unknown> };
/** Welke velden op deze pagina gewijzigd zijn (voor de markering per veld). */
const ChangedContext = createContext<{
    keys: Set<string>;
    original: Record<string, unknown>;
}>({ keys: new Set(), original: {} });

export default function SystemSettings({
    navigation,
    page,
    canWrite,
    data,
}: Props) {
    const [filter, setFilter] = useState('');
    // Eigen adres herladen (niet /werkplek: dat laat even het dashboard zien)
    const pageUrl = usePage().url;
    // Andere instellingenpagina gekozen: de inhoud begint weer bovenaan (de lijst links blijft staan)
    const mainRef = useRef<HTMLDivElement>(null);
    useEffect(() => {
        mainRef.current?.scrollTo({ top: 0 });
    }, [page.key]);
    const [drafts, setDrafts] = useState<Record<string, Draft>>({});
    const [saving, setSaving] = useState(false);
    const [saveError, setSaveError] = useState<string | null>(null);
    const [generation, setGeneration] = useState(0); // na opslaan: formulieren opnieuw opbouwen met de opgeslagen waarden
    const setDraft = useCallback((key: string, d: Draft | null) => {
        setDrafts((prev) => {
            if (!d) {
                if (!(key in prev)) return prev;
                const n = { ...prev };
                delete n[key];
                return n;
            }
            return { ...prev, [key]: d };
        });
    }, []);
    const draftCount = Object.keys(drafts).length;

    /** Alle gewijzigde pagina's achter elkaar opslaan; bij een fout naar die pagina. */
    const saveAll = async (): Promise<boolean> => {
        if (!canWrite || saving) return false;
        setSaving(true);
        setSaveError(null);
        for (const [key, d] of Object.entries(drafts)) {
            const ok = await new Promise<boolean>((resolve) =>
                router.put(`/instellingen/${key}`, d.values as never, {
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: (pg) =>
                        resolve(
                            Object.keys((pg.props.errors as object) ?? {})
                                .length === 0,
                        ),
                    onError: (errors) => {
                        setSaveError(
                            `${d.group} › ${d.title}: ${Object.values(errors)[0] ?? t('could not be saved')}`,
                        );
                        resolve(false);
                    },
                }),
            );
            if (!ok) {
                setSaving(false);
                if (key !== page.key)
                    router.visit(`/instellingen/${key}`, {
                        preserveScroll: true,
                        preserveState: true,
                    });
                return false;
            }
            setDraft(key, null);
        }
        setSaving(false);
        setGeneration((g) => g + 1);
        router.visit(pageUrl, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
        return true;
    };
    const anyDirtyIn = (n: NavNode): boolean =>
        isGroup(n) ? n.items.some(anyDirtyIn) : n.key in drafts;
    const [collapsed, setCollapsed] = useState<Record<string, boolean>>(() => {
        try {
            // Alleen binnen deze sessie: na opnieuw inloggen staat alles weer netjes ingeklapt
            return JSON.parse(
                sessionStorage.getItem('tf:settings-nav') ?? '{}',
            );
        } catch {
            return {};
        }
    });
    const toggleGroup = (key: string, currentlyOpen?: boolean) => {
        const next = { ...collapsed, [key]: currentlyOpen ?? !collapsed[key] };
        setCollapsed(next);
        sessionStorage.setItem('tf:settings-nav', JSON.stringify(next));
    };
    // Zoeken: alleen pagina's die passen, groepen blijven als pad zichtbaar
    const visibleNav = useMemo(() => {
        const q = filter.trim().toLowerCase();
        if (!q) return navigation;
        const prune = (nodes: NavNode[], path: string): NavNode[] =>
            nodes.flatMap((n): NavNode[] => {
                if (isGroup(n)) {
                    const items = prune(n.items, `${path} ${n.title}`);
                    return items.length ? [{ ...n, items }] : [];
                }
                return `${n.title} ${n.keywords ?? ''} ${path}`
                    .toLowerCase()
                    .includes(q)
                    ? [n]
                    : [];
            });
        return prune(navigation, '') as NavGroup[];
    }, [navigation, filter]);
    const contains = (n: NavNode): boolean =>
        isGroup(n) ? n.items.some(contains) : n.key === page.key;

    const renderNode = (n: NavNode, depth: number): React.ReactNode => {
        if (isGroup(n)) {
            const stored = collapsed[n.key];
            // Groep met de open pagina start open, maar je kunt hem gewoon inklappen
            const open =
                !!filter ||
                (stored === undefined ? depth === 0 || contains(n) : !stored);
            return (
                <div key={`g-${n.key}`} className={depth === 0 ? 'py-1' : ''}>
                    <button
                        type="button"
                        onClick={() => toggleGroup(n.key, open)}
                        className={cn(
                            'flex w-full items-center gap-1 py-1 pr-3 text-left text-[13px] hover:text-primary',
                            depth === 0
                                ? 'font-bold'
                                : 'font-semibold text-gray-700 dark:text-slate-300',
                        )}
                        style={{ paddingLeft: 12 + depth * 16 }}
                    >
                        {open ? (
                            <ChevronDown className="size-3.5 text-gray-500" />
                        ) : (
                            <ChevronRight className="size-3.5 text-gray-500" />
                        )}{' '}
                        {n.title}
                        {anyDirtyIn(n) && (
                            <span
                                className="ml-1 size-1.5 rounded-full bg-primary"
                                title={t('Contains unsaved changes')}
                            />
                        )}
                    </button>
                    {open && n.items.map((c) => renderNode(c, depth + 1))}
                </div>
            );
        }
        return (
            <button
                key={n.key}
                type="button"
                onClick={() =>
                    router.visit(`/instellingen/${n.key}`, {
                        preserveScroll: true,
                        preserveState: true,
                    })
                }
                className={cn(
                    'flex w-full items-center gap-2 py-1 pr-3 text-left text-[13px]',
                    n.key === page.key
                        ? 'bg-brand-soft font-semibold text-primary'
                        : 'hover:bg-gray-50 dark:hover:bg-slate-800',
                )}
                style={{ paddingLeft: 14 + depth * 16 }}
            >
                <OperatorIcon
                    name={n.icon}
                    className="size-4 shrink-0 text-primary"
                />
                <span
                    className={cn(
                        'truncate',
                        n.key in drafts && 'font-semibold',
                    )}
                >
                    {n.title}
                </span>
                {n.key in drafts && (
                    <span
                        className="ml-auto size-2 shrink-0 rounded-full bg-primary"
                        title={t('Unsaved changes')}
                    />
                )}
            </button>
        );
    };

    return (
        <>
            <Head title={t('Settings – :title', { title: page.title })} />
            {/* Lijst en gekozen pagina scrollen elk apart: kies je links iets, dan staat de pagina meteen bovenaan */}
            <div className="flex h-full gap-5 bg-gray-100 px-6 dark:bg-slate-950">
                {/* Navigatie */}
                <nav className="my-6 flex max-h-[calc(100%-3rem)] w-72 shrink-0 flex-col self-start overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <div className="shrink-0 border-b border-gray-300 p-2 dark:border-slate-700">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2 size-3.5 -translate-y-1/2 text-gray-400" />
                            <input
                                value={filter}
                                onChange={(e) => setFilter(e.target.value)}
                                placeholder={t('Search for a setting…')}
                                className={cn(input, 'pl-7')}
                            />
                        </div>
                    </div>
                    <div className="min-h-0 overflow-y-auto">
                        {visibleNav.map((g) => renderNode(g, 0))}
                        {visibleNav.length === 0 && (
                            <p className="p-3 text-xs text-gray-500">
                                {t('No setting found.')}
                            </p>
                        )}
                    </div>
                </nav>

                {/* Inhoud: key = page zodat formulierstatus per pagina vers is */}
                <div
                    ref={mainRef}
                    className="min-w-0 flex-1 overflow-y-auto py-6"
                >
                    {saveError && (
                        <div className="mb-3 rounded-md border border-red-300 bg-red-50 px-4 py-2 text-[13px] text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
                            {t('Not everything has been saved.')} {saveError}
                        </div>
                    )}
                    <SettingsPage
                        key={`${page.key}:${generation}`}
                        page={page}
                        canWrite={canWrite}
                        data={data}
                        draft={drafts[page.key]}
                        onDraft={setDraft}
                        draftCount={draftCount}
                        draftTitles={Object.values(drafts).map((d) => d.title)}
                        saving={saving}
                        onSaveAll={saveAll}
                    />
                </div>
            </div>
        </>
    );
}

/* ------------------------------------------------------------------ */

function SettingsPage({
    page,
    canWrite,
    data,
    draft,
    onDraft,
    draftCount,
    draftTitles,
    saving,
    onSaveAll,
}: {
    page: Page;
    canWrite: boolean;
    data: Data;
    draft?: Draft;
    onDraft: (key: string, d: Draft | null) => void;
    draftCount: number;
    draftTitles: string[];
    saving: boolean;
    onSaveAll: () => Promise<boolean>;
}) {
    const initial = useMemo(() => initialValues(page, data), [page, data]);
    // Terug op een pagina met onopgeslagen wijzigingen: die wijzigingen weer tonen
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    const form = useForm<Record<string, any>>(
        (draft?.values as Record<string, any>) ?? initial,
    );
    const changes = useRealDirty(form.data, initial);
    const active = useIsActiveTab();
    const changedKeys = changes.changedKeys();

    // Wijzigingen van deze pagina doorgeven, zodat ze bewaard blijven als je naar een andere pagina gaat
    useEffect(() => {
        onDraft(
            page.key,
            changes.dirty
                ? {
                      title: page.title,
                      group: page.group ?? '',
                      values: form.data,
                  }
                : null,
        );
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data, changes.dirty]);

    useTab({
        title: t('Settings'),
        subtitle:
            draftCount > 1
                ? tc('1 page changed|:count pages changed', draftCount)
                : page.title,
        icon: 'settings',
        dirty: draftCount > 0,
    });

    useShortcut('ctrl+s', () => draftCount > 0 && void onSaveAll(), {
        enabled: active,
    });
    useTabSave(onSaveAll);

    const errors = Object.values(form.errors);

    return (
        <div>
            <div className="mb-4 flex items-center gap-3">
                <h1 className="text-2xl">
                    <span className="text-gray-600 dark:text-slate-300">
                        {page.group}
                    </span>{' '}
                    <span className="font-bold">{page.title}</span>
                </h1>
                {canWrite ? (
                    <div className="ml-auto flex items-center gap-3">
                        {draftCount > 0 && (
                            <span
                                className="text-[13px] text-gray-600 dark:text-slate-400"
                                title={draftTitles.join(', ')}
                            >
                                {tc(
                                    '1 page changed|:count pages changed',
                                    draftCount,
                                )}
                            </span>
                        )}
                        <SaveButton
                            dirty={draftCount > 0}
                            processing={saving || form.processing}
                            onClick={() => void onSaveAll()}
                        />
                    </div>
                ) : (
                    <span className="ml-auto text-xs text-gray-500">
                        {t('Read only')}
                    </span>
                )}
            </div>

            {errors.length > 0 && (
                <div className="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-2 text-[13px] text-red-700 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
                    {[...new Set(errors)].map((e) => (
                        <div key={e}>{e}</div>
                    ))}
                </div>
            )}

            <ChangedContext.Provider
                value={{ keys: new Set(changedKeys), original: initial }}
            >
                <fieldset disabled={!canWrite} className="min-w-0">
                    {page.type === 'lookups' && (
                        <LookupsEditor form={form} data={data} />
                    )}
                    {page.type === 'categories' && (
                        <CategoriesEditor form={form} data={data} />
                    )}
                    {page.type === 'matrix' && (
                        <MatrixEditor form={form} data={data} />
                    )}
                    {page.type === 'numbering' && (
                        <NumberingEditor form={form} data={data} />
                    )}
                    {page.type === 'persons' && (
                        <PersonsEditor form={form} data={data} />
                    )}
                    {page.type === 'caller-block' && (
                        <CallerBlockEditor form={form} data={data} />
                    )}
                    {page.type === 'storage' && (
                        <StorageDashboard data={data} />
                    )}
                    {page.type === 'transfer' && (
                        <SetupTransfer
                            parts={
                                (data.parts ?? []) as {
                                    key: string;
                                    label: string;
                                    count: number;
                                }[]
                            }
                        />
                    )}
                    {page.type === 'environment-export' && (
                        <EnvironmentExport
                            exports={
                                (data.exports ?? []) as Parameters<
                                    typeof EnvironmentExport
                                >[0]['exports']
                            }
                            keepDays={Number(data.keep_days ?? 7)}
                        />
                    )}
                    {page.type === 'search-terms' && (
                        <SearchTermsOverview data={data} />
                    )}
                    {page.type === 'branding' && (
                        <BrandingEditor form={form} data={data} />
                    )}
                    {page.key === 'algemeen' && (
                        <GeneralEditor form={form} data={data} />
                    )}
                    {page.key === 'meldingen-algemeen' && (
                        <TicketGeneralEditor form={form} data={data} />
                    )}
                    {page.type === 'planning' && (
                        <PlanningEditor form={form} data={data} />
                    )}
                    {page.type === 'schema' && (
                        <SchemaEditor form={form} data={data} />
                    )}
                    {page.key === 'e-mail' && (
                        <MailTestBox via={String(data.mail_via ?? '')} />
                    )}
                    {page.type === 'ticket-fields' && (
                        <TicketFieldsEditor form={form} data={data} />
                    )}
                    {page.type === 'change-fields' && (
                        <ChangeFieldsEditor form={form} data={data} />
                    )}
                </fieldset>
            </ChangedContext.Provider>
        </div>
    );
}

function initialValues(page: Page, data: Data): Record<string, unknown> {
    switch (page.type) {
        case 'lookups': {
            const opts = (data.options ?? {}) as {
                default?: number | null;
                alpha?: boolean;
            };
            const idx = (data.rows as { id: number | null }[]).findIndex(
                (r) => r.id != null && r.id === opts.default,
            );
            return {
                rows: data.rows,
                default_index: idx >= 0 ? idx : null,
                alpha: !!opts.alpha,
            };
        }
        case 'categories':
            return { categories: data.categories };
        case 'matrix':
            return { matrix: data.matrix ?? {} };
        case 'numbering':
        case 'persons':
        case 'caller-block':
            return { ...data.values };
        case 'branding':
            return {
                primary_color: data.primary_color,
                login_welcome: data.login_welcome ?? '',
                home_title: data.home_title ?? '',
                avatars: data.avatars ?? 'auto',
                login_link_url: data.login_link_url ?? '',
                login_link_text: data.login_link_text ?? '',
                privacy_url: data.privacy_url ?? '',
                sso_text: data.sso_text ?? '',
            };
        default:
            return { ...(data.values ?? {}) };
    }
}

/* ---------------------------- Bouwstenen ---------------------------- */

function Box({
    title,
    children,
    actions,
}: {
    title: string;
    children: React.ReactNode;
    actions?: React.ReactNode;
}) {
    return (
        <section className="mb-5 overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <header className="flex items-center gap-2 border-b border-gray-300 px-4 py-2 dark:border-slate-700">
                <h2 className="text-sm font-bold">{title}</h2>
                <div className="ml-auto flex gap-2">{actions}</div>
            </header>
            <div className="p-4">{children}</div>
        </section>
    );
}

/** Tekst van de oorspronkelijke waarde, voor de tooltip van een gewijzigd veld. */
const originalText = (v: unknown) =>
    v === null || v === undefined || v === ''
        ? t('(empty)')
        : typeof v === 'boolean'
          ? v
              ? t('on')
              : t('off')
          : typeof v === 'object'
            ? t('previous setting')
            : String(v);

function Row({
    label,
    children,
    help,
    name,
}: {
    label: string;
    children: React.ReactNode;
    help?: string;
    /** Veldnaam in het formulier: gewijzigd = gemarkeerd */
    name?: string;
}) {
    const changed = useContext(ChangedContext);
    const isChanged = !!name && changed.keys.has(name);
    return (
        <div
            className={cn(
                'grid items-start gap-x-3 py-0.5 sm:grid-cols-[260px_minmax(0,1fr)]',
                isChanged &&
                    '-mx-2 rounded-md border-l-[3px] border-primary bg-brand-soft/60 px-2',
            )}
            title={
                isChanged
                    ? t('Changed (was: :value)', {
                          value: originalText(changed.original[name!]),
                      })
                    : undefined
            }
        >
            <label
                title={help}
                className={cn(
                    'pt-1 text-[13px] text-gray-700 dark:text-slate-300',
                    isChanged && 'font-semibold text-gray-900 dark:text-white',
                )}
            >
                {label}
            </label>
            <div>{children}</div>
        </div>
    );
}

function Toggle({
    checked,
    onChange,
    label,
    name,
}: {
    checked: boolean;
    onChange: (v: boolean) => void;
    label: string;
    name?: string;
}) {
    const changed = useContext(ChangedContext);
    const isChanged = !!name && changed.keys.has(name);
    return (
        <label
            className={cn(
                'flex min-h-7 items-center gap-2 text-[13px]',
                isChanged &&
                    '-mx-2 rounded-md border-l-[3px] border-primary bg-brand-soft/60 px-2 font-semibold',
            )}
            title={
                isChanged
                    ? t('Changed (was: :value)', {
                          value: originalText(changed.original[name!]),
                      })
                    : undefined
            }
        >
            <Checkbox
                checked={!!checked}
                onCheckedChange={(v) => onChange(v === true)}
            />{' '}
            {label}
        </label>
    );
}

/* ----------------------------- Pagina's ----------------------------- */

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type F = { form: any; data?: Data };

function GeneralEditor({ form, data }: F) {
    return (
        <Box title={t('General')}>
            <Row
                name="company_name"
                label={t(
                    'Company name (main menu, portal, login screen and reports)',
                )}
            >
                <input
                    className={input}
                    value={form.data.company_name ?? ''}
                    onChange={(e) =>
                        form.setData('company_name', e.target.value)
                    }
                />
            </Row>
            <Row
                name="own_organisation_id"
                label={t('Own organisation')}
                help={t('Your own organisation (e.g. for internal tickets).')}
            >
                <select
                    className={input}
                    value={form.data.own_organisation_id ?? ''}
                    onChange={(e) =>
                        form.setData(
                            'own_organisation_id',
                            e.target.value ? Number(e.target.value) : null,
                        )
                    }
                >
                    <option value="">—</option>
                    {data.organisations.map((o: Option) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
            </Row>
            <Row
                name="name_format"
                label={t('Name display')}
                help={t(
                    'Applies everywhere: persons, operators, requesters and mentions.',
                )}
            >
                <select
                    className={input}
                    value={form.data.name_format ?? 'last_first'}
                    onChange={(e) =>
                        form.setData('name_format', e.target.value)
                    }
                >
                    {data.name_formats.map(
                        (o: { value: string; label: string }) => (
                            <option key={o.value} value={o.value}>
                                {o.label}
                            </option>
                        ),
                    )}
                </select>
            </Row>
            <Row name="concurrent_warning" label={t('Concurrent editing')}>
                <Toggle
                    name="concurrent_warning"
                    checked={form.data.concurrent_warning}
                    onChange={(v) => form.setData('concurrent_warning', v)}
                    label={t(
                        'Show a warning when several operators have the same card open',
                    )}
                />
            </Row>
        </Box>
    );
}

function BrandingEditor({ form, data }: F) {
    return (
        <>
            <Box title={t('Brand colour')}>
                <p className="mb-3 text-[13px] text-gray-600 dark:text-slate-400">
                    {t(
                        'Buttons, accents, counters, tiles and the TicketFox logo take on this colour for everyone in :name. The change is visible after saving.',
                        { name: data.tenant_name },
                    )}
                </p>
                <div className="flex flex-wrap items-center gap-6">
                    <BrandColorPicker
                        value={form.data.primary_color}
                        onChange={(c) => form.setData('primary_color', c)}
                    />
                    <BrandPreview color={form.data.primary_color} />
                </div>
            </Box>
            <Box title={t('Workspace')}>
                <Row
                    name="home_title"
                    label={t('Home title')}
                    help={t(
                        'Next to "Welcome …" on the home page. Empty = name of the environment (:name).',
                        { name: String(data.tenant_name) },
                    )}
                >
                    <input
                        className={input}
                        value={form.data.home_title ?? ''}
                        placeholder={String(data.tenant_name)}
                        onChange={(e) =>
                            form.setData('home_title', e.target.value)
                        }
                    />
                </Row>
                <Row
                    name="avatars"
                    label={t('Avatar without profile photo')}
                    help={t(
                        'For persons and operators (requester block, mentions, overviews).',
                    )}
                >
                    <select
                        className={cn(input, 'w-72')}
                        value={form.data.avatars ?? 'auto'}
                        onChange={(e) =>
                            form.setData('avatars', e.target.value)
                        }
                    >
                        <option value="auto">
                            {t('Own photo, otherwise initials')}
                        </option>
                        <option value="initials">{t('Always initials')}</option>
                        <option value="off">{t('No avatar')}</option>
                    </select>
                </Row>
            </Box>
            <Box title={t('Login screen')}>
                <Row
                    name="login_welcome"
                    label={t('Welcome text')}
                    help={t(
                        'Shown above the login form (operators and self-service portal).',
                    )}
                >
                    <textarea
                        rows={3}
                        className={cn(input, 'h-auto py-1')}
                        value={form.data.login_welcome}
                        onChange={(e) =>
                            form.setData('login_welcome', e.target.value)
                        }
                    />
                </Row>
                <Row
                    label={t('Logo')}
                    help={t(
                        'At the top of the login screen and in the self-service portal. PNG, JPG or WebP, preferably with a transparent background.',
                    )}
                >
                    <BrandingUpload
                        kind="logo"
                        url={data.login_logo_url as string | null}
                        fallback={t(
                            'Name of the environment with the TicketFox logo mark',
                        )}
                    />
                </Row>
                <Row
                    label={t('Logo (dark mode)')}
                    help={t(
                        'For dark mode, e.g. with white text. Empty = the regular logo.',
                    )}
                >
                    <BrandingUpload
                        kind="logo-donker"
                        url={data.login_logo_dark_url as string | null}
                        fallback={t('The regular logo')}
                    />
                </Row>
                <Row
                    label={t('Photo')}
                    help={t(
                        'On the right of the login screen. Landscape, at least 1600 × 1200 pixels.',
                    )}
                >
                    <BrandingUpload
                        kind="foto"
                        url={data.login_photo_url as string | null}
                        fallback={t('TicketFox default image')}
                    />
                </Row>
                <Row
                    label={t('Photo (dark mode)')}
                    help={t('Empty = the regular photo.')}
                >
                    <BrandingUpload
                        kind="foto-donker"
                        url={data.login_photo_dark_url as string | null}
                        fallback={t('The regular photo')}
                    />
                </Row>
                <Row
                    name="login_link_url"
                    label={t('Link on the login screen')}
                    help={t(
                        'E.g. to your own website or an explanation. Empty = no link.',
                    )}
                >
                    <div className="grid gap-1.5 sm:grid-cols-2">
                        <input
                            className={input}
                            placeholder="https://…"
                            value={form.data.login_link_url ?? ''}
                            onChange={(e) =>
                                form.setData('login_link_url', e.target.value)
                            }
                        />
                        <input
                            className={input}
                            placeholder={t('Description, e.g. To our website')}
                            value={form.data.login_link_text ?? ''}
                            onChange={(e) =>
                                form.setData('login_link_text', e.target.value)
                            }
                        />
                    </div>
                </Row>
                <Row
                    name="privacy_url"
                    label={t('Link to privacy policy')}
                    help={t(
                        'At the bottom of the login screen. Empty = do not show.',
                    )}
                >
                    <input
                        className={input}
                        placeholder="https://…"
                        value={form.data.privacy_url ?? ''}
                        onChange={(e) =>
                            form.setData('privacy_url', e.target.value)
                        }
                    />
                </Row>
                <Row
                    name="sso_text"
                    label={t('Text above the SSO button')}
                    help={t(
                        "E.g. 'Employees sign in with their work account'.",
                    )}
                >
                    <input
                        className={input}
                        value={form.data.sso_text ?? ''}
                        onChange={(e) =>
                            form.setData('sso_text', e.target.value)
                        }
                    />
                </Row>
            </Box>
            <Box title={t('Self-service portal login screen')}>
                <p className="mb-3 text-[13px] text-gray-600 dark:text-slate-400">
                    {t(
                        'Leave empty = the same logo and photo as for the operators.',
                    )}
                </p>
                <Row label={t('Portal logo')}>
                    <BrandingUpload
                        kind="portaal-logo"
                        url={data.portal_logo_url as string | null}
                        fallback={t("Operators' logo")}
                    />
                </Row>
                <Row
                    label={t('Portal logo (dark mode)')}
                    help={t(
                        "Empty = the portal logo (or the operators' dark logo).",
                    )}
                >
                    <BrandingUpload
                        kind="portaal-logo-donker"
                        url={data.portal_logo_dark_url as string | null}
                        fallback={t('Portal logo')}
                    />
                </Row>
                <Row label={t('Portal photo')}>
                    <BrandingUpload
                        kind="portaal-foto"
                        url={data.portal_photo_url as string | null}
                        fallback={t("Operators' photo")}
                    />
                </Row>
                <Row
                    label={t('Portal photo (dark mode)')}
                    help={t(
                        "Empty = the portal photo (or the operators' dark photo).",
                    )}
                >
                    <BrandingUpload
                        kind="portaal-foto-donker"
                        url={data.portal_photo_dark_url as string | null}
                        fallback={t('Portal photo')}
                    />
                </Row>
            </Box>
        </>
    );
}

function BrandingUpload({
    kind,
    url,
    fallback,
}: {
    kind:
        | 'logo'
        | 'foto'
        | 'portaal-logo'
        | 'portaal-foto'
        | 'logo-donker'
        | 'portaal-logo-donker'
        | 'foto-donker'
        | 'portaal-foto-donker';
    url: string | null;
    fallback: string;
}) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const ref = useRef<HTMLInputElement>(null);
    const upload = (file: File) => {
        setBusy(true);
        setError(null);
        router.post(
            `/instellingen/huisstijl/${kind}`,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (e) => setError(Object.values(e)[0] ?? null),
                onFinish: () => setBusy(false),
            },
        );
    };
    return (
        <div className="flex items-start gap-4">
            <div
                className={cn(
                    'flex shrink-0 items-center justify-center overflow-hidden rounded-md border border-gray-300 bg-gray-50 dark:border-slate-700 dark:bg-slate-800',
                    kind.includes('logo') ? 'h-16 w-48 p-2' : 'h-24 w-40',
                    // Donker logo op een donkere achtergrond tonen, zoals het eruit komt te zien
                    kind.endsWith('donker') &&
                        'border-slate-700 bg-slate-900 dark:bg-slate-950',
                )}
            >
                {url ? (
                    <img
                        src={url}
                        alt=""
                        className={cn(
                            kind.includes('logo')
                                ? 'max-h-full max-w-full object-contain'
                                : 'size-full object-cover',
                        )}
                    />
                ) : kind === 'foto' ? (
                    <img
                        src="/images/login-default.svg"
                        alt=""
                        className="size-full object-cover"
                    />
                ) : (
                    <span className="px-2 text-center text-[11px] text-gray-500">
                        {fallback}
                    </span>
                )}
            </div>
            <div className="space-y-1.5">
                <input
                    ref={ref}
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    className="hidden"
                    onChange={(e) => {
                        const f = e.target.files?.[0];
                        if (f) upload(f);
                        e.target.value = '';
                    }}
                />
                <div className="flex gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        disabled={busy}
                        onClick={() => ref.current?.click()}
                    >
                        {url ? t('Replace') : t('Upload')}
                    </Button>
                    {url && (
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            disabled={busy}
                            onClick={() =>
                                router.delete(
                                    `/instellingen/huisstijl/${kind}`,
                                    {
                                        preserveScroll: true,
                                    },
                                )
                            }
                        >
                            {t('Use default')}
                        </Button>
                    )}
                </div>
                {!url && (
                    <p className="text-[12px] text-gray-500">
                        {t('Now: :value', { value: fallback })}
                    </p>
                )}
                {error && <p className="text-[12px] text-red-600">{error}</p>}
            </div>
        </div>
    );
}

function TicketGeneralEditor({ form, data }: F) {
    const set = (k: string) => (v: unknown) => form.setData(k, v);
    const durations =
        (data as { durations?: { value: number; label: string }[] })
            .durations ?? [];
    return (
        <>
            <Box title={t('Planning')}>
                <Row
                    name="deadline_from"
                    label={t('Target date is determined by')}
                >
                    <select
                        className={input}
                        value={form.data.deadline_from ?? 'created'}
                        onChange={(e) =>
                            form.setData('deadline_from', e.target.value)
                        }
                    >
                        <option value="created">
                            {t('Time of reporting + duration')}
                        </option>
                        <option value="changed">
                            {t('Time of change + duration')}
                        </option>
                    </select>
                </Row>
                <Row
                    name="escalation_duration"
                    label={t('Duration when (de-)escalating')}
                    help={t(
                        'What happens to the duration and target date when a ticket moves to the other line.',
                    )}
                >
                    <div className="flex flex-wrap gap-2">
                        <select
                            className={cn(input, 'w-56')}
                            value={form.data.escalation_duration ?? 'keep'}
                            onChange={(e) =>
                                form.setData(
                                    'escalation_duration',
                                    e.target.value,
                                )
                            }
                        >
                            <option value="keep">{t('Leave as is')}</option>
                            <option value="clear">{t('Clear')}</option>
                            <option value="default">
                                {t('Default value')}
                            </option>
                            <option value="priority">
                                {t(
                                    'Again via priority (duration of the new line)',
                                )}
                            </option>
                        </select>
                        {form.data.escalation_duration === 'default' && (
                            <select
                                className={cn(input, 'w-48')}
                                value={form.data.escalation_duration_id ?? ''}
                                onChange={(e) =>
                                    form.setData(
                                        'escalation_duration_id',
                                        e.target.value
                                            ? Number(e.target.value)
                                            : null,
                                    )
                                }
                            >
                                <option value="">{t('— Choose —')}</option>
                                {durations.map((d) => (
                                    <option key={d.value} value={d.value}>
                                        {d.label}
                                    </option>
                                ))}
                            </select>
                        )}
                    </div>
                </Row>
                <Row
                    name="object_filter"
                    label={t('Objects on a ticket')}
                    help={t(
                        'Which objects you can choose in the Object field once there is a requester.',
                    )}
                >
                    <select
                        className={cn(input, 'w-80')}
                        value={form.data.object_filter ?? 'none'}
                        onChange={(e) =>
                            form.setData('object_filter', e.target.value)
                        }
                    >
                        <option value="none">{t('All objects')}</option>
                        <option value="caller">
                            {t('Only those of the requester (and their site)')}
                        </option>
                        <option value="organisation">
                            {t("Those of the requester's organisation")}
                        </option>
                    </select>
                </Row>
                <Row
                    name="watch_days"
                    label={t('Monitored period for second-line tickets (days)')}
                    help={t(
                        'Second-line tickets without a new action within this period are flagged and the operator gets a notification. 0 = off.',
                    )}
                >
                    <input
                        type="number"
                        min={0}
                        max={365}
                        className={cn(input, 'w-32')}
                        value={form.data.watch_days ?? 0}
                        onChange={(e) =>
                            form.setData('watch_days', Number(e.target.value))
                        }
                    />
                </Row>
            </Box>
            <Box title={t('Handling')}>
                <Row
                    name="auto_close_days"
                    label={t(
                        'Automatically close resolved tickets after (days)',
                    )}
                    help={t(
                        'Within this period the requester can still report that it has not been solved. 0 = never close automatically.',
                    )}
                >
                    <input
                        type="number"
                        min={0}
                        max={365}
                        className={cn(input, 'w-32')}
                        value={form.data.auto_close_days ?? 14}
                        onChange={(e) =>
                            form.setData(
                                'auto_close_days',
                                Number(e.target.value),
                            )
                        }
                    />
                </Row>
                <Row
                    name="auto_archive_days"
                    label={t(
                        'Automatically archive closed tickets after (days)',
                    )}
                    help={t(
                        'Archived tickets no longer appear in the overviews, but can still be found with the Archive filter. 0 = never.',
                    )}
                >
                    <input
                        type="number"
                        min={0}
                        max={3650}
                        className={cn(input, 'w-32')}
                        value={form.data.auto_archive_days ?? 60}
                        onChange={(e) =>
                            form.setData(
                                'auto_archive_days',
                                Number(e.target.value),
                            )
                        }
                    />
                </Row>
            </Box>
            <Box title={t('Feedback')}>
                <Toggle
                    name="feedback_enabled"
                    checked={!!form.data.feedback_enabled}
                    onChange={set('feedback_enabled')}
                    label={t('Ask requesters for feedback (1 to 5 stars)')}
                />
                <p className="text-[13px] text-gray-600 dark:text-slate-400">
                    {t(
                        'When switched on, Automations gets the email action Feedback request and the trigger Ask for feedback (7 days after resolving, only if the ticket has not been reopened). You adjust the text, timing and conditions there.',
                    )}
                </p>
                {form.data.feedback_enabled && (
                    <>
                        <Row
                            name="feedback_comment_required_max"
                            label={t(
                                'Explanation required at (stars or fewer)',
                            )}
                            help={t(
                                'For example 3: with 1 to 3 stars the requester has to explain why. 0 = explanation always optional.',
                            )}
                        >
                            <input
                                type="number"
                                min={0}
                                max={5}
                                className={cn(input, 'w-32')}
                                value={
                                    form.data.feedback_comment_required_max ?? 3
                                }
                                onChange={(e) =>
                                    form.setData(
                                        'feedback_comment_required_max',
                                        Number(e.target.value),
                                    )
                                }
                            />
                        </Row>
                    </>
                )}
            </Box>
            <Box title={t('Functionality')}>
                <Toggle
                    name="use_on_hold"
                    checked={form.data.use_on_hold}
                    onChange={set('use_on_hold')}
                    label={t("Use 'On hold'")}
                />
                <Toggle
                    name="auto_categorize"
                    checked={form.data.auto_categorize !== false}
                    onChange={set('auto_categorize')}
                    label={t(
                        'Automatically categorise by keywords in the subject (Settings → Categories) when a new ticket has no category yet; no match = empty',
                    )}
                />
                <Toggle
                    name="keywords_exact"
                    checked={!!form.data.keywords_exact}
                    onChange={set('keywords_exact')}
                    label={t('Only exactly matching keywords (whole words)')}
                />
                <Toggle
                    name="reported_at_editable"
                    checked={!!form.data.reported_at_editable}
                    onChange={set('reported_at_editable')}
                    label={t('Report date can be changed (Information tab)')}
                />
                <Toggle
                    name="pause_sla_on_hold"
                    checked={form.data.pause_sla_on_hold}
                    onChange={set('pause_sla_on_hold')}
                    label={t('Pause target date/SLA while a ticket is on hold')}
                />
                <Toggle
                    name="escalation_reason"
                    checked={form.data.escalation_reason}
                    onChange={set('escalation_reason')}
                    label={t('Ask for reason for escalation')}
                />
                <Toggle
                    name="deescalation_reason"
                    checked={form.data.deescalation_reason}
                    onChange={set('deescalation_reason')}
                    label={t('Ask for reason for de-escalation')}
                />
                <Toggle
                    name="major_incidents"
                    checked={form.data.major_incidents}
                    onChange={set('major_incidents')}
                    label={t('Use major incidents')}
                />
                <Toggle
                    name="show_external_number"
                    checked={form.data.show_external_number}
                    onChange={set('show_external_number')}
                    label={t('Show external number')}
                />
                <Toggle
                    name="use_closure_code"
                    checked={form.data.use_closure_code ?? true}
                    onChange={set('use_closure_code')}
                    label={t('Use closure code')}
                />
                <Toggle
                    name="time_registration"
                    checked={form.data.time_registration}
                    onChange={set('time_registration')}
                    label={t('Use time registration (time spent on actions)')}
                />
            </Box>
            {form.data.time_registration && (
                <Box title={t('Time spent')}>
                    <p className="mb-1 text-[13px] text-gray-600 dark:text-slate-400">
                        {t(
                            'Ask for the time spent when saving a ticket, if no time has been entered yet:',
                        )}
                    </p>
                    <Toggle
                        name="time_ask_escalate"
                        checked={form.data.time_ask_escalate ?? false}
                        onChange={set('time_ask_escalate')}
                        label={t('When escalating and de-escalating')}
                    />
                    <Toggle
                        name="time_ask_complete"
                        checked={form.data.time_ask_complete ?? false}
                        onChange={set('time_ask_complete')}
                        label={t('When resolving')}
                    />
                    <Toggle
                        name="time_ask_status"
                        checked={form.data.time_ask_status ?? false}
                        onChange={set('time_ask_status')}
                        label={t('When changing the status')}
                    />
                    <Toggle
                        name="time_required"
                        checked={form.data.time_required ?? false}
                        onChange={set('time_required')}
                        label={t(
                            'Time spent required (can only save after entering it)',
                        )}
                    />
                    <Toggle
                        name="time_reason"
                        checked={form.data.time_reason ?? false}
                        onChange={set('time_reason')}
                        label={t(
                            'Ask for reason (short explanation of the time)',
                        )}
                    />
                </Box>
            )}
        </>
    );
}

/* ---------------------------- Meldingvelden per lijn (eerstelijns/tweedelijns meldingen) ---------------------------- */

function TicketFieldsEditor({ form, data }: F) {
    const catalog = data.catalog as Record<
        string,
        { label: string; hideable: boolean; locked?: boolean }
    >;
    const fields = form.data.fields as Record<
        string,
        { visible: boolean; required: string; default?: number | null }
    >;
    const defaultOptions = (data.defaultOptions ?? {}) as Record<
        string,
        { value: number; label: string }[]
    >;
    const set = (
        key: string,
        patch: Partial<{
            visible: boolean;
            required: string;
            default: number | null;
        }>,
    ) =>
        form.setData('fields', {
            ...fields,
            [key]: { ...fields[key], ...patch },
        });
    return (
        <>
            <Box title={t('Fields')}>
                <p className="px-3 pt-2 pb-2 text-[13px] text-gray-600 dark:text-slate-400">
                    {t(
                        'The default is filled in on a new ticket and when created via portal, email or app if the field is empty at that point. What the portal or the mail import fills in itself (such as the entry type) is kept.',
                    )}
                </p>
                <table className="tf-grid w-full text-[13px]">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <Th className="px-3 py-1.5 text-left font-semibold">
                                {t('Field')}
                            </Th>
                            <Th className="w-28 px-3 py-1.5 text-center font-semibold">
                                {t('Visible')}
                            </Th>
                            <Th className="w-64 px-3 py-1.5 text-left font-semibold">
                                {t('Required')}
                            </Th>
                            <Th className="w-64 px-3 py-1.5 text-left font-semibold">
                                {t('Default')}
                            </Th>
                        </tr>
                    </thead>
                    <tbody>
                        {Object.entries(catalog).map(([key, def]) => {
                            // Uitgeschakeld bij Meldingenbeheer → Algemeen: hier geblokkeerd
                            const off = (
                                data?.globallyOff as
                                    | Record<string, string>
                                    | undefined
                            )?.[key];
                            return (
                                <tr
                                    key={key}
                                    title={off}
                                    className={cn(
                                        off &&
                                            'bg-gray-50 text-gray-400 dark:bg-slate-800/50',
                                    )}
                                >
                                    <td className="px-3 py-1">{def.label}</td>
                                    <td className="px-3 py-1 text-center">
                                        <Checkbox
                                            checked={
                                                off
                                                    ? false
                                                    : (fields[key]?.visible ??
                                                      true)
                                            }
                                            disabled={!def.hideable || !!off}
                                            onCheckedChange={(v) =>
                                                set(key, {
                                                    visible: v === true,
                                                })
                                            }
                                            aria-label={t(':field visible', {
                                                field: def.label,
                                            })}
                                        />
                                    </td>
                                    <td className="px-3 py-1">
                                        <select
                                            className={input}
                                            disabled={
                                                def.locked ||
                                                !!off ||
                                                fields[key]?.visible === false
                                            }
                                            value={
                                                off
                                                    ? 'never'
                                                    : (fields[key]?.required ??
                                                      'never')
                                            }
                                            onChange={(e) =>
                                                set(key, {
                                                    required: e.target.value,
                                                })
                                            }
                                        >
                                            {(
                                                data.required as {
                                                    value: string;
                                                    label: string;
                                                }[]
                                            ).map((o) => (
                                                <option
                                                    key={o.value}
                                                    value={o.value}
                                                >
                                                    {o.label}
                                                </option>
                                            ))}
                                        </select>
                                    </td>
                                    <td className="px-3 py-1">
                                        {defaultOptions[key] && !off && (
                                            <select
                                                className={input}
                                                aria-label={t(
                                                    'Default :field',
                                                    { field: def.label },
                                                )}
                                                value={
                                                    fields[key]?.default ?? ''
                                                }
                                                onChange={(e) =>
                                                    set(key, {
                                                        default: e.target.value
                                                            ? Number(
                                                                  e.target
                                                                      .value,
                                                              )
                                                            : null,
                                                    })
                                                }
                                            >
                                                <option value="">
                                                    {t('None')}
                                                </option>
                                                {defaultOptions[key].map(
                                                    (o) => (
                                                        <option
                                                            key={o.value}
                                                            value={o.value}
                                                        >
                                                            {o.label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </Box>
            <Box title={t('Handling')}>
                <Row
                    name="auto_operator"
                    label={t('Fill in operator automatically')}
                >
                    <select
                        className={input}
                        value={form.data.auto_operator}
                        onChange={(e) =>
                            form.setData('auto_operator', e.target.value)
                        }
                    >
                        <option value="never">{t('Never')}</option>
                        <option value="self">
                            {t('With the logged-in operator (on creation)')}
                        </option>
                    </select>
                </Row>
                <Row name="min_time" label={t('Minimum time spent (minutes)')}>
                    <input
                        type="number"
                        min={0}
                        max={480}
                        className={cn(input, 'w-32')}
                        value={form.data.min_time}
                        onChange={(e) =>
                            form.setData('min_time', Number(e.target.value))
                        }
                    />
                </Row>
                <Row
                    name="round_time"
                    label={t('Round time spent to (minutes)')}
                    help={t(
                        '0 = do not round. For example 15: 7 minutes becomes 15.',
                    )}
                >
                    <input
                        type="number"
                        min={0}
                        max={60}
                        className={cn(input, 'w-32')}
                        value={form.data.round_time}
                        onChange={(e) =>
                            form.setData('round_time', Number(e.target.value))
                        }
                    />
                </Row>
            </Box>
        </>
    );
}

/** Wijzigingsbeheer → Velden: per soort (eenvoudig, uitgebreid, activiteit) zichtbaar en verplicht. */
function ChangeFieldsEditor({ form, data }: F) {
    type Cfg = { visible: boolean; required: string };
    const all = form.data.fields as Record<string, Record<string, Cfg>>;
    const scopes = data.scopes as {
        key: string;
        label: string;
        catalog: Record<string, { label: string }>;
        globallyOff: Record<string, string>;
    }[];
    const required = data.required as { value: string; label: string }[];
    const set = (scope: string, key: string, patch: Partial<Cfg>) => {
        const next = { ...all[scope]?.[key], ...patch } as Cfg;
        // Een verborgen veld kan niet verplicht zijn
        if (patch.visible === false) next.required = 'never';
        form.setData('fields', {
            ...all,
            [scope]: { ...all[scope], [key]: next },
        });
    };
    return (
        <>
            <p className="mb-3 text-[13px] text-gray-600 dark:text-slate-400">
                {t(
                    'Hidden fields are not on the card, are not saved and are never required. "Required when closing / completing" applies when closing the change (or approving the last phase) and when completing or approving an activity.',
                )}
            </p>
            {scopes.map((sc) => (
                <Box key={sc.key} title={sc.label}>
                    <table className="tf-grid w-full text-[13px]">
                        <thead className="bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <Th className="px-3 py-1.5 text-left font-semibold">
                                    {t('Field')}
                                </Th>
                                <Th className="w-28 px-3 py-1.5 text-center font-semibold">
                                    {t('Visible')}
                                </Th>
                                <Th className="w-64 px-3 py-1.5 text-left font-semibold">
                                    {t('Required')}
                                </Th>
                            </tr>
                        </thead>
                        <tbody>
                            {Object.entries(sc.catalog).map(([key, def]) => {
                                const off = sc.globallyOff?.[key];
                                const cfg = all[sc.key]?.[key];
                                const visible = !off && cfg?.visible !== false;
                                return (
                                    <tr
                                        key={key}
                                        title={off}
                                        className={cn(
                                            off &&
                                                'bg-gray-50 text-gray-400 dark:bg-slate-800/50',
                                        )}
                                    >
                                        <td className="px-3 py-1">
                                            {def.label}
                                        </td>
                                        <td className="px-3 py-1 text-center">
                                            <Checkbox
                                                checked={visible}
                                                disabled={!!off}
                                                onCheckedChange={(v) =>
                                                    set(sc.key, key, {
                                                        visible: v === true,
                                                    })
                                                }
                                                aria-label={t(
                                                    ':field visible',
                                                    { field: def.label },
                                                )}
                                            />
                                        </td>
                                        <td className="px-3 py-1">
                                            <select
                                                className={input}
                                                disabled={!visible}
                                                value={
                                                    visible
                                                        ? (cfg?.required ??
                                                          'never')
                                                        : 'never'
                                                }
                                                onChange={(e) =>
                                                    set(sc.key, key, {
                                                        required:
                                                            e.target.value,
                                                    })
                                                }
                                            >
                                                {required.map((o) => (
                                                    <option
                                                        key={o.value}
                                                        value={o.value}
                                                    >
                                                        {o.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </Box>
            ))}
        </>
    );
}

/* ---------------------------- Schema-pagina's (velden uit app/Support/SettingsSchema.php) ---------------------------- */

type SchemaField = {
    key: string;
    type:
        | 'toggle'
        | 'select'
        | 'number'
        | 'text'
        | 'email'
        | 'time'
        | 'date'
        | 'textarea'
        | 'secret'
        | 'checkboxes'
        | 'rows';
    label: string;
    help?: string;
    placeholder?: string;
    min?: number;
    max?: number;
    options?: { value: string; label: string }[];
    columns?: SchemaField[];
    showWhen?: [string, string];
};
type SchemaSection = { title: string; help?: string; fields: SchemaField[] };

function SchemaControl({
    f,
    value,
    onChange,
}: {
    f: SchemaField;
    value: unknown;
    onChange: (v: unknown) => void;
}) {
    switch (f.type) {
        case 'toggle':
            return (
                <Checkbox
                    checked={!!value}
                    onCheckedChange={(v) => onChange(v === true)}
                    aria-label={f.label}
                />
            );
        case 'select':
            return (
                <select
                    className={input}
                    value={String(value ?? '')}
                    onChange={(e) => onChange(e.target.value)}
                >
                    {f.options?.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
            );
        case 'number':
            return (
                <input
                    type="number"
                    className={cn(input, 'w-32')}
                    min={f.min}
                    max={f.max}
                    value={
                        value === null || value === undefined
                            ? ''
                            : String(value)
                    }
                    onChange={(e) =>
                        onChange(
                            e.target.value === ''
                                ? null
                                : Number(e.target.value),
                        )
                    }
                />
            );
        case 'date':
            return (
                <DateInput
                    value={String(value ?? '') || null}
                    onChange={(v) => onChange(v)}
                />
            );
        case 'time':
            return (
                <TimeInput
                    value={String(value ?? '')}
                    onChange={(v) => onChange(v)}
                />
            );
        case 'textarea':
            return (
                <textarea
                    className={cn(input, 'h-auto py-1')}
                    rows={4}
                    placeholder={f.placeholder}
                    value={String(value ?? '')}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
        case 'checkboxes': {
            const list = (value as string[]) ?? [];
            return (
                <div className="flex flex-wrap gap-x-3 gap-y-1">
                    {f.options?.map((o) => (
                        <label
                            key={o.value}
                            className="flex items-center gap-1.5 text-[13px]"
                        >
                            <Checkbox
                                checked={list.includes(o.value)}
                                onCheckedChange={(v) =>
                                    onChange(
                                        v === true
                                            ? [...list, o.value]
                                            : list.filter((x) => x !== o.value),
                                    )
                                }
                            />
                            {o.label}
                        </label>
                    ))}
                </div>
            );
        }
        default:
            return (
                <input
                    type={
                        f.type === 'email'
                            ? 'email'
                            : f.type === 'secret'
                              ? 'password'
                              : 'text'
                    }
                    autoComplete={
                        f.type === 'secret' ? 'new-password' : undefined
                    }
                    className={input}
                    placeholder={f.placeholder}
                    value={String(value ?? '')}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
    }
}

function RowsControl({
    f,
    value,
    onChange,
}: {
    f: SchemaField;
    value: Record<string, unknown>[];
    onChange: (v: Record<string, unknown>[]) => void;
}) {
    const rows = value ?? [];
    const blank = () =>
        Object.fromEntries(
            (f.columns ?? []).map((c) => [
                c.key,
                c.type === 'checkboxes'
                    ? []
                    : c.type === 'toggle'
                      ? false
                      : c.type === 'time'
                        ? '09:00'
                        : '',
            ]),
        );
    return (
        <div className="space-y-2">
            <table className="tf-grid w-full text-[13px]">
                <thead className="bg-gray-100 dark:bg-slate-800">
                    <tr>
                        {f.columns?.map((c) => (
                            <Th
                                key={c.key}
                                className="px-2 py-1 text-left font-semibold"
                            >
                                {c.label}
                            </Th>
                        ))}
                        <Th className="w-10" resizable={false} />
                    </tr>
                </thead>
                <tbody>
                    {rows.length === 0 && (
                        <tr>
                            <td
                                colSpan={(f.columns?.length ?? 0) + 1}
                                className="px-3 py-4 text-center text-gray-500"
                            >
                                {t('Nothing added yet.')}
                            </td>
                        </tr>
                    )}
                    {rows.map((r, i) => (
                        <tr key={i}>
                            {f.columns?.map((c) => (
                                <td key={c.key} className="px-2 py-1">
                                    <SchemaControl
                                        f={c}
                                        value={r[c.key]}
                                        onChange={(v) =>
                                            onChange(
                                                rows.map((x, j) =>
                                                    j === i
                                                        ? { ...x, [c.key]: v }
                                                        : x,
                                                ),
                                            )
                                        }
                                    />
                                </td>
                            ))}
                            <td className="px-1 text-center">
                                <button
                                    type="button"
                                    title={t('Delete')}
                                    onClick={() =>
                                        onChange(rows.filter((_, j) => j !== i))
                                    }
                                    className="rounded p-1 text-gray-400 hover:text-red-600"
                                >
                                    <Archive className="size-4" />
                                </button>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={() => onChange([...rows, blank()])}
            >
                <Plus /> {t('Add')}
            </Button>
        </div>
    );
}

/** showWhen: ['veld', 'waarde'] = alleen bij die waarde; ['veld', '!waarde'] = bij elke andere waarde. */
function shown(
    f: { showWhen?: [string, string] },
    data: Record<string, unknown>,
): boolean {
    if (!f.showWhen) return true;
    const [key, want] = f.showWhen;
    const cur = String(data[key]);
    return want.startsWith('!') ? cur !== want.slice(1) : cur === want;
}

function SchemaEditor({ form, data }: F) {
    const sections = (data.schema as SchemaSection[]) ?? [];
    return (
        <>
            {sections.map((sec) => {
                const visible = sec.fields.filter((f) => shown(f, form.data));
                // Blok waarvan alle velden verborgen zijn (bv. Afzender bij de mailserver van Foxsoft): helemaal weg
                if (sec.fields.length > 0 && visible.length === 0) return null;
                return (
                    <Box key={sec.title} title={sec.title}>
                        {sec.help && (
                            <p className="mb-2 text-[13px] text-gray-600 dark:text-slate-400">
                                {sec.help}
                            </p>
                        )}
                        {visible.map((f) =>
                            f.type === 'rows' ? (
                                <RowsControl
                                    key={f.key}
                                    f={f}
                                    value={form.data[f.key]}
                                    onChange={(v) => form.setData(f.key, v)}
                                />
                            ) : f.type === 'toggle' ? (
                                <Row
                                    key={f.key}
                                    name={f.key}
                                    label=""
                                    help={f.help}
                                >
                                    <Toggle
                                        checked={!!form.data[f.key]}
                                        onChange={(v) => form.setData(f.key, v)}
                                        label={f.label}
                                    />
                                </Row>
                            ) : (
                                <Row
                                    key={f.key}
                                    name={f.key}
                                    label={f.label}
                                    help={f.help}
                                >
                                    <SchemaControl
                                        f={f}
                                        value={form.data[f.key]}
                                        onChange={(v) => form.setData(f.key, v)}
                                    />
                                </Row>
                            ),
                        )}
                    </Box>
                );
            })}
        </>
    );
}

const WEEKDAYS = (): [number, string][] => [
    [1, t('mon')],
    [2, t('tue')],
    [3, t('wed')],
    [4, t('thu')],
    [5, t('fri')],
    [6, t('sat')],
    [7, t('sun')],
];

function PlanningEditor({ form, data }: F) {
    const days: number[] = form.data.default_weekdays ?? [];
    const opening: [string, string] = (
        data as { opening?: [string, string] } | undefined
    )?.opening ?? ['08:00', '17:00'];
    const followsOpening = !form.data.visible_from;
    // Een tijd als 08:30 (uit het servicewindow) ook in de lijst met hele uren
    const withValue = (list: string[], v?: string | null) =>
        v && !list.includes(v) ? [...list, v].sort() : list;
    const hours = Array.from(
        { length: 24 },
        (_, h) => `${String(h).padStart(2, '0')}:00`,
    );
    return (
        <>
            <Box title={t('Default day schedule')}>
                <p className="mb-2 text-[13px] text-gray-600 dark:text-slate-400">
                    {t(
                        'Applies to every operator on the chosen working days, as long as no other day schedule has been rostered.',
                    )}
                </p>
                <Row name="default_segments" label={t('Segments')}>
                    <SegmentsEditor
                        value={form.data.default_segments ?? []}
                        roles={(data.roles as RoleOption[]) ?? []}
                        onChange={(v) => form.setData('default_segments', v)}
                    />
                </Row>
                <Row name="default_weekdays" label={t('Working days')}>
                    <div className="flex gap-1">
                        {WEEKDAYS().map(([n, l]) => (
                            <button
                                key={n}
                                type="button"
                                onClick={() =>
                                    form.setData(
                                        'default_weekdays',
                                        days.includes(n)
                                            ? days.filter((x) => x !== n)
                                            : [...days, n].sort(),
                                    )
                                }
                                className={cn(
                                    'h-7 w-9 rounded border text-[12px] font-semibold',
                                    days.includes(n)
                                        ? 'border-primary bg-primary text-white'
                                        : 'border-gray-300 text-gray-600 dark:border-slate-700',
                                )}
                            >
                                {l}
                            </button>
                        ))}
                    </div>
                </Row>
            </Box>
            <Box title={t('Display')}>
                <Row
                    name="visible_from"
                    label={t('Default visible time')}
                    help={t(
                        'By default the planner follows the opening hours (default service window, currently :from–:to): a shift covering the whole opening hours then fills the whole cell.',
                        { from: opening[0], to: opening[1] },
                    )}
                >
                    <div className="flex items-center gap-2">
                        <select
                            className={input}
                            value={followsOpening ? '' : 'custom'}
                            onChange={(e) => {
                                const custom = e.target.value === 'custom';
                                form.setData({
                                    ...form.data,
                                    visible_from: custom ? opening[0] : null,
                                    visible_to: custom ? opening[1] : null,
                                });
                            }}
                        >
                            <option value="">
                                {t('Opening hours (service window)')}
                            </option>
                            <option value="custom">{t('Custom times')}</option>
                        </select>
                        {!followsOpening && (
                            <>
                                <select
                                    className={input}
                                    value={form.data.visible_from}
                                    onChange={(e) =>
                                        form.setData(
                                            'visible_from',
                                            e.target.value,
                                        )
                                    }
                                >
                                    {withValue(
                                        hours,
                                        form.data.visible_from,
                                    ).map((h) => (
                                        <option key={h}>{h}</option>
                                    ))}
                                </select>
                                <span>–</span>
                                <select
                                    className={input}
                                    value={form.data.visible_to}
                                    onChange={(e) =>
                                        form.setData(
                                            'visible_to',
                                            e.target.value,
                                        )
                                    }
                                >
                                    {withValue(
                                        [...hours.slice(1), '23:59'],
                                        form.data.visible_to,
                                    ).map((h) => (
                                        <option key={h}>{h}</option>
                                    ))}
                                </select>
                            </>
                        )}
                    </div>
                </Row>
                <Toggle
                    name="show_completed"
                    checked={!!form.data.show_completed}
                    onChange={(v) => form.setData('show_completed', v)}
                    label={t('Show resolved tickets on the planner')}
                />
                <Toggle
                    name="show_service_windows"
                    checked={form.data.show_service_windows !== false}
                    onChange={(v) => form.setData('show_service_windows', v)}
                    label={t(
                        'Show default service windows on the planner (Service window management)',
                    )}
                />
            </Box>
        </>
    );
}

function formatNumber(format: string, seq = 1) {
    const d = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');
    return format
        .replace('{YYYY}', String(d.getFullYear()))
        .replace('{YY}', String(d.getFullYear()).slice(2))
        .replace('{MM}', pad(d.getMonth() + 1))
        .replace('{DD}', pad(d.getDate()))
        .replace(/\{(#+)\}/, (_, h: string) =>
            String(seq).padStart(h.length, '0'),
        );
}

function NumberingEditor({ form, data }: F) {
    return (
        <Box title={(data.title as string | undefined) ?? t('Ticket numbers')}>
            {typeof data.note === 'string' && (
                <p className="mb-3 text-[13px] text-gray-600 dark:text-slate-400">
                    {data.note}
                </p>
            )}
            <Row
                name="format"
                label={t('Format')}
                help={t(
                    'Use the building blocks below. The number of # determines the number of digits of the sequence number.',
                )}
            >
                <input
                    className={cn(input, 'font-mono')}
                    value={form.data.format}
                    onChange={(e) => form.setData('format', e.target.value)}
                />
                <div className="mt-1.5 flex flex-wrap gap-1.5">
                    {Object.entries(data.tokens as Record<string, string>).map(
                        ([token, label]) => (
                            <button
                                key={token}
                                type="button"
                                title={label}
                                onClick={() =>
                                    form.setData(
                                        'format',
                                        `${form.data.format}${token}`,
                                    )
                                }
                                className="rounded border border-gray-300 bg-gray-50 px-1.5 font-mono text-[11px] hover:border-primary hover:text-primary dark:border-slate-600 dark:bg-slate-800"
                            >
                                {token}
                            </button>
                        ),
                    )}
                </div>
            </Row>
            <Row name="reset" label={t('Restart sequence number')}>
                <select
                    className={input}
                    value={form.data.reset}
                    onChange={(e) => form.setData('reset', e.target.value)}
                >
                    <option value="daily">{t('Every day')}</option>
                    <option value="monthly">{t('Every month')}</option>
                    <option value="yearly">{t('Every year')}</option>
                    <option value="never">{t('Never (continuous)')}</option>
                </select>
            </Row>
            <Row name="format" label={t('Example')}>
                <div className="flex gap-3 pt-1 font-mono text-[13px] font-semibold">
                    <span>{formatNumber(form.data.format, 1)}</span>
                    <span className="text-gray-400">
                        {formatNumber(form.data.format, 2)}
                    </span>
                    <span className="text-gray-400">
                        {formatNumber(form.data.format, 42)}
                    </span>
                </div>
            </Row>
        </Box>
    );
}

/** Testmail versturen via de mailserver die nu gebruikt wordt (resultaat ter plekke, geen popup). */
function MailTestBox({ via }: { via: string }) {
    const [to, setTo] = useState('');
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState<{
        ok: boolean;
        message: string;
    } | null>(null);
    const send = async () => {
        setBusy(true);
        setResult(null);
        const res = await fetch('/instellingen/e-mail/testmail', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(
                    document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
                ),
            },
            body: JSON.stringify({ to }),
        });
        const r = await res.json().catch(() => null);
        setBusy(false);
        setResult({
            ok: res.ok,
            message:
                r?.message ??
                (r?.errors?.to?.[0] as string | undefined) ??
                t('Failed to send.'),
        });
    };
    return (
        <Box title={t('Test email')}>
            <p className="mb-2 text-[13px] text-gray-600 dark:text-slate-400">
                {t('Mail is currently sent via:')} <strong>{via}</strong>.{' '}
                {t('Save first if you have just changed the mail server.')}
            </p>
            <div className="flex flex-wrap gap-2">
                <input
                    className={cn(input, 'w-72')}
                    type="email"
                    placeholder={t('you@example.com')}
                    value={to}
                    onChange={(e) => setTo(e.target.value)}
                />
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={busy || !to}
                    onClick={() => void send()}
                >
                    {busy ? t('Sending…') : t('Send test email')}
                </Button>
            </div>
            {result && (
                <p
                    className={cn(
                        'mt-2 text-[13px]',
                        result.ok ? 'text-green-700' : 'text-red-600',
                    )}
                >
                    {result.message}
                </p>
            )}
        </Box>
    );
}

/** Zoektermen in de selfserviceportal (laatste 90 dagen): wat zoeken mensen en wat vinden ze niet. */
function SearchTermsOverview({ data }: { data: F['data'] }) {
    const terms = (data?.terms ?? {}) as {
        top: { term: string; n: number; results: number }[];
        empty: { term: string; n: number; last: string }[];
        total: number;
    };
    const list = (
        rows: { term: string; n: number; extra: string }[],
        emptyText: string,
    ) =>
        rows.length === 0 ? (
            <p className="text-[13px] text-gray-500 italic">{emptyText}</p>
        ) : (
            <table className="tf-grid w-full text-[13px]">
                <tbody>
                    {rows.map((r) => (
                        <tr key={r.term}>
                            <td className="px-2 py-1">{r.term}</td>
                            <td className="w-24 px-2 py-1 text-right tabular-nums">
                                {r.n}×
                            </td>
                            <td className="w-40 px-2 py-1 text-right text-gray-500">
                                {r.extra}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        );
    return (
        <div className="grid gap-4 lg:grid-cols-2">
            <Box
                title={t('Most searched (:count searches, 90 days)', {
                    count: terms.total ?? 0,
                })}
            >
                {list(
                    (terms.top ?? []).map((r) => ({
                        term: r.term,
                        n: r.n,
                        extra: t('avg. :count results', { count: r.results }),
                    })),
                    t('No searches have been made in the portal yet.'),
                )}
            </Box>
            <Box title={t('Without results')}>
                <p className="mb-2 text-[12px] text-gray-500">
                    {t(
                        'Opportunities for new knowledge articles or services (or extra keywords for a service).',
                    )}
                </p>
                {list(
                    (terms.empty ?? []).map((r) => ({
                        term: r.term,
                        n: r.n,
                        extra: t('last :date', { date: r.last }),
                    })),
                    t('Every search returned results.'),
                )}
            </Box>
        </div>
    );
}

/** Dashboard dataopslag: wat er in deze omgeving bewaard wordt (alleen deze omgeving). */
function StorageDashboard({ data }: { data: F['data'] }) {
    type Row = { label: string; count: number; bytes: number };
    const st = (data?.storage ?? {}) as {
        attachments: Row[];
        age: Row[];
        emails: { count: number; bytes: number };
        total_bytes: number;
        to_anonymize: { persons: number; operators: number; tickets: number };
        settings: Record<string, number>;
    };
    const size = (b: number) =>
        b >= 1073741824
            ? `${(b / 1073741824).toFixed(1)} GB`
            : b >= 1048576
              ? `${(b / 1048576).toFixed(1)} MB`
              : `${Math.max(0, Math.round(b / 1024))} kB`;
    const max = Math.max(1, ...(st.attachments ?? []).map((r) => r.bytes));
    const table = (rows: Row[]) => (
        <table className="tf-grid w-full text-[13px]">
            <tbody>
                {rows.map((r) => (
                    <tr key={r.label}>
                        <td className="w-48 px-2 py-1">{r.label}</td>
                        <td className="px-2 py-1">
                            <div className="h-2 rounded bg-gray-100 dark:bg-slate-800">
                                <div
                                    className="h-2 rounded bg-primary"
                                    style={{
                                        width: `${Math.max(2, (r.bytes / max) * 100)}%`,
                                    }}
                                />
                            </div>
                        </td>
                        <td className="w-24 px-2 py-1 text-right tabular-nums">
                            {t(':count pcs.', { count: r.count })}
                        </td>
                        <td className="w-24 px-2 py-1 text-right tabular-nums">
                            {size(r.bytes)}
                        </td>
                    </tr>
                ))}
                {rows.length === 0 && (
                    <tr>
                        <td className="px-2 py-2 text-gray-500 italic">
                            {t('Nothing stored.')}
                        </td>
                    </tr>
                )}
            </tbody>
        </table>
    );
    const term = (m: number) =>
        m > 0 ? t('after :count months', { count: m }) : t('off');
    return (
        <>
            <Box title={t('Storage of this environment')}>
                <p className="mb-3 text-[13px] text-gray-600 dark:text-slate-400">
                    {t('Total approximately')}{' '}
                    <strong>{size(st.total_bytes ?? 0)}</strong>{' '}
                    {t(
                        'of attachments and emails. Only data of this environment.',
                    )}
                </p>
                <h3 className="mb-1 text-[12px] font-semibold text-gray-500 uppercase">
                    {t('Attachments per card type')}
                </h3>
                {table(st.attachments ?? [])}
                <h3 className="mt-4 mb-1 text-[12px] font-semibold text-gray-500 uppercase">
                    {t('Attachments by age')}
                </h3>
                {table(st.age ?? [])}
                <p className="mt-3 text-[13px]">
                    {t('Emails with tickets: :count (:size)', {
                        count: st.emails?.count ?? 0,
                        size: size(st.emails?.bytes ?? 0),
                    })}
                </p>
            </Box>
            <Box title={t('Anonymisation and retention periods')}>
                <ul className="space-y-1 text-[13px]">
                    <li>
                        {t('Archived persons not yet anonymised:')}{' '}
                        <strong>{st.to_anonymize?.persons ?? 0}</strong> (
                        {term(st.settings?.anonymize_persons_months ?? 0)})
                    </li>
                    <li>
                        {t('Archived operators:')}{' '}
                        <strong>{st.to_anonymize?.operators ?? 0}</strong>
                    </li>
                    <li>
                        {t('Closed tickets with requester details:')}{' '}
                        <strong>{st.to_anonymize?.tickets ?? 0}</strong> (
                        {term(st.settings?.anonymize_tickets_months ?? 0)})
                    </li>
                    <li>
                        {t('Delete attachments of closed tickets:')}{' '}
                        {term(st.settings?.attachment_retention_months ?? 0)} ·{' '}
                        {t('emails:')}{' '}
                        {term(st.settings?.email_retention_months ?? 0)}
                    </li>
                </ul>
                <p className="mt-2 text-[12px] text-gray-500">
                    {t(
                        'Can be set under Responsible data use; runs every night.',
                    )}
                </p>
            </Box>
        </>
    );
}

function CallerBlockEditor({ form, data }: F) {
    const set = (k: string) => (v: boolean) => form.setData(k, v);
    return (
        <Box title={t('Requester block on tickets')}>
            <Row name="show_organisation" label={t('Show fields')}>
                <Toggle
                    checked={form.data.show_organisation}
                    onChange={set('show_organisation')}
                    label={t('Organisation')}
                />
                <Toggle
                    checked={form.data.show_number}
                    onChange={set('show_number')}
                    label={String(data.label)}
                />
                <Toggle
                    checked={form.data.show_phone}
                    onChange={set('show_phone')}
                    label={t('Phone number')}
                />
                <Toggle
                    checked={form.data.show_email}
                    onChange={set('show_email')}
                    label={t('Email')}
                />
                <Toggle
                    checked={form.data.show_avatar}
                    onChange={set('show_avatar')}
                    label={t('Profile photo (initials in brand colour)')}
                />
            </Row>
            <Row
                name="show_mobile"
                label={t('Additional details (read only)')}
                help={t("Taken from the requester's person card.")}
            >
                {(
                    [
                        ['show_mobile', t('Mobile')],
                        ['show_job_title', t('Job title')],
                        ['show_department', t('Department')],
                        ['show_cost_centre', t('Cost centre')],
                        ['show_location', t('Site')],
                        ['show_empty', t('Also show when empty')],
                    ] as const
                ).map(([k, l]) => (
                    <Toggle
                        key={k}
                        checked={!!form.data[k]}
                        onChange={set(k)}
                        label={l}
                    />
                ))}
            </Row>
            <Row name="organisation_first" label={t('Order and behaviour')}>
                <Toggle
                    checked={!!form.data.organisation_first}
                    onChange={set('organisation_first')}
                    label={t('Organisation above the requester')}
                />
            </Row>
            <Row name="allow_unregistered" label={t('Unregistered requesters')}>
                <Toggle
                    checked={form.data.allow_unregistered !== false}
                    onChange={set('allow_unregistered')}
                    label={t(
                        'Allow (requester without a person card: name, phone, email)',
                    )}
                />
                {form.data.allow_unregistered !== false && (
                    <Toggle
                        checked={!!form.data.default_unregistered}
                        onChange={set('default_unregistered')}
                        label={t('New ticket starts as unregistered')}
                    />
                )}
            </Row>
            <Row name="focus_field" label={t('Cursor starts in')}>
                <select
                    className={input}
                    value={form.data.focus_field ?? 'number'}
                    onChange={(e) =>
                        form.setData('focus_field', e.target.value)
                    }
                >
                    <option value="number">{String(data.label)}</option>
                    <option value="name">{t('Requester name')}</option>
                </select>
            </Row>
            <Row
                name="editable_contact"
                label={t('Editing')}
                help={t(
                    'Changed details are updated on the person card when saving.',
                )}
            >
                <Toggle
                    checked={form.data.editable_contact}
                    onChange={set('editable_contact')}
                    label={t('Edit phone and email directly in the ticket')}
                />
            </Row>
        </Box>
    );
}

function PersonsEditor({ form, data }: F) {
    type Opt = { value: string; label: string };
    const fields = (form.data.fields ?? {}) as Record<
        string,
        { visible: boolean; required: boolean }
    >;
    const setField = (
        key: string,
        patch: Partial<{ visible: boolean; required: boolean }>,
    ) => {
        const next = { ...fields[key], ...patch };
        // Een verborgen veld kan niet verplicht zijn
        if (patch.visible === false) next.required = false;
        form.setData('fields', { ...fields, [key]: next });
    };
    const select = (name: string, options: Opt[]) => (
        <select
            className={input}
            value={String(form.data[name] ?? '')}
            onChange={(e) => form.setData(name, e.target.value)}
        >
            {options.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </select>
    );
    const toggle = (name: string, label: string) => (
        <Row name={name} label="">
            <Toggle
                checked={!!form.data[name]}
                onChange={(v) => form.setData(name, v)}
                label={label}
            />
        </Row>
    );
    const catalog = data.catalog as Record<string, string>;
    return (
        <>
            <Box title={t('Name display')}>
                <Row
                    name="name_format"
                    label={t('Show name as')}
                    help={t(
                        'Applies everywhere: persons, operators, requesters and mentions. Same setting as under Functional settings → General.',
                    )}
                >
                    {select('name_format', data.name_formats as Opt[])}
                </Row>
            </Box>
            <Box title={t('New persons')}>
                <Row name="default_type" label={t('Default type')}>
                    {select('default_type', data.types as Opt[])}
                </Row>
                <Row name="default_language" label={t('Default language')}>
                    {select('default_language', data.languages as Opt[])}
                </Row>
                {toggle('default_is_requester', t('Is requester'))}
                {toggle('default_ssp_access', t('Self-service portal access'))}
                <Row
                    name="default_ssp_requests"
                    label={t("'My requests' shows")}
                >
                    {select('default_ssp_requests', data.ssp_requests as Opt[])}
                </Row>
                <Row name="default_ssp_assets" label={t("'My objects' shows")}>
                    {select('default_ssp_assets', data.ssp_assets as Opt[])}
                </Row>
            </Box>
            <Box title={t('Checks and tabs')}>
                {toggle(
                    'email_unique',
                    t(
                        'Email address must be unique (two persons cannot have the same address)',
                    ),
                )}
                {toggle('show_private', t("Show 'Private' tab"))}
                {toggle('show_contract', t("Show 'Contract' tab"))}
                <Row name="extra_1_label" label={t('Name of free field 1')}>
                    <input
                        className={input}
                        placeholder={t('Extra 1')}
                        value={form.data.extra_1_label ?? ''}
                        onChange={(e) =>
                            form.setData('extra_1_label', e.target.value)
                        }
                    />
                </Row>
                <Row name="extra_2_label" label={t('Name of free field 2')}>
                    <input
                        className={input}
                        placeholder={t('Extra 2')}
                        value={form.data.extra_2_label ?? ''}
                        onChange={(e) =>
                            form.setData('extra_2_label', e.target.value)
                        }
                    />
                </Row>
            </Box>
            <Box title={t('Fields on the person card')}>
                <p className="mb-2 text-[13px] text-gray-600 dark:text-slate-400">
                    {t(
                        'Surname and number are always on the card. Hidden fields are not saved and are never required.',
                    )}
                </p>
                <table className="tf-grid w-full text-[13px]">
                    <thead className="bg-gray-100 dark:bg-slate-800">
                        <tr>
                            <Th className="px-3 py-1.5 text-left font-semibold">
                                {t('Field')}
                            </Th>
                            <Th className="w-28 px-3 py-1.5 text-center font-semibold">
                                {t('Visible')}
                            </Th>
                            <Th className="w-28 px-3 py-1.5 text-center font-semibold">
                                {t('Required')}
                            </Th>
                        </tr>
                    </thead>
                    <tbody>
                        {Object.entries(catalog).map(([key, label]) => {
                            const visible = fields[key]?.visible !== false;
                            const shownLabel =
                                key === 'extra_1'
                                    ? form.data.extra_1_label || label
                                    : key === 'extra_2'
                                      ? form.data.extra_2_label || label
                                      : label;
                            return (
                                <tr key={key}>
                                    <td className="px-3 py-1">{shownLabel}</td>
                                    <td className="px-3 py-1 text-center">
                                        <Checkbox
                                            checked={visible}
                                            onCheckedChange={(v) =>
                                                setField(key, {
                                                    visible: v === true,
                                                })
                                            }
                                            aria-label={t(':field visible', {
                                                field: shownLabel,
                                            })}
                                        />
                                    </td>
                                    <td className="px-3 py-1 text-center">
                                        <Checkbox
                                            checked={
                                                visible &&
                                                !!fields[key]?.required
                                            }
                                            disabled={!visible}
                                            onCheckedChange={(v) =>
                                                setField(key, {
                                                    required: v === true,
                                                })
                                            }
                                            aria-label={t(':field required', {
                                                field: shownLabel,
                                            })}
                                        />
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </Box>
            <Box title={t('Display')}>
                <Row
                    name="number_label"
                    label={t('Name of the number field')}
                    help={t(
                        'Empty = default according to the environment type.',
                    )}
                >
                    <input
                        className={input}
                        value={form.data.number_label ?? ''}
                        placeholder={String(data.label)}
                        onChange={(e) =>
                            form.setData('number_label', e.target.value)
                        }
                    />
                </Row>
            </Box>
            <PersonNumberingEditor form={form} data={data} />
        </>
    );
}

function PersonNumberingEditor({ form, data }: F) {
    const digits =
        (form.data.format?.match(/\{(#+)\}/)?.[1].length as number) ?? 7;
    const setDigits = (n: number) =>
        form.setData(
            'format',
            (form.data.format as string).replace(
                /\{#+\}/,
                `{${'#'.repeat(Math.min(12, Math.max(1, n)))}}`,
            ),
        );
    const preview = (n: number) =>
        (form.data.format as string).replace(
            /\{(#+)\}/,
            (_: string, h: string) => String(n).padStart(h.length, '0'),
        );
    return (
        <Box
            title={t('Automatic :label', {
                label: String(data.label).toLowerCase(),
            })}
        >
            <Row name="enabled" label={t('Automatic numbering')}>
                <Toggle
                    checked={form.data.enabled}
                    onChange={(v) => form.setData('enabled', v)}
                    label={t(
                        'New persons automatically get a :label if the field is left empty',
                        { label: String(data.label).toLowerCase() },
                    )}
                />
            </Row>
            <Row label={t('Number of digits')}>
                <input
                    type="number"
                    min={1}
                    max={12}
                    className={cn(input, 'w-24')}
                    value={digits}
                    onChange={(e) => setDigits(Number(e.target.value))}
                />
            </Row>
            <Row
                name="format"
                label={t('Format')}
                help={t(
                    'Optionally with a prefix or suffix, e.g. K{#####} or {#######}-NL.',
                )}
            >
                <input
                    className={cn(input, 'font-mono')}
                    value={form.data.format}
                    onChange={(e) => form.setData('format', e.target.value)}
                />
            </Row>
            <Row name="next" label={t('Next number')}>
                <input
                    type="number"
                    min={1}
                    className={cn(input, 'w-40')}
                    value={form.data.next}
                    onChange={(e) =>
                        form.setData('next', Number(e.target.value))
                    }
                />
            </Row>
            <Row name="next" label={t('Example')}>
                <div className="flex gap-3 pt-1 font-mono text-[13px] font-semibold">
                    <span>{preview(Number(form.data.next) || 1)}</span>
                    <span className="text-gray-400">
                        {preview((Number(form.data.next) || 1) + 1)}
                    </span>
                </div>
            </Row>
        </Box>
    );
}

function MatrixEditor({ form, data }: F) {
    const priorities = data.priorities as (Option & {
        color: string | null;
        duration: string | null;
    })[];
    const set = (u: number, i: number, p: number) =>
        form.setData('matrix', {
            ...form.data.matrix,
            [u]: { ...(form.data.matrix[u] ?? {}), [i]: p },
        });

    return (
        <Box title={t('Priority = urgency × impact')}>
            <div className="overflow-auto">
                <table className="tf-grid text-[13px]">
                    <thead>
                        <tr>
                            <Th className="px-2 py-1 text-right text-xs text-gray-500">
                                {t('Urgency ↓ / Impact →')}
                            </Th>
                            {data.impacts.map((i: Option) => (
                                <Th
                                    key={i.value}
                                    className="min-w-40 px-2 py-1 text-left font-semibold"
                                >
                                    {i.label}
                                </Th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {data.urgencies.map((u: Option) => (
                            <tr key={u.value}>
                                <td className="px-2 py-1 text-right font-semibold">
                                    {u.label}
                                </td>
                                {data.impacts.map((i: Option) => {
                                    const value =
                                        form.data.matrix?.[u.value]?.[
                                            i.value
                                        ] ?? '';
                                    const prio = priorities.find(
                                        (p) => p.value === Number(value),
                                    );
                                    return (
                                        <td key={i.value} className="px-2 py-1">
                                            <div className="flex items-center gap-1.5">
                                                <span
                                                    className="size-3 shrink-0 rounded-full"
                                                    style={{
                                                        backgroundColor:
                                                            prio?.color ??
                                                            'transparent',
                                                    }}
                                                />
                                                <select
                                                    className={input}
                                                    value={value}
                                                    onChange={(e) =>
                                                        set(
                                                            u.value,
                                                            i.value,
                                                            Number(
                                                                e.target.value,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <option value="">—</option>
                                                    {priorities.map((p) => (
                                                        <option
                                                            key={p.value}
                                                            value={p.value}
                                                        >
                                                            {p.label}
                                                            {p.duration
                                                                ? ` (${p.duration})`
                                                                : ''}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        </td>
                                    );
                                })}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p className="mt-3 text-[11px] text-gray-500">
                {t(
                    'You manage impact, urgency, priority and duration under Lookup lists. The duration of a priority determines the target date.',
                )}
            </p>
        </Box>
    );
}

type LookupRow = {
    id: number | null;
    name: string;
    meta: Record<string, unknown>;
    archived: boolean;
};
type MetaField = {
    key: string;
    label: string;
    type: 'lookup' | 'color' | 'duration' | 'boolean';
    options?: Option[];
};

function LookupsEditor({ form, data }: F) {
    const rows = form.data.rows as LookupRow[];
    const meta = data.metaFields as MetaField[];
    const [showArchived, setShowArchived] = useState(false);
    const update = (i: number, patch: Partial<LookupRow>) =>
        form.setData(
            'rows',
            rows.map((r, j) => (j === i ? { ...r, ...patch } : r)),
        );
    const move = (i: number, d: number) => {
        const j = i + d;
        if (j < 0 || j >= rows.length) return;
        const next = [...rows];
        [next[i], next[j]] = [next[j], next[i]];
        // Standaardwaarde verhuist mee met zijn rij
        const def = form.data.default_index as number | null;
        form.setData({
            ...form.data,
            rows: next,
            default_index: def === i ? j : def === j ? i : def,
        });
    };
    const alpha = !!form.data.alpha;
    // Alfabetisch: alleen de weergave sorteren (index blijft gelijk voor opslaan)
    const order = rows
        .map((r, i) => i)
        .sort((a, b) =>
            alpha
                ? rows[a].name.localeCompare(rows[b].name, intlLocale(), {
                      sensitivity: 'base',
                  })
                : a - b,
        );

    return (
        <Box
            title={t('Lookup list: :name', { name: data.label })}
            actions={
                <>
                    <Toggle
                        checked={alpha}
                        onChange={(v) => form.setData('alpha', v)}
                        label={t('Sort alphabetically')}
                    />
                    <Toggle
                        checked={showArchived}
                        onChange={setShowArchived}
                        label={t('Show archived')}
                    />
                    <Button
                        size="sm"
                        variant="outline"
                        type="button"
                        onClick={() =>
                            form.setData('rows', [
                                ...rows,
                                {
                                    id: null,
                                    name: '',
                                    meta: {},
                                    archived: false,
                                },
                            ])
                        }
                    >
                        <Plus /> {t('Add')}
                    </Button>
                </>
            }
        >
            <table className="tf-grid w-full text-[13px]">
                <thead>
                    <tr className="border-b border-gray-300 text-left dark:border-slate-700">
                        <Th className="w-16 py-1" />
                        <Th className="py-1 font-semibold">{t('Name')}</Th>
                        <Th className="w-20 px-2 py-1 font-semibold">
                            {t('Default')}
                        </Th>
                        {meta.map((m) => (
                            <Th key={m.key} className="px-2 py-1 font-semibold">
                                {m.label}
                            </Th>
                        ))}
                        <Th className="w-10" />
                    </tr>
                </thead>
                <tbody>
                    {order
                        .map((i) => rows[i])
                        .map((r, k) => {
                            const i = order[k];
                            return r.archived && !showArchived ? null : (
                                <tr
                                    key={r.id ?? `new-${i}`}
                                    className={cn(
                                        'border-b border-gray-100 dark:border-slate-800',
                                        r.archived && 'opacity-50',
                                    )}
                                >
                                    <td className="py-1">
                                        {!alpha && (
                                            <>
                                                <button
                                                    type="button"
                                                    className="rounded p-0.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800"
                                                    onClick={() => move(i, -1)}
                                                    title={t('Up')}
                                                >
                                                    <ArrowUp className="size-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    className="rounded p-0.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800"
                                                    onClick={() => move(i, 1)}
                                                    title={t('Down')}
                                                >
                                                    <ArrowDown className="size-3.5" />
                                                </button>
                                            </>
                                        )}
                                    </td>
                                    <td className="py-1 pr-2">
                                        <input
                                            className={cn(
                                                input,
                                                form.errors[`rows.${i}.name`] &&
                                                    'border-red-400',
                                            )}
                                            autoFocus={r.id === null && !r.name}
                                            value={r.name}
                                            onChange={(e) =>
                                                update(i, {
                                                    name: e.target.value,
                                                })
                                            }
                                        />
                                    </td>
                                    <td className="px-2 py-1 text-center">
                                        <input
                                            type="radio"
                                            title={t(
                                                'Set as default (pre-filled on a new card)',
                                            )}
                                            disabled={r.archived}
                                            checked={
                                                form.data.default_index === i
                                            }
                                            onChange={() =>
                                                form.setData('default_index', i)
                                            }
                                            onClick={() =>
                                                form.data.default_index === i &&
                                                form.setData(
                                                    'default_index',
                                                    null,
                                                )
                                            }
                                        />
                                    </td>
                                    {meta.map((m) => (
                                        <td key={m.key} className="px-2 py-1">
                                            <MetaInput
                                                field={m}
                                                value={r.meta?.[m.key]}
                                                onChange={(v) =>
                                                    update(i, {
                                                        meta: {
                                                            ...r.meta,
                                                            [m.key]: v,
                                                        },
                                                    })
                                                }
                                            />
                                        </td>
                                    ))}
                                    <td className="py-1 text-right">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                update(i, {
                                                    archived: !r.archived,
                                                })
                                            }
                                            title={
                                                r.archived
                                                    ? t('Unarchive')
                                                    : t('Archive')
                                            }
                                            className="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-slate-800"
                                        >
                                            {r.archived ? (
                                                <ArchiveRestore className="size-3.5" />
                                            ) : (
                                                <Archive className="size-3.5" />
                                            )}
                                        </button>
                                    </td>
                                </tr>
                            );
                        })}
                </tbody>
            </table>
            <p className="mt-3 text-[11px] text-gray-500">
                {t(
                    'Values are not deleted but archived, so existing tickets keep their value. Order = order in drop-down lists (or alphabetical). The default value is pre-filled on a new card; clicking again removes it.',
                )}
            </p>
        </Box>
    );
}

function MetaInput({
    field,
    value,
    onChange,
}: {
    field: MetaField;
    value: unknown;
    onChange: (v: unknown) => void;
}) {
    switch (field.type) {
        case 'boolean':
            return (
                <Checkbox
                    checked={!!value}
                    onCheckedChange={(v) => onChange(v === true)}
                />
            );
        case 'color':
            return (
                <input
                    type="color"
                    value={(value as string) ?? '#94a3b8'}
                    onChange={(e) => onChange(e.target.value)}
                    className="h-7 w-12 cursor-pointer rounded border border-gray-300 bg-transparent dark:border-slate-700"
                />
            );
        case 'lookup':
            return (
                <select
                    className={input}
                    value={(value as number) ?? ''}
                    onChange={(e) =>
                        onChange(e.target.value ? Number(e.target.value) : null)
                    }
                >
                    <option value="">—</option>
                    {field.options?.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
            );
        case 'duration': {
            const minutes = Number(value ?? 0);
            return (
                <div className="flex items-center gap-1.5">
                    <input
                        type="number"
                        min={0}
                        className={cn(input, 'w-24')}
                        value={minutes || ''}
                        onChange={(e) => onChange(Number(e.target.value))}
                    />
                    <span className="text-[11px] whitespace-nowrap text-gray-500">
                        {t('min ≈ :days working day(s)', {
                            days: (minutes / 480).toFixed(1).replace('.0', ''),
                        })}
                    </span>
                </div>
            );
        }
    }
}

type CategoryRow = {
    keywords?: string | null;
    id: number | null;
    name: string;
    description: string | null;
    archived: boolean;
    first_line_group_id: number | null;
    second_line_group_id: number | null;
    children?: CategoryRow[];
};

function CategoriesEditor({ form, data }: F) {
    const cats = form.data.categories as CategoryRow[];
    const [open, setOpen] = useState<Record<number, boolean>>({});
    const [showArchived, setShowArchived] = useState(false);
    const groups = data.groups as (Option & {
        first_line: boolean;
        second_line: boolean;
    })[];

    const setCats = (next: CategoryRow[]) => form.setData('categories', next);
    const updateCat = (i: number, patch: Partial<CategoryRow>) =>
        setCats(cats.map((c, j) => (j === i ? { ...c, ...patch } : c)));
    const updateSub = (i: number, k: number, patch: Partial<CategoryRow>) =>
        updateCat(i, {
            children: (cats[i].children ?? []).map((s, j) =>
                j === k ? { ...s, ...patch } : s,
            ),
        });
    const blank = (): CategoryRow => ({
        id: null,
        name: '',
        description: null,
        archived: false,
        first_line_group_id: null,
        second_line_group_id: null,
    });

    const GroupSelect = ({
        value,
        onChange,
        line,
    }: {
        value: number | null;
        onChange: (v: number | null) => void;
        line: 'first_line' | 'second_line';
    }) => (
        <select
            className={input}
            value={value ?? ''}
            onChange={(e) =>
                onChange(e.target.value ? Number(e.target.value) : null)
            }
        >
            <option value="">{t('— (none)')}</option>
            {groups
                .filter((g) => g[line])
                .map((g) => (
                    <option key={g.value} value={g.value}>
                        {g.label}
                    </option>
                ))}
        </select>
    );

    const row = (
        c: CategoryRow,
        isSub: boolean,
        onChange: (p: Partial<CategoryRow>) => void,
        i: number,
        extra?: React.ReactNode,
    ) => (
        <tr
            className={cn(
                'border-b border-gray-100 dark:border-slate-800',
                c.archived && 'opacity-50',
                !isSub && 'bg-gray-50/70 dark:bg-slate-800/40',
            )}
        >
            <td className="py-1 pr-2">
                <div className={cn('flex items-center gap-1', isSub && 'pl-7')}>
                    {extra}
                    <input
                        className={cn(input, !isSub && 'font-semibold')}
                        value={c.name}
                        autoFocus={c.id === null && !c.name}
                        onChange={(e) => onChange({ name: e.target.value })}
                        placeholder={isSub ? t('Subcategory') : t('Category')}
                    />
                </div>
            </td>
            <td className="px-2 py-1">
                <input
                    className={input}
                    value={c.keywords ?? ''}
                    title={t(
                        'Comma-separated. If a keyword occurs in the brief description or the request of a new ticket without a category, it gets this category.',
                    )}
                    onChange={(e) => onChange({ keywords: e.target.value })}
                />
            </td>
            <td className="px-2 py-1">
                <GroupSelect
                    line="first_line"
                    value={c.first_line_group_id}
                    onChange={(v) => onChange({ first_line_group_id: v })}
                />
            </td>
            <td className="px-2 py-1">
                <GroupSelect
                    line="second_line"
                    value={c.second_line_group_id}
                    onChange={(v) => onChange({ second_line_group_id: v })}
                />
            </td>
            <td className="py-1 text-right whitespace-nowrap">
                <button
                    type="button"
                    onClick={() => onChange({ archived: !c.archived })}
                    title={c.archived ? t('Unarchive') : t('Archive')}
                    className="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-slate-800"
                >
                    {c.archived ? (
                        <ArchiveRestore className="size-3.5" />
                    ) : (
                        <Archive className="size-3.5" />
                    )}
                </button>
            </td>
        </tr>
    );

    return (
        <Box
            title={t('Categories and subcategories')}
            actions={
                <>
                    <Toggle
                        checked={showArchived}
                        onChange={setShowArchived}
                        label={t('Show archived')}
                    />
                    <Button
                        size="sm"
                        variant="outline"
                        type="button"
                        onClick={() =>
                            setCats([...cats, { ...blank(), children: [] }])
                        }
                    >
                        <Plus /> {t('Category')}
                    </Button>
                </>
            }
        >
            <table className="tf-grid w-full text-[13px]">
                <thead>
                    <tr className="border-b border-gray-300 text-left dark:border-slate-700">
                        <Th className="py-1 font-semibold">{t('Name')}</Th>
                        <Th className="px-2 py-1 font-semibold">
                            {t('Keywords')}
                        </Th>
                        <Th className="px-2 py-1 font-semibold">
                            {t('Default operator group 1st line')}
                        </Th>
                        <Th className="px-2 py-1 font-semibold">
                            {t('Default operator group 2nd line')}
                        </Th>
                        <Th className="w-10" />
                    </tr>
                </thead>
                <tbody>
                    {cats.map((c, i) =>
                        c.archived && !showArchived ? null : (
                            <CategoryBlock key={c.id ?? `n${i}`}>
                                {row(
                                    c,
                                    false,
                                    (p) => updateCat(i, p),
                                    i,
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setOpen({ ...open, [i]: !open[i] })
                                        }
                                        className="rounded p-0.5 text-gray-500 hover:bg-gray-200 dark:hover:bg-slate-700"
                                        title={t('Subcategories')}
                                    >
                                        {open[i] ? (
                                            <ChevronDown className="size-4" />
                                        ) : (
                                            <ChevronRight className="size-4" />
                                        )}
                                    </button>,
                                )}
                                {open[i] && (
                                    <>
                                        {(c.children ?? []).map((s, k) =>
                                            s.archived &&
                                            !showArchived ? null : (
                                                <CategoryBlock
                                                    key={s.id ?? `s${k}`}
                                                >
                                                    {row(
                                                        s,
                                                        true,
                                                        (p) =>
                                                            updateSub(i, k, p),
                                                        k,
                                                    )}
                                                </CategoryBlock>
                                            ),
                                        )}
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="py-1 pl-8"
                                            >
                                                <button
                                                    type="button"
                                                    className="text-[12px] text-primary hover:underline"
                                                    onClick={() =>
                                                        updateCat(i, {
                                                            children: [
                                                                ...(c.children ??
                                                                    []),
                                                                blank(),
                                                            ],
                                                        })
                                                    }
                                                >
                                                    + {t('Add subcategory')}
                                                </button>
                                            </td>
                                        </tr>
                                    </>
                                )}
                            </CategoryBlock>
                        ),
                    )}
                </tbody>
            </table>
            <p className="mt-3 text-[11px] text-gray-500">
                {t(
                    'A ticket in this (sub)category is automatically assigned to the chosen operator group. A subcategory without its own operator group follows the operator group of the main category.',
                )}
            </p>
        </Box>
    );
}

function CategoryBlock({ children }: { children: React.ReactNode }) {
    return <>{children}</>;
}
