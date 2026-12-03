@include('consent::partials.styles')
@include('consent::partials.core')
<div {{ $attributes->class('consent') }} data-consent-root>
    <section class="consent-banner" role="region" aria-labelledby="consent-banner-title" aria-describedby="consent-banner-text" data-consent-banner hidden>
        <h2 id="consent-banner-title" class="consent-title">{{ __('consent::consent.title') }}</h2>
        <p id="consent-banner-text" class="consent-text">
            {{ __('consent::consent.intro') }}
            @if ($policy)
                <a href="{{ $policy }}">{{ __('consent::consent.policy') }}</a>
            @endif
        </p>
        <div class="consent-actions">
            <button type="button" class="consent-btn" data-consent-action="accept">{{ __('consent::consent.accept_all') }}</button>
            <button type="button" class="consent-btn" data-consent-action="reject">{{ __('consent::consent.reject_all') }}</button>
            <button type="button" class="consent-btn" data-consent-action="choose" aria-haspopup="dialog">{{ __('consent::consent.choose') }}</button>
        </div>
    </section>

    <dialog class="consent-dialog" aria-labelledby="consent-dialog-title" aria-describedby="consent-dialog-text" data-consent-dialog>
        <form method="dialog" class="consent-form">
            <div class="consent-dialog-head">
                <h2 id="consent-dialog-title" class="consent-title">{{ __('consent::consent.dialog_title') }}</h2>
                <button type="button" class="consent-close" data-consent-action="close" aria-label="{{ __('consent::consent.close') }}">
                    <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" fill="none"/></svg>
                </button>
            </div>
            <p id="consent-dialog-text" class="consent-text">
                {{ __('consent::consent.dialog_intro') }}
                @if ($policy)
                    <a href="{{ $policy }}">{{ __('consent::consent.policy') }}</a>
                @endif
            </p>
            <ul class="consent-list">
                @foreach ($categories as $key => $category)
                    @php($off = in_array($key, $blocked, true))
                    <li class="consent-item">
                        <div class="consent-item-head">
                            <label class="consent-label" for="consent-category-{{ $key }}">{{ $category['label'] }}</label>
                            @if ($category['required'])
                                <span class="consent-badge">{{ __('consent::consent.always_on') }}</span>
                            @endif
                            <input type="checkbox" class="consent-switch" id="consent-category-{{ $key }}" value="{{ $key }}" data-consent-category
                                @if ($category['description'] !== '' || in_array($key, $gpcCategories, true)) aria-describedby="consent-category-{{ $key }}-text" @endif
                                @checked($category['required'] || (! $off && $consent->allows($key)))
                                @disabled($category['required'] || $off)>
                        </div>
                        @if ($category['description'] !== '' || in_array($key, $gpcCategories, true))
                            <div id="consent-category-{{ $key }}-text">
                                @if ($category['description'] !== '')
                                    <p class="consent-item-text">{{ $category['description'] }}</p>
                                @endif
                                @if (in_array($key, $gpcCategories, true))
                                    <p class="consent-item-text consent-gpc" data-consent-gpc-note="{{ $key }}" @if (! $off) hidden @endif>{{ __('consent::consent.gpc') }}</p>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="consent-actions">
                <button type="button" class="consent-btn" data-consent-action="save">{{ __('consent::consent.save') }}</button>
                <button type="button" class="consent-btn" data-consent-action="reject">{{ __('consent::consent.reject_all') }}</button>
                <button type="button" class="consent-btn" data-consent-action="accept">{{ __('consent::consent.accept_all') }}</button>
            </div>
        </form>
    </dialog>
</div>
<script{!! \Ruvelo\Consent\Consent::nonce($scriptNonce) !!} data-consent-banner-script>
{!! \Ruvelo\Consent\Consent::script('banner') !!}(document.querySelector('[data-consent-root]:not([data-ready])'));
</script>
