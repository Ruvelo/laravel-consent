<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\Consent\Tests\TestCase;

class GlobalPrivacyControlTest extends TestCase
{
    public function test_it_is_ignored_by_default(): void
    {
        $this->visitor($this->cookie('analytics,marketing'), ['HTTP_SEC_GPC' => '1']);

        $this->assertFalse(consent()->gpc());
        $this->assertTrue(consent()->allows('marketing'));
        $this->assertSame([], consent()->clientConfig()['gpc']);
    }

    public function test_when_respected_it_turns_marketing_off(): void
    {
        config(['consent.gpc.enabled' => true]);
        $this->visitor($this->cookie('analytics,marketing'), ['HTTP_SEC_GPC' => '1']);

        $this->assertTrue(consent()->gpc());
        $this->assertFalse(consent()->allows('marketing'));
        $this->assertTrue(consent()->allows('analytics'));
        $this->assertSame(['necessary', 'analytics'], consent()->allowed());
    }

    public function test_without_the_signal_nothing_changes(): void
    {
        config(['consent.gpc.enabled' => true]);
        $this->visitor($this->cookie('marketing'));

        $this->assertFalse(consent()->gpc());
        $this->assertTrue(consent()->allows('marketing'));
        $this->assertSame(['marketing'], consent()->clientConfig()['gpc'], 'The browser checks navigator.globalPrivacyControl itself.');
    }

    public function test_the_dialog_locks_the_category_and_says_why(): void
    {
        config(['consent.gpc.enabled' => true]);
        $this->visitor($this->cookie('marketing'), ['HTTP_SEC_GPC' => '1']);

        $html = Blade::render('<x-consent::banner />');

        $this->assertMatchesRegularExpression('/id="consent-category-marketing"[^>]*\sdisabled>/s', $html);
        $this->assertDoesNotMatchRegularExpression('/id="consent-category-marketing"[^>]*checked/s', $html);
        $this->assertMatchesRegularExpression('/data-consent-gpc-note="marketing"\s*>Off, because your browser asks sites/', $html);
    }

    public function test_the_note_is_ready_but_hidden_without_the_signal(): void
    {
        config(['consent.gpc.enabled' => true]);
        $this->visitor();

        $html = Blade::render('<x-consent::banner />');

        $this->assertMatchesRegularExpression('/data-consent-gpc-note="marketing"\s+hidden\s*>/', $html);
    }

    public function test_the_categories_are_configurable(): void
    {
        config(['consent.gpc.enabled' => true, 'consent.gpc.categories' => ['marketing', 'preferences', 'necessary', 'nope']]);
        $this->visitor(null, ['HTTP_SEC_GPC' => '1']);

        $this->assertSame(['marketing', 'preferences'], consent()->blockedByGpc());
    }
}
