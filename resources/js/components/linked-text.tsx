/**
 * Platte tekst (bv. systeemregels in een tijdlijn) met bekende nummers aanklikbaar in de themakleur:
 * wijzigingen, activiteiten, problemen, (major) meldingen, personen, middelen en kennisitems.
 * `links` = nummer → adres (van de server, zie Mentions::autoLinks); opent als tabblad.
 */
export function LinkedText({
    text,
    links,
}: {
    text: string;
    links?: Record<string, string>;
}) {
    const keys = links ? Object.keys(links) : [];
    if (!keys.length) return <>{text}</>;
    const parts = text.split(
        new RegExp(
            `(${keys
                .sort((a, b) => b.length - a.length)
                .map((k) => k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
                .join('|')})`,
        ),
    );
    return (
        <>
            {parts.map((p, i) =>
                links?.[p] ? (
                    <button
                        key={i}
                        type="button"
                        className="font-medium text-primary tabular-nums hover:underline"
                        onClick={() =>
                            window.dispatchEvent(
                                new CustomEvent('tf:open', {
                                    detail: links[p],
                                }),
                            )
                        }
                    >
                        {p}
                    </button>
                ) : (
                    p
                ),
            )}
        </>
    );
}
