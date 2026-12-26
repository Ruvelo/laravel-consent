<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\Consent\Consent;
use Ruvelo\Consent\Exceptions\InvalidConfiguration;
use Ruvelo\Consent\Tests\TestCase;

class HeadTest extends TestCase
{
    public function test_it_sets_every_type_to_denied_by_default_except_required_ones(): void
    {
        $html = Blade::render('<x-consent::head />');

        $this->assertStringContainsString(
            "gtag('consent', 'default', {\"security_storage\":\"granted\",\"analytics_storage\":\"denied\",\"ad_storage\":\"denied\",\"ad_user_data\":\"denied\",\"ad_personalization\":\"denied\",\"functionality_storage\":\"denied\",\"personalization_storage\":\"denied\",\"wait_for_update\":500});",
            $html,
        );
        $this->assertStringContainsString("gtag('set', 'ads_data_redaction', true);", $html);
        $this->assertStringNotContainsString('url_passthrough', $html);
    }

    public function test_the_default_comes_first_then_the_stored_choice(): void
    {
        $html = Blade::render('<x-consent::head /><script async src="https://www.googletagmanager.com/gtag/js?id=G-TEST"></script>');

        $dataLayer = strpos($html, 'window.dataLayer = window.dataLayer || [];');
        $gtag = strpos($html, 'window.gtag = window.gtag ||');
        $default = strpos($html, "gtag('consent', 'default'");
        $core = strpos($html, 'data-consent-core');
        $update = strpos($html, "gtag('consent', 'update'");
        $tag = strpos($html, 'googletagmanager.com');

        $this->assertNotFalse($dataLayer);
        $this->assertTrue($dataLayer < $gtag && $gtag < $default && $default < $core && $core < $update && $update < $tag);
    }

    public function test_every_visitor_gets_the_same_output_so_pages_stay_cacheable(): void
    {
        $this->visitor();
        $anonymous = Blade::render('<x-consent::head />');

        $this->visitor($this->cookie('analytics,marketing'));
        $returning = Blade::render('<x-consent::head />');

        $this->assertSame($anonymous, $returning);
    }

    public function test_the_wait_and_url_passthrough_are_configurable(): void
    {
        config([
            'consent.consent_mode.wait_for_update' => 1500,
            'consent.consent_mode.url_passthrough' => true,
            'consent.consent_mode.ads_data_redaction' => false,
        ]);

        $html = Blade::render('<x-consent::head />');

        $this->assertStringContainsString('"wait_for_update":1500', $html);
        $this->assertStringContainsString("gtag('set', 'url_passthrough', true);", $html);
        $this->assertStringNotContainsString('ads_data_redaction', $html);
    }

    public function test_the_mapping_follows_the_categories(): void
    {
        config(['consent.categories' => [
            'necessary' => ['required' => true, 'consent_mode' => ['security_storage', 'functionality_storage']],
            'statistics' => ['consent_mode' => ['analytics_storage']],
        ]]);

        $html = Blade::render('<x-consent::head />');

        $this->assertStringContainsString('{"security_storage":"granted","functionality_storage":"granted","analytics_storage":"denied","ad_storage":"denied","ad_user_data":"denied","ad_personalization":"denied","personalization_storage":"denied","wait_for_update":500}', $html);
        $this->assertStringContainsString('"statistics":{"required":false,"consentMode":["analytics_storage"]}', $html);
    }

    public function test_types_no_category_maps_are_denied_not_left_out(): void
    {
        config(['consent.categories' => [
            'necessary' => ['required' => true, 'consent_mode' => ['security_storage']],
            'analytics' => ['consent_mode' => ['analytics_storage']],
        ]]);

        $all = consent()->consentModeFor(['necessary', 'analytics']);

        $this->assertEqualsCanonicalizing(Consent::CONSENT_MODE_TYPES, array_keys($all));
        $this->assertSame('granted', $all['analytics_storage']);
        $this->assertSame('denied', $all['functionality_storage']);
        $this->assertSame('denied', $all['personalization_storage']);
        $this->assertSame('denied', $all['ad_storage']);
    }

    public function test_an_unknown_consent_mode_type_is_refused(): void
    {
        config(['consent.categories.analytics.consent_mode' => ['analytics_storage', 'analytic_storage']]);

        $this->expectException(InvalidConfiguration::class);
        $this->expectExceptionMessage('analytic_storage');

        consent()->consentModeDefaults();
    }

    public function test_consent_mode_can_be_switched_off(): void
    {
        config(['consent.consent_mode.enabled' => false]);

        $html = Blade::render('<x-consent::head />');

        $this->assertStringNotContainsString("gtag('consent', 'default'", $html);
        $this->assertStringContainsString('data-consent-core', $html);
        $this->assertStringContainsString('"consentMode":false', $html);
    }

    public function test_a_csp_nonce_reaches_every_script(): void
    {
        $html = Blade::render('<x-consent::head nonce="abc123" />');

        $this->assertSame(2, substr_count($html, '<script nonce="abc123"'));
        $this->assertSame(2, substr_count($html, '<script'));
    }

    public function test_the_store_is_inlined_once_with_head_and_banner(): void
    {
        $html = $this->get('/page')->assertOk()->getContent();

        $this->assertSame(1, substr_count((string) $html, 'data-consent-core'));
        $this->assertSame(1, substr_count((string) $html, 'data-consent-styles'));
        $this->assertLessThan(strpos((string) $html, 'data-consent-root'), strpos((string) $html, 'data-consent-core'));
    }

    public function test_the_banner_alone_still_brings_the_store(): void
    {
        $html = Blade::render('<x-consent::banner />');

        $this->assertStringContainsString('data-consent-core', $html);
        $this->assertLessThan(strpos($html, 'data-consent-banner-script'), strpos($html, 'data-consent-core'));
    }
}
