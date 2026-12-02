/**
 * Extra layouts voor pagina's die niet in de kern zitten (bv. het beheerportaal van TicketFox Cloud). Een pakket
 * registreert ze met registerLayout(); app.tsx kijkt hier eerst, daarna naar de eigen regels.
 */
type Rule = { match: (name: string) => boolean; layout: unknown };

export const extraLayouts: Rule[] = [];

export function registerLayout(
    match: (name: string) => boolean,
    layout: unknown,
) {
    extraLayouts.push({ match, layout });
}

export function layoutFor(name: string): { layout: unknown } | null {
    const rule = extraLayouts.find((r) => r.match(name));
    return rule ? { layout: rule.layout } : null;
}
