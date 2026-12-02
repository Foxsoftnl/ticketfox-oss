import { useArchive, ArchivedBadge } from "@/components/archive";
import { useConfirm } from "@/components/confirm-dialog";
import { CopyText } from "@/components/copy-text";
import { Head, router, useForm, usePage } from "@inertiajs/react";
import {
    Archive,
    ArchiveRestore,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Filter,
    LayoutList,
    MapPin,
    Network,
    Pencil,
    Ticket,
    Trash2,
    UserRound,
    X,
} from "lucide-react";
import { createContext, useContext, useEffect, useMemo, useState } from "react";
import { AssetIcon } from "@/components/asset-icon";
import { AssetTree } from "@/components/assets/asset-tree";
import { COLUMN_CLASSES } from "@/components/assets/template-editor";
import type { LayoutColumns } from "@/components/assets/template-editor";
import {
    Card,
    LinkBtn,
    TemplateEditor,
} from "@/components/assets/template-editor";
import type { DesignerData } from "@/components/assets/template-editor";
import {
    InlineComplete,
    TextOptionComplete,
} from "@/components/fields/inline-complete";
import { RelationSelect } from "@/components/fields/relation-select";
import { DateInput, DateTimeInput } from "@/components/fields/time-input";
import {
    useIsActiveTab,
    useTab,
    useTabs,
    useTabSave,
    useDraft,
} from "@/components/operator/tabs";
import { RefreshButton } from "@/components/refresh-button";
import { SaveButton } from "@/components/save-button";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { useRealDirty } from "@/hooks/use-real-dirty";
import { useShortcut } from "@/hooks/use-shortcut";
import { t } from "@/lib/i18n";
import { cn } from "@/lib/utils";
import { DatasetTable, datasetKey } from "@/components/assets/dataset-table";
import type { Dataset, DatasetRow } from "@/components/assets/dataset-table";

type FieldDef = {
    key: string;
    label: string;
    type: string;
    required: boolean;
    options: string[];
};
type Assignment = {
    id: number;
    kind: "person" | "location" | "organisation";
    label: string;
    sub: string | null;
    url: string | null;
    target: { id: number; label: string };
    room: { id: number; label: string } | null;
    /** Organisatie van de toewijzing (bij een vestiging: de organisatie ervan) */
    organisation?: { id: number; label: string } | null;
    /** Persoon: uitgereikt en overeenkomst (Contractbeheer → Overeenkomsten) */
    handout?: {
        handed_out_at: string | null;
        mode: "none" | "warn" | "required";
        signed: boolean;
        agreement: { id: number; status: string } | null;
    } | null;
};
type AssetInfo = {
    id: number;
    number: string;
    summary: string | null;
    archived: boolean;
    archive_reason?: string | null;
    created_at: string;
    updated_at: string;
    assignments: Assignment[];
    related: {
        id: number;
        number: string;
        type: string | null;
        icon?: string | null;
        summary: string | null;
        /** rol van het andere middel: ouder, kind of gelijkwaardig gekoppeld */
        relation: "parent" | "child" | "related";
    }[];
    tickets: {
        id: number;
        number: string;
        subject: string;
        status: string | null;
        line: number;
        closed: boolean;
        at: string;
        iso: string;
    }[];
    /** Wijzigingen en problemen met dit middel als object */
    cases?: {
        key: string;
        url: string;
        kind: string;
        number: string;
        subject: string;
        status: string | null;
        closed: boolean;
        at: string;
        iso: string;
    }[];
    history: {
        event: string;
        field: string | null;
        old: string | null;
        new: string | null;
        /** Meldingnummers in de regel → kaart-URL */
        links?: Record<string, string>;
        user: string | null;
        at: string;
        iso: string;
    }[];
};
type Props = {
    suppliers?: { value: number; label: string }[];
    asset: AssetInfo | null;
    type: {
        id: number;
        name: string;
        icon: string;
        auto_number: boolean;
        example: string;
        layout_columns: LayoutColumns;
        layout: {
            kind:
                | "fields"
                | "general"
                | "notes"
                | "assignments"
                | "relations"
                | "history"
                | "dataset";
            column: "left" | "right";
            title: string;
            fields: FieldDef[];
            dataset_id?: number | null;
        }[];
    };
    /** Tabelblokken (datasets) op deze kaart */
    datasets?: Dataset[];
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    values: {
        number: string;
        data: Record<string, any>;
        operational: boolean;
        auto_status: boolean;
        notes: string;
    };
    designer: DesignerData | null;
    can: {
        write: boolean;
        archive: boolean;
        /** Definitief verwijderen (recht Verwijderen op de middelsoort) */
        delete?: boolean;
        designer: boolean;
        persons: boolean;
        auto_status?: boolean;
        /** Status van middelen bijhouden (Instellingen → Asset Management); uit = geen status/schakelaar */
        status?: boolean;
    };
};

const input =
    "h-7 w-full rounded border border-gray-300 bg-white px-2 text-[13px] outline-none focus:ring-[3px] focus:ring-ring/40 disabled:bg-gray-100 disabled:opacity-70 dark:border-slate-700 dark:bg-slate-900 dark:disabled:bg-slate-800";
const openUrl = (url: string) =>
    window.dispatchEvent(new CustomEvent("tf:open", { detail: url }));
export const ASSET_NAV_KEY = "tf:asset-nav";

/** Assetkaart (Algemeen met status + icoon, sjabloonblokken; rechts Toewijzingen, Relaties, Meldingen, Geschiedenis). */
/** Leveranciers voor velden van de soort "Leverancier (koppeling)". */
export const SupplierOptions = createContext<
    { value: number; label: string }[]
>([]);

export default function AssetCard(props: Props) {
    const [designing, setDesigning] = useState(false);
    // Eigen adres herladen (niet /werkplek: dat laat even het dashboard zien)
    const pageUrl = usePage().url;
    const { asset, type, designer, can } = props;
    useTab({
        title: asset
            ? asset.number
            : t("New :type", { type: type.name.toLowerCase() }),
        subtitle: designing ? t("Template") : type.name,
        icon: "asset",
    });

    if (designing && designer) {
        return (
            <div className="min-h-full bg-gray-100 dark:bg-slate-950">
                <TemplateEditor
                    data={designer}
                    canWrite={can.designer}
                    onClose={() => {
                        setDesigning(false);
                        router.visit(pageUrl, {
                            preserveState: true,
                            preserveScroll: true,
                            replace: true,
                        });
                    }}
                />
            </div>
        );
    }
    return (
        <SupplierOptions.Provider value={props.suppliers ?? []}>
            <AssetView {...props} onDesign={() => setDesigning(true)} />
        </SupplierOptions.Provider>
    );
}

function AssetView({
    asset,
    type,
    values,
    can,
    designer,
    datasets = [],
    onDesign,
}: Props & { onDesign: () => void }) {
    const isNew = !asset;
    const active = useIsActiveTab();
    const { close } = useTabs();
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const initial = { ...values, asset_type_id: type.id };
    const form = useForm(initial);
    const changes = useRealDirty(form.data, initial);
    // Niet-opgeslagen invoer bewaren bij F5 (velden met een eigen weergave niet)
    useDraft(
        form.data,
        initial,
        (c) => form.setData((v: typeof form.data) => ({ ...v, ...c })),
        Object.keys(initial).filter((k) => k.endsWith("_id")),
    );
    const [editId, setEditId] = useState(isNew && !type.auto_number);
    useTab({ dirty: changes.dirty });
    // Weergave naast Opslaan: de kaart of de boom met ouders en kinderen
    const [view, setView] = useState<"kaart" | "boom">("kaart");

    const save = (): Promise<boolean> =>
        new Promise((resolve) => {
            if (!can.write) return resolve(false);
            const opts = {
                preserveScroll: true,
                onSuccess: () => {
                    changes.markSaved();
                    setEditId(false);
                    resolve(true);
                },
                onError: () => resolve(false),
            };
            // Regels van datasets apart meesturen (staan in data onder @ds:<id>)
            form.transform((d) => ({
                ...d,
                datasets: Object.fromEntries(
                    Object.entries(d.data ?? {}).filter(([k]) =>
                        k.startsWith("@ds:"),
                    ),
                ),
            }));
            if (isNew) form.post("/assets", opts);
            else form.put(`/assets/${asset.id}`, opts);
        });
    useShortcut("ctrl+s", () => (changes.dirty || isNew) && void save(), {
        enabled: active,
    });
    useTabSave(save);

    // Vorige / volgende uit het laatst bekeken overzicht
    const nav = useMemo(() => {
        if (!asset) return { prev: null, next: null };
        try {
            const ids = JSON.parse(
                sessionStorage.getItem(ASSET_NAV_KEY) ?? "[]",
            ) as number[];
            const i = ids.indexOf(asset.id);
            return {
                prev: i > 0 ? ids[i - 1] : null,
                next: i >= 0 && i < ids.length - 1 ? ids[i + 1] : null,
            };
        } catch {
            return { prev: null, next: null };
        }
    }, [asset]);

    const setField = (key: string, v: unknown) =>
        form.setData("data", { ...form.data.data, [key]: v });
    const errorFor = (key: string) =>
        (form.errors as Record<string, string>)[`data.${key}`];

    return (
        <>
            {dialog}
            {archiveDialog}
            <Head title={asset?.number ?? t("New asset")} />
            <div className="min-h-full bg-gray-100 dark:bg-slate-950">
                {/* Kop */}
                <div className="flex flex-wrap items-center gap-3 px-6 pt-4 pb-4">
                    {asset && (
                        <div className="flex gap-1">
                            <Button
                                variant="outline"
                                size="icon"
                                disabled={!nav.prev}
                                title={t("Previous")}
                                onClick={() =>
                                    nav.prev &&
                                    router.visit(`/assets/${nav.prev}`)
                                }
                            >
                                <ChevronLeft />
                            </Button>
                            <Button
                                variant="outline"
                                size="icon"
                                disabled={!nav.next}
                                title={t("Next")}
                                onClick={() =>
                                    nav.next &&
                                    router.visit(`/assets/${nav.next}`)
                                }
                            >
                                <ChevronRight />
                            </Button>
                        </div>
                    )}
                    <h1 className="text-[26px]">
                        {asset?.number ? (
                            <CopyText
                                text={asset.number}
                                title={t("Click to copy the asset ID")}
                                className="font-bold"
                            />
                        ) : (
                            <span className="font-bold">{t("(new)")}</span>
                        )}
                        <span className="ml-3">{type.name}</span>
                    </h1>
                    {asset?.archived && (
                        <ArchivedBadge reason={asset.archive_reason} />
                    )}
                    <div className="ml-auto flex items-center gap-2">
                        {!isNew && (
                            <div className="tf-button-group">
                                {(
                                    [
                                        ["kaart", t("Card"), LayoutList],
                                        ["boom", t("Tree"), Network],
                                    ] as const
                                ).map(([v, label, Icon]) => (
                                    <Button
                                        key={v}
                                        variant="outline"
                                        title={
                                            v === "kaart"
                                                ? t("Card view")
                                                : t(
                                                      "Tree view: parents and children",
                                                  )
                                        }
                                        className={cn(
                                            view === v &&
                                                "!bg-brand-soft font-semibold !text-primary",
                                        )}
                                        onClick={() => setView(v)}
                                    >
                                        <Icon /> {label}
                                    </Button>
                                ))}
                            </div>
                        )}
                        {can.write && (
                            <SaveButton
                                dirty={changes.dirty}
                                processing={form.processing}
                                isNew={isNew}
                                onClick={() => void save()}
                            />
                        )}
                        {isNew ? (
                            <Button
                                variant="outline"
                                onClick={() => close(`/assets/nieuw`, true)}
                            >
                                <X /> {t("Cancel")}
                            </Button>
                        ) : (
                            <div className="tf-button-group">
                                <RefreshButton />
                                {designer && (
                                    <Button
                                        variant="outline"
                                        onClick={onDesign}
                                    >
                                        {t("Open design mode")}
                                    </Button>
                                )}
                                {(can.archive || can.delete) && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="outline">
                                                {t("More")} <ChevronDown />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem
                                                onSelect={() =>
                                                    asset.archived
                                                        ? router.post(
                                                              `/assets/${asset.id}/archiveren`,
                                                              {},
                                                              {
                                                                  preserveScroll: true,
                                                              },
                                                          )
                                                        : void archiveCard({
                                                              title: t(
                                                                  "Archive asset",
                                                              ),
                                                              url: `/assets/${asset.id}/archiveren`,
                                                          })
                                                }
                                            >
                                                {asset.archived ? (
                                                    <ArchiveRestore />
                                                ) : (
                                                    <Archive />
                                                )}{" "}
                                                {asset.archived
                                                    ? t("Unarchive")
                                                    : t("Archive")}
                                            </DropdownMenuItem>
                                            {can.delete && (
                                                <DropdownMenuItem
                                                    className="text-red-600 focus:text-red-700"
                                                    onSelect={async () => {
                                                        if (
                                                            !(await ask({
                                                                title: t(
                                                                    "Delete :name?",
                                                                    {
                                                                        name: asset.number,
                                                                    },
                                                                ),
                                                                message: t(
                                                                    "The asset will be permanently deleted, along with its assignments, relations and history. Tickets, changes and problems remain, but without this object. You can also archive it: then you can restore it later.",
                                                                ),
                                                                confirmLabel:
                                                                    t("Delete"),
                                                                destructive: true,
                                                            }))
                                                        )
                                                            return;
                                                        router.delete(
                                                            `/assets/${asset.id}`,
                                                            {
                                                                onSuccess: (
                                                                    p,
                                                                ) =>
                                                                    !(
                                                                        p.props as {
                                                                            flash?: {
                                                                                error?: string;
                                                                            };
                                                                        }
                                                                    ).flash
                                                                        ?.error &&
                                                                    close(
                                                                        `/assets/${asset.id}`,
                                                                        true,
                                                                    ),
                                                            },
                                                        );
                                                    }}
                                                >
                                                    <Trash2 /> {t("Delete")}
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                {view === "boom" && asset && <AssetTree assetId={asset.id} />}
                <div
                    className={cn(
                        "grid items-start gap-6 px-6 pb-6",
                        COLUMN_CLASSES[type.layout_columns ?? "equal"],
                        view === "boom" && "hidden",
                    )}
                >
                    {(type.layout_columns === "single"
                        ? (["left"] as const)
                        : (["left", "right"] as const)
                    ).map((col) => (
                        <div key={col} className="min-w-0 space-y-6">
                            {type.layout.map((item, ii) => {
                                if (
                                    type.layout_columns !== "single" &&
                                    item.column !== col
                                )
                                    return null;
                                const block = item;
                                switch (item.kind) {
                                    case "general":
                                        return (
                                            <div key={ii}>
                                                <Card title={item.title}>
                                                    <div className="flex items-center gap-4">
                                                        <div className="min-w-0 flex-1">
                                                            {editId ? (
                                                                <input
                                                                    autoFocus
                                                                    className={cn(
                                                                        input,
                                                                        "h-8 text-[16px] font-bold",
                                                                        form
                                                                            .errors
                                                                            .number &&
                                                                            "border-red-400",
                                                                    )}
                                                                    value={
                                                                        form
                                                                            .data
                                                                            .number
                                                                    }
                                                                    placeholder={
                                                                        isNew &&
                                                                        type.auto_number
                                                                            ? t(
                                                                                  "Automatic (:example)",
                                                                                  {
                                                                                      example:
                                                                                          type.example,
                                                                                  },
                                                                              )
                                                                            : t(
                                                                                  "Asset ID",
                                                                              )
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        form.setData(
                                                                            "number",
                                                                            e
                                                                                .target
                                                                                .value,
                                                                        )
                                                                    }
                                                                />
                                                            ) : (
                                                                <div className="flex items-center gap-2">
                                                                    <span
                                                                        className={cn(
                                                                            "text-[18px] font-bold",
                                                                            isNew &&
                                                                                "text-gray-400 italic",
                                                                        )}
                                                                    >
                                                                        {form
                                                                            .data
                                                                            .number ||
                                                                            (type.auto_number
                                                                                ? type.example
                                                                                : "")}
                                                                    </span>
                                                                    {can.write && (
                                                                        <button
                                                                            type="button"
                                                                            title={t(
                                                                                "Change asset ID",
                                                                            )}
                                                                            onClick={() =>
                                                                                setEditId(
                                                                                    true,
                                                                                )
                                                                            }
                                                                            className="rounded-full border border-gray-400 p-0.5 text-gray-500 hover:text-primary"
                                                                        >
                                                                            <Pencil className="size-3" />
                                                                        </button>
                                                                    )}
                                                                </div>
                                                            )}
                                                            {isNew &&
                                                                type.auto_number &&
                                                                !editId && (
                                                                    <div className="text-[12px] text-gray-500 italic">
                                                                        {t(
                                                                            "Assigned automatically on save",
                                                                        )}
                                                                    </div>
                                                                )}
                                                            {form.errors
                                                                .number && (
                                                                <p className="text-[11px] text-red-600">
                                                                    {
                                                                        form
                                                                            .errors
                                                                            .number
                                                                    }
                                                                </p>
                                                            )}
                                                            {asset?.summary && (
                                                                <div className="text-[13px] text-gray-600 dark:text-slate-400">
                                                                    {
                                                                        asset.summary
                                                                    }
                                                                </div>
                                                            )}
                                                        </div>
                                                        {can.status !==
                                                            false && (
                                                            <>
                                                                <div className="text-right">
                                                                    {can.auto_status ===
                                                                    false ? (
                                                                        <div className="text-[14px] font-semibold">
                                                                            {t(
                                                                                "Status",
                                                                            )}
                                                                        </div>
                                                                    ) : (
                                                                        <DropdownMenu>
                                                                            <DropdownMenuTrigger
                                                                                asChild
                                                                                disabled={
                                                                                    !can.write
                                                                                }
                                                                            >
                                                                                <button
                                                                                    type="button"
                                                                                    className="inline-flex items-center gap-1 text-[14px] font-semibold"
                                                                                >
                                                                                    {form
                                                                                        .data
                                                                                        .auto_status
                                                                                        ? t(
                                                                                              "Determine status automatically",
                                                                                          )
                                                                                        : t(
                                                                                              "Set status manually",
                                                                                          )}{" "}
                                                                                    <ChevronDown className="size-3.5" />
                                                                                </button>
                                                                            </DropdownMenuTrigger>
                                                                            <DropdownMenuContent align="end">
                                                                                <DropdownMenuItem
                                                                                    onSelect={() =>
                                                                                        form.setData(
                                                                                            "auto_status",
                                                                                            true,
                                                                                        )
                                                                                    }
                                                                                >
                                                                                    {t(
                                                                                        "Determine status automatically",
                                                                                    )}
                                                                                </DropdownMenuItem>
                                                                                <DropdownMenuItem
                                                                                    onSelect={() =>
                                                                                        form.setData(
                                                                                            "auto_status",
                                                                                            false,
                                                                                        )
                                                                                    }
                                                                                >
                                                                                    {t(
                                                                                        "Set status manually",
                                                                                    )}
                                                                                </DropdownMenuItem>
                                                                            </DropdownMenuContent>
                                                                        </DropdownMenu>
                                                                    )}
                                                                    <div
                                                                        className={cn(
                                                                            "text-[13px] italic",
                                                                            form
                                                                                .data
                                                                                .operational
                                                                                ? "text-gray-600 dark:text-slate-400"
                                                                                : "font-semibold text-red-700 dark:text-red-400",
                                                                        )}
                                                                    >
                                                                        {form
                                                                            .data
                                                                            .operational
                                                                            ? t(
                                                                                  "This asset is operational.",
                                                                              )
                                                                            : t(
                                                                                  "This asset is not operational.",
                                                                              )}
                                                                    </div>
                                                                </div>
                                                                <Switch
                                                                    checked={
                                                                        form
                                                                            .data
                                                                            .operational
                                                                    }
                                                                    disabled={
                                                                        !can.write ||
                                                                        (can.auto_status !==
                                                                            false &&
                                                                            form
                                                                                .data
                                                                                .auto_status)
                                                                    }
                                                                    onChange={(
                                                                        v,
                                                                    ) =>
                                                                        form.setData(
                                                                            "operational",
                                                                            v,
                                                                        )
                                                                    }
                                                                />
                                                            </>
                                                        )}
                                                        <div className="border-l border-gray-200 pl-5 dark:border-slate-700">
                                                            <AssetIcon
                                                                name={type.icon}
                                                                className="size-11 text-primary"
                                                                strokeWidth={
                                                                    1.6
                                                                }
                                                            />
                                                        </div>
                                                    </div>
                                                </Card>
                                            </div>
                                        );
                                    case "notes":
                                        return (
                                            <div key={ii}>
                                                <Card title={item.title}>
                                                    <textarea
                                                        className={cn(
                                                            input,
                                                            "h-auto py-1",
                                                        )}
                                                        rows={4}
                                                        disabled={!can.write}
                                                        value={form.data.notes}
                                                        onChange={(e) =>
                                                            form.setData(
                                                                "notes",
                                                                e.target.value,
                                                            )
                                                        }
                                                    />
                                                </Card>
                                            </div>
                                        );
                                    case "assignments":
                                        return asset ? (
                                            <Assignments
                                                key={ii}
                                                asset={asset}
                                                canWrite={can.write}
                                                canPersons={can.persons}
                                            />
                                        ) : (
                                            <Card key={ii} title={item.title}>
                                                <Empty
                                                    icon={UserRound}
                                                    text={t(
                                                        "Save the asset first; then you can assign and link it.",
                                                    )}
                                                />
                                            </Card>
                                        );
                                    case "relations":
                                        return asset ? (
                                            <Relations
                                                key={ii}
                                                asset={asset}
                                                canWrite={can.write}
                                            />
                                        ) : null;
                                    case "dataset": {
                                        const ds = datasets.find(
                                            (d) => d.id === block.dataset_id,
                                        );
                                        if (!ds) return null;
                                        const key = datasetKey(ds.id);
                                        return (
                                            <div key={ii}>
                                                <Card title={block.title}>
                                                    <DatasetTable
                                                        dataset={ds}
                                                        rows={
                                                            (form.data.data[
                                                                key
                                                            ] as DatasetRow[]) ??
                                                            []
                                                        }
                                                        disabled={!can.write}
                                                        onChange={(rows) =>
                                                            form.setData(
                                                                "data",
                                                                {
                                                                    ...form.data
                                                                        .data,
                                                                    [key]: rows,
                                                                },
                                                            )
                                                        }
                                                    />
                                                </Card>
                                            </div>
                                        );
                                    }
                                    case "history":
                                        return asset ? (
                                            <HistoryWidget
                                                key={ii}
                                                rows={asset.history}
                                                tickets={asset.tickets}
                                                cases={asset.cases}
                                            />
                                        ) : null;
                                    default:
                                        return (
                                            <div key={ii}>
                                                <Card title={block.title}>
                                                    <div className="space-y-2">
                                                        {block.fields.map(
                                                            (f) => (
                                                                <div
                                                                    key={f.key}
                                                                    className="grid items-start gap-x-3 sm:grid-cols-[40%_minmax(0,1fr)]"
                                                                >
                                                                    <label
                                                                        className={cn(
                                                                            "truncate pt-1 text-[14px]",
                                                                            errorFor(
                                                                                f.key,
                                                                            )
                                                                                ? "text-red-600"
                                                                                : "text-gray-800 dark:text-slate-200",
                                                                        )}
                                                                    >
                                                                        {
                                                                            f.label
                                                                        }
                                                                        {f.required &&
                                                                            " *"}
                                                                    </label>
                                                                    <div className="min-w-0">
                                                                        <FieldControl
                                                                            f={
                                                                                f
                                                                            }
                                                                            value={
                                                                                form
                                                                                    .data
                                                                                    .data[
                                                                                    f
                                                                                        .key
                                                                                ]
                                                                            }
                                                                            disabled={
                                                                                !can.write
                                                                            }
                                                                            invalid={
                                                                                !!errorFor(
                                                                                    f.key,
                                                                                )
                                                                            }
                                                                            onChange={(
                                                                                v,
                                                                            ) =>
                                                                                setField(
                                                                                    f.key,
                                                                                    v,
                                                                                )
                                                                            }
                                                                        />
                                                                        {errorFor(
                                                                            f.key,
                                                                        ) && (
                                                                            <p className="mt-0.5 text-[11px] text-red-600">
                                                                                {errorFor(
                                                                                    f.key,
                                                                                )}
                                                                            </p>
                                                                        )}
                                                                    </div>
                                                                </div>
                                                            ),
                                                        )}
                                                        {block.fields.length ===
                                                            0 && (
                                                            <p className="text-[13px] text-gray-500 italic">
                                                                {t(
                                                                    "No fields yet. Add them via Open design mode.",
                                                                )}
                                                            </p>
                                                        )}
                                                    </div>
                                                </Card>
                                            </div>
                                        );
                                }
                            })}
                        </div>
                    ))}
                </div>

                {asset && (
                    <footer className="border-t border-gray-200 px-6 py-2 text-center text-xs text-gray-500 dark:border-slate-800">
                        {t("Created on :created | Modified on :updated", {
                            created: asset.created_at,
                            updated: asset.updated_at,
                        })}
                    </footer>
                )}
            </div>
        </>
    );
}

function Switch({
    checked,
    disabled,
    onChange,
}: {
    checked: boolean;
    disabled?: boolean;
    onChange: (v: boolean) => void;
}) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={checked}
            disabled={disabled}
            onClick={() => onChange(!checked)}
            title={
                disabled
                    ? t('Choose "Set status manually" to change this')
                    : undefined
            }
            className={cn(
                // Niet operationeel = rood (niet grijs): in één oogopslag zien dat er iets mis is
                "relative h-7 w-14 shrink-0 rounded-full border transition-colors",
                checked
                    ? "border-gray-300 bg-gray-200 dark:border-slate-600 dark:bg-slate-700"
                    : "border-red-300 bg-red-100 dark:border-red-800 dark:bg-red-950",
                disabled && "opacity-80",
            )}
        >
            <span
                className={cn(
                    "absolute top-0.5 flex size-[22px] items-center justify-center rounded-full text-[12px] text-white transition-all",
                    checked
                        ? "left-[30px] bg-emerald-500"
                        : "left-0.5 bg-red-600",
                )}
            >
                {checked ? "✓" : "×"}
            </span>
        </button>
    );
}

function Empty({ icon: Icon, text }: { icon: typeof Ticket; text: string }) {
    return (
        <p className="flex items-center gap-3 text-[13px] text-gray-500 italic">
            <Icon className="size-6 text-gray-600 dark:text-slate-400" /> {text}
        </p>
    );
}

export function FieldControl({
    f,
    value,
    onChange,
    disabled,
    invalid,
}: {
    f: { type: string; options?: string[] };
    value: unknown;
    onChange: (v: unknown) => void;
    disabled?: boolean;
    invalid?: boolean;
}) {
    const suppliers = useContext(SupplierOptions);
    const cls = cn(
        input,
        invalid && "border-red-400 bg-red-50 dark:bg-red-950/30",
    );
    switch (f.type) {
        case "supplier": {
            const items = suppliers.map((o) => ({
                id: o.value,
                text: o.label,
                sub: null,
            }));
            return (
                <InlineComplete
                    allowEmpty
                    disabled={disabled}
                    invalid={invalid}
                    value={
                        suppliers.find((o) => o.value === Number(value))
                            ?.label ?? ""
                    }
                    source={(prefix, list) => {
                        const p = prefix.toLowerCase();
                        const hits = items.filter((o) =>
                            o.text.toLowerCase().startsWith(p),
                        );
                        return list ? (p ? hits : items) : hits.slice(0, 1);
                    }}
                    onPick={(item) => onChange(item ? item.id : null)}
                />
            );
        }
        case "textarea":
            return (
                <textarea
                    className={cn(cls, "h-auto py-1")}
                    rows={3}
                    disabled={disabled}
                    value={(value as string) ?? ""}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
        case "number":
            return (
                <input
                    type="number"
                    className={cls}
                    disabled={disabled}
                    value={
                        value === null || value === undefined
                            ? ""
                            : String(value)
                    }
                    onChange={(e) =>
                        onChange(e.target.value === "" ? null : e.target.value)
                    }
                />
            );
        case "checkbox":
            return (
                <Checkbox
                    checked={!!value}
                    disabled={disabled}
                    onCheckedChange={(v) => onChange(v === true)}
                    className="mt-1"
                />
            );
        case "date":
            return (
                <DateInput
                    value={(value as string) ?? ""}
                    disabled={disabled}
                    invalid={invalid}
                    onChange={(v) => onChange(v || null)}
                />
            );
        case "datetime":
            return (
                <DateTimeInput
                    value={(value as string) ?? ""}
                    disabled={disabled}
                    invalid={invalid}
                    onChange={(v) => onChange(v || null)}
                />
            );
        case "lookup":
            return (
                <TextOptionComplete
                    value={(value as string) ?? null}
                    options={f.options ?? []}
                    disabled={disabled}
                    invalid={invalid}
                    onChange={(v) => onChange(v)}
                />
            );
        default:
            return (
                <input
                    className={cls}
                    disabled={disabled}
                    value={(value as string) ?? ""}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
    }
}

/**
 * Toewijzingen: Locatie toewijzen / Persoon toewijzen openen een paneel ín het blok (geen venster).
 * Verbetering: een locatie kun je direct verplaatsen (potlood): vestiging/ruimte wijzigen in één stap.
 */
function Assignments({
    asset,
    canWrite,
    canPersons,
}: {
    asset: AssetInfo;
    canWrite: boolean;
    canPersons: boolean;
}) {
    // panel: nieuwe locatie / nieuwe persoon / bestaande locatie verplaatsen.
    // Locatie = organisatie → vestiging → locatie; alleen organisatie of organisatie + vestiging mag ook.
    const [panel, setPanel] = useState<{
        kind: "location" | "person";
        move?: Assignment;
    } | null>(null);
    const [org, setOrg] = useState<{ id: number; label: string } | null>(null);
    const [selected, setSelected] = useState<number | null>(null);
    const { ask: askHandout, dialog: handoutDialog } = useConfirm();
    /** Uitreiken: bij "Waarschuwen" zonder handtekening eerst een vraag in het tabblad */
    const handOut = async (a: Assignment) => {
        const h = a.handout;
        let confirmed = false;
        if (h && !h.signed && h.mode === "warn") {
            if (
                !(await askHandout({
                    title: t("Agreement not yet signed"),
                    message: t(
                        ":name has not yet signed the agreement for this asset. Hand out anyway?",
                        { name: a.label },
                    ),
                    confirmLabel: t("Hand out anyway"),
                }))
            )
                return;
            confirmed = true;
        }
        router.post(
            `/assets/${asset.id}/toewijzingen/${a.id}/uitreiken`,
            confirmed ? { bevestigd: 1 } : {},
            {
                preserveScroll: true,
                onError: (e) =>
                    e.handout &&
                    void askHandout({
                        title: t("Hand-out failed"),
                        message: e.handout,
                        notice: true,
                    }),
            },
        );
    };
    const [pick, setPick] = useState<{ id: number; label: string } | null>(
        null,
    );
    const [room, setRoom] = useState<{ id: number; label: string } | null>(
        null,
    );
    useEffect(() => {
        const m = panel?.move;
        setOrg(m?.organisation ?? null);
        setPick(m && m.kind === "location" ? m.target : null);
        setRoom(m?.room ?? null);
    }, [panel]);
    const canSubmit = panel?.kind === "person" ? !!pick : !!(org || pick);
    const submit = () => {
        if (!panel || !canSubmit) return;
        const done = { preserveScroll: true, onSuccess: () => setPanel(null) };
        if (panel.move)
            router.put(
                `/assets/${asset.id}/toewijzingen/${panel.move.id}`,
                {
                    id: pick?.id ?? null,
                    organisation_id: org?.id ?? null,
                    room_id: pick ? (room?.id ?? null) : null,
                },
                done,
            );
        else if (panel.kind === "person")
            router.post(
                `/assets/${asset.id}/toewijzen`,
                { kind: "person", id: pick!.id },
                done,
            );
        else
            // Met vestiging: vestiging (+ locatie); zonder: alleen de organisatie
            router.post(
                `/assets/${asset.id}/toewijzen`,
                pick
                    ? {
                          kind: "location",
                          id: pick.id,
                          room_id: room?.id ?? null,
                      }
                    : { kind: "organisation", id: org!.id },
                done,
            );
    };
    const persons = asset.assignments.filter((a) => a.kind === "person");
    // Organisatie, vestiging en locatie samen onder "Locaties"
    const locations = asset.assignments.filter((a) => a.kind !== "person");

    const group = (title: string, list: Assignment[], Icon: typeof MapPin) =>
        list.length > 0 && (
            <div className="mb-3 last:mb-0">
                <div className="mb-1.5 text-[14px] font-semibold">
                    {title} ({list.length})
                </div>
                <ul className="space-y-1.5">
                    {list.map((a) => (
                        <li
                            key={a.id}
                            onClick={() =>
                                canWrite &&
                                setSelected(selected === a.id ? null : a.id)
                            }
                            className={cn(
                                "group flex cursor-pointer items-start gap-2.5 rounded px-1.5 py-1",
                                selected === a.id
                                    ? "bg-brand-soft ring-1 ring-primary"
                                    : "hover:bg-gray-50 dark:hover:bg-slate-800/60",
                            )}
                        >
                            <Icon className="mt-0.5 size-5 shrink-0 text-primary" />
                            <div className="min-w-0 flex-1">
                                <button
                                    type="button"
                                    className="text-[14px] font-semibold text-primary hover:underline"
                                    onClick={(e) => {
                                        e.stopPropagation();
                                        if (a.url) openUrl(a.url);
                                    }}
                                >
                                    {a.label}
                                </button>
                                {a.sub && (
                                    <div className="text-[12px] text-gray-500">
                                        {a.sub}
                                    </div>
                                )}
                                {a.handout && (
                                    <div className="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[12px]">
                                        <span className="text-gray-600 dark:text-slate-400">
                                            {a.handout.handed_out_at
                                                ? t("Handed out on :date", {
                                                      date: a.handout
                                                          .handed_out_at,
                                                  })
                                                : t("Not yet handed out")}
                                        </span>
                                        {a.handout.agreement && (
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    openUrl(
                                                        `/overeenkomsten/${a.handout!.agreement!.id}`,
                                                    );
                                                }}
                                                className="text-primary hover:underline"
                                            >
                                                {t("Agreement: :status", {
                                                    status: a.handout.agreement
                                                        .status,
                                                })}
                                            </button>
                                        )}
                                        {a.handout.mode !== "none" &&
                                            !a.handout.signed && (
                                                <span className="font-medium text-amber-700 dark:text-amber-400">
                                                    {t(
                                                        "Agreement not yet signed",
                                                    )}
                                                </span>
                                            )}
                                        {canWrite &&
                                            (a.handout.handed_out_at ? (
                                                <button
                                                    type="button"
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        router.post(
                                                            `/assets/${asset.id}/toewijzingen/${a.id}/innemen`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }}
                                                    className="text-primary hover:underline"
                                                >
                                                    {t("Take back")}
                                                </button>
                                            ) : (
                                                <button
                                                    type="button"
                                                    disabled={
                                                        a.handout.mode ===
                                                            "required" &&
                                                        !a.handout.signed
                                                    }
                                                    title={
                                                        a.handout.mode ===
                                                            "required" &&
                                                        !a.handout.signed
                                                            ? t(
                                                                  "Can only be handed out once the agreement is signed",
                                                              )
                                                            : undefined
                                                    }
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        void handOut(a);
                                                    }}
                                                    className="text-primary hover:underline disabled:text-gray-400 disabled:no-underline"
                                                >
                                                    {t("Hand out")}
                                                </button>
                                            ))}
                                    </div>
                                )}
                            </div>
                            {canWrite && a.kind !== "person" && (
                                <button
                                    type="button"
                                    title={t(
                                        "Move (change organisation, site or location)",
                                    )}
                                    onClick={(e) => {
                                        e.stopPropagation();
                                        setPanel({ kind: "location", move: a });
                                    }}
                                    className="rounded p-1 text-gray-400 opacity-0 group-hover:opacity-100 hover:text-primary"
                                >
                                    <Pencil className="size-3.5" />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            </div>
        );

    return (
        <section className="rounded-sm bg-white shadow-[0_1px_3px_rgba(0,0,0,0.12)] dark:bg-slate-900 dark:shadow-none dark:ring-1 dark:ring-slate-700">
            {handoutDialog}
            <header className="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-200 px-5 py-2.5 dark:border-slate-700">
                <h2 className="text-[14px] font-bold">{t("Assignments")}</h2>
                {canWrite && (
                    <div className="flex flex-wrap items-center gap-x-4 border-l border-gray-300 pl-4 text-[13px] dark:border-slate-600">
                        <TabLink
                            active={panel?.kind === "location" && !panel.move}
                            onClick={() => setPanel({ kind: "location" })}
                        >
                            {t("Assign location")}
                        </TabLink>
                        {canPersons && (
                            <TabLink
                                active={panel?.kind === "person"}
                                onClick={() => setPanel({ kind: "person" })}
                            >
                                {t("Assign person")}
                            </TabLink>
                        )}
                        <LinkBtn
                            disabled={!selected}
                            onClick={() =>
                                selected &&
                                router.delete(
                                    `/assets/${asset.id}/toewijzingen/${selected}`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => setSelected(null),
                                    },
                                )
                            }
                        >
                            {t("Remove link")}
                        </LinkBtn>
                    </div>
                )}
            </header>

            {/* Paneel in het blok */}
            {panel && (
                <div className="border-b border-gray-200 bg-gray-50 px-5 py-3 text-[13px] dark:border-slate-700 dark:bg-slate-800/60">
                    {panel.move && (
                        <div className="mb-2 font-semibold">
                            {t("Move: :name", {
                                name: panel.move.sub
                                    ? `${panel.move.target.label} – ${panel.move.room ?? ""}`
                                    : panel.move.label,
                            })}
                        </div>
                    )}
                    <div className="space-y-2">
                        {panel.kind === "person" ? (
                            <div className="grid items-center gap-x-3 sm:grid-cols-[40%_minmax(0,1fr)]">
                                <span>{t("Person *")}</span>
                                <RelationSelect
                                    autoFocus
                                    resource="personen"
                                    value={pick}
                                    placeholder={t("Search by name or number…")}
                                    onChange={(o) =>
                                        setPick(
                                            o
                                                ? { id: o.id, label: o.label }
                                                : null,
                                        )
                                    }
                                />
                            </div>
                        ) : (
                            <>
                                <div className="grid items-center gap-x-3 sm:grid-cols-[40%_minmax(0,1fr)]">
                                    <span>{t("Organisation")}</span>
                                    <RelationSelect
                                        autoFocus
                                        resource="organisaties"
                                        value={org}
                                        placeholder={t(
                                            "Search for an organisation…",
                                        )}
                                        onChange={(o) => {
                                            setOrg(
                                                o
                                                    ? {
                                                          id: o.id,
                                                          label: o.label,
                                                      }
                                                    : null,
                                            );
                                            // Andere organisatie: vestiging en locatie opnieuw kiezen
                                            setPick(null);
                                            setRoom(null);
                                        }}
                                    />
                                </div>
                                <div className="grid items-center gap-x-3 sm:grid-cols-[40%_minmax(0,1fr)]">
                                    <span>{t("Site")}</span>
                                    <RelationSelect
                                        resource="vestigingen"
                                        value={pick}
                                        where={{ organisation_id: org?.id }}
                                        placeholder={
                                            org
                                                ? t("Optional")
                                                : t("Search for a site…")
                                        }
                                        onChange={(o) => {
                                            setPick(
                                                o
                                                    ? {
                                                          id: o.id,
                                                          label: o.label,
                                                      }
                                                    : null,
                                            );
                                            setRoom(null);
                                        }}
                                    />
                                </div>
                                <div className="grid items-center gap-x-3 sm:grid-cols-[40%_minmax(0,1fr)]">
                                    <span>{t("Location")}</span>
                                    <RelationSelect
                                        resource="locaties"
                                        value={room}
                                        where={{ location_id: pick?.id }}
                                        disabled={!pick}
                                        placeholder={
                                            pick
                                                ? t("Optional, e.g. A2.05")
                                                : t("Choose a site first")
                                        }
                                        onChange={(o) =>
                                            setRoom(
                                                o
                                                    ? {
                                                          id: o.id,
                                                          label: o.label,
                                                      }
                                                    : null,
                                            )
                                        }
                                    />
                                </div>
                            </>
                        )}
                    </div>
                    <div className="mt-3 flex justify-end gap-2">
                        <Button
                            size="sm"
                            disabled={!canSubmit}
                            onClick={submit}
                        >
                            {panel.move ? t("Move") : t("Assign")}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setPanel(null)}
                        >
                            {t("Close")}
                        </Button>
                    </div>
                </div>
            )}

            <div className="px-5 py-4">
                {asset.assignments.length === 0 ? (
                    <Empty
                        icon={UserRound}
                        text={t("This asset is not assigned.")}
                    />
                ) : (
                    // Alleen kolommen met inhoud, links uitgelijnd (een lege locatiekolom duwde personen naar rechts)
                    <div
                        className={cn(
                            "grid gap-x-6 gap-y-3",
                            locations.length > 0 &&
                                persons.length > 0 &&
                                "sm:grid-cols-2",
                        )}
                    >
                        {locations.length > 0 && (
                            <div>
                                {group(t("Locations"), locations, MapPin)}
                            </div>
                        )}
                        {persons.length > 0 && (
                            <div>{group(t("Persons"), persons, UserRound)}</div>
                        )}
                    </div>
                )}
            </div>
        </section>
    );
}

function TabLink({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                "rounded px-1.5 py-0.5 text-primary hover:underline",
                active && "ring-1 ring-primary",
            )}
        >
            {children}
        </button>
    );
}

const RELATION_GROUPS = () =>
    [
        ["parent", t("Assets as parent")],
        ["child", t("Assets as child")],
        ["related", t("Linked assets")],
    ] as const;

/**
 * Relaties: middelen als ouder, als kind en gelijkwaardig gekoppeld; Middelen koppelen (soort kiezen,
 * meerdere middelen zoeken en aanvinken) en ontkoppelen van de aangevinkte middelen.
 */
function Relations({
    asset,
    canWrite,
}: {
    asset: AssetInfo;
    canWrite: boolean;
}) {
    const [adding, setAdding] = useState(false);
    const [selected, setSelected] = useState<number[]>([]);
    const [kind, setKind] = useState<"child" | "parent" | "related">("child");
    const [picked, setPicked] = useState<{ id: number; label: string }[]>([]);
    const [error, setError] = useState<string | null>(null);
    const post = (
        data: { ids: number[]; kind?: string; unlink?: boolean },
        done: () => void,
    ) =>
        router.post(`/assets/${asset.id}/relaties`, data, {
            preserveScroll: true,
            onSuccess: done,
            onError: (e) =>
                setError(Object.values(e)[0] ?? t("That did not work.")),
        });
    const openDialog = () => {
        setPicked([]);
        setKind("child");
        setError(null);
        setAdding(true);
    };
    const toggle = (id: number) =>
        setSelected((s) =>
            s.includes(id) ? s.filter((x) => x !== id) : [...s, id],
        );
    return (
        <Card title={t("Relations")}>
            <div className="-mx-5 -mt-4 mb-3 flex items-center gap-2 bg-gray-100 px-5 py-2.5 dark:bg-slate-800">
                <span className="flex-1 text-[14px] font-semibold">
                    {t("Assets (:count)", { count: asset.related.length })}
                </span>
                {canWrite && (
                    <>
                        <Button size="sm" onClick={openDialog}>
                            {t("Link assets")}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={!selected.length}
                            onClick={() =>
                                post({ ids: selected, unlink: true }, () =>
                                    setSelected([]),
                                )
                            }
                        >
                            {t("Unlink assets")}
                            {selected.length > 0 && ` (${selected.length})`}
                        </Button>
                    </>
                )}
            </div>
            {asset.related.length === 0 ? (
                <Empty icon={Ticket} text={t("No assets are linked.")} />
            ) : (
                <div className="space-y-3 text-[13px]">
                    {RELATION_GROUPS().map(([rel, title]) => {
                        const list = asset.related.filter(
                            (r) => r.relation === rel,
                        );
                        if (!list.length) return null;
                        return (
                            <div key={rel}>
                                <div className="mb-1 text-[12px] font-semibold text-gray-500 uppercase">
                                    {title} ({list.length})
                                </div>
                                <ul className="space-y-0.5">
                                    {list.map((r) => (
                                        <li
                                            key={r.id}
                                            className={cn(
                                                "flex items-center gap-2 rounded px-1.5 py-1",
                                                selected.includes(r.id)
                                                    ? "bg-brand-soft"
                                                    : "hover:bg-gray-50 dark:hover:bg-slate-800/60",
                                            )}
                                        >
                                            {canWrite && (
                                                <Checkbox
                                                    checked={selected.includes(
                                                        r.id,
                                                    )}
                                                    onCheckedChange={() =>
                                                        toggle(r.id)
                                                    }
                                                />
                                            )}
                                            <AssetIcon
                                                name={r.icon ?? null}
                                                className="size-4 shrink-0 text-gray-500"
                                            />
                                            <button
                                                type="button"
                                                className="font-medium text-primary hover:underline"
                                                onClick={() =>
                                                    openUrl(`/assets/${r.id}`)
                                                }
                                            >
                                                {r.number}
                                            </button>
                                            <span className="min-w-0 flex-1 truncate text-gray-600 dark:text-slate-400">
                                                {r.type}
                                                {r.summary && ` · ${r.summary}`}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        );
                    })}
                </div>
            )}
            <Dialog open={adding} onOpenChange={setAdding}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{t("Link assets")}</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-3 text-[13px]">
                        <div className="space-y-1">
                            <div className="font-semibold">
                                {t("How to link to :number?", {
                                    number: asset.number,
                                })}
                            </div>
                            {(
                                [
                                    [
                                        "child",
                                        t(
                                            "As child (sits under this asset, e.g. monitor on PC)",
                                        ),
                                    ],
                                    [
                                        "parent",
                                        t(
                                            "As parent (this asset sits under it, e.g. server in rack)",
                                        ),
                                    ],
                                    [
                                        "related",
                                        t(
                                            "Simply linked (equal, without direction)",
                                        ),
                                    ],
                                ] as const
                            ).map(([v, label]) => (
                                <label
                                    key={v}
                                    className="flex items-center gap-2"
                                >
                                    <input
                                        type="radio"
                                        checked={kind === v}
                                        onChange={() => setKind(v)}
                                    />
                                    {label}
                                </label>
                            ))}
                        </div>
                        <AssetSelect
                            exclude={[
                                asset.id,
                                ...asset.related.map((r) => r.id),
                                ...picked.map((p) => p.id),
                            ]}
                            onPick={(id, label) =>
                                setPicked((p) =>
                                    p.some((x) => x.id === id)
                                        ? p
                                        : [...p, { id, label }],
                                )
                            }
                        />
                        {picked.length > 0 && (
                            <div className="flex flex-wrap gap-1.5">
                                {picked.map((p) => (
                                    <span
                                        key={p.id}
                                        className="inline-flex items-center gap-1 rounded-full bg-brand-soft px-2 py-0.5"
                                    >
                                        {p.label}
                                        <button
                                            type="button"
                                            title={t("Remove")}
                                            onClick={() =>
                                                setPicked((x) =>
                                                    x.filter(
                                                        (y) => y.id !== p.id,
                                                    ),
                                                )
                                            }
                                        >
                                            <X className="size-3" />
                                        </button>
                                    </span>
                                ))}
                            </div>
                        )}
                        {error && <p className="text-red-600">{error}</p>}
                    </div>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setAdding(false)}
                        >
                            {t("Cancel")}
                        </Button>
                        <Button
                            disabled={!picked.length}
                            onClick={() =>
                                post(
                                    { ids: picked.map((p) => p.id), kind },
                                    () => setAdding(false),
                                )
                            }
                        >
                            {t("Link selection (:count)", {
                                count: picked.length,
                            })}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </Card>
    );
}

/** Zoeken in middelen (op middel-ID of samenvatting), met ↑↓ + Enter. */
export function AssetSelect({
    exclude = [],
    onPick,
    placeholder,
}: {
    exclude?: number[];
    onPick: (id: number, label: string) => void;
    placeholder?: string;
}) {
    const [q, setQ] = useState("");
    const [items, setItems] = useState<
        { id: number; label: string; sub: string }[]
    >([]);
    const [hi, setHi] = useState(0);
    useEffect(() => {
        const timer = setTimeout(async () => {
            const r = await fetch(`/assets/zoeken?q=${encodeURIComponent(q)}`, {
                headers: { Accept: "application/json" },
                credentials: "same-origin",
            });
            setItems(
                r.ok
                    ? ((await r.json()) as typeof items).filter(
                          (i) => !exclude.includes(i.id),
                      )
                    : [],
            );
            setHi(0);
        }, 150);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);
    return (
        <div>
            <input
                autoFocus
                className={input}
                value={q}
                placeholder={placeholder ?? t("Search for an asset…")}
                onChange={(e) => setQ(e.target.value)}
                onKeyDown={(e) => {
                    if (e.key === "ArrowDown")
                        setHi((h) => Math.min(h + 1, items.length - 1));
                    if (e.key === "ArrowUp") setHi((h) => Math.max(h - 1, 0));
                    if (e.key === "Enter" && items[hi])
                        onPick(items[hi].id, items[hi].label);
                }}
            />
            <ul className="mt-2 max-h-72 overflow-auto rounded border border-gray-200 dark:border-slate-700">
                {items.map((i, idx) => (
                    <li key={i.id}>
                        <button
                            type="button"
                            onMouseEnter={() => setHi(idx)}
                            onClick={() => onPick(i.id, i.label)}
                            className={cn(
                                "flex w-full items-baseline gap-2 px-3 py-1.5 text-left text-[13px]",
                                idx === hi && "bg-brand-soft",
                            )}
                        >
                            <span className="font-medium">{i.label}</span>
                            <span className="truncate text-[12px] text-gray-500">
                                {i.sub}
                            </span>
                        </button>
                    </li>
                ))}
                {items.length === 0 && (
                    <li className="px-3 py-3 text-[13px] text-gray-500 italic">
                        {t("No assets found.")}
                    </li>
                )}
            </ul>
        </div>
    );
}

/**
 * Geschiedenis: "Huidige gebeurtenissen" = meldingen die nu open staan;
 * "Oude gebeurtenissen" = al het andere (afgeronde meldingen, wijzigingen, toewijzingen, relaties), nieuwste eerst.
 */
/** Tekst met aanklikbare meldingnummers (themakleur), bv. "Niet operationeel door melding 26 11 25 013". */
function withLinks(text: string | null, links?: Record<string, string>) {
    if (!text || !links || !Object.keys(links).length) return text;
    const keys = Object.keys(links).sort((a, b) => b.length - a.length);
    const parts = text.split(
        new RegExp(
            `(${keys.map((k) => k.replace(/[.*+?^${}()|[\]\\]/g, "\\$&")).join("|")})`,
        ),
    );
    return parts.map((p, i) =>
        links[p] ? (
            <button
                key={i}
                type="button"
                className="font-medium text-primary tabular-nums hover:underline"
                onClick={() => openUrl(links[p])}
            >
                {p}
            </button>
        ) : (
            p
        ),
    );
}

function HistoryWidget({
    rows,
    tickets,
    cases = [],
}: {
    rows: AssetInfo["history"];
    tickets: AssetInfo["tickets"];
    cases?: NonNullable<AssetInfo["cases"]>;
}) {
    const [mode, setMode] = useState<"current" | "old">("current");
    const [filter, setFilter] = useState<
        "all" | "tickets" | "cases" | "changed" | "assign" | "relation"
    >("all");
    const LABEL: Record<string, string> = {
        created: t("Created"),
        changed: t("Modified"),
        archived: t("Archived"),
        unarchived: t("Unarchived"),
        assigned: t("Assigned"),
        unassigned: t("Assignment removed"),
        handed_out: t("Handed out"),
        returned: t("Taken back"),
        moved: t("Moved"),
        related: t("Asset linked"),
        unrelated: t("Asset unlinked"),
        ticket: t("Ticket linked"),
        mail: t("Email"),
        imported: t("Imported"),
    };
    const caseEv = (c: NonNullable<AssetInfo["cases"]>[number]): Ev => ({
        key: c.key,
        iso: c.iso,
        at: c.at,
        user: null,
        kind: "cases",
        node: (
            <span className="flex min-w-0 items-center gap-2">
                <span className="text-[12px] text-gray-500">{c.kind}</span>
                <button
                    type="button"
                    className="font-medium text-primary tabular-nums hover:underline"
                    onClick={() => openUrl(c.url)}
                >
                    {c.number}
                </button>
                <span className="min-w-0 flex-1 truncate">{c.subject}</span>
                <span className="text-[12px] text-gray-500">{c.status}</span>
            </span>
        ),
    });
    const open = tickets.filter((tk) => !tk.closed);
    const openCases = cases.filter((c) => !c.closed);
    type Ev = {
        key: string;
        iso: string;
        at: string;
        user: string | null;
        node: React.ReactNode;
        kind: string;
    };
    const ticketEv = (tk: AssetInfo["tickets"][number]): Ev => ({
        key: `t${tk.id}`,
        iso: tk.iso,
        at: tk.at,
        user: null,
        kind: "tickets",
        node: (
            <span className="flex min-w-0 items-center gap-2">
                <button
                    type="button"
                    className="font-medium text-primary tabular-nums hover:underline"
                    onClick={() => openUrl(`/meldingen/${tk.id}`)}
                >
                    {tk.number}
                </button>
                <span className="min-w-0 flex-1 truncate">{tk.subject}</span>
                <span className="text-[12px] text-gray-500">{tk.status}</span>
            </span>
        ),
    });
    const old: Ev[] = [
        ...tickets.filter((tk) => tk.closed).map(ticketEv),
        ...cases.filter((c) => c.closed).map(caseEv),
        ...rows
            .filter((h) => h.event !== "ticket")
            .map((h, i) => ({
                key: `h${i}`,
                iso: h.iso,
                at: h.at,
                user: h.user ?? t("System"),
                kind: [
                    "created",
                    "changed",
                    "archived",
                    "unarchived",
                    "imported",
                ].includes(h.event)
                    ? "changed"
                    : h.event.includes("related")
                      ? "relation"
                      : "assign",
                node:
                    ["archived", "unarchived"].includes(h.event) ||
                    h.field === "Archief" ? (
                        // Archiveren is geen wijziging: "Gearchiveerd (Defect)" / "Gedearchiveerd" (ook oude regels)
                        <span>
                            <b>
                                {h.field === "Archief" ? h.new : LABEL[h.event]}
                            </b>
                            {h.event === "archived" && h.new && ` (${h.new})`}
                        </span>
                    ) : (
                        <span>
                            <b>{LABEL[h.event] ?? h.event}</b>
                            {h.field && `: ${h.field}`}
                            {(h.old || h.new) && (
                                <span className="text-gray-600 dark:text-slate-400">
                                    {" "}
                                    {h.old && <s>{h.old}</s>}{" "}
                                    {h.old && h.new && "→"}{" "}
                                    {withLinks(h.new, h.links)}
                                </span>
                            )}
                        </span>
                    ),
            })),
    ]
        .filter((e) => filter === "all" || e.kind === filter)
        .sort((a, b) => b.iso.localeCompare(a.iso));
    const list =
        mode === "current"
            ? [...open.map(ticketEv), ...openCases.map(caseEv)]
                  .filter((e) => filter === "all" || e.kind === filter)
                  .sort((a, b) => b.iso.localeCompare(a.iso))
            : old;
    const openCount = open.length + openCases.length;

    return (
        <Card
            title={t("History")}
            actions={
                <label className="inline-flex items-center gap-1 text-gray-700 dark:text-slate-300">
                    <Filter className="size-3.5" />
                    <select
                        value={filter}
                        onChange={(e) =>
                            setFilter(e.target.value as typeof filter)
                        }
                        className="bg-transparent text-[13px] outline-none"
                    >
                        <option value="all">{t("All")}</option>
                        <option value="tickets">{t("Tickets")}</option>
                        <option value="cases">
                            {t("Changes and problems")}
                        </option>
                        <option value="changed">
                            {t("Card modifications")}
                        </option>
                        <option value="assign">{t("Assignments")}</option>
                        <option value="relation">{t("Relations")}</option>
                    </select>
                </label>
            }
        >
            <div className="mb-3 flex justify-center">
                <div className="inline-flex overflow-hidden rounded-md border border-gray-300 text-[13px] dark:border-slate-600">
                    {(
                        [
                            ["old", t("Past events")],
                            [
                                "current",
                                openCount
                                    ? t("Current events (:count)", {
                                          count: openCount,
                                      })
                                    : t("Current events"),
                            ],
                        ] as const
                    ).map(([k, l]) => (
                        <button
                            key={k}
                            type="button"
                            onClick={() => setMode(k)}
                            className={cn(
                                "px-3 py-1.5",
                                mode === k
                                    ? "bg-gray-200 font-semibold dark:bg-slate-700"
                                    : "bg-white hover:bg-gray-50 dark:bg-slate-900",
                            )}
                        >
                            {l}
                        </button>
                    ))}
                </div>
            </div>
            <div className="mb-2 text-[14px] font-semibold">
                {mode === "current" ? t("Current events") : t("Past events")}
            </div>
            {list.length === 0 ? (
                <Empty
                    icon={Filter}
                    text={
                        mode === "current"
                            ? t(
                                  "There are no open tickets, changes or problems for this asset.",
                              )
                            : t("No events have been recorded for this asset.")
                    }
                />
            ) : (
                <ol className="max-h-96 space-y-2 overflow-auto text-[13px]">
                    {list.map((e) => (
                        <li
                            key={e.key}
                            className="border-l-2 border-gray-200 pl-3 dark:border-slate-700"
                        >
                            <div className="text-[12px] text-gray-500">
                                {e.at}
                                {e.user && ` · ${e.user}`}
                            </div>
                            <div>{e.node}</div>
                        </li>
                    ))}
                </ol>
            )}
        </Card>
    );
}
