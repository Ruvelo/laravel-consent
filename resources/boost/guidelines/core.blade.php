@verbatim
## Laravel Consent (ruvelo/laravel-consent)

A cookie-consent banner that drives Google Consent Mode v2. Visitors choose Accept all, Reject all or Choose (per category); the choice is stored in a first-party cookie written in the browser. Nothing is stored on the server unless `consent.record` or `consent.log.enabled` is on.

### Setup

Put the head component in `<head>` before any Google tag (gtag.js or Tag Manager), and the banner once, right after `<body>`:

<code-snippet name="Layout" lang="blade">
<head>
    <x-consent::head />
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXX"></script>
    <script>gtag('js', new Date()); gtag('config', 'G-XXXXXXX');</script>
</head>
<body>
    <x-consent::banner />
    ...
    <footer><x-consent::settings /></footer>
</body>
</code-snippet>

- `<x-consent::head />` defines `dataLayer` and `gtag`, calls `gtag('consent', 'default', …)` with every type denied (except those of required categories) and `wait_for_update`, then replays a returning visitor's choice with `gtag('consent', 'update', …)`. Its output is the same for every visitor, so pages stay cacheable.
- Google tags can load unconditionally after it: Consent Mode holds them back. Don't wrap gtag.js in `@consent`.
- `<x-consent::settings />` (or any element with `data-consent-open`, or `Consent.open()` in JS) reopens the dialog.

### Categories and Consent Mode

`consent.categories` lists the categories in order. Defaults: `necessary` (required, `security_storage`), `analytics` (`analytics_storage`), `marketing` (`ad_storage`, `ad_user_data`, `ad_personalization`), `preferences` (`functionality_storage`, `personalization_storage`). Each has `required` and `consent_mode`; labels come from `consent::consent.categories.<key>.label` or a `label` key. Only the seven Consent Mode v2 type names are accepted.

### Loading other scripts only with consent

<code-snippet name="Server side: rendered only when allowed" lang="blade">
@consent('analytics')
    <script defer src="https://plausible.io/js/script.js" data-domain="example.com"></script>
@endconsent
</code-snippet>

<code-snippet name="Browser side: runs as soon as the visitor accepts, no reload" lang="blade">
<script type="text/plain" data-consent="marketing" src="https://connect.facebook.net/en_US/fbevents.js"></script>
</code-snippet>

<code-snippet name="PHP" lang="php">
if (consent()->allows('analytics')) { /* … */ }
consent()->hasChoice();   // false until the visitor chooses under the current version
consent()->allowed();     // ['necessary', 'analytics']
</code-snippet>

`@consent` reads the cookie, so it varies per visitor: don't use it on pages served from a full-page cache; use `type="text/plain" data-consent="…"` there. Asking about an unconfigured category throws `Ruvelo\Consent\Exceptions\UnknownCategory`.

In JavaScript: `Consent.allows('analytics')`, `Consent.acceptAll()`, `Consent.rejectAll()`, `Consent.save(['analytics'])`, and `document.addEventListener('consent:change', e => e.detail.categories)`.

### Policy changes, GPC, proof of consent

- Bump `consent.version` (`CONSENT_VERSION`) after changing the cookie policy: everyone is asked again.
- `consent.gpc.enabled` (`CONSENT_GPC=true`): browsers sending Global Privacy Control get `consent.gpc.categories` (marketing) off and locked.
- `consent.record` (`CONSENT_RECORD=true`): each choice is posted to `POST /consent` and fires `Ruvelo\Consent\Events\ConsentGiven` (`consentId`, `version`, `allowed`, `denied`, `user`). `consent.log.enabled` (`CONSENT_LOG=true`) also stores it in `consent_records` (`Ruvelo\Consent\Models\ConsentRecord`); run `php artisan migrate`. The IP address is stored only with `consent.log.ip_address`.

### Don't

- Don't add a second `gtag('consent', 'default', …)` or define `dataLayer` before the head component with other defaults.
- Don't make "Accept all" more prominent than "Reject all"; restyle through the `--consent-*` CSS variables or `php artisan vendor:publish --tag=consent-views`, keeping the buttons equal.
- Don't set the consent cookie from PHP in another format; use the banner or `Consent.save()`.
- Don't read the cookie by hand: use `consent()`.
@endverbatim
