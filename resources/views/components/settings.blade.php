<button type="button" {{ $attributes->class('consent-settings-link') }} data-consent-open hidden>{{ $slot->isEmpty() ? __('consent::consent.settings') : $slot }}</button>
