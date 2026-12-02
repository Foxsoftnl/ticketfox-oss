import { t } from '@/lib/i18n';
export type LinkedAppointment = {
    id: number;
    number: string | null;
    title: string;
    when: string | null;
    url: string;
};

const open = (url: string) =>
    window.dispatchEvent(new CustomEvent('tf:open', { detail: url }));

/** Afspraken die aan deze kaart gekoppeld zijn (koppelen gebeurt op de afspraak: tabblad Koppelingen). */
export function LinkedAppointments({ rows }: { rows: LinkedAppointment[] }) {
    return (
        <ul className="divide-y divide-gray-200 rounded border border-gray-300 bg-white text-[13px] dark:divide-slate-800 dark:border-slate-700 dark:bg-slate-900">
            {rows.length === 0 && (
                <li className="px-3 py-3 text-gray-500">
                    {t('No appointments linked yet. You link them on the appointment itself (Links tab).')}
                </li>
            )}
            {rows.map((a) => (
                <li key={a.id} className="flex items-center gap-3 px-3 py-1.5">
                    <button
                        type="button"
                        className="shrink-0 text-primary hover:underline"
                        onClick={() => open(a.url)}
                    >
                        {a.number ?? t('Appointment')}
                    </button>
                    <span className="truncate">{a.title}</span>
                    {a.when && (
                        <span className="ml-auto shrink-0 text-gray-500">
                            {a.when}
                        </span>
                    )}
                </li>
            ))}
        </ul>
    );
}
