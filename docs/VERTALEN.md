# Vertalen (i18n)

TicketFox is meertalig. **De brontekst in de code is Engels**; elke andere taal is een vertaling in `lang/<taal>.json`.
Dat bestand gebruiken frontend en backend samen.

## In de code

| Waar                  | Zo                                                                       |
| --------------------- | ------------------------------------------------------------------------ |
| React                 | `import { t, tc } from '@/lib/i18n'` → `t('Save')`, `t('Hello :name', { name })` |
| React, meervoud       | `tc('One ticket\|:count tickets', count)`                                |
| React, datum/getal    | `intlLocale()` uit `@/lib/i18n` in `Intl.DateTimeFormat` / `toLocaleString` |
| PHP                   | `__('Save')`, `__('Hello :name', ['name' => $name])`, `trans_choice(…)`  |
| Blade                 | `{{ __('Save') }}`                                                       |

Regels:

- **Hele zinnen** als sleutel, geen losse stukjes aan elkaar plakken (`t('Delete :count tickets?')`, niet `t('Delete') + ' ' + count + ' ' + t('tickets?')`). Woordvolgorde verschilt per taal.
- Variabelen met `:naam`, zoals Laravel. Hoofdletter in de sleutel (`:Name`) geeft een hoofdletter in de uitkomst.
- Dezelfde Engelse tekst met een andere Nederlandse vertaling? Kies bij voorkeur andere natuurlijke Engelse woorden (`Starts on` / `Starts at`). Lukt dat niet, voeg een verduidelijking toe: `Open (status)`. Na `node scripts/i18n-build-en.mjs` toont het Engels dan gewoon `Open` (via `lang/en.json`; uitzonderingen in `lang/en.overrides.json`).
- **Niet vertalen**: URL's en routes, databasewaarden, enum-waarden, sleutels van instellingen, logregels voor ontwikkelaars, de changelog (`resources/js/data/changelog.ts`).
- **Gegevens van de organisatie** (statussen, categorieën, mailsjablonen, kennisitems, portaaltegels) zijn geen vertalingen: die vult de organisatie zelf. Alleen de **standaardwaarden** bij het aanmaken van een omgeving komen in de hoofdtaal van de organisatie.
- **Nooit `t()` buiten een functie** in layouts, componenten of `lib/`: die modules laden vóór de vertalingen. Vaste lijsten met labels dus als functie (`const options = () => [{ label: t('Open') }]`). In pagina's (`pages/`) mag het wel, die laden later.
- Nieuwe tekst = meteen een Nederlandse vertaling in `lang/nl.json`. `node scripts/i18n-check.mjs` controleert dat.

## Welke taal krijgt iemand?

1. Behandelaar: eigen keuze in het profiel → anders de hoofdtaal van de organisatie.
2. Persoon in het portaal: eigen keuze in het portaal (= taal op de persoonskaart) → anders de hoofdtaal.
3. Niet ingelogd (inlogscherm, portaal zonder login): keuze in de sessie → taal van de browser → hoofdtaal.
4. Mail aan een persoon: taal op de persoonskaart → hoofdtaal.

Een organisatie kiest een **hoofdtaal** en welke **talen beschikbaar** zijn. Is er maar één taal beschikbaar, dan is er nergens een taalkeuze te zien.

## Woordenlijst

Vaste vertalingen, zodat elk scherm dezelfde woorden gebruikt.

| Nederlands                 | Engels                     |
| -------------------------- | -------------------------- |
| melding                    | ticket                     |
| eerstelijns / tweedelijns  | first-line / second-line   |
| deelmelding                | sub-ticket                 |
| major melding              | major incident             |
| aanmelder                  | requester                  |
| behandelaar                | operator                   |
| behandelaarsgroep          | operator group             |
| kaart                      | card                       |
| tabblad                    | tab                        |
| startpagina                | home                       |
| bak (werkvoorraad)         | queue                      |
| gereedmelden / gereed      | resolve / resolved         |
| afmelden / afgemeld        | close / closed             |
| archiveren                 | archive                    |
| wijziging                  | change                     |
| wijzigingsactiviteit       | change activity            |
| probleem                   | problem                    |
| bekende fout               | known error                |
| kennisitem                 | knowledge article          |
| nieuwsbericht              | news item                  |
| selfserviceportal / portaal | self-service portal / portal |
| persoon                    | person                     |
| persoonsgroep              | person group               |
| vestiging                  | site                       |
| ruimte / locatie           | room / location            |
| organisatie (klant)        | organisation               |
| leverancier                | supplier                   |
| asset                      | asset                      |
| contract                   | contract                   |
| planbord                   | planner                    |
| afspraak                   | appointment                |
| taak / takenreeks          | task / task series         |
| actiebeheer                | automations                |
| gebeurtenis (actiebeheer)  | trigger                    |
| opzoeklijst                | lookup list                |
| rechtengroep               | permission group           |
| instellingen               | settings                   |
| omgeving                   | environment                |
| aantekening                | note                       |
| actie (in een melding)     | action                     |
| doorlooptijd               | duration                   |
| streefdatum                | target date                |
| impact / urgentie / prioriteit | impact / urgency / priority |
| categorie / subcategorie   | category / subcategory     |
| soort melding              | ticket type                |
| meldingsbevestiging        | ticket confirmation        |
| tevredenheid (feedback)    | satisfaction               |

Engels in de UI: **Brits Engels** (organisation, colour), zinnen met hoofdletter alleen aan het begin (*Save changes*, niet *Save Changes*).
