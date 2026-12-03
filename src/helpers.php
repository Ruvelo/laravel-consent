<?php

declare(strict_types=1);

use Ruvelo\Consent\Consent;

if (! function_exists('consent')) {
    /**
     * The visitor's consent: consent()->allows('analytics').
     */
    function consent(): Consent
    {
        return app(Consent::class);
    }
}
