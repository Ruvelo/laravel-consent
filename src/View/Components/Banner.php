<?php

declare(strict_types=1);

namespace Ruvelo\Consent\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Component;
use Ruvelo\Consent\Consent;

/**
 * `<x-consent::banner />`: the banner and the "Choose" dialog. Put it once
 * in the layout, ideally right after <body> so keyboard users reach it first.
 *
 * Rendered hidden; its script shows it to visitors who haven't chosen yet.
 * Without JavaScript nothing that needs consent can run, so it stays hidden.
 */
class Banner extends Component
{
    public function __construct(
        public readonly ?string $policyUrl = null,
        public readonly ?string $nonce = null,
    ) {}

    public function render(): View
    {
        $consent = app(Consent::class);
        $policy = $this->policyUrl ?? config('consent.policy_url');

        return $this->view('consent::components.banner', [
            'categories' => $consent->categories(),
            'consent' => $consent,
            'gpcCategories' => $consent->gpcCategories(),
            'blocked' => $consent->blockedByGpc(),
            'policy' => is_string($policy) && $policy !== '' ? $policy : null,
            'scriptNonce' => $this->nonce ?? Vite::cspNonce(),
        ]);
    }
}
