# Contributing to Laravel Consent

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **Bugs:** [open an issue](https://github.com/Ruvelo/laravel-consent/issues/new/choose) with the steps to reproduce, or go straight to a pull request with a failing test.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+, Composer and Node 20+ (for the JavaScript tests; no npm install). No database server: tests run on in-memory SQLite.

```bash
git clone https://github.com/<you>/laravel-consent && cd laravel-consent
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer test:js` | The browser script in Node's test runner, in a small fake browser |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change. Feature tests live in `tests/Feature`, unit tests in `tests/Unit`, JavaScript tests in `tests/js`.
3. Keep the public API stable: `consent()` and `Ruvelo\Consent\Consent`, `ConsentState`, the components, `@consent`, `window.Consent`, the `consent:change` event, the cookie format, `ConsentGiven`, the model, exceptions and config keys. If you must change one, say so in the PR.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request. Screenshots help for anything visual.

## Checking the banner by hand

The banner's own script (`resources/js/banner.js`) drives the DOM, so it is checked by hand in a real browser before each release. In a fresh private window, on a page with both components and a gtag.js tag:

1. The banner shows. Tab reaches Accept all, Reject all and Choose in that order; they look the same.
2. Reject all: the banner hides; `dataLayer` holds the `default` then an `update` with everything optional denied; reload and the banner stays hidden.
3. Cookie settings reopens the dialog with the stored choice; focus is inside it, Tab and Shift+Tab wrap, Escape closes it and focus returns to the link.
4. Switch analytics on, Save choices: an `update` grants `analytics_storage` only; a `type="text/plain" data-consent="analytics"` script runs without a reload.
5. Bump `CONSENT_VERSION`: the banner is back.
6. With GPC on in the browser and `CONSENT_GPC=true`: marketing is off and locked, with its note.
7. Dark mode, a 360px wide window, and 200% zoom all read well.

## Where things live

```
src/Consent.php                  The PHP API behind consent() and @consent
src/ConsentState.php             The cookie format
src/View/Components/             <x-consent::head />, <x-consent::banner />, <x-consent::settings />
src/Http/Controllers/            POST /consent, only registered when recording
resources/js/consent.js          The browser store: cookie, Consent Mode updates, window.Consent
resources/js/banner.js           The banner and dialog behaviour
resources/views/                 Blade views; partials/styles.blade.php holds the CSS
lang/                            en, fr, es, de
```

## Style

- `declare(strict_types=1)` everywhere, typed properties and return types.
- No `@phpstan-ignore` or baseline entries: fix the cause.
- Comments explain *why*, not *what*.
- JavaScript stays small, dependency-free and ES5-friendly: it's inlined into every page.
- UI follows the [Ruvelo house style](https://github.com/Ruvelo/.github/blob/main/BRAND.md): CSS variables, no build step, light and dark. The banner renders inside other people's apps: keep its class names prefixed with `consent-` and its styles scoped. Accept and reject stay equally prominent.

By contributing you agree that your work is released under the [MIT license](LICENSE) and that you'll follow the [code of conduct](https://github.com/Ruvelo/.github/blob/main/CODE_OF_CONDUCT.md).
