<?php

declare(strict_types=1);

namespace Ruvelo\Consent\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Component;
use Ruvelo\Consent\Consent;

/**
 * `<x-consent::head />`: put it in <head>, before any Google tag.
 *
 * Sets Google Consent Mode's defaults (denied) and, for a returning visitor,
 * updates them from the cookie straight away. The output is the same for
 * every visitor, so pages stay cacheable.
 */
class Head extends Component
{
    public function __construct(public readonly ?string $nonce = null) {}

    public function render(): View
    {
        $consent = app(Consent::class);

        $defaults = $consent->consentModeDefaults();
        $defaults['wait_for_update'] = max(0, (int) config('consent.consent_mode.wait_for_update', 500));

        return $this->view('consent::components.head', [
            'consentMode' => (bool) config('consent.consent_mode.enabled', true),
            'defaults' => $defaults,
            'adsDataRedaction' => (bool) config('consent.consent_mode.ads_data_redaction', true),
            'urlPassthrough' => (bool) config('consent.consent_mode.url_passthrough', false),
            'scriptNonce' => $this->nonce ?? Vite::cspNonce(),
        ]);
    }
}
