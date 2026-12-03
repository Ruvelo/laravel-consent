@once
<script{!! \Ruvelo\Consent\Consent::nonce($scriptNonce ?? null) !!} data-consent-core>
{!! $consentScript !!}({!! $consentConfig !!});
</script>
@endonce
