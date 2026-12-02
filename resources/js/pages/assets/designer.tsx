import { useArchive } from "@/components/archive";
import { useConfirm } from "@/components/confirm-dialog";
import { Head, router } from "@inertiajs/react";
import { Archive, ChevronRight, Plus, RotateCcw, Trash2 } from "lucide-react";
import { useState, useRef } from "react";
import { AssetIcon } from "@/components/asset-icon";
import { TemplateEditor } from "@/components/assets/template-editor";
import { TemplateTransfer } from "@/components/assets/template-transfer";
import { Checkbox } from "@/components/ui/checkbox";
import { UnsavedDialog } from "@/components/unsaved-dialog";
import type { DesignerData } from "@/components/assets/template-editor";
import { useTab } from "@/components/operator/tabs";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { t } from "@/lib/i18n";
import { cn } from "@/lib/utils";

type Props = {
    types: {
        id: number;
        name: string;
        icon: string;
        count: number;
        archived: boolean;
    }[];
    designer: DesignerData | null;
    canWrite: boolean;
};

/** Sjabloondesigner: links de middelsoorten, rechts de ontwerpmodus (zoals op de assetkaart). */
export default function AssetDesigner({ types, designer, canWrite }: Props) {
    useTab({
        title: t("Template designer"),
        subtitle: designer?.type.name ?? "Asset Management",
        icon: "asset",
    });
    const [newType, setNewType] = useState(false);
    // Gearchiveerde middelsoorten apart onderaan (ingeklapt, tenzij je er één open hebt)
    const active = types.filter((ty) => !ty.archived);
    const archivedTypes = types.filter((ty) => ty.archived);
    const [showArchived, setShowArchived] = useState(
        () => !!types.find((ty) => ty.id === designer?.type.id)?.archived,
    );
    // Andere middelsoort kiezen met onopgeslagen wijzigingen → eerst vragen
    const [dirty, setDirty] = useState(false);
    const [switchTo, setSwitchTo] = useState<number | null>(null);
    const saveRef = useRef<(() => Promise<boolean>) | null>(null);
    const [name, setName] = useState("");
    const create = () =>
        name.trim() &&
        router.post(
            "/assets/sjablonen",
            { name: name.trim() },
            {
                onSuccess: () => {
                    setName("");
                    setNewType(false);
                },
            },
        );

    return (
        <>
            <Head title={t("Template designer")} />
            <div className="flex min-h-full">
                <aside className="w-60 shrink-0 border-r border-gray-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <div className="flex items-center px-4 pt-4 pb-2">
                        <span className="font-bold">{t("Asset types")}</span>
                        <span className="ml-auto flex items-center">
                            <TemplateTransfer
                                types={types}
                                canWrite={canWrite}
                            />
                        </span>
                        {canWrite && (
                            <button
                                type="button"
                                title={t("New asset type")}
                                onClick={() => setNewType(true)}
                                className="rounded p-1 text-primary hover:bg-brand-soft"
                            >
                                <Plus className="size-4" />
                            </button>
                        )}
                    </div>
                    <nav className="pb-4 text-[13px]">
                        {active.map((ty) => (
                            <button
                                key={ty.id}
                                type="button"
                                onClick={() =>
                                    ty.id !== designer?.type.id &&
                                    (dirty
                                        ? setSwitchTo(ty.id)
                                        : router.visit(
                                              `/assets/sjablonen/${ty.id}`,
                                              { preserveScroll: true },
                                          ))
                                }
                                className={cn(
                                    "flex w-full items-center gap-2 px-4 py-1.5 text-left",
                                    ty.id === designer?.type.id
                                        ? "bg-brand-soft font-semibold text-primary"
                                        : "hover:bg-gray-50 dark:hover:bg-slate-800",
                                    ty.archived && "text-gray-400",
                                )}
                            >
                                <AssetIcon
                                    name={ty.icon}
                                    className="size-4 shrink-0"
                                />
                                <span className="flex-1 truncate">
                                    {ty.name}
                                </span>
                                <span className="text-[11px] text-gray-500 tabular-nums">
                                    {ty.count}
                                </span>
                            </button>
                        ))}
                        {archivedTypes.length > 0 && (
                            <div className="mt-3 border-t border-gray-200 pt-2 dark:border-slate-700">
                                <button
                                    type="button"
                                    onClick={() => setShowArchived((v) => !v)}
                                    className="flex w-full items-center gap-1 px-4 py-1 text-left text-[12px] font-medium text-gray-500 hover:text-gray-800 dark:hover:text-slate-200"
                                >
                                    <ChevronRight
                                        className={cn(
                                            "size-3.5 transition",
                                            showArchived && "rotate-90",
                                        )}
                                    />
                                    {t("Archived (:count)", {
                                        count: archivedTypes.length,
                                    })}
                                </button>
                                {showArchived &&
                                    archivedTypes.map((ty) => (
                                        <button
                                            key={ty.id}
                                            type="button"
                                            onClick={() =>
                                                ty.id !== designer?.type.id &&
                                                (dirty
                                                    ? setSwitchTo(ty.id)
                                                    : router.visit(
                                                          `/assets/sjablonen/${ty.id}`,
                                                          {
                                                              preserveScroll: true,
                                                          },
                                                      ))
                                            }
                                            className={cn(
                                                "flex w-full items-center gap-2 px-4 py-1.5 text-left",
                                                ty.id === designer?.type.id
                                                    ? "bg-brand-soft font-semibold text-primary"
                                                    : "hover:bg-gray-50 dark:hover:bg-slate-800",
                                                ty.archived && "text-gray-400",
                                            )}
                                        >
                                            <AssetIcon
                                                name={ty.icon}
                                                className="size-4 shrink-0"
                                            />
                                            <span className="flex-1 truncate">
                                                {ty.name}
                                            </span>
                                            <span className="text-[11px] text-gray-500 tabular-nums">
                                                {ty.count}
                                            </span>
                                        </button>
                                    ))}
                            </div>
                        )}
                    </nav>
                </aside>
                <div className="min-w-0 flex-1 bg-gray-100 dark:bg-slate-950">
                    {designer && canWrite && (
                        <TypeArchiveBar
                            id={designer.type.id}
                            name={designer.type.name}
                            count={
                                types.find((ty) => ty.id === designer.type.id)
                                    ?.count ?? 0
                            }
                            archived={
                                !!types.find((ty) => ty.id === designer.type.id)
                                    ?.archived
                            }
                        />
                    )}
                    {designer ? (
                        <TemplateEditor
                            key={designer.type.id}
                            data={designer}
                            canWrite={canWrite}
                            onDirtyChange={setDirty}
                            saveRef={saveRef}
                        />
                    ) : (
                        <p className="p-6 text-gray-500">
                            {t("Create an asset type first.")}
                        </p>
                    )}
                </div>
            </div>
            <Dialog open={newType} onOpenChange={setNewType}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{t("New asset type")}</DialogTitle>
                    </DialogHeader>
                    <input
                        autoFocus
                        className="h-9 w-full rounded-md border border-gray-300 px-3 text-[14px] dark:border-slate-700 dark:bg-slate-900"
                        value={name}
                        onChange={(e) => setName(e.target.value)}
                        onKeyDown={(e) => e.key === "Enter" && create()}
                    />
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setNewType(false)}
                        >
                            {t("Cancel")}
                        </Button>
                        <Button disabled={!name.trim()} onClick={create}>
                            {t("Create")}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
            <UnsavedDialog
                open={switchTo !== null}
                title={t("Open another asset type")}
                onSave={
                    canWrite
                        ? async () => {
                              const ok = (await saveRef.current?.()) ?? false;
                              if (ok) {
                                  const id = switchTo;
                                  setSwitchTo(null);
                                  setDirty(false);
                                  router.visit(`/assets/sjablonen/${id}`, {
                                      preserveScroll: true,
                                  });
                              }
                              return ok;
                          }
                        : undefined
                }
                onDiscard={() => {
                    const id = switchTo;
                    setSwitchTo(null);
                    setDirty(false);
                    router.visit(`/assets/sjablonen/${id}`, {
                        preserveScroll: true,
                    });
                }}
                onCancel={() => setSwitchTo(null)}
            />
        </>
    );
}

/** Middelsoort archiveren (niet meer te kiezen bij nieuwe assets; bestaande assets blijven) of herstellen. */
function TypeArchiveBar({
    id,
    name,
    count,
    archived,
}: {
    id: number;
    name: string;
    count: number;
    archived: boolean;
}) {
    const { ask, dialog } = useConfirm();
    const { archive: archiveCard, dialog: archiveDialog } = useArchive();
    const alsoAssets = useRef(false);
    const toggle = (assets = false) =>
        router.post(
            `/assets/sjablonen/${id}/archiveren`,
            { assets },
            { preserveScroll: true },
        );
    return (
        <div
            className={cn(
                "flex items-center gap-3 px-6 py-2 text-[13px]",
                archived &&
                    "border-b border-gray-300 bg-gray-50 dark:border-slate-700 dark:bg-slate-900",
            )}
        >
            {dialog}
            {archiveDialog}
            {archived && (
                <span className="text-gray-700 dark:text-slate-300">
                    {t(
                        "This asset type is archived: it can no longer be chosen for new assets. Existing assets remain.",
                    )}
                </span>
            )}
            <Button
                size="sm"
                variant={archived ? "outline" : "ghost"}
                className="ml-auto"
                onClick={() => {
                    if (archived) return toggle();
                    alsoAssets.current = false;
                    void archiveCard({
                        title: t("Archive :name", { name }),
                        url: `/assets/sjablonen/${id}/archiveren`,
                        data: () => ({ assets: alsoAssets.current }),
                        message: (
                            <div className="space-y-3">
                                <p>
                                    {t(
                                        "The asset type can then no longer be chosen for new assets. You can always unarchive it.",
                                    )}
                                </p>
                                {count > 0 && (
                                    <label className="flex cursor-pointer items-center gap-2">
                                        <Checkbox
                                            defaultChecked={false}
                                            onCheckedChange={(v) =>
                                                (alsoAssets.current =
                                                    v === true)
                                            }
                                        />
                                        {t(
                                            "Also archive all :count assets of this type",
                                            { count },
                                        )}
                                    </label>
                                )}
                            </div>
                        ),
                    });
                }}
            >
                {archived ? (
                    <>
                        <RotateCcw /> {t("Unarchive")}
                    </>
                ) : (
                    <>
                        <Archive /> {t("Archive asset type")}
                    </>
                )}
            </Button>
            <Button
                size="sm"
                variant="ghost"
                disabled={count > 0}
                title={
                    count > 0
                        ? t(
                              "There are still :count assets of this type: archive it to keep them",
                              { count },
                          )
                        : t("Permanently delete asset type")
                }
                onClick={async () =>
                    (await ask({
                        title: t("Delete :name?", { name }),
                        message: t(
                            "The asset type and its layout will be permanently deleted. There are no assets of this type. The fields remain in the library.",
                        ),
                        confirmLabel: t("Delete"),
                        destructive: true,
                    })) &&
                    router.delete(`/assets/sjablonen/${id}`, {
                        preserveScroll: true,
                    })
                }
            >
                <Trash2 /> {t("Delete")}
            </Button>
        </div>
    );
}
