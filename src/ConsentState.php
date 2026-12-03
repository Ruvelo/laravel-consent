<?php

declare(strict_types=1);

namespace Ruvelo\Consent;

use Carbon\CarbonImmutable;

/**
 * One visitor's stored choice: what the cookie holds.
 *
 * The cookie value is "version|category,category|unix time|id", written by
 * the banner's script; this class reads it and can write the same format.
 */
final class ConsentState
{
    /**
     * @param  list<string>  $categories  The optional categories switched on.
     */
    public function __construct(
        public readonly string $version,
        public readonly array $categories,
        public readonly CarbonImmutable $givenAt,
        public readonly string $id,
    ) {}

    /**
     * Null when the value is missing or malformed.
     */
    public static function parse(?string $value): ?self
    {
        if ($value === null || strlen($value) > 1024) {
            return null;
        }

        $parts = explode('|', $value);

        if (count($parts) !== 4) {
            return null;
        }

        [$version, $categories, $time, $id] = $parts;

        if (! self::isToken($version) || ! ctype_digit($time) || preg_match('/^[A-Za-z0-9-]{1,64}$/', $id) !== 1) {
            return null;
        }

        $list = $categories === '' ? [] : explode(',', $categories);

        foreach ($list as $category) {
            if (! self::isToken($category)) {
                return null;
            }
        }

        return new self($version, array_values(array_unique($list)), CarbonImmutable::createFromTimestamp((int) $time), $id);
    }

    public function toCookieValue(): string
    {
        return implode('|', [$this->version, implode(',', $this->categories), $this->givenAt->getTimestamp(), $this->id]);
    }

    public static function isToken(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9._-]{1,64}$/', $value) === 1;
    }
}
