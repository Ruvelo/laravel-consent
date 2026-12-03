<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Ruvelo\Consent\Tests\TestCase;

class TranslationsTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function locales(): array
    {
        return ['fr' => ['fr'], 'es' => ['es'], 'de' => ['de']];
    }

    #[DataProvider('locales')]
    public function test_every_locale_has_every_string(string $locale): void
    {
        $english = Arr::dot(require __DIR__.'/../../lang/en/consent.php');
        $other = Arr::dot(require __DIR__."/../../lang/{$locale}/consent.php");

        $this->assertSame(array_keys($english), array_keys($other));

        foreach ($other as $key => $value) {
            $this->assertIsString($value);
            $this->assertNotSame('', trim($value), "{$locale}: {$key} is empty.");

            // The same word in German.
            if ($key !== 'categories.marketing.label') {
                $this->assertNotSame($english[$key], $value, "{$locale}: {$key} is still English.");
            }
        }
    }

    public function test_the_banner_speaks_the_app_locale(): void
    {
        app()->setLocale('fr');

        $html = Blade::render('<x-consent::banner /><x-consent::settings />');

        $this->assertStringContainsString('>Tout accepter</button>', $html);
        $this->assertStringContainsString('>Tout refuser</button>', $html);
        $this->assertStringContainsString('>Choisir</button>', $html);
        $this->assertStringContainsString('Mesure d’audience', $html);
        $this->assertStringContainsString('>Paramètres des cookies</button>', $html);
    }

    public function test_labels_can_be_set_in_config(): void
    {
        config(['consent.categories.analytics.label' => 'Statistics', 'consent.categories.analytics.description' => 'Plausible-style counts.']);

        $this->assertSame('Statistics', consent()->categories()['analytics']['label']);
        $this->assertSame('Plausible-style counts.', consent()->categories()['analytics']['description']);
    }

    public function test_a_new_category_without_strings_gets_a_readable_label(): void
    {
        config(['consent.categories.social_media' => ['consent_mode' => []]]);

        $this->assertSame('Social Media', consent()->categories()['social_media']['label']);
        $this->assertSame('', consent()->categories()['social_media']['description']);
    }
}
