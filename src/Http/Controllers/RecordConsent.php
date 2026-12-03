<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Ruvelo\Consent\Consent;
use Ruvelo\Consent\Events\ConsentGiven;
use Ruvelo\Consent\Models\ConsentRecord;

/**
 * POST /consent: the banner reports a choice it already stored in the
 * cookie. Only registered when recording is on.
 */
class RecordConsent
{
    public function __invoke(Request $request, Consent $consent): Response
    {
        $optional = array_keys($consent->optionalCategories());

        $data = $request->validate([
            'id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{1,64}$/'],
            'version' => ['required', 'string', Rule::in([$consent->version()])],
            'categories' => ['present', 'array', 'max:'.max(1, count($optional))],
            'categories.*' => ['string', Rule::in($optional)],
        ]);

        /** @var list<string> $chosen */
        $chosen = array_values(array_unique($data['categories']));
        $chosen = array_values(array_diff($chosen, $consent->blockedByGpc()));
        $required = array_keys(array_diff_key($consent->categories(), $consent->optionalCategories()));

        $allowed = array_values(array_filter(array_keys($consent->categories()), fn (string $key): bool => in_array($key, $required, true) || in_array($key, $chosen, true)));
        $denied = array_values(array_diff($optional, $chosen));
        $user = $request->user();

        if ($consent->logs()) {
            ConsentRecord::query()->create([
                'consent_id' => $data['id'],
                'user_id' => $user?->getAuthIdentifier() !== null ? (string) $user->getAuthIdentifier() : null,
                'version' => $data['version'],
                'allowed' => $allowed,
                'denied' => $denied,
                'ip_address' => config('consent.log.ip_address', false) ? $request->ip() : null,
                'created_at' => now(),
            ]);
        }

        ConsentGiven::dispatch($data['id'], $data['version'], $allowed, $denied, $user);

        return response()->noContent();
    }
}
