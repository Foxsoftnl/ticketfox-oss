---
title: "Languages"
description: "Choose the main language of your environment and which other languages operators and requesters can use."
---

# Languages

TicketFox is available in English and Dutch. Your organisation chooses a main language and which other languages are available. Within those, everyone can work in their own language.

## Before you begin

- You need write access to the general settings (permission **General settings**).

## Set the languages

1. Open the main menu and choose **Settings**.
2. Go to **Functional settings → Country and language**.
3. Choose the **Main language**. This is the language for everyone who doesn't choose one, and for the default lists of a new environment.
4. Under **Also available**, tick the languages people can choose from.
5. Save.

Is nothing ticked under **Also available**? Then everyone uses the main language and there is no language choice anywhere.

## Which language does someone see?

| Who | Language |
| --- | --- |
| Operator | Their own choice under **Profile**, otherwise the main language. |
| Person in the self-service portal | Their own choice in the portal menu. This is saved as the language on their person card. Otherwise the main language. |
| Not logged in (login screen, public portal) | The language chosen on that screen, otherwise the language of the browser, otherwise the main language. |
| Email to a person | The language on the person card, otherwise the main language. |

## What is and isn't translated

- Everything TicketFox itself shows is translated: menus, buttons, field names, messages and the standard texts in emails.
- Data your organisation fills in itself is not translated: statuses, categories, email templates, knowledge articles, portal tiles and forms. You enter those in the language you want.
- The default lists of a new environment, such as statuses and priorities, are created in the main language. Change the main language later, and the existing lists stay as they are.

## Add a language

Translations are in the files `lang/<code>.json` in the TicketFox source code. Want TicketFox in another language? Contributions are welcome; see `CONTRIBUTING.md` in the repository.

## See also

- [Your own account: password, two-factor authentication, passkey and appearance](/getting-started/your-account)
- [Customising names and labels in TicketFox](/administration/names-and-labels)
