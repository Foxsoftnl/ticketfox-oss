/**
 * Vertalingen. De brontekst in de code is Engels: t('Save'). Andere talen staan in lang/<taal>.json
 * (hetzelfde bestand dat Laravel gebruikt voor __('Save')), dus één vertaling voor frontend én backend.
 *
 * De taal ligt per paginalading vast (<html lang> van de server). Wisselt de taal (profiel, portaal),
 * dan laadt de pagina opnieuw; daardoor hoeft niets te luisteren naar een taalwissel.
 */

type Messages = Record<string, string>;
type Replacements = Record<string, string | number | null | undefined>;

const loaders = import.meta.glob<{ default: Messages }>('../../../lang/*.json');
// Vertalingen in delen (lang/parts/<deel>/<taal>.json), worden samengevoegd met lang/<taal>.json
const parts = import.meta.glob<{ default: Messages }>(
    '../../../lang/parts/*/*.json',
);

let current = 'en';
let messages: Messages = {};

export const SOURCE_LOCALE = 'en';

/** Laadt de vertalingen voor deze taal. */
export async function loadLocale(locale: string): Promise<void> {
    const lang = (locale || SOURCE_LOCALE).split('-')[0].toLowerCase();
    current = lang;
    messages = {};
    // Ook Engels laadt lang/en.json: daarin staan sleutels met een verduidelijking ("New (create)" → "New")
    const loader = loaders[`../../../lang/${lang}.json`];
    const partLoaders = Object.entries(parts)
        .filter(([path]) => path.endsWith(`/${lang}.json`))
        .map(([, load]) => load);
    const loaded = await Promise.all(
        [loader, ...partLoaders].filter(Boolean).map((load) => load!()),
    );
    messages = Object.assign({}, ...loaded.map((m) => m.default));
}

export function locale(): string {
    return current;
}

/** BCP 47-tag voor Intl (datums, getallen). */
export function intlLocale(): string {
    return current === 'nl' ? 'nl-NL' : current === 'en' ? 'en-GB' : current;
}

function replace(text: string, replacements?: Replacements): string {
    if (!replacements) return text;
    // Langste sleutels eerst, zodat :count niet een deel van :countries vervangt
    const keys = Object.keys(replacements).sort((a, b) => b.length - a.length);
    for (const key of keys) {
        const value = String(replacements[key] ?? '');
        text = text
            .replaceAll(`:${key.toUpperCase()}`, value.toUpperCase())
            .replaceAll(
                `:${key.charAt(0).toUpperCase()}${key.slice(1)}`,
                value.charAt(0).toUpperCase() + value.slice(1),
            )
            .replaceAll(`:${key}`, value);
    }
    return text;
}

/** Vertaal een Engelse brontekst. Variabelen als :name, zoals in Laravel. */
export function t(key: string, replacements?: Replacements): string {
    return replace(messages[key] ?? key, replacements);
}

/**
 * Meervoud, zoals Laravel trans_choice: 'One ticket|:count tickets'.
 * Ook {0} …|{1} …|[2,*] … wordt ondersteund. :count wordt automatisch ingevuld.
 */
export function tc(
    key: string,
    count: number,
    replacements?: Replacements,
): string {
    const text = messages[key] ?? key;
    const parts = text.split('|');
    let chosen = parts[parts.length - 1];
    const explicit = parts.find((part) => {
        const m = part.match(/^\s*(\{(\d+)\}|\[(\d+),(\d+|\*)\])/);
        if (!m) return false;
        if (m[2] !== undefined) return Number(m[2]) === count;
        const from = Number(m[3]);
        const to = m[4] === '*' ? Infinity : Number(m[4]);
        return count >= from && count <= to;
    });
    if (explicit)
        chosen = explicit.replace(/^\s*(\{\d+\}|\[\d+,(\d+|\*)\])\s*/, '');
    else if (parts.length > 1) chosen = count === 1 ? parts[0] : parts[1];
    return replace(chosen, { count, ...replacements });
}

/**
 * Teksten die in een andere taal bewaard zijn (bv. titels van open tabbladen) naar de huidige taal omzetten:
 * oude tekst → Engelse sleutel → huidige vertaling. Onbekende teksten (nummers, namen) blijven gelijk.
 * Laadt het vertaalbestand van de oude taal alleen hier, dus alleen na een taalwissel.
 */
export async function retranslate(
    fromLocale: string,
    texts: string[],
): Promise<Map<string, string>> {
    const from = fromLocale.split('-')[0].toLowerCase();
    const result = new Map<string, string>();
    if (from === current) return result;
    let reverse = new Map<string, string>();
    if (from !== SOURCE_LOCALE) {
        const loader = loaders[`../../../lang/${from}.json`];
        const partLoaders = Object.entries(parts)
            .filter(([path]) => path.endsWith(`/${from}.json`))
            .map(([, load]) => load);
        const loaded = await Promise.all(
            [loader, ...partLoaders].filter(Boolean).map((load) => load!()),
        );
        const old: Messages = Object.assign(
            {},
            ...loaded.map((m) => m.default),
        );
        reverse = new Map(
            Object.entries(old).map(([key, value]) => [value, key]),
        );
    }
    for (const text of texts) {
        const key = from === SOURCE_LOCALE ? text : reverse.get(text);
        if (key) result.set(text, t(key));
    }
    return result;
}
