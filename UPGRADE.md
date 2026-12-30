# Upgrade Guide

## Upgrading within 0.x

Laravel Mailbox follows semantic versioning, but releases before 1.0 may include breaking changes in a minor release. Review [CHANGELOG.md](CHANGELOG.md) before changing the version constraint and run the full test suite against the new version.

Published configuration is copied into the host application and is not updated automatically. Compare your published `config/mailbox.php` with the package version after upgrading, especially for new security, retention, or limit settings. Rebuild Laravel's configuration and route caches after making changes.

The mailbox store contains disposable local-development captures, not application records or a stable external data format. Before an upgrade, export any message that must be retained with the UI or `$message->saveEml()`. If a release notes a storage incompatibility, clear the store with `php artisan mailbox:clear --force` and let the package recreate it.

## v0.2.1

This patch requires Laravel 12.77+ or 13.46+, `masterminds/html5` 2.15.1+, and Symfony HTML Sanitizer, Mailer and Mime 7.4.27+, 8.1.15+ or 8.2.2+ in their respective branches. If you already require `^0.2`, update the package and its dependencies together and check the resulting application lock file.

```bash
composer update rudisang/laravel-mailbox --with-all-dependencies
composer audit
```

No migration or configuration change is needed. Existing captures use the improved preview the next time you open them. [Site images](README.md#logos-and-header-images) come from current public files. Inline attachments and raw downloads retain the original message bytes. The mailbox displays capture times in `app.timezone`.

## v0.2.0

No upgrade steps. The status endpoint gained optional `arrived` and `recent` keys that only appear when the UI passes `since`; existing keys are unchanged. Browser notifications are a per-browser opt-in in the mailbox toolbar and need a secure page (`localhost`, `127.0.0.1`, or HTTPS).

## v0.1.0

This is the initial release. There are no upgrade steps from an earlier version.
