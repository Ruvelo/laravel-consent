<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\Consent\Tests\TestCase;

class BannerTest extends TestCase
{
    public function test_it_renders_hidden_until_its_script_decides(): void
    {
        $html = Blade::render('<x-consent::banner />');

        $this->assertMatchesRegularExpression('/<section class="consent-banner" role="region" aria-labelledby="consent-banner-title" aria-describedby="consent-banner-text" data-consent-banner hidden>/', $html);
        $this->assertStringContainsString('<h2 id="consent-banner-title" class="consent-title">Cookies on this site</h2>', $html);
        $this->assertStringContainsString('data-consent-banner-script', $html);
    }

    public function test_accept_reject_and_choose_look_the_same(): void
    {
        $html = Blade::render('<x-consent::banner />');
        $banner = (string) strstr((string) strstr($html, 'data-consent-banner hidden'), '</section>', true);

        preg_match_all('/<button type="button" class="([^"]+)" data-consent-action="([a-z]+)"/', $banner, $buttons);

        $this->assertSame(['accept', 'reject', 'choose'], $buttons[2]);
        $this->assertSame(['consent-btn'], array_values(array_unique($buttons[1])), 'Rejecting must be as prominent as accepting.');
        $this->assertStringContainsString('>Accept all</button>', $banner);
        $this->assertStringContainsString('>Reject all</button>', $banner);
        $this->assertStringContainsString('aria-haspopup="dialog">Choose</button>', $banner);
    }

    public function test_the_dialog_lists_every_category(): void
    {
        $html = Blade::render('<x-consent::banner />');

        $this->assertStringContainsString('<dialog class="consent-dialog" aria-labelledby="consent-dialog-title" aria-describedby="consent-dialog-text" data-consent-dialog>', $html);
        $this->assertStringContainsString('aria-label="Close"', $html);

        preg_match_all('/id="consent-category-([a-z]+)" value="\1"/', $html, $categories);
        $this->assertSame(['necessary', 'analytics', 'marketing', 'preferences'], $categories[1]);

        $this->assertMatchesRegularExpression('/id="consent-category-necessary"[^>]*checked[^>]*disabled>/s', $html);
        $this->assertStringContainsString('<span class="consent-badge">Always on</span>', $html);
        $this->assertMatchesRegularExpression('/id="consent-category-analytics" value="analytics" data-consent-category\s+aria-describedby="consent-category-analytics-text"\s*>/', $html);
        $this->assertStringContainsString('Count visits and see which pages are used', $html);

        foreach (['save', 'reject', 'accept'] as $action) {
            $this->assertStringContainsString('<button type="button" class="consent-btn" data-consent-action="'.$action.'">', $html);
        }
    }

    public function test_the_dialog_shows_the_stored_choice(): void
    {
        $this->visitor($this->cookie('marketing'));

        $html = Blade::render('<x-consent::banner />');

        $this->assertMatchesRegularExpression('/id="consent-category-marketing"[^>]*checked/s', $html);
        $this->assertDoesNotMatchRegularExpression('/id="consent-category-analytics"[^>]*checked/s', $html);
    }

    public function test_the_policy_link_comes_from_config_or_the_component(): void
    {
        $this->assertStringNotContainsString('Cookie policy', Blade::render('<x-consent::banner />'));

        config(['consent.policy_url' => '/cookies']);
        $this->assertSame(2, substr_count(Blade::render('<x-consent::banner />'), '<a href="/cookies">Cookie policy</a>'));

        $this->assertStringContainsString('<a href="/privacy#cookies">Cookie policy</a>', Blade::render('<x-consent::banner policy-url="/privacy#cookies" />'));
    }

    public function test_it_loads_nothing_from_elsewhere(): void
    {
        $html = Blade::render('<x-consent::head /><x-consent::banner />');

        $this->assertDoesNotMatchRegularExpression('/\b(src|href)=/i', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('url(', $html);
    }

    public function test_it_themes_with_css_variables_in_light_and_dark(): void
    {
        $html = Blade::render('<x-consent::banner />');

        $this->assertStringContainsString('--consent-accent: var(--ruvelo-accent, #3d4eff);', $html);
        $this->assertStringContainsString('@media (prefers-color-scheme: dark)', $html);
        $this->assertStringContainsString(':root[data-theme="dark"] .consent', $html);
    }

    public function test_extra_attributes_reach_the_wrapper(): void
    {
        $html = Blade::render('<x-consent::banner class="print:hidden" />');

        $this->assertStringContainsString('<div class="consent print:hidden" data-consent-root>', $html);
    }

    public function test_the_settings_link_reopens_the_dialog(): void
    {
        $this->assertSame(
            '<button type="button" class="consent-settings-link" data-consent-open hidden>Cookie settings</button>',
            trim(Blade::render('<x-consent::settings />')),
        );

        $this->assertStringContainsString(
            'class="consent-settings-link underline" data-consent-open hidden>Manage cookies</button>',
            Blade::render('<x-consent::settings class="underline">Manage cookies</x-consent::settings>'),
        );
    }

    public function test_the_whole_page_renders(): void
    {
        $this->get('/page')
            ->assertOk()
            ->assertSee('data-consent-root', false)
            ->assertSee('analytics off')
            ->assertDontSee('marketing on');
    }
}
