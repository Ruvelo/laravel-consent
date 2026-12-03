@if ($consentMode)
<script{!! \Ruvelo\Consent\Consent::nonce($scriptNonce) !!} data-consent-default>
window.dataLayer = window.dataLayer || [];
window.gtag = window.gtag || function () { dataLayer.push(arguments); };
gtag('consent', 'default', {!! \Ruvelo\Consent\Consent::json($defaults) !!});
@if ($adsDataRedaction)
gtag('set', 'ads_data_redaction', true);
@endif
@if ($urlPassthrough)
gtag('set', 'url_passthrough', true);
@endif
</script>
@endif
@include('consent::partials.core')
