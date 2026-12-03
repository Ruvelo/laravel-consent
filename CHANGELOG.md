# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/Ruvelo/laravel-consent/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Ruvelo/laravel-consent/releases/tag/v1.0.0
