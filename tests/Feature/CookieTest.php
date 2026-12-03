<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Ruvelo\Consent\Consent;
use Ruvelo\Consent\Tests\TestCase;

class CookieTest extends TestCase
{
    public function test_no_cookie_means_no_choice(): void
    {
        $this->visitor();

        $this->assertFalse(consent()->hasChoice());
        $this->assertNull(consent()->state());
        $this->assertSame(['necessary'], consent()->allowed());
    }

    public function test_it_reads_the_choice_from_the_cookie(): void
    {
        $this->visitor($this->cookie('analytics,preferences'));

        $this->assertTrue(consent()->hasChoice());
        $this->assertSame(['necessary', 'analytics', 'preferences'], consent()->allowed());
        $this->assertSame('3f2a9c1e-7b4d-4e8a-9c2f-1a2b3c4d5e6f', consent()->state()?->id);
        $this->assertSame(1764806400, consent()->state()?->givenAt->getTimestamp());
    }

    public function test_reject_all_is_a_choice(): void
    {
        $this->visitor($this->cookie(''));

        $this->assertTrue(consent()->hasChoice());
        $this->assertSame(['necessary'], consent()->allowed());
    }

    public function test_bumping_the_version_asks_again(): void
    {
        $this->visitor($this->cookie('analytics', version: '1'));
        $this->assertTrue(consent()->allows('analytics'));

        config(['consent.version' => 2]);

        $this->assertFalse(consent()->hasChoice());
        $this->assertFalse(consent()->allows('analytics'));
    }

    public function test_categories_no_longer_configured_are_dropped(): void
    {
        $this->visitor($this->cookie('analytics,social'));

        $this->assertSame(['analytics'], consent()->state()?->categories);
    }

    public function test_a_required_category_in_the_cookie_changes_nothing(): void
    {
        $this->visitor($this->cookie('necessary'));

        $this->assertSame([], consent()->state()?->categories);
    }

    public function test_a_tampered_cookie_is_no_choice(): void
    {
        $this->visitor('1|analytics|now|x');

        $this->assertFalse(consent()->hasChoice());
    }

    public function test_the_cookie_name_is_configurable(): void
    {
        config(['consent.cookie.name' => 'site_consent']);
        $this->visitor($this->cookie('analytics'));

        $this->assertFalse(consent()->hasChoice());
        $this->assertStringContainsString('"name":"site_consent"', Consent::json(consent()->clientConfig()));
    }

    public function test_laravel_does_not_try_to_decrypt_it(): void
    {
        $this->assertTrue($this->app->make(EncryptCookies::class)->isDisabled('cookie_consent'));
    }

    public function test_the_raw_cookie_survives_the_web_middleware(): void
    {
        $this->withUnencryptedCookie('cookie_consent', $this->cookie('analytics'))
            ->get('/page')
            ->assertOk()
            ->assertSee('analytics on')
            ->assertDontSee('analytics off')
            ->assertDontSee('marketing on');
    }

    public function test_the_browser_gets_the_cookie_settings(): void
    {
        config(['consent.cookie.domain' => '.example.com', 'consent.cookie.days' => 90, 'consent.version' => '2026-12']);

        $config = consent()->clientConfig();

        $this->assertSame('2026-12', $config['version']);
        $this->assertSame(['name' => 'cookie_consent', 'days' => 90, 'domain' => '.example.com', 'sameSite' => 'Lax'], $config['cookie']);
        $this->assertArrayNotHasKey('record', $config);
    }
}
