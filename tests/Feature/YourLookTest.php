<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\Consent\Tests\TestCase;

/**
 * The banner and dialog sit in the host's pages: they take the shared
 * --ruvelo-* variables when set, and keep the house style when not.
 */
class YourLookTest extends TestCase
{
    public function test_the_shared_variables_come_first_with_the_house_style_behind_them(): void
    {
        $html = Blade::render('<x-consent::banner />');

        foreach ([
            '--consent-bg: var(--ruvelo-bg, #ffffff);',
            '--consent-ink: var(--ruvelo-ink, #16162a);',
            '--consent-line: var(--ruvelo-line, var(--consent-from-line, #e4e4ef));',
            '--consent-text-2: var(--ruvelo-muted, var(--consent-from-text-2, #4b4b63));',
            '--consent-accent: var(--ruvelo-accent, #3d4eff);',
            '--consent-on-accent: var(--ruvelo-on-accent, #ffffff);',
            '--consent-radius: var(--ruvelo-radius, 8px);',
            '--consent-font: var(--ruvelo-font, "Geist",',
            '--consent-accent: var(--ruvelo-accent, #8f9bff);',
        ] as $rule) {
            $this->assertStringContainsString($rule, $html);
        }
    }

    public function test_derived_shades_fall_back_to_the_house_ones(): void
    {
        $html = Blade::render('<x-consent::banner />');

        $this->assertStringContainsString('--consent-from-accent-ink: color-mix(in srgb, var(--ruvelo-accent) 80%, var(--consent-ink));', $html);
        $this->assertStringContainsString('--consent-accent-ink: var(--consent-from-accent-ink, #2b38d6);', $html);
        $this->assertStringContainsString('--consent-accent-ink: var(--consent-from-accent-ink, #b3bbff);', $html);
        $this->assertStringContainsString('--consent-radius-lg: calc(var(--consent-radius) * 1.75);', $html);
    }

    public function test_the_styles_change_nothing_outside_the_banner(): void
    {
        $html = Blade::render('<x-consent::banner />');
        $css = (string) strstr((string) strstr($html, '<style'), '</style>', true);

        preg_match_all('/(?:^|[{}])\s*([^{}@]+)\{/', $css, $selectors);

        foreach ($selectors[1] as $selector) {
            foreach (explode(',', $selector) as $one) {
                $this->assertMatchesRegularExpression('/\.consent/', $one, "Unscoped selector: {$one}");
            }
        }
    }

    public function test_every_class_carries_the_prefix(): void
    {
        $html = Blade::render('<x-consent::banner /><x-consent::settings />');

        preg_match_all('/class="([^"]*)"/', $html, $classes);

        $this->assertNotEmpty($classes[1]);
        foreach (preg_split('/\s+/', trim(implode(' ', $classes[1]))) ?: [] as $class) {
            $this->assertMatchesRegularExpression('/^consent(-|$)/', $class);
        }
    }

    public function test_the_styles_carry_the_csp_nonce(): void
    {
        $html = Blade::render('<x-consent::banner nonce="abc123" />');

        $this->assertStringContainsString('<style nonce="abc123" data-consent-styles>', $html);
    }
}
