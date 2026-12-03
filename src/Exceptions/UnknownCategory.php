<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Exceptions;

/**
 * A category was asked about that isn't in consent.categories: most likely a typo.
 */
class UnknownCategory extends ConsentException
{
    /**
     * @param  list<string>  $known
     */
    public static function named(string $category, array $known): self
    {
        return new self("The consent category [{$category}] isn't configured. Known categories: ".implode(', ', $known).'.');
    }
}
