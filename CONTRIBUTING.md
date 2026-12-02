# Contributing to TicketFox

Thank you for helping to improve TicketFox. This page explains how to report problems and how to send changes.

## Issues

- Search the existing issues first; your problem or idea may already be there.
- For a bug, describe what you did, what you expected and what happened instead. Include the error code from the error page if there is one, the TicketFox version and whether you run it self-hosted or on ticketfox.cloud.
- Security problems: do not open a public issue. Follow [SECURITY.md](SECURITY.md).

## Pull requests

- For anything larger than a small fix, open an issue first so we can agree on the approach before you put time into it.
- Keep a pull request focused on one change, and describe what it changes and why.
- Add or update tests for the behaviour you change.
- Every user-facing text must be translatable (see below).
- By submitting a pull request, you agree that your contribution is licensed under the same license as the project ([AGPL-3.0 with additional terms](LICENSE)).

## Development setup

TicketFox runs in Docker. `compose.yaml` starts the app, the queue worker, the scheduler, PostgreSQL, Redis, Reverb and Mailpit (to catch outgoing mail). Start it with `docker compose up -d`, and run the frontend dev server with `npm install` and `npm run dev`.

## Code style and tests

- PHP follows [Laravel Pint](https://laravel.com/docs/pint): run `composer lint`.
- The frontend (TypeScript and React) is checked and formatted with `npm run check`, or `npm run check:fix` to fix it.
- Run the full test suite with `composer test`. It runs the linters, the type check and the PHP tests.

## Translations

The source text in the code is English. Every other language is a JSON file in `lang/`, for example `lang/nl.json`, where the key is the English text and the value is the translation.

- In React, use `t('Save')` from `@/lib/i18n`; in PHP and Blade, use `__('Save')`.
- Use whole sentences as keys, with variables like `:name`, rather than gluing fragments together.
- When you add a text, add the Dutch translation to `lang/nl.json` as well.
- To add a new language, copy `lang/nl.json` to `lang/<code>.json` and translate the values. Pull requests with new or improved translations are very welcome.
