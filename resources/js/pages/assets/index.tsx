import { Head, router } from "@inertiajs/react";
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Check,
    ChevronDown,
    ChevronFirst,
    ChevronLast,
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
    Download,
    Pencil,
    Plus,
    Search,
    Shapes,
    X,
} from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { AssetIcon } from "@/components/asset-icon";
import { useIsActiveTab, useTab } from "@/components/operator/tabs";
import { RefreshButton } from "@/components/refresh-button";
import { ColResizeHandle } from "@/components/sortable-th";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { useShortcut } from "@/hooks/use-shortcut";
import { t } from "@/lib/i18n";
import { cn } from "@/lib/utils";
import { FieldControl } from "./card";

type Row = {
    id: number;
    number: string;
    type: string | null;
    icon: string | null;
    summary: string | null;
    operational: boolean;
    archived: boolean;
    assigned: string;
    updated: string | null;
    data: Record<string, unknown>;
};
type Props = {
    types: { id: number; name: string; icon: string; count: number }[];
    filters: {
        soort: number[];
        q: string;
        archief: "actief" | "gearchiveerd" | "alle";
        sort: string;
        dir: "asc" | "desc";
    };
    rows: Row[];
    pagination: { current: number; last: number; total: number };
    prefs: { columns: string[]; compact: boolean };
    columnOptions: { key: string; label: string; field?: boolean }[];
    bulkFields: {
        key: string;
        label: string;
        type: string;
        options: string[];
    }[];
    can: {
        create: boolean;
        write: boolean;
        archive: boolean;
        designer: boolean;
    };
};

const openUrl = (url: string) =>
    window.dispatchEvent(new CustomEvent("tf:open", { detail: url }));
const ARCHIEF = () => ({
    actief: t("Active only"),
    gearchiveerd: t("Archived only"),
    alle: t("Active and archived"),
});

/** Middelenoverzicht: Inrichting overzicht (Filters / Kolommen), zoeken, compacte weergave, bulkbewerking, exporteren. */
export default function AssetsIndex({
    types,
    filters,
    rows,
    pagination,
    prefs,
    columnOptions,
    bulkFields,
    can,
}: Props) {
    useTab({ title: t("All assets"), subtitle: t("Overview"), icon: "asset" });
    const active = useIsActiveTab();
    const [q, setQ] = useState(filters.q);
    const [panel, setPanel] = useState(true);
    const [panelTab, setPanelTab] = useState<"filters" | "kolommen">("filters");
    const [checked, setChecked] = useState<number[]>([]);
    const [bulkOpen, setBulkOpen] = useState(false);
    const search = useRef<HTMLInputElement>(null);

    const go = (patch: Record<string, unknown>) =>
        router.get("/assets", { ...filters, ...patch } as never, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    // Direct op het scherm, opslaan op de achtergrond (niet wachten op de server)
    const [localPrefs, setLocalPrefs] = useState(prefs);
    useEffect(() => setLocalPrefs(prefs), [prefs]);
    const savePrefs = (patch: Partial<Props["prefs"]>) => {
        setLocalPrefs((p) => ({ ...p, ...patch }));
        router.patch("/assets/voorkeuren", patch, {
            preserveState: true,
            preserveScroll: true,
        });
    };
    // Middelsoorten aanvinken: vinkje meteen, lijst ophalen kort daarna (meerdere klikken = één verzoek)
    const [soort, setSoort] = useState(filters.soort);
    useEffect(() => setSoort(filters.soort), [filters.soort]);
    const soortTimer = useRef<number | undefined>(undefined);
    const pickSoort = (next: typeof filters.soort) => {
        setSoort(next);
        window.clearTimeout(soortTimer.current);
        soortTimer.current = window.setTimeout(
            () => go({ soort: next, page: undefined }),
            200,
        );
    };

    // Lijst onthouden voor de vorige/volgende-pijltjes op de assetkaart
    useEffect(() => {
        sessionStorage.setItem(
            "tf:asset-nav",
            JSON.stringify(rows.map((r) => r.id)),
        );
        setChecked((c) => c.filter((id) => rows.some((r) => r.id === id)));
    }, [rows]);
    useEffect(() => {
        if (q === filters.q) return;
        const timer = setTimeout(() => go({ q, page: undefined }), 250);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);
    useShortcut("ctrl+f", () => search.current?.focus(), { enabled: active });
    useShortcut("ctrl+n", () => can.create && router.visit("/assets/nieuw"), {
        enabled: active && can.create,
    });

    const colLabel = (k: string) =>
        columnOptions.find((c) => c.key === k)?.label ?? k;
    const cellPad = localPrefs.compact ? "py-0.5" : "py-2";
    const exportUrl = `/assets/exporteren?${new URLSearchParams({ q: filters.q, archief: filters.archief, sort: filters.sort, dir: filters.dir, ...Object.fromEntries(filters.soort.map((id, i) => [`soort[${i}]`, String(id)])) })}`;

    return (
        <>
            <Head title={t("All assets")} />
            <div className="flex h-full min-h-0 flex-col px-6 pt-4 pb-3">
                <div className="mb-3 flex items-center gap-3">
                    <h1 className="text-[26px]">{t("All assets")}</h1>
                    <div className="ml-auto flex items-center gap-2">
                        <RefreshButton />
                        {can.designer && (
                            <Button
                                variant="outline"
                                onClick={() => openUrl("/assets/sjablonen")}
                            >
                                <Shapes /> {t("Template designer")}
                            </Button>
                        )}
                    </div>
                </div>

                <div className="flex min-h-0 flex-1 gap-4">
                    {/* Inrichting overzicht */}
                    {panel ? (
                        <aside className="flex w-72 shrink-0 flex-col overflow-hidden rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                            <div className="flex items-center px-4 pt-3">
                                <h2 className="text-[17px] font-semibold">
                                    {t("Overview layout")}
                                </h2>
                                <button
                                    type="button"
                                    title={t("Collapse")}
                                    onClick={() => setPanel(false)}
                                    className="ml-auto rounded p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-slate-800"
                                >
                                    <ChevronsLeft className="size-4" />
                                </button>
                            </div>
                            <div className="mt-2 flex gap-1 border-b border-gray-200 px-3 dark:border-slate-700">
                                {(
                                    [
                                        [
                                            "filters",
                                            t("Filters (:count)", {
                                                count:
                                                    (filters.soort.length
                                                        ? 1
                                                        : 0) +
                                                    (filters.archief !==
                                                    "actief"
                                                        ? 1
                                                        : 0),
                                            }),
                                        ],
                                        [
                                            "kolommen",
                                            t("Columns (:count)", {
                                                count:
                                                    localPrefs.columns.length +
                                                    1,
                                            }),
                                        ],
                                    ] as const
                                ).map(([k, l]) => (
                                    <button
                                        key={k}
                                        type="button"
                                        onClick={() => setPanelTab(k)}
                                        className={cn(
                                            "-mb-px border-b-2 px-2 py-1.5 text-[14px]",
                                            panelTab === k
                                                ? "border-primary text-primary"
                                                : "border-transparent text-gray-600 dark:text-slate-400",
                                        )}
                                    >
                                        {l}
                                    </button>
                                ))}
                            </div>
                            <div className="min-h-0 flex-1 overflow-auto p-4 text-[13px]">
                                {panelTab === "filters" ? (
                                    <div className="space-y-4">
                                        <div>
                                            <div className="mb-1 font-semibold">
                                                {t('Show archived items')}
                                            </div>
                                            <select
                                                value={filters.archief}
                                                onChange={(e) =>
                                                    go({
                                                        archief: e.target.value,
                                                        page: undefined,
                                                    })
                                                }
                                                className="h-8 w-full rounded border border-gray-300 bg-white px-2 dark:border-slate-700 dark:bg-slate-900"
                                            >
                                                {Object.entries(ARCHIEF()).map(
                                                    ([v, l]) => (
                                                        <option
                                                            key={v}
                                                            value={v}
                                                        >
                                                            {l}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </div>
                                        <TypeFilter
                                            types={types}
                                            selected={soort}
                                            onChange={pickSoort}
                                        />
                                    </div>
                                ) : (
                                    <ColumnPicker
                                        options={columnOptions}
                                        value={localPrefs.columns}
                                        onChange={(columns) =>
                                            savePrefs({ columns })
                                        }
                                    />
                                )}
                            </div>
                        </aside>
                    ) : (
                        <button
                            type="button"
                            title={t("Overview layout")}
                            onClick={() => setPanel(true)}
                            className="flex w-9 shrink-0 justify-center rounded-md border border-gray-300 bg-white pt-3 text-gray-500 hover:text-primary dark:border-slate-700 dark:bg-slate-900"
                        >
                            <ChevronsRight className="size-4" />
                        </button>
                    )}

                    {/* Lijst */}
                    <section className="flex min-w-0 flex-1 flex-col">
                        <div className="mb-2 flex flex-wrap items-center gap-x-5 gap-y-2 text-[14px]">
                            <div className="relative">
                                <input
                                    ref={search}
                                    value={q}
                                    onChange={(e) => setQ(e.target.value)}
                                    placeholder={t("Search assets")}
                                    className="h-9 w-80 rounded-full border border-gray-300 bg-white pr-9 pl-4 text-[14px] outline-none focus:ring-[3px] focus:ring-ring/40 dark:border-slate-700 dark:bg-slate-900"
                                />
                                <Search className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-gray-500" />
                            </div>
                            <label className="ml-auto flex items-center gap-2">
                                {t("Compact view")}
                                <Toggle
                                    checked={localPrefs.compact}
                                    onChange={(v) => savePrefs({ compact: v })}
                                />
                            </label>
                            {can.create && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.visit("/assets/nieuw")
                                    }
                                    className="inline-flex items-center gap-1.5 hover:text-primary"
                                    title="Ctrl+N"
                                >
                                    <Plus className="size-4" /> {t("Create")}
                                </button>
                            )}
                            {can.write && (
                                <button
                                    type="button"
                                    disabled={!checked.length}
                                    onClick={() => setBulkOpen(true)}
                                    className="inline-flex items-center gap-1.5 hover:text-primary disabled:text-gray-400"
                                    title={
                                        checked.length
                                            ? undefined
                                            : t("Select assets first")
                                    }
                                >
                                    <Pencil className="size-4" />{" "}
                                    {t("Bulk edit")}
                                </button>
                            )}
                            <a
                                href={exportUrl}
                                className="inline-flex items-center gap-1.5 hover:text-primary"
                            >
                                <Download className="size-4" /> {t("Export")}
                            </a>
                        </div>

                        <div className="min-h-0 flex-1 overflow-auto rounded-md border border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                            <table className="tf-grid w-full text-[14px]">
                                <thead className="sticky top-0 z-10 bg-white dark:bg-slate-900">
                                    <tr>
                                        <th className="w-10 px-3 py-2">
                                            <Checkbox
                                                checked={
                                                    rows.length > 0 &&
                                                    checked.length ===
                                                        rows.length
                                                }
                                                onCheckedChange={(v) =>
                                                    setChecked(
                                                        v === true
                                                            ? rows.map(
                                                                  (r) => r.id,
                                                              )
                                                            : [],
                                                    )
                                                }
                                                aria-label={t("Select all")}
                                            />
                                        </th>
                                        <SortHead
                                            label={t("Asset ID")}
                                            k="number"
                                            filters={filters}
                                            go={go}
                                        />
                                        {localPrefs.columns.map((k) =>
                                            k === "assigned" ? (
                                                <th
                                                    key={k}
                                                    className="px-3 py-2 text-left font-semibold"
                                                >
                                                    {colLabel(k)}
                                                    <ColResizeHandle />
                                                </th>
                                            ) : (
                                                <SortHead
                                                    key={k}
                                                    label={colLabel(k)}
                                                    k={k}
                                                    filters={filters}
                                                    go={go}
                                                />
                                            ),
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={
                                                    localPrefs.columns.length +
                                                    2
                                                }
                                                className="px-4 py-10 text-center text-gray-500"
                                            >
                                                {t("No assets found.")}
                                            </td>
                                        </tr>
                                    )}
                                    {rows.map((r) => (
                                        <tr
                                            key={r.id}
                                            onDoubleClick={() =>
                                                openUrl(`/assets/${r.id}`)
                                            }
                                            className={cn(
                                                "cursor-default hover:bg-gray-50 dark:hover:bg-slate-800/60",
                                                checked.includes(r.id) &&
                                                    "bg-brand-soft",
                                                r.archived && "text-gray-400",
                                            )}
                                        >
                                            <td className={cn("px-3", cellPad)}>
                                                <Checkbox
                                                    checked={checked.includes(
                                                        r.id,
                                                    )}
                                                    onCheckedChange={(v) =>
                                                        setChecked((c) =>
                                                            v === true
                                                                ? [...c, r.id]
                                                                : c.filter(
                                                                      (x) =>
                                                                          x !==
                                                                          r.id,
                                                                  ),
                                                        )
                                                    }
                                                />
                                            </td>
                                            <td className={cn("px-3", cellPad)}>
                                                <button
                                                    type="button"
                                                    className="text-primary hover:underline"
                                                    onClick={() =>
                                                        openUrl(
                                                            `/assets/${r.id}`,
                                                        )
                                                    }
                                                >
                                                    {r.number}
                                                </button>
                                            </td>
                                            {localPrefs.columns.map((k) => (
                                                <td
                                                    key={k}
                                                    className={cn(
                                                        "max-w-80 truncate px-3",
                                                        cellPad,
                                                    )}
                                                >
                                                    <Cell row={r} k={k} />
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <div className="mt-2 flex items-center text-[14px]">
                            <span>
                                {t(":count of :total selected", {
                                    count: checked.length,
                                    total: pagination.total,
                                })}
                            </span>
                            <div className="mx-auto flex items-center gap-1">
                                <PageBtn
                                    disabled={pagination.current <= 1}
                                    onClick={() => go({ page: 1 })}
                                    title={t("First page")}
                                >
                                    <ChevronFirst className="size-4" />
                                </PageBtn>
                                <PageBtn
                                    disabled={pagination.current <= 1}
                                    onClick={() =>
                                        go({ page: pagination.current - 1 })
                                    }
                                    title={t("Previous page")}
                                >
                                    <ChevronLeft className="size-4" />
                                </PageBtn>
                                <span className="px-2">
                                    {t("Page :current of :last", {
                                        current: pagination.current,
                                        last: pagination.last,
                                    })}
                                </span>
                                <PageBtn
                                    disabled={
                                        pagination.current >= pagination.last
                                    }
                                    onClick={() =>
                                        go({ page: pagination.current + 1 })
                                    }
                                    title={t("Next page")}
                                >
                                    <ChevronRight className="size-4" />
                                </PageBtn>
                                <PageBtn
                                    disabled={
                                        pagination.current >= pagination.last
                                    }
                                    onClick={() =>
                                        go({ page: pagination.last })
                                    }
                                    title={t("Last page")}
                                >
                                    <ChevronLast className="size-4" />
                                </PageBtn>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
            <BulkDialog
                open={bulkOpen}
                ids={checked}
                fields={bulkFields}
                canArchive={can.archive}
                onClose={() => setBulkOpen(false)}
                onDone={() => {
                    setBulkOpen(false);
                    setChecked([]);
                }}
            />
        </>
    );
}

function Cell({ row: r, k }: { row: Row; k: string }) {
    if (k === "type")
        return (
            <span className="inline-flex items-center gap-2">
                <AssetIcon name={r.icon} className="size-4 text-primary" />{" "}
                {r.type}
            </span>
        );
    if (k === "summary") return <>{r.summary}</>;
    if (k === "assigned") return <>{r.assigned}</>;
    if (k === "updated")
        return <span className="tabular-nums">{r.updated}</span>;
    if (k === "status")
        return (
            <span
                className={cn(
                    "inline-flex items-center gap-1.5",
                    !r.operational && "text-red-600",
                )}
            >
                <span
                    className={cn(
                        "size-2 rounded-full",
                        r.operational ? "bg-emerald-500" : "bg-red-500",
                    )}
                />
                {r.operational ? t("Operational") : t("Not operational")}
            </span>
        );
    const v = r.data[k.slice(2)];
    return (
        <>
            {typeof v === "boolean"
                ? v
                    ? t("Yes")
                    : t("No")
                : ((v as string) ?? "")}
        </>
    );
}

function SortHead({
    label,
    k,
    filters,
    go,
}: {
    label: string;
    k: string;
    filters: Props["filters"];
    go: (p: Record<string, unknown>) => void;
}) {
    const on = filters.sort === k;
    const Icon = on
        ? filters.dir === "asc"
            ? ArrowUp
            : ArrowDown
        : ArrowUpDown;
    return (
        <th className="px-3 py-2 text-left">
            <button
                type="button"
                onClick={() =>
                    go({
                        sort: k,
                        dir: on && filters.dir === "asc" ? "desc" : "asc",
                    })
                }
                className={cn(
                    "inline-flex items-center gap-1 font-semibold hover:text-primary",
                    on && "text-primary",
                )}
            >
                {label} <Icon className={cn("size-3.5", !on && "opacity-40")} />
            </button>
            <ColResizeHandle />
        </th>
    );
}

function PageBtn({
    children,
    disabled,
    onClick,
    title,
}: {
    children: React.ReactNode;
    disabled: boolean;
    onClick: () => void;
    title: string;
}) {
    return (
        <button
            type="button"
            title={title}
            disabled={disabled}
            onClick={onClick}
            className="flex size-8 items-center justify-center rounded text-gray-700 hover:bg-gray-200 disabled:bg-gray-100 disabled:text-gray-300 dark:text-slate-300 dark:hover:bg-slate-800 dark:disabled:bg-slate-900"
        >
            {children}
        </button>
    );
}

function Toggle({
    checked,
    onChange,
}: {
    checked: boolean;
    onChange: (v: boolean) => void;
}) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={checked}
            onClick={() => onChange(!checked)}
            className={cn(
                "relative h-6 w-11 rounded-full transition-colors",
                checked ? "bg-primary" : "bg-gray-300 dark:bg-slate-600",
            )}
        >
            <span
                className={cn(
                    "absolute top-0.5 flex size-5 items-center justify-center rounded-full bg-white text-gray-500 transition-all",
                    checked ? "left-[22px]" : "left-0.5",
                )}
            >
                {checked ? (
                    <Check className="size-3 text-primary" />
                ) : (
                    <X className="size-3" />
                )}
            </span>
        </button>
    );
}

/** Middelsoorten-filter: zoeken, alles (de)selecteren, x van y geselecteerd. */
function TypeFilter({
    types,
    selected,
    onChange,
}: {
    types: Props["types"];
    selected: number[];
    onChange: (ids: number[]) => void;
}) {
    const [open, setOpen] = useState(true);
    const [q, setQ] = useState("");
    const list = types.filter((ty) =>
        ty.name.toLowerCase().includes(q.toLowerCase()),
    );
    return (
        <div>
            <button
                type="button"
                onClick={() => setOpen(!open)}
                className="mb-2 flex w-full items-center gap-1 font-semibold"
            >
                <ChevronDown
                    className={cn(
                        "size-4 transition-transform",
                        !open && "-rotate-90",
                    )}
                />{" "}
                {t("Asset types")}
            </button>
            {open && (
                <div className="space-y-2">
                    <div className="relative">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-gray-400" />
                        <input
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder={t("Search for asset type")}
                            className="h-8 w-full rounded-full border border-gray-300 bg-white pr-3 pl-8 dark:border-slate-700 dark:bg-slate-900"
                        />
                    </div>
                    {/* Te smal voor twee knoppen naast elkaar: netjes onder elkaar */}
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            className="min-w-[9.5rem] flex-1"
                            onClick={() => onChange(types.map((ty) => ty.id))}
                        >
                            <Check /> {t("Select all")}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            className="min-w-[9.5rem] flex-1"
                            onClick={() => onChange([])}
                        >
                            <X /> {t("Deselect all")}
                        </Button>
                    </div>
                    <div className="text-gray-600 dark:text-slate-400">
                        {t(":count of :total selected", {
                            count: selected.length,
                            total: types.length,
                        })}
                    </div>
                    <div className="space-y-1">
                        {list.map((ty) => (
                            <label
                                key={ty.id}
                                className="flex cursor-pointer items-center gap-2 py-0.5"
                            >
                                <Checkbox
                                    checked={selected.includes(ty.id)}
                                    onCheckedChange={(v) =>
                                        onChange(
                                            v === true
                                                ? [...selected, ty.id]
                                                : selected.filter(
                                                      (x) => x !== ty.id,
                                                  ),
                                        )
                                    }
                                />
                                <AssetIcon
                                    name={ty.icon}
                                    className="size-4 text-primary"
                                />
                                <span className="flex-1 truncate">
                                    {ty.name}
                                </span>
                                <span className="text-[11px] text-gray-500 tabular-nums">
                                    {ty.count}
                                </span>
                            </label>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}

/** Kolommen kiezen en ordenen (ook velden uit de sjablonen, zoals Merk of Serienummer). */
function ColumnPicker({
    options,
    value,
    onChange,
}: {
    options: Props["columnOptions"];
    value: string[];
    onChange: (v: string[]) => void;
}) {
    const [q, setQ] = useState("");
    const move = (i: number, d: number) => {
        const next = [...value];
        const [x] = next.splice(i, 1);
        next.splice(i + d, 0, x);
        onChange(next);
    };
    const rest = options.filter(
        (o) =>
            !value.includes(o.key) &&
            o.label.toLowerCase().includes(q.toLowerCase()),
    );
    return (
        <div className="space-y-3">
            <div>
                <div className="mb-1 font-semibold">{t("Shown")}</div>
                <div className="rounded border border-gray-200 dark:border-slate-700">
                    <div className="flex items-center gap-2 border-b border-gray-100 px-2 py-1 text-gray-500 dark:border-slate-800">
                        {t("Asset ID (fixed)")}
                    </div>
                    {value.map((k, i) => (
                        <div
                            key={k}
                            className="flex items-center gap-1 border-b border-gray-100 px-2 py-1 last:border-0 dark:border-slate-800"
                        >
                            <span className="flex-1 truncate">
                                {options.find((o) => o.key === k)?.label ?? k}
                            </span>
                            <button
                                type="button"
                                disabled={i === 0}
                                onClick={() => move(i, -1)}
                                className="rounded p-0.5 text-gray-500 disabled:opacity-30"
                                title={t("Up")}
                            >
                                <ArrowUp className="size-3.5" />
                            </button>
                            <button
                                type="button"
                                disabled={i === value.length - 1}
                                onClick={() => move(i, 1)}
                                className="rounded p-0.5 text-gray-500 disabled:opacity-30"
                                title={t("Down")}
                            >
                                <ArrowDown className="size-3.5" />
                            </button>
                            <button
                                type="button"
                                onClick={() =>
                                    onChange(value.filter((x) => x !== k))
                                }
                                className="rounded p-0.5 text-gray-500 hover:text-red-600"
                                title={t("Hide")}
                            >
                                <X className="size-3.5" />
                            </button>
                        </div>
                    ))}
                </div>
            </div>
            <div>
                <div className="mb-1 font-semibold">{t("Add")}</div>
                <input
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder={t("Search column or field…")}
                    className="mb-1 h-8 w-full rounded border border-gray-300 bg-white px-2 dark:border-slate-700 dark:bg-slate-900"
                />
                <div className="max-h-72 overflow-auto">
                    {rest.map((o) => (
                        <button
                            key={o.key}
                            type="button"
                            onClick={() => onChange([...value, o.key])}
                            className="flex w-full items-center gap-2 rounded px-2 py-1 text-left hover:bg-brand-soft"
                        >
                            <Plus className="size-3.5 text-primary" />
                            <span className="flex-1">{o.label}</span>
                            {o.field && (
                                <span className="text-[11px] text-gray-500">
                                    {t("template field")}
                                </span>
                            )}
                        </button>
                    ))}
                </div>
            </div>
        </div>
    );
}

function BulkDialog({
    open,
    ids,
    fields,
    canArchive,
    onClose,
    onDone,
}: {
    open: boolean;
    ids: number[];
    fields: Props["bulkFields"];
    canArchive: boolean;
    onClose: () => void;
    onDone: () => void;
}) {
    const [action, setAction] = useState<"field" | "archive" | "restore">(
        "field",
    );
    const [field, setField] = useState("");
    const [value, setValue] = useState<unknown>(null);
    useEffect(() => {
        if (open) {
            setAction("field");
            setField("");
            setValue(null);
        }
    }, [open]);
    const f = fields.find((x) => x.key === field);
    const submit = () =>
        router.post(
            "/assets/bulk",
            {
                ids,
                action,
                field: action === "field" ? field : null,
                value: value as never,
            },
            { preserveScroll: true, onSuccess: onDone },
        );
    return (
        <Dialog open={open} onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {t("Bulk edit (:count assets)", { count: ids.length })}
                    </DialogTitle>
                </DialogHeader>
                <div className="space-y-3 text-[13px]">
                    <select
                        value={action}
                        onChange={(e) =>
                            setAction(e.target.value as typeof action)
                        }
                        className="h-8 w-full rounded border border-gray-300 bg-white px-2 dark:border-slate-700 dark:bg-slate-900"
                    >
                        <option value="field">{t("Fill in field")}</option>
                        {canArchive && (
                            <option value="archive">{t("Archive")}</option>
                        )}
                        {canArchive && (
                            <option value="restore">{t("Unarchive")}</option>
                        )}
                    </select>
                    {action === "field" && (
                        <>
                            <select
                                value={field}
                                onChange={(e) => {
                                    setField(e.target.value);
                                    setValue(null);
                                }}
                                className="h-8 w-full rounded border border-gray-300 bg-white px-2 dark:border-slate-700 dark:bg-slate-900"
                            >
                                <option value="">{t("Choose a field…")}</option>
                                {fields.map((x) => (
                                    <option key={x.key} value={x.key}>
                                        {x.label}
                                    </option>
                                ))}
                            </select>
                            {f && (
                                <FieldControl
                                    f={f}
                                    value={value}
                                    onChange={setValue}
                                />
                            )}
                            <p className="text-[12px] text-gray-500">
                                {t(
                                    "Assets whose template does not have this field are skipped. Every change is recorded in the history.",
                                )}
                            </p>
                        </>
                    )}
                </div>
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>
                        {t("Cancel")}
                    </Button>
                    <Button
                        disabled={action === "field" && !field}
                        onClick={submit}
                    >
                        {t("Apply")}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
