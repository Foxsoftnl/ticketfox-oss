---
title: "Set up single sign-on (SSO) with Microsoft Entra ID"
description: "Let operators and requesters sign in with their Microsoft work account. You create an app registration in Microsoft Entra and enter the details in the TicketFox login settings."
source: "KI 000017"
---

# Set up single sign-on (SSO) with Microsoft Entra ID

With single sign-on (SSO), operators and requesters sign in with the same Microsoft account they use for Outlook and Teams. They don't have to remember a separate TicketFox password, and you manage access centrally in Microsoft Entra ID (formerly Azure AD). TicketFox uses the OpenID Connect standard for this.

You can set up SSO separately for operators and for the self-service portal. For each group you choose whether SSO is an extra option alongside normal sign-in, or the only way.

## Before you start

- In TicketFox you need the permission *Login and security (login settings, password policy, SSO)* (write).
- In Microsoft Entra you need an account that can create app registrations, for example with the role *Application Administrator* or *Global Administrator*.
- Make sure the email addresses of operators and persons in TicketFox match the addresses in Microsoft. Accounts are matched on them.
- Look up the redirect URI: in TicketFox it's shown in the explanation above the **Single sign-on (SSO)** block in the login settings. It ends in `/sso/callback`, for example `https://yourname.ticketfox.cloud/sso/callback`.

## Step 1: app registration in Microsoft Entra

1. Go to [entra.microsoft.com](https://entra.microsoft.com) → **Identity → Applications → App registrations → New registration**.
2. Give the registration a recognisable name, for example `TicketFox SSO`.
3. Under **Supported account types**, choose *Accounts in this organizational directory only*.
4. Under **Redirect URI**, choose the platform **Web** and paste the address from TicketFox (ending in `/sso/callback`). Click **Register**.
5. On the overview page, note the **Application (client) ID** and the **Directory (tenant) ID**.
6. Go to **Certificates & secrets → New client secret**. Choose a validity period and copy the **Value** straight away (not the secret ID). The value can't be viewed later. Also note the expiry date.
7. Under **API permissions**, check that the delegated permissions `openid`, `email` and `profile` are present. If not, add them via **Add a permission → Microsoft Graph → Delegated permissions**.

## Step 2: set it up in TicketFox

1. Main menu (TicketFox logo) → **Settings** → **Functional settings → Login settings**. Scroll to the **Single sign-on (SSO)** block.
2. Turn on **Use SSO**. The other fields appear.
3. Fill in the fields (see below) and choose how SSO is used for each audience.
4. Leave emergency access on and save.
5. Test in a private browser window: on the login screen choose *Operator* or *Self-service portal* and click **Log in with Microsoft**.

## The fields

- **Button text** – what appears on the button after "Log in with". Default: `Microsoft`.
- **Issuer URL** – `https://login.microsoftonline.com/<directory-id>/v2.0`, with your Directory (tenant) ID from step 1.
- **Client ID** – the Application (client) ID from step 1.
- **Client secret** – the value of the client secret from step 1.
- **Operators** – *No SSO*, *SSO alongside password and passkey* (default) or *SSO only*.
- **Self-service portal** – *No SSO*, *SSO alongside login link by email* (default) or *SSO only*.
- **Emergency access: administrators (permission Environment settings) can always log in with a password** – on by default. See below.

Want to show your own sentence above the SSO button, such as "Staff sign in with their work account"? Set it under **Look & feel (branding)** → **Text above the SSO button**.

## How matching works

- TicketFox matches on **email address**. Accounts are never created automatically: the operator or person must already exist in TicketFox, with the same email address.
- An operator must be active and have *Has access*.
- A requester must be active and have access to the self-service portal.
- TicketFox uses the email address Microsoft sends along. If it's missing, TicketFox uses the sign-in name (UPN). If the UPN differs from the email address in TicketFox, sign-in fails.

## SSO only and emergency access

If you choose *SSO only*, password, passkey and "Forgot password" disappear from the login screen (and for the portal, the login link too). With emergency access on, the operator login screen shows an *Emergency access for administrators* link. Administrators with write access to *Login and security* can use it to still sign in with their password, for example if Microsoft has an outage or the client secret has expired. Other operators get the message "Sign-in is via Microsoft." when they try a password.

## Two-step verification

People who sign in via SSO don't get extra two-step verification from TicketFox, even if *Require two-factor authentication* is on. Microsoft handles the second factor, for example with MFA or Conditional Access.

## Tips

- Start with *SSO alongside password and passkey*. Only switch to *SSO only* once everyone has successfully signed in via Microsoft.
- Make sure at least one administrator has a working password before you choose *SSO only*.
- Set a reminder for the client secret's expiry date. Create a new secret in Entra in good time and enter it in TicketFox.
- Do all operators sign in via SSO? Then you can turn off **"Forgot password" for operators** in the login settings.

## Common problems

- **"There is no operator with email address … who is allowed to sign in."** – The email address in Microsoft doesn't match the one in TicketFox, or the operator is archived or doesn't have *Has access*. Correct the email address or turn on access.
- **"You do not (yet) have access to the self-service portal with …"** – No person exists with this email address, or the person is archived or has no portal access.
- **"The identity provider cannot be reached or the issuer URL is incorrect."** – Check the Issuer URL: correct directory ID and ending in `/v2.0`.
- **"Signing in to the identity provider failed: …"** – Usually a wrong or expired client secret, or a redirect URI that doesn't exactly match the address in TicketFox.
- **"The response from the identity provider is invalid."** – Often a wrong Client ID, or an Issuer URL from a different tenant.
- **"The sign-in attempt has expired. Please try again."** – Too much time passed between clicking the button and coming back (more than 15 minutes). Try again.

## See also

- [Single sign-on with Authentik, Google or another OpenID Connect provider](/security/sso-openid-connect)
- [Login settings: password policy, two-step verification and automatic logout](/security/login-settings)
- [Account locked or password forgotten](/security/account-locked)
- [Setting up branding: logo, colour and login screen](/getting-started/branding)
