/** "Vul … in" / "… is verplicht": niet als tekst tonen, het veld rood maken is genoeg. Andere fouten wel tonen. */
export const isRequiredError = (msg?: string | null) =>
    !!msg &&
    (/^(vul |kies |geef )/i.test(msg.trim()) || /verplicht/i.test(msg));
