import { Head, router } from '@inertiajs/react';
import { Download, ShieldCheck } from 'lucide-react';
import type {
    AuditFilters,
    AuditOption,
    AuditPage,
    AuditRow,
} from '@/components/audit-log-view';
import { AuditLogView } from '@/components/audit-log-view';
import { useTab } from '@/components/operator/tabs';
import { RefreshButton } from '@/components/refresh-button';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

/** Hoofdmenu → Auditlog: elke actie van iedereen, nieuwste eerst. */
export default function AuditLog({
    rows,
    page,
    filters,
    options,
}: {
    rows: AuditRow[];
    page: AuditPage;
    filters: AuditFilters;
    options: {
        actors: AuditOption[];
        events: AuditOption[];
        types: AuditOption[];
    };
}) {
    useTab({ title: t('Audit log'), subtitle: t('Administration'), icon: 'shield' });

    const apply = (patch: Partial<AuditFilters> | null, toPage = 1) => {
        const next: Record<string, string | null | undefined> =
            patch === null
                ? {}
                : { ...filters, ...patch, kaart_label: undefined };
        const params: Record<string, string> = {};
        for (const [k, v] of Object.entries(next))
            if (v !== null && v !== undefined && v !== '') params[k] = v;
        if (toPage > 1) params.page = String(toPage);
        router.get('/auditlog', params, {
            preserveState: true,
            preserveScroll: toPage === page.current,
            replace: true,
        });
    };
    const exportUrl = `/auditlog/exporteren?${new URLSearchParams(
        Object.entries(filters).filter(
            ([k, v]) => v && k !== 'kaart_label',
        ) as [string, string][],
    )}`;

    return (
        <>
            <Head title={t('Audit log')} />
            <div className="px-6 pt-4 pb-6">
                <AuditLogView
                    rows={rows}
                    page={page}
                    filters={filters}
                    options={options}
                    apply={apply}
                    title={
                        <h1 className="flex items-center gap-2 text-2xl">
                            <ShieldCheck className="size-5 text-primary" />
                            <span className="font-bold">{t('Audit log')}</span>
                        </h1>
                    }
                    actions={
                        <>
                            <RefreshButton
                                label={t('Refresh')}
                                only={['rows', 'page', 'options']}
                            />
                            <Button variant="outline" asChild>
                                <a href={exportUrl}>
                                    <Download /> {t('Export')}
                                </a>
                            </Button>
                        </>
                    }
                />
            </div>
        </>
    );
}
