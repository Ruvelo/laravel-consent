<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Policy version
    |--------------------------------------------------------------------------
    |
    | Stored with every choice. Bump it after a change to your cookie policy
    | (a new tool, a new category) and everyone is asked again. Letters,
    | digits, dots, dashes and underscores.
    |
    */

    'version' => env('CONSENT_VERSION', '1'),

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    |
    | What people can switch on or off, in the order the dialog lists them.
    | Keys are lowercase letters, digits, dashes and underscores.
    |
    | - required:    always on, shown as "Always on". Use it for what the site
    |                can't work without (sessions, CSRF, load balancing).
    | - consent_mode: the Google Consent Mode v2 types this category grants.
    | - label / description: override the translated text
    |                (lang key consent::consent.categories.<key>.label).
    |
    */

    'categories' => [
        'necessary' => [
            'required' => true,
            'consent_mode' => ['security_storage'],
        ],
        'analytics' => [
            'consent_mode' => ['analytics_storage'],
        ],
        'marketing' => [
            'consent_mode' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
        ],
        'preferences' => [
            'consent_mode' => ['functionality_storage', 'personalization_storage'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Consent Mode v2
    |--------------------------------------------------------------------------
    |
    | <x-consent::head /> sets every type to "denied" (except those of
    | required categories) before any Google tag runs, then updates them from
    | the visitor's choice.
    |
    */

    'consent_mode' => [
        'enabled' => env('CONSENT_MODE', true),

        // Milliseconds Google tags wait for an update before firing.
        'wait_for_update' => 500,

        // Redact ad click identifiers while ad_storage is denied.
        'ads_data_redaction' => true,

        // Pass ad click and session details through URLs while storage is denied.
        'url_passthrough' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | The cookie
    |--------------------------------------------------------------------------
    |
    | A first-party cookie, written in the browser, holding the version, the
    | categories switched on, when, and a random id. It is never encrypted
    | (Laravel's EncryptCookies skips it) so pages served from a cache still
    | work. 180 days follows the CNIL's six-month recommendation.
    |
    */

    'cookie' => [
        'name' => env('CONSENT_COOKIE', 'cookie_consent'),
        'days' => 180,
        'domain' => env('CONSENT_COOKIE_DOMAIN'),
        'same_site' => 'Lax',
    ],

    // A link to your cookie or privacy policy, shown in the banner and dialog.
    'policy_url' => env('CONSENT_POLICY_URL'),

    /*
    |--------------------------------------------------------------------------
    | Global Privacy Control
    |--------------------------------------------------------------------------
    |
    | When on, browsers that send the GPC signal (Sec-GPC: 1 or
    | navigator.globalPrivacyControl) get these categories off, and can't
    | switch them on from the dialog.
    |
    */

    'gpc' => [
        'enabled' => env('CONSENT_GPC', false),
        'categories' => ['marketing'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Recording choices on the server
    |--------------------------------------------------------------------------
    |
    | Off by default: nothing leaves the browser. With `record` on, each choice
    | is posted to the route below and fires Ruvelo\Consent\Events\ConsentGiven.
    | With `log.enabled` on as well, each one is also stored in a table, for
    | sites that need proof of consent (run php artisan migrate).
    |
    */

    'record' => env('CONSENT_RECORD', false),

    'log' => [
        'enabled' => env('CONSENT_LOG', false),
        'table' => 'consent_records',
        // Store the visitor's IP address with each record.
        'ip_address' => false,
        // Delete records older than this many days when model:prune runs
        // (see the README). null keeps them for good.
        'prune_after_days' => null,
    ],

    'route' => [
        'path' => 'consent',
        'middleware' => ['web', 'throttle:30,1'],
    ],

];
