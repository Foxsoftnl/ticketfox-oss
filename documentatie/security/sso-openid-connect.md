---
title: "Single sign-on with Authentik, Google or another OpenID Connect provider"
description: "Connect TicketFox to Authentik, Google, Keycloak or another identity provider that supports OpenID Connect, so users sign in with their existing account."
source: "KI 000018"
---

# Single sign-on with Authentik, Google or another OpenID Connect provider

TicketFox supports single sign-on via OpenID Connect, an open standard. So besides Microsoft Entra ID, it also works with other identity providers, such as Authentik, Keycloak or Google. This page describes what to set up at the provider and in TicketFox. How it works (matching on email address, a choice per audience, emergency access) is the same as with Microsoft and is described in more detail in [Set up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra).

## Before you start

- In TicketFox you need the permission *Login and security (login settings, password policy, SSO)* (write).
- At the provider you need administrator rights to create an application (client).
- Look up the redirect URI: in TicketFox it's shown in the explanation above the **Single sign-on (SSO)** block in the login settings. It ends in `/sso/callback`. The same address applies to operators and the self-service portal.

## What TicketFox expects from the provider

- **Discovery** – the provider publishes its settings at `<issuer-url>/.well-known/openid-configuration`. Open that address in your browser: if you see JSON text, the Issuer URL is correct.
- **Confidential client** – with a Client ID and a client secret. TicketFox sends the secret in the token request (method `client_secret_post`) and also uses PKCE.
- **Scopes** – `openid email profile`.
- **Email address** – TicketFox looks for the email address in the `email` claim, otherwise in `preferred_username` or `upn`, and otherwise via the provider's userinfo endpoint. Without an email address, nobody can sign in.

## Step 1: create an application at the provider

### Authentik

1. Under **Applications → Providers**, create an *OAuth2/OpenID Provider* with client type *Confidential*.
2. Enter the address from TicketFox under the redirect URIs.
3. Under **Applications → Applications**, create an application, for example with slug `ticketfox`, and link the provider.
4. Note the Client ID and Client Secret. The Issuer URL is `https://auth.yourorganisation.com/application/o/ticketfox/` (with your domain and slug).

### Google Workspace

1. In the Google Cloud Console, under **APIs & Services → Credentials**, create an *OAuth client ID* of type *Web application*. If needed, set up the OAuth consent screen first (type *Internal* if only your own domain may sign in).
2. Add the address from TicketFox under **Authorised redirect URIs**.
3. Note the client ID and client secret. The Issuer URL is `https://accounts.google.com`.

### Keycloak

1. In the right realm, create a client of type *OpenID Connect* with *Client authentication* on.
2. Enter the address from TicketFox under **Valid redirect URIs**.
3. Note the client ID and secret (*Credentials* tab). The Issuer URL is `https://<server>/realms/<realm>`.

## Step 2: set it up in TicketFox

1. Main menu (TicketFox logo) → **Settings** → **Functional settings → Login settings**, block **Single sign-on (SSO)**.
2. Turn on **Use SSO**.
3. Fill in **Button text**, for example `Authentik` or `Google`. The button is then called "Log in with Authentik". The default is `Microsoft`, so change it.
4. Fill in **Issuer URL**, **Client ID** and **Client secret**.
5. Under **Operators** and **Self-service portal**, choose how SSO is used: *No SSO*, alongside the normal sign-in method, or *SSO only*.
6. Leave emergency access on, save and test in a private window.

## Tips

- Accounts are never created automatically. Operators and persons must already exist in TicketFox, with the same email address as at the provider.
- Test with SSO alongside password first. Only then choose *SSO only*.
- People who sign in via SSO don't get extra two-step verification from TicketFox. Arrange the second factor at the provider.
- Stuck on your first connection? Contact whoever manages your TicketFox installation; if you use ticketfox.cloud, contact ticketfox.cloud support.

## Common problems

- **"The identity provider cannot be reached or the issuer URL is incorrect."** – The discovery address doesn't return valid settings. Check the Issuer URL in your browser with `/.well-known/openid-configuration` added.
- **"The identity provider did not provide an email address."** – The provider doesn't send an email address. Make sure the `email` scope is allowed and that users have an email address.
- **"Signing in to the identity provider failed: …"** – Usually a wrong client secret, a redirect URI that doesn't match exactly, or a provider that only accepts the secret via a different method.
- **"The response from the identity provider is invalid."** – Often a wrong Client ID, or an issuer that doesn't match what the provider puts in its tokens.

## See also

- [Set up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra)
- [Login settings: password policy, two-step verification and automatic logout](/security/login-settings)
- [Account locked or password forgotten](/security/account-locked)
