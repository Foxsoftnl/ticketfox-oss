---
title: "Setting up branding: logo, colour and login screen"
description: "TicketFox in your own house style: the brand colour, the home title, avatars, and the logo, photo and texts on the login screen, optionally separate for the self-service portal."
source: "KI 000015, beheer-aanvulling-ki-000015-donkere-weergave"
---

# Setting up branding: logo, colour and login screen

With the branding settings you make TicketFox look like your own environment. You choose one brand colour for buttons and accents, and you put your logo, a photo and a welcome text on the login screen. That way operators and requesters immediately recognise they are in the right place.

## Before you start

- You need the permission *Branding* with write access.
- Have the hex code of your brand colour at hand (for example `#E8590C`).
- Have a logo ready as png, jpg or webp of at most 2 MB, preferably with a transparent background. A photo for the login screen must be landscape, at least 1600 × 1200 pixels and at most 8 MB.

## Step by step

1. Open the main menu (click the TicketFox logo) and choose **Settings**.
2. Choose **Functional settings → Look & feel (branding)**.
3. Change the items described below.
4. Click **Save** at the top right or press **Ctrl+S**. Logos and photos are an exception: they are saved as soon as you upload them.

## Brand colour

Buttons, accents, counters, tiles and the TicketFox logo take on this colour, for everyone in your environment. Choose one of the preset colours (TicketFox orange, Care green, Teal, Blue, Indigo, Purple, Red or Pink) or click the circle for a colour of your own. Next to the colours you see a preview of the logo and a button in the chosen colour. The default is TicketFox orange (`#f26514`). The new colour is visible after saving.

## Workspace

- **Home title** – the text next to "Welcome …" on the operators' home page. At most 80 characters. Empty means the name of the environment.
- **Avatar without profile photo** – what you see for persons and operators without a photo, for example in the requester block, in mentions and in overviews. Options: *Own photo, otherwise initials* (default), *Always initials* or *No avatar*.

## Login screen

- **Welcome text** – shown above the login form, both for operators and in the self-service portal. At most 500 characters.
- **Logo** – at the top of the login screen and in the self-service portal. Choose **Upload** or **Replace**. Without a logo of your own, you see the name of the environment with the TicketFox logo mark.
- **Photo** – on the right of the login screen. Without a photo of your own, TicketFox shows a default image.
- **Link on the login screen** – an address and a description, for example to your website or an explanation. The address starts with `https://`. Empty means no link.
- **Link to privacy policy** – shown at the bottom of the login screen. Starts with `https://`. Empty means it is not shown.
- **Text above the SSO button** – for example "Staff log in with their work account". Only useful if you use single sign-on.

To go back to the default logo or photo, click **Use default** next to the image.

## Self-service portal login screen

If you want a different logo or photo in the portal than for operators, upload them under **Portal logo** and **Portal photo**. If you leave them empty, the portal uses the same logo and photo as the operators' login screen.

## Logo and photo for dark mode

When someone chooses dark mode, a dark logo can disappear against the dark background. That is why you can upload a separate version of each logo and photo for dark mode:

- **Logo (dark mode)** – for example a logo with white text. Empty means the regular logo.
- **Photo (dark mode)** – empty means the regular photo.
- **Portal logo (dark mode)** and **Portal photo (dark mode)** – in the block *Self-service portal login screen*. Empty means the regular portal version, or otherwise the operators' dark version.

The same requirements apply to these files as to the regular logo and photo (png, jpg or webp; logo at most 2 MB, photo at most 8 MB). They are also saved as soon as you upload them.

## Light or dark

Light or dark mode is not an environment setting. Every user chooses it themselves via the avatar or with **Ctrl+D**. The brand colour works in both modes.

## Powered by Foxsoft TicketFox

The notice "Powered by Foxsoft TicketFox" with the TicketFox logo is shown on the login screen, at the bottom of the self-service portal and on About TicketFox. It stays visible whatever branding you choose: the license of TicketFox (AGPL-3.0-only with additional terms) requires it.

## Common problems

- **Message "Choose a png, jpg or webp file."** Cause: the file has another format, for example svg or gif. Solution: save the logo or photo as png, jpg or webp.
- **Message "The logo may be at most 2 MB." or "The photo may be at most 8 MB."** Solution: make the image smaller or save it with higher compression.
- **Message "Start with https://" for a link.** Cause: the beginning of the address is missing. Solution: enter the full address, for example `https://www.example.com/privacy`.
- **The new colour is not visible.** Cause: the change has not been saved yet. Solution: click Save and refresh the page if needed.
- **The logo looks too small or blurry.** Cause: a lot of white space around the logo or a low resolution. Solution: crop the edges and use a larger file with a transparent background.

## See also

- [Checklist: setting up a new TicketFox environment](/getting-started/new-environment-checklist)
- [Turning on and setting up the self-service portal](/self-service-portal/set-up)
- [Setting up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra)
- [Your own account: password, two-factor authentication, passkey and appearance](/getting-started/your-account)
