import type { OperatorIconName } from '@/components/operator/icons';

/** Recent bekeken kaarten (knop naast de notificaties): per gebruiker in de browser bewaard. */
export type RecentCard = {
    url: string;
    title: string;
    subtitle?: string;
    icon?: OperatorIconName;
    at: number;
};

// Elke kaart (adres eindigt op een nummer: /meldingen/12, /mailboxen/2, /actiebeheer/acties/5, …); lijsten en overzichten niet
const CARD = /^\/[a-z0-9-]+(\/[a-z0-9-]+)*\/\d+$/;
const MAX = 30;
let owner = 'anon';

export const setRecentOwner = (id: string) => (owner = id);
const key = () => `tf:recent:${owner}`;

export function readRecent(): RecentCard[] {
    try {
        return JSON.parse(localStorage.getItem(key()) ?? '[]') as RecentCard[];
    } catch {
        return [];
    }
}

export function recordRecent(card: Omit<RecentCard, 'at'>) {
    if (!CARD.test(card.url) || !card.title) return;
    const list = readRecent().filter((c) => c.url !== card.url);
    list.unshift({ ...card, at: Date.now() });
    try {
        localStorage.setItem(key(), JSON.stringify(list.slice(0, MAX)));
    } catch {
        /* vol of uitgeschakeld */
    }
    window.dispatchEvent(new Event('tf:recent'));
}

export function clearRecent() {
    localStorage.removeItem(key());
    window.dispatchEvent(new Event('tf:recent'));
}
