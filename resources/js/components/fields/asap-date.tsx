import { Checkbox } from '@/components/ui/checkbox';
import { DateTimeInput } from '@/components/fields/time-input';

import { t } from '@/lib/i18n';
/** Geplande datum, of "zo snel mogelijk" (vinkje Z.s.m.: geldt voor alle geplande datums van de kaart). */
export function AsapDate({
    value,
    asap,
    disabled,
    onChange,
    onAsap,
}: {
    value: string;
    asap: boolean;
    disabled?: boolean;
    onChange: (v: string) => void;
    onAsap: (on: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-2">
            <div className="min-w-0 flex-1">
                {asap ? (
                    <div className="flex h-7 items-center rounded border border-gray-300 bg-gray-50 px-2 text-[13px] font-medium text-gray-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        {t('As soon as possible')}
                    </div>
                ) : (
                    <DateTimeInput
                        value={value}
                        onChange={onChange}
                        disabled={disabled}
                    />
                )}
            </div>
            <label
                className="flex shrink-0 items-center gap-1.5 text-[12px] text-gray-600 dark:text-slate-400"
                title={t('As soon as possible (no fixed date)')}
            >
                <Checkbox
                    checked={asap}
                    disabled={disabled}
                    onCheckedChange={(v) => onAsap(v === true)}
                />
                {t('ASAP')}
            </label>
        </div>
    );
}
