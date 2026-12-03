<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A visitor made a choice: Accept all, Reject all or their own selection.
 * Fired only when `consent.record` (or `consent.log.enabled`) is on.
 */
class ConsentGiven
{
    use Dispatchable;

    /**
     * @param  list<string>  $allowed  Every category allowed, required ones included.
     * @param  list<string>  $denied  Every category switched off.
     */
    public function __construct(
        public readonly string $consentId,
        public readonly string $version,
        public readonly array $allowed,
        public readonly array $denied,
        public readonly ?Authenticatable $user = null,
    ) {}

    public function allows(string $category): bool
    {
        return in_array($category, $this->allowed, true);
    }
}
