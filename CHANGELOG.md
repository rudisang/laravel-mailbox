# Changelog

All notable changes to `rudisang/laravel-mailbox` will be documented in this file.

## Unreleased

Nothing yet.

## v0.2.2 - 2026-12-30

- Fixed an unstyled Herd Studio toolbar covering the mailbox. The inbox, message pages and missing-message page now authorise only the mailbox script with a fresh nonce on each response. Herd Studio remains available elsewhere in the application.
- Existing captures, sandboxed previews and application settings are unchanged.

## v0.2.1 - 2026-12-30

- Fixed missing site logos and header backgrounds in HTML previews. Mailbox embeds supported images from the application's public directory and linked public disk. It keeps the sandbox and blocks network requests, including tracking pixels.
- The inbox and message detail now show capture times and calendar days in `app.timezone`. Machine-readable timestamps remain in UTC.
- Raised the minimum versions for [Laravel](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr), [Masterminds HTML5](https://github.com/Masterminds/html5-php/security/advisories/GHSA-c8mh-53w2-xfxq), Symfony [HTML Sanitizer](https://symfony.com/cve-2026-151736), [Mailer](https://symfony.com/cve-2026-149610) and [Mime](https://symfony.com/cve-2026-149604) to include security fixes. See the [upgrade guide](UPGRADE.md#v021) for the supported versions.
- Updated development dependencies, Playwright, axe and GitHub Actions. CI now covers Laravel 13 on PHP 8.6.

## v0.2.0 - 2026-09-02

- Mailbox UI: added opt-in browser notifications for newly captured mail. A toolbar bell asks for browser permission on click, remembers the choice per browser, explains how to re-allow blocked notifications, and points plain `http://` sites at HTTPS or `localhost`. Notifications show the subject and sender and open the message when clicked; background polling tightens to five seconds while they are on.
- Mailbox UI: the Message-ID in the message header is shortened to fit and copies its full value on click.
- Status endpoint: `GET /api/status?since=<seq>` now includes `arrived` and up to five `recent` previews when mail was captured after the given sequence. Existing keys and ETag behaviour are unchanged.

## v0.1.0 - 2026-09-02

- Capture kernel: added the fail-closed local transport, crash-safe exact raw MIME capture, envelope and original-recipient preservation, bounded structured extraction, SQLite index, retention, repair, and concurrency support.
- Mailbox UI: added the responsive accessible inbox, secure sandboxed HTML and text previews, headers/envelope/MIME/raw/attachment/link views, diagnostics, search, filters, themes, viewport presets, and keyboard navigation.
- Testing API: added namespace-isolated final-output queries and assertions, queue payload propagation for real workers, high-water capture waits, field-aware snapshots, fixtures, and unchanged `.eml` export.
- Diagnostics: added versioned compatibility and security findings plus JSON and JUnit artifact writers for CI.
