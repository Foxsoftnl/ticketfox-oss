import { Head } from '@inertiajs/react';
import AppearanceTabs from '@/components/appearance-tabs';
import Heading from '@/components/heading';
import { Checkbox } from '@/components/ui/checkbox';
import { useCompactMode } from '@/hooks/use-compact-mode';
import { useSystemActions } from '@/hooks/use-system-actions';
import { t } from '@/lib/i18n';
import { edit as editAppearance } from '@/routes/appearance';

export default function Appearance() {
    const [showSystem, setShowSystem] = useSystemActions();
    const [compact, setCompact] = useCompactMode();
    return (
        <>
            <Head title={t('Appearance')} />

            <h1 className="sr-only">{t('Appearance')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Appearance')}
                    description={t('Adjust the appearance')}
                />
                <AppearanceTabs />
                <label className="flex items-start gap-3 text-sm">
                    <Checkbox
                        className="mt-0.5"
                        checked={compact}
                        onCheckedChange={(v) => setCompact(v === true)}
                    />
                    <span>
                        <span className="font-medium">{t('Compact mode')}</span>
                        <span className="mt-1 block text-muted-foreground">
                            {t(
                                'Input fields on cards (such as Requester and Details) are less tall and closer together, so more fits on the screen at once. This only applies to you.',
                            )}
                        </span>
                    </span>
                </label>
            </div>

            <div className="mt-10 space-y-4">
                <Heading
                    variant="small"
                    title={t('Timeline')}
                    description={t(
                        'What you see in the timeline of tickets, changes, problems and activities',
                    )}
                />
                <label className="flex items-start gap-3 text-sm">
                    <Checkbox
                        className="mt-0.5"
                        checked={showSystem}
                        onCheckedChange={(v) => setShowSystem(v === true)}
                    />
                    <span>
                        <span className="font-medium">
                            {t('Show system actions')}
                        </span>
                        <span className="mt-1 block text-muted-foreground">
                            {t(
                                'System actions are lines that TicketFox adds itself. If you turn this off, you only see the request, actions and replies: a calmer view. Nothing disappears; it is still in the history and under Attachments. This only applies to you.',
                            )}
                        </span>
                        <span className="mt-2 block text-muted-foreground">
                            {t('Examples of system actions:')}
                        </span>
                        <ul className="mt-1 list-disc space-y-0.5 pl-5 text-[13px] text-muted-foreground">
                            <li>
                                {t(
                                    "'Ticket confirmation → Requester' sent to requester",
                                )}
                            </li>
                            <li>{t('Status changed to Waiting for customer')}</li>
                            <li>{t('Reopened by email reply')}</li>
                            <li>
                                {t('Original email · 27-11-2026 22:05 · Jan Jansen')}
                            </li>
                        </ul>
                    </span>
                </label>
            </div>
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [
        {
            title: t('Appearance'),
            href: editAppearance(),
        },
    ],
};
