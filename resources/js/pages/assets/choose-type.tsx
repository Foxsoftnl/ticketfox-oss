import { Head, router } from "@inertiajs/react";
import { useState } from "react";
import { AssetIcon } from "@/components/asset-icon";
import { useTab } from "@/components/operator/tabs";
import { t } from "@/lib/i18n";

/** Nieuw asset: eerst de middelsoort kiezen (bepaalt het sjabloon). */
export default function ChooseAssetType({
    types,
}: {
    types: { id: number; name: string; icon: string }[];
}) {
    useTab({
        title: t("New asset"),
        subtitle: t("Choose type"),
        icon: "asset",
    });
    const [q, setQ] = useState("");
    const list = types.filter((type) =>
        type.name.toLowerCase().includes(q.toLowerCase()),
    );
    return (
        <>
            <Head title={t("New asset")} />
            <div className="mx-auto max-w-3xl px-6 py-8">
                <h1 className="mb-1 text-2xl">{t("New asset")}</h1>
                <p className="mb-4 text-[13px] text-gray-600 dark:text-slate-400">
                    {t("Choose the asset type.")}
                </p>
                <input
                    autoFocus
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    onKeyDown={(e) =>
                        e.key === "Enter" &&
                        list[0] &&
                        router.visit(`/assets/nieuw?soort=${list[0].id}`)
                    }
                    placeholder={t("Search type… (Enter = first)")}
                    className="mb-4 h-9 w-full rounded-md border border-gray-300 bg-white px-3 text-[14px] dark:border-slate-700 dark:bg-slate-900"
                />
                <div className="grid gap-2 sm:grid-cols-2">
                    {list.map((type) => (
                        <button
                            key={type.id}
                            type="button"
                            onClick={() =>
                                router.visit(`/assets/nieuw?soort=${type.id}`)
                            }
                            className="flex items-center gap-3 rounded-md border border-gray-300 bg-white px-4 py-3 text-left hover:border-primary hover:bg-brand-soft dark:border-slate-700 dark:bg-slate-900"
                        >
                            <AssetIcon
                                name={type.icon}
                                className="size-5 text-primary"
                            />
                            <span className="font-semibold">{type.name}</span>
                        </button>
                    ))}
                </div>
            </div>
        </>
    );
}
