<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\Consent\Consent;
use Ruvelo\Consent\Exceptions\UnknownCategory;
use Ruvelo\Consent\Tests\TestCase;

class HelpersTest extends TestCase
{
    public function test_the_helper_is_the_singleton(): void
    {
        $this->assertSame(app(Consent::class), consent());
    }

    public function test_required_categories_are_always_allowed(): void
    {
        $this->visitor();

        $this->assertTrue(consent()->allows('necessary'));
        $this->assertFalse(consent()->allows('analytics'));
        $this->assertTrue(consent()->denies('analytics'));
    }

    public function test_an_unknown_category_is_a_mistake_not_a_no(): void
    {
        $this->expectException(UnknownCategory::class);
        $this->expectExceptionMessage('The consent category [analitycs] isn\'t configured. Known categories: necessary, analytics, marketing, preferences.');

        consent()->allows('analitycs');
    }

    public function test_the_directive_renders_only_what_is_allowed(): void
    {
        $template = "@consent('analytics')<script src=\"/ga.js\"></script>@else<!-- no analytics -->@endconsent";

        $this->visitor();
        $this->assertSame('<!-- no analytics -->', Blade::render($template));

        $this->visitor($this->cookie('analytics'));
        $this->assertSame('<script src="/ga.js"></script>', Blade::render($template));
    }

    public function test_the_directive_has_an_unless_form(): void
    {
        $this->visitor();

        $this->assertSame('Ask first', trim(Blade::render("@unlessconsent('marketing')Ask first @endconsent")));
    }

    public function test_the_consent_mode_state_for_a_choice(): void
    {
        $this->assertSame([
            'security_storage' => 'granted',
            'analytics_storage' => 'granted',
            'ad_storage' => 'denied',
            'ad_user_data' => 'denied',
            'ad_personalization' => 'denied',
            'functionality_storage' => 'denied',
            'personalization_storage' => 'denied',
        ], consent()->consentModeFor(['necessary', 'analytics']));

        $this->assertSame(['granted'], array_values(array_unique(consent()->consentModeFor(['necessary', 'analytics', 'marketing', 'preferences']))));
    }
}
