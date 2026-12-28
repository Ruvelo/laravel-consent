# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.0] - 2026-12-28

### Added

- The banner and dialog take your app's look with no views to publish: the shared `--ruvelo-*` CSS variables (`bg`, `ink`, `line`, `muted`, `accent`, `on-accent`, `font`, `radius`) carry your colours, font and radius, and the other shades are worked out from them. Without them nothing changes.

## [1.1.0] - 2026-12-26

### Fixed

- Consent Mode left out any type no category grants (remove `preferences` and `functionality_storage` and `personalization_storage` went unset rather than denied). All seven types are now always in the default and in every update, denied unless granted, as 1.0.0 promised.
- With recording on, the inlined config carried the CSRF token, so a cached page served one visitor's token to everyone and recording failed with a silent 419 (Laravel checks `X-CSRF-TOKEN` before `X-XSRF-TOKEN`). The token is gone from the page; the script sends only the visitor's `XSRF-TOKEN` cookie, which Laravel's `web` middleware sets.

### Changed

- `Consent::script()` reads and minifies each script once per process instead of on every render.

### Added

- `consent.log.prune_after_days` (off by default): `model:prune` deletes consent records older than that.
- CI runs the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 17 as well as SQLite.

## [1.0.0] - 2026-12-04

First release.

### Added

- `<x-consent::banner />`: Accept all, Reject all and Choose, equally prominent; a "Choose" dialog with one switch per category (necessary always on, analytics, marketing, preferences by default; configurable). Rendered hidden and shown by its script to visitors who haven't chosen, so pages stay cacheable.
- `<x-consent::head />`: Google Consent Mode v2 defaults (`gtag('consent', 'default', …)`, every type denied except those of required categories, `wait_for_update`, `ads_data_redaction`, optional `url_passthrough`) before any tag, and the returning visitor's choice replayed with `gtag('consent', 'update', …)`.
- Categories map to the seven Consent Mode types (`ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage`, `functionality_storage`, `personalization_storage`, `security_storage`); unknown type names are refused.
- The choice in a first-party `cookie_consent` cookie (version, categories, time, random id), 180 days, skipped by Laravel's cookie encryption. Bumping `consent.version` asks everyone again.
- `<x-consent::settings />` and `data-consent-open` to reopen the dialog.
- `@consent('analytics') … @endconsent`, `@unlessconsent`, and `consent()->allows()`, `denies()`, `allowed()`, `hasChoice()`, `state()`, `gpc()`, `categories()`, `consentModeFor()`.
- In the browser: `window.Consent` (`allows`, `hasChoice`, `acceptAll`, `rejectAll`, `save`, `open`), the `consent:change` event, and `<script type="text/plain" data-consent="…">` scripts that run once their category is allowed.
- Optional Global Privacy Control support (`CONSENT_GPC`): GPC turns marketing off and locks it.
- Optional recording (`CONSENT_RECORD`): each choice is posted to `POST /consent` and fires `ConsentGiven`. Optional proof-of-consent log (`CONSENT_LOG`) in a `consent_records` table, IP address opt-in.
- English, French, Spanish and German translations.
- Accessible: a labelled region, a native modal dialog with focus kept inside and returned on close, labelled switches. Light and dark, themable through `--consent-*` CSS variables, no external assets, CSP nonce support.
- `UnknownCategory` and `InvalidConfiguration` exceptions.
- Laravel Boost guidelines in `resources/boost/guidelines/core.blade.php`.

[Unreleased]: https://github.com/Ruvelo/laravel-consent/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/Ruvelo/laravel-consent/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-consent/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-consent/releases/tag/v1.0.0
