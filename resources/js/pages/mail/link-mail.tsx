import { Head } from '@inertiajs/react';
import { Send, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    useCurrentTab,
    useIsActiveTab,
    useTab,
    useTabs,
} from '@/components/operator/tabs';
import { MailWysiwyg } from '@/components/mail/mail-wysiwyg';
import { Button } from '@/components/ui/button';
import { useShortcut } from '@/hooks/use-shortcut';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Props = {
    /** bv. "Uitnodiging versturen", "Resetlink versturen", "Inloglink versturen" */
    title: string;
    name: string;
    postUrl: string;
    draft: { to: string; subject: string; body: string };
    from: string | null;
    hint: string;
    /** Huisstijl van de mail met <!--TF-CONTENT--> op de plek van het bericht */
    layout: string;
};

const input =
    'h-8 w-full rounded border border-gray-300 bg-white px-2 text-[13px] dark:border-slate-600 dark:bg-slate-900';
const xsrf = () =>
    decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

/**
 * Mail met een persoonlijke link (uitnodiging, resetlink, inloglink portaal): opent als tabblad zoals de gereedmelding,
 * zodat je iets kunt bijtypen; Verzenden of Weggooien. [Link] wordt bij versturen de knop met de link.
 */
export default function LinkMail({
    title,
    name,
    postUrl,
    draft: initial,
    from,
    hint,
    layout,
}: Props) {
    const [draft, setDraft] = useState(initial);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [sent, setSent] = useState<string | null>(null);
    const tabs = useTabs();
    const tab = useCurrentTab();
    const active = useIsActiveTab();

    useTab({
        title: t(':title for :name', {
            // "Uitnodiging versturen" / "Send invitation" → "Uitnodiging" / "Invitation"
            title: title
                .replace(' versturen', '')
                .replace(/^Send (\w)/, (_, c: string) => c.toUpperCase()),
            name,
        }),
        subtitle: t('Email'),
        icon: 'mail',
        // Opnieuw versturen kan altijd: sluiten (Alt+Q, kruisje) zonder vraag
        dirty: false,
    });
    const closeTab = () => tab && tabs.close(tab.key, true);

    const send = async () => {
        setBusy(true);
        setError(null);
        const res = await fetch(postUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrf(),
            },
            body: JSON.stringify(draft),
        });
        setBusy(false);
        const r = await res.json().catch(() => null);
        if (!res.ok) {
            const first = r?.errors ? Object.values(r.errors)[0] : null;
            return setError(
                (Array.isArray(first) ? first[0] : null) ??
                    r?.message ??
                    t('Sending failed.'),
            );
        }
        setSent(r?.message ?? t('Sent.'));
        window.setTimeout(closeTab, 1200);
    };
    // Weggooien zonder vraag: een mail opstellen kan altijd opnieuw
    const discard = () => closeTab();
    useShortcut('ctrl+enter', () => !busy && !sent && void send(), {
        enabled: active,
    });

    return (
        <>
            <Head title={`${title}: ${name}`} />
            <div className="flex flex-wrap items-center gap-3 px-6 pt-4 pb-2">
                <h1 className="text-xl">
                    <span className="text-gray-600 dark:text-slate-400">
                        {title}
                    </span>
                    <span className="ml-4 font-bold">{name}</span>
                </h1>
                <div className="ml-auto flex items-center gap-2">
                    {sent && (
                        <span className="text-[13px] text-green-700 dark:text-green-400">
                            {sent}
                        </span>
                    )}
                    <Button
                        disabled={busy || !!sent || !draft.to}
                        onClick={() => void send()}
                        title={t('Send (Ctrl+Enter)')}
                    >
                        <Send /> {t('Send (email)')}
                    </Button>
                    <Button
                        variant="outline"
                        disabled={busy || !!sent}
                        onClick={discard}
                    >
                        <Trash2 /> {t('Discard email')}
                    </Button>
                </div>
            </div>
            {/* Zelfde opbouw als Mail naar klant: adressen en bericht links, uitleg rechts */}
            <div className="grid gap-8 px-6 py-4 text-[13px] lg:grid-cols-[minmax(0,1fr)_320px]">
                <div className="space-y-4">
                    <section>
                        <h2 className="mb-2 text-sm font-bold">{t('Addresses')}</h2>
                        <div className="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-2">
                            <span className="text-gray-600">{t('Sender')}</span>
                            <input
                                className={cn(
                                    input,
                                    'bg-gray-50 text-gray-600 dark:bg-slate-800',
                                )}
                                value={from ?? ''}
                                readOnly
                            />
                            <span className="text-gray-600">{t('To')}</span>
                            <input
                                className={cn(
                                    input,
                                    !draft.to && 'border-red-500',
                                )}
                                value={draft.to}
                                autoFocus={!draft.to}
                                onChange={(e) =>
                                    setDraft({ ...draft, to: e.target.value })
                                }
                            />
                            <span className="text-gray-600">{t('Subject')}</span>
                            <input
                                className={input}
                                value={draft.subject}
                                onChange={(e) =>
                                    setDraft({
                                        ...draft,
                                        subject: e.target.value,
                                    })
                                }
                            />
                        </div>
                    </section>
                    <section>
                        <h2 className="mb-2 text-sm font-bold">{t('Message')}</h2>
                        <MailWysiwyg
                            layout={layout}
                            value={draft.body}
                            onChange={(body) =>
                                setDraft((cur) => ({ ...cur, body }))
                            }
                        />
                    </section>
                    {error && <p className="text-red-600">{error}</p>}
                </div>
                <aside className="space-y-4">
                    {hint && (
                        <p className="text-[11px] text-gray-500">{hint}</p>
                    )}
                </aside>
            </div>
        </>
    );
}
