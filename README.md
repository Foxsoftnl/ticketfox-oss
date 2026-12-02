<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/logo-dark.png">
    <img src="docs/logo.png" alt="TicketFox" width="248">
  </picture>
</p>

<p align="center">
  Open-source IT service management for service desks and IT teams.<br>
  Self-hosted, or hosted for you on <a href="https://ticketfox.cloud">ticketfox.cloud</a>.
</p>

<p align="center">
  <a href="https://docs.ticketfox.cloud">Documentation</a> ·
  <a href="#self-hosting">Self-hosting</a> ·
  <a href="https://ticketfox.cloud">ticketfox.cloud</a> ·
  <a href="CONTRIBUTING.md">Contributing</a>
</p>

---

TicketFox is a service desk and IT service management (ITSM) application. It covers the day-to-day ITIL processes of an IT team: incident and request handling, change management, problem management, asset management and a knowledge base, with a self-service portal for the people you support.

It is built for teams that work in it all day. Tickets, changes and assets open as cards in tabs, so you can keep several things open side by side. Lists and cards update live when a colleague changes something, and nearly everything can be done from the keyboard.

![TicketFox home page with tasks, news, major incidents and upcoming changes](docs/screenshots/home.png)

## Features

**Service desk**

- Tickets for first-line and second-line support, with categories, priority matrix, target dates and working hours
- Live updates, presence ("who has this ticket open") and a full timeline per ticket
- Sub-tickets, major incidents, escalation, standard solutions and time registration
- Mail import from IMAP or Microsoft 365: new mail becomes a ticket, replies become actions
- Email from within a ticket, with templates and your own branding

**ITIL processes**

- Changes: simple or extended, with phases, approvals, activities, templates and a change calendar
- Problems and known errors, linked to tickets, changes and assets
- Assets with your own asset types, designed in a template designer, plus relationship views, impact analysis and agreements for issued equipment
- Contracts with reminders and renewals
- Knowledge base with knowledge articles and news items, available to operators and in the portal

**For requesters**

- Self-service portal with services, forms (including conditional questions), "my requests", "my assets" and the knowledge base
- Portal designer for the home page, tiles and announcements
- Manager approval for requests

**Planning and automation**

- Planner for appointments and tickets, with schedules per operator
- Tasks and task series for recurring work
- Automations: email actions on triggers and conditions, ticket confirmations and satisfaction surveys

**Administration**

- Reports with your own sources, measures and filters, exported to CSV or printed to PDF
- Permission groups, operator groups, lookup lists and renaming of labels
- Single sign-on with Microsoft Entra ID or any OpenID Connect provider, passkeys and two-step verification
- Audit log, retention periods and anonymisation for GDPR
- Import from Excel or CSV, and export/import of a complete environment to move between a self-hosted installation and ticketfox.cloud
- English and Dutch, per user and per requester

**Mobile**

- TicketFox Mobile, a progressive web app for phones and tablets: tickets, assets with barcode scanning, tasks and push notifications

## Screenshots

<table>
  <tr>
    <td width="50%"><a href="docs/screenshots/ticket.png"><img src="docs/screenshots/ticket.png" alt="Ticket card with requester, details and timeline"></a><br><sub>Ticket card with the timeline of actions</sub></td>
    <td width="50%"><a href="docs/screenshots/major-incident.png"><img src="docs/screenshots/major-incident.png" alt="Major incident with linked tickets"></a><br><sub>Major incident</sub></td>
  </tr>
  <tr>
    <td><a href="docs/screenshots/change.png"><img src="docs/screenshots/change.png" alt="Extended change in the execution phase"></a><br><sub>Extended change with phases, activities and approvals</sub></td>
    <td><a href="docs/screenshots/problem.png"><img src="docs/screenshots/problem.png" alt="Problem registered as known error with workaround"></a><br><sub>Problem with a known error and workaround</sub></td>
  </tr>
  <tr>
    <td><a href="docs/screenshots/asset.png"><img src="docs/screenshots/asset.png" alt="Asset card of a laptop"></a><br><sub>Asset card, built from your own asset type</sub></td>
    <td><a href="docs/screenshots/person.png"><img src="docs/screenshots/person.png" alt="Person card"></a><br><sub>Person card</sub></td>
  </tr>
  <tr>
    <td><a href="docs/screenshots/knowledge.png"><img src="docs/screenshots/knowledge.png" alt="Knowledge article"></a><br><sub>Knowledge article</sub></td>
    <td><a href="docs/screenshots/portal.png"><img src="docs/screenshots/portal.png" alt="Self-service portal home page"></a><br><sub>Self-service portal</sub></td>
  </tr>
  <tr>
    <td><a href="docs/screenshots/login.png"><img src="docs/screenshots/login.png" alt="Login screen in the organisation's branding"></a><br><sub>Login screen in your own branding</sub></td>
    <td></td>
  </tr>
</table>

## Self-hosting

Install TicketFox on your own Linux server with one command:

```bash
curl -fsSL https://get.ticketfox.cloud | sudo bash
```

The installer sets up Docker and the TicketFox containers, and asks how TicketFox is reached: with a built-in web server and automatic HTTPS (Let's Encrypt), behind your own reverse proxy, or without a domain for a quick test. You then finish the setup in the browser: start fresh, or import an export from ticketfox.cloud or another server. The full guide is in the [installation documentation](https://docs.ticketfox.cloud/self-hosting/installation).

The Docker image is published as `ghcr.io/foxsoftnl/ticketfox-oss`.

**Requirements (guideline)**

- A Linux server; on Debian and Ubuntu the installer also installs Docker
- 2 CPU cores and 4 GB RAM for a typical service desk
- A domain name that points to the server
- An SMTP server or Microsoft 365 mailbox for outgoing mail

**Management page**

Every self-hosted installation has its own [management page](https://docs.ticketfox.cloud/self-hosting/management-page), with its own password, for the administrator of the server:

- status and live performance of the server, database, queue and containers
- updates: see the latest version and install it with one click
- backups: every night automatically, encrypted, plus on demand; download and restore
- an acceptance environment: create it as a copy of production, refresh it and delete it
- the log, with a filter for errors

| | With the built-in HTTPS | Own proxy or test |
| --- | --- | --- |
| TicketFox (production) | `https://<domain>` | `http://<server>:8080` |
| Acceptance environment | `https://<domain>:8443` | `http://<server>:8081` |
| Management page | `https://<domain>:9443` | `http://<server>:9090` |

## Hosted on ticketfox.cloud

Prefer not to run a server yourself? [ticketfox.cloud](https://ticketfox.cloud) is TicketFox hosted and maintained by Foxsoft. With the environment export and import you can move from self-hosted to ticketfox.cloud, and back again.

## Documentation

The user and administrator documentation is at [docs.ticketfox.cloud](https://docs.ticketfox.cloud), in English and Dutch.

## Tech stack

- [Laravel](https://laravel.com) (PHP 8.3+)
- [React](https://react.dev) with [Inertia.js](https://inertiajs.com) and Tailwind CSS
- [PostgreSQL](https://www.postgresql.org) with one database per environment
- [Redis](https://redis.io) for queues and cache
- [Laravel Reverb](https://reverb.laravel.com) for live updates over WebSockets

## Contributing

Bug reports, ideas, translations and pull requests are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) before you start. To report a security issue, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

## License

TicketFox is free software, licensed under the [GNU Affero General Public License version 3 only](LICENSE) (AGPL-3.0-only), with additional terms under section 7.

In short: anyone may use, modify and share TicketFox, also to offer it to others over a network, provided that the "Powered by Foxsoft TicketFox" notice and the TicketFox logo always stay visible in the user interface. See [LICENSE](LICENSE) for the exact wording.

## Trademark

"TicketFox" and the TicketFox logo are trademarks of Foxsoft. The license covers the code, not the name. You may use the name to refer to the project, but a modified version must not be released under the TicketFox name. See [TRADEMARK.md](TRADEMARK.md).

Copyright © 2026 Foxsoft
