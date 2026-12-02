---
title: "Acceptatieomgeving: testen zonder productie te raken"
description: "De acceptatieomgeving is een kopie van productie waarin je instellingen, formulieren en nieuwe versies veilig test. Hier lees je hoe je hem aanvraagt, wat er gebeurt bij verversen en waar je daarna op let."
source: "KI 000044, beheer-aanvulling-ki-000044-acceptatie"
---

# Acceptatieomgeving: testen zonder productie te raken

Naast jullie productieomgeving (`naam.ticketfox.cloud`) kun je een acceptatieomgeving hebben: `naam-acc.ticketfox.cloud`. Dat is een volledige kopie van productie, met dezelfde gegevens, bestanden en instellingen. Daar probeer je nieuwe instellingen, formulieren, rechtengroepen of werkwijzen uit zonder dat collega's of aanmelders er last van hebben. Nieuwe TicketFox-versies komen daar als eerste.

## Aanvragen, verversen en verwijderen

Op ticketfox.cloud regelt de hosting het aanmaken, verversen en verwijderen van de acceptatieomgeving op verzoek. Neem hiervoor contact op met de support van ticketfox.cloud en geef aan of het om aanmaken, verversen of verwijderen gaat.

- **Aanmaken** – de acceptatieomgeving wordt opgezet als kopie van productie op dat moment.
- **Verversen** – de acceptatieomgeving wordt **volledig vervangen** door een nieuwe kopie van productie (gegevens en bestanden). Alles wat je in acceptatie hebt veranderd, is daarna weg. Tijdens het verversen is acceptatie niet bereikbaar, en bij een grote omgeving kan dit even duren.
- **Verwijderen** – de acceptatieomgeving en alle gegevens daarin verdwijnen.

Host je TicketFox zelf, dan maakt, ververst en wist de beheerder van de server de acceptatieomgeving op de beheerpagina van de installatie. Zie [Beheerpagina](/nl/self-hosting/management-page).

## Zo herken je de acceptatieomgeving

- Het adres eindigt op `-acc`, bijvoorbeeld `naam-acc.ticketfox.cloud`.
- Bovenaan staat een grijze balk: *Acceptatieomgeving · gegevens van productie van \[datum en tijd\]*. Zo weet je ook hoe actueel de gegevens zijn.
- Naam, huisstijlkleur, licentie en IP-beperking zijn gelijk aan productie.

## Na het verversen

- **Iedereen moet opnieuw inloggen.** Je logt in met dezelfde inlognaam en hetzelfde wachtwoord als in productie op het moment van kopiëren.
- **De mailimport staat uit.** Alle mailboxen onder *Mailimport (mailboxen)* worden op niet actief gezet. Anders zou acceptatie mail uit de echte mailbox ophalen en verdwijnen meldingen uit productie. Wil je de mailimport testen, gebruik dan een aparte testmailbox.
- **Uitgaande mail werkt gewoon.** Acties en meldingen in acceptatie kunnen dus echte aanmelders mailen. Stel daarom direct na elke verversing de **Restricties** in: Hoofdmenu → **Instellingen** → **Functionele instellingen → E-mailinstellingen**. Kies bij *Mail versturen naar* bijvoorbeeld *Alleen de onderstaande domeinen* met jullie eigen domein, of *Niemand*. Met *Niet-toegestane mail omleiden naar* stuur je overige mail naar een testadres.

## Instellingen van acceptatie naar productie overzetten

Categorieën met subcategorieën, opzoeklijsten en de prioriteitenmatrix die je in acceptatie hebt ingericht, hoef je in productie niet over te typen. Exporteer ze in acceptatie bij Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Inrichting exporteren / importeren** en importeer het bestand op dezelfde pagina in productie. Middelsoorten zet je over via de sjabloondesigner. Andere instellingen, zoals velden, rechten en e-mail, stel je in productie zelf in. Zie [Inrichting overzetten naar een andere omgeving (exporteren en importeren)](/nl/administration/transfer-configuration).

## Eigen kleur en meer dan één acceptatieomgeving

- De acceptatieomgeving kan een **eigen huisstijlkleur** krijgen, bijvoorbeeld groen naast jullie oranje productie. Zo zie je in één oogopslag waar je werkt. De grijze balk bovenaan vervalt dan, en de eigen kleur blijft na verversen staan.
- Voor een groot project kan er een **tweede acceptatieomgeving** komen, met het adres `naam-acc2.ticketfox.cloud`. Die werkt hetzelfde als de eerste.

Op ticketfox.cloud regelt de hosting beide op verzoek. Een zelf gehoste installatie heeft één acceptatieomgeving, op poort 8443 (ingebouwde HTTPS) of 8081 (eigen proxy).

## Tips

- Verversen kopieert ook de e-mailinstellingen van productie. Restricties die je in acceptatie had ingesteld, zijn na het verversen dus weer weg. Controleer ze elke keer.
- Noteer wat je in acceptatie uitprobeert. Wat goed werkt en niet in het exportbestand zit, moet je daarna zelf in productie instellen.
- Vraag een verversing aan voordat je een grotere test doet. Dan test je met actuele gegevens.
- Gebruiken jullie single sign-on, controleer dan of het adres van de acceptatieomgeving ook als redirect-URI bij jullie identity provider staat. Anders werkt inloggen via SSO daar niet. Het juiste adres staat in acceptatie bij **Inloginstellingen**, onderdeel Single sign-on.

## Veelvoorkomende problemen

- **Ik kan niet meer inloggen na het verversen** – je wachtwoord is nu weer dat van productie. Gebruik je productiewachtwoord, of vraag een collega met beheerrechten om een resetlink.
- **Er komen geen meldingen binnen via e-mail** – de mailimport staat na verversen uit. Dat is bewust.
- **Een aanmelder kreeg mail vanuit acceptatie** – de Restricties stonden niet ingesteld. Stel ze direct in en controleer ze na elke verversing.

## Zie ook

- [Mail beperken in een test- of acceptatieomgeving](/nl/email/restrict-mail)
- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Updates en gepland onderhoud](/nl/administration/updates-and-maintenance)
- [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra)
