<?php

declare(strict_types=1);

namespace Ruvelo\Consent;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Ruvelo\Consent\Exceptions\InvalidConfiguration;
use Ruvelo\Consent\Exceptions\UnknownCategory;

/**
 * The visitor's consent, read from the cookie on the current request.
 *
 * Reached through `consent()`, `@consent('analytics')` or the container.
 * It reads the request each time it's asked, so it's safe in long-running
 * workers and never caches one visitor's choice for another.
 *
 * @phpstan-type Category array{key: string, label: string, description: string, required: bool, consent_mode: list<string>}
 */
class Consent
{
    /**
     * Google Consent Mode v2 consent types.
     *
     * @see https://developers.google.com/tag-platform/security/concepts/consent-mode
     */
    public const CONSENT_MODE_TYPES = [
        'ad_storage',
        'ad_user_data',
        'ad_personalization',
        'analytics_storage',
        'functionality_storage',
        'personalization_storage',
        'security_storage',
    ];

    public function __construct(private readonly Container $app) {}

    /**
     * Whether the visitor allows a category. Required categories always are;
     * the others only once the visitor switched them on, under the current
     * policy version, and not while Global Privacy Control turns them off.
     *
     * @throws UnknownCategory
     */
    public function allows(string $category): bool
    {
        $categories = $this->categories();

        if (! isset($categories[$category])) {
            throw UnknownCategory::named($category, array_keys($categories));
        }

        if ($categories[$category]['required']) {
            return true;
        }

        if (in_array($category, $this->blockedByGpc(), true)) {
            return false;
        }

        return in_array($category, $this->state()->categories ?? [], true);
    }

    /**
     * @throws UnknownCategory
     */
    public function denies(string $category): bool
    {
        return ! $this->allows($category);
    }

    /**
     * Every category the visitor allows, required ones included.
     *
     * @return list<string>
     */
    public function allowed(): array
    {
        return array_values(array_filter(array_keys($this->categories()), fn (string $key): bool => $this->allows($key)));
    }

    /**
     * Whether the visitor has made a choice under the current policy version.
     */
    public function hasChoice(): bool
    {
        return $this->state() !== null;
    }

    /**
     * The visitor's stored choice, or null when there is none for the
     * current version. Categories no longer configured are dropped.
     */
    public function state(): ?ConsentState
    {
        $value = $this->request()->cookie($this->cookieName());
        $state = ConsentState::parse(is_string($value) ? $value : null);

        if ($state === null || $state->version !== $this->version()) {
            return null;
        }

        $optional = array_keys($this->optionalCategories());

        return new ConsentState(
            $state->version,
            array_values(array_intersect($state->categories, $optional)),
            $state->givenAt,
            $state->id,
        );
    }

    /**
     * The categories, in order, with their translated label and description.
     *
     * @return array<string, Category>
     */
    public function categories(): array
    {
        $configured = config('consent.categories', []);

        if (! is_array($configured) || $configured === []) {
            throw new InvalidConfiguration('consent.categories must list at least one category.');
        }

        $categories = [];

        foreach ($configured as $key => $definition) {
            $key = (string) $key;
            $definition = is_array($definition) ? $definition : [];

            if (preg_match('/^[a-z0-9_-]{1,64}$/', $key) !== 1) {
                throw new InvalidConfiguration("The consent category key [{$key}] may only hold lowercase letters, digits, dashes and underscores.");
            }

            $types = array_values(array_map('strval', (array) ($definition['consent_mode'] ?? [])));

            foreach ($types as $type) {
                if (! in_array($type, self::CONSENT_MODE_TYPES, true)) {
                    throw new InvalidConfiguration("The consent category [{$key}] lists [{$type}], which isn't a Google Consent Mode type. Use one of: ".implode(', ', self::CONSENT_MODE_TYPES).'.');
                }
            }

            $categories[$key] = [
                'key' => $key,
                'label' => $this->text($definition['label'] ?? null, "consent::consent.categories.{$key}.label", Str::headline($key)),
                'description' => $this->text($definition['description'] ?? null, "consent::consent.categories.{$key}.description", ''),
                'required' => (bool) ($definition['required'] ?? false),
                'consent_mode' => $types,
            ];
        }

        return $categories;
    }

    /**
     * @return array<string, Category>
     */
    public function optionalCategories(): array
    {
        return array_filter($this->categories(), fn (array $category): bool => ! $category['required']);
    }

    /**
     * The policy version choices are stored under.
     */
    public function version(): string
    {
        $version = config('consent.version', '1');
        $version = is_scalar($version) ? (string) $version : '';

        if (! ConsentState::isToken($version)) {
            throw new InvalidConfiguration('consent.version may only hold letters, digits, dots, dashes and underscores.');
        }

        return $version;
    }

    public function cookieName(): string
    {
        $name = config('consent.cookie.name');

        return is_string($name) && $name !== '' ? $name : 'cookie_consent';
    }

    /**
     * Whether the current request carries the Global Privacy Control signal
     * and the site respects it.
     */
    public function gpc(): bool
    {
        return (bool) config('consent.gpc.enabled', false) && $this->request()->header('Sec-GPC') === '1';
    }

    /**
     * The categories Global Privacy Control turns off for this request.
     *
     * @return list<string>
     */
    public function blockedByGpc(): array
    {
        return $this->gpc() ? $this->gpcCategories() : [];
    }

    /**
     * The categories Global Privacy Control turns off when it's respected.
     *
     * @return list<string>
     */
    public function gpcCategories(): array
    {
        if (! config('consent.gpc.enabled', false)) {
            return [];
        }

        $optional = array_keys($this->optionalCategories());

        return array_values(array_intersect(array_map('strval', (array) config('consent.gpc.categories', [])), $optional));
    }

    /**
     * The Consent Mode state before anyone chooses: denied, except for the
     * types of required categories.
     *
     * @return array<string, 'granted'|'denied'>
     */
    public function consentModeDefaults(): array
    {
        $required = array_keys(array_filter($this->categories(), fn (array $category): bool => $category['required']));

        return $this->consentModeFor($required);
    }

    /**
     * The Consent Mode state for a set of allowed categories. A type is
     * granted when any allowed category grants it. Every Consent Mode v2
     * type is in the result, denied unless granted, even one no category
     * maps.
     *
     * @param  list<string>  $allowed
     * @return array<string, 'granted'|'denied'>
     */
    public function consentModeFor(array $allowed): array
    {
        $state = [];

        foreach ($this->categories() as $key => $category) {
            foreach ($category['consent_mode'] as $type) {
                $granted = ($state[$type] ?? 'denied') === 'granted' || in_array($key, $allowed, true);
                $state[$type] = $granted ? 'granted' : 'denied';
            }
        }

        foreach (self::CONSENT_MODE_TYPES as $type) {
            $state[$type] ??= 'denied';
        }

        return $state;
    }

    /**
     * Whether choices are posted to the server (for the event or the log).
     */
    public function records(): bool
    {
        return (bool) config('consent.record', false) || $this->logs();
    }

    public function logs(): bool
    {
        return (bool) config('consent.log.enabled', false);
    }

    /**
     * What the browser script needs, as plain data.
     *
     * @return array<string, mixed>
     */
    public function clientConfig(): array
    {
        $categories = $this->categories();

        return [
            'version' => $this->version(),
            'cookie' => [
                'name' => $this->cookieName(),
                'days' => max(1, (int) config('consent.cookie.days', 180)),
                'domain' => is_string($domain = config('consent.cookie.domain')) && $domain !== '' ? $domain : null,
                'sameSite' => is_string($sameSite = config('consent.cookie.same_site')) && $sameSite !== '' ? $sameSite : 'Lax',
            ],
            'categories' => array_map(fn (array $category): array => [
                'required' => $category['required'],
                'consentMode' => $category['consent_mode'],
            ], $categories),
            'gpc' => $this->gpcCategories(),
            'consentMode' => (bool) config('consent.consent_mode.enabled', true),
        ];
    }

    /**
     * Minified scripts, read once per process.
     *
     * @var array<string, string>
     */
    private static array $scripts = [];

    /**
     * The contents of one of the package's scripts, for inlining.
     */
    public static function script(string $name): string
    {
        return self::$scripts[$name = basename($name)] ??= self::minify($name);
    }

    private static function minify(string $name): string
    {
        $source = (string) file_get_contents(dirname(__DIR__).'/resources/js/'.$name.'.js');

        // Drop the header comment, whole-line comments and indentation: the
        // readable source stays in resources/js, the page gets less.
        $source = (string) preg_replace('~\A/\*.*?\*/\s*~s', '', $source);
        $source = (string) preg_replace('~^[ \t]*//.*\n~m', '', $source);

        return trim((string) preg_replace('~^[ \t]+~m', '', $source));
    }

    /**
     * JSON that is safe inside a <script> element.
     */
    public static function json(mixed $value): string
    {
        return (string) json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * A ` nonce="…"` attribute for an inline <script> or <style>, or nothing.
     */
    public static function nonce(?string $nonce): string
    {
        return $nonce === null || $nonce === '' ? '' : ' nonce="'.e($nonce).'"';
    }

    private function text(mixed $override, string $key, string $fallback): string
    {
        if (is_string($override) && $override !== '') {
            return $override;
        }

        $translated = trans($key);

        return is_string($translated) && $translated !== $key ? $translated : $fallback;
    }

    private function request(): Request
    {
        return $this->app->make('request');
    }
}
