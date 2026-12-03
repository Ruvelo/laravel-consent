<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Ruvelo\Consent\ConsentServiceProvider;
use Ruvelo\Consent\Exceptions\InvalidConfiguration;
use Ruvelo\Consent\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_the_defaults_ask_nothing_of_the_server(): void
    {
        $this->assertSame('1', consent()->version());
        $this->assertSame('cookie_consent', consent()->cookieName());
        $this->assertSame(['necessary', 'analytics', 'marketing', 'preferences'], array_keys(consent()->categories()));
        $this->assertFalse(consent()->records());
        $this->assertFalse(consent()->logs());
        $this->assertSame([], consent()->gpcCategories());
    }

    public function test_the_log_implies_recording(): void
    {
        config(['consent.log.enabled' => true]);

        $this->assertTrue(consent()->records());
    }

    public function test_config_views_translations_and_migrations_can_be_published(): void
    {
        foreach (['consent-config', 'consent-views', 'consent-translations', 'consent-migrations'] as $tag) {
            $this->assertNotEmpty(ServiceProvider::pathsToPublish(ConsentServiceProvider::class, $tag), $tag);
        }
    }

    /**
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function invalid(): array
    {
        return [
            'a version with a pipe' => ['consent.version', '1|2'],
            'an empty version' => ['consent.version', ''],
            'no categories' => ['consent.categories', []],
            'an uppercase category key' => ['consent.categories', ['Analytics' => []]],
            'a category key with a comma' => ['consent.categories', ['a,b' => []]],
        ];
    }

    #[DataProvider('invalid')]
    public function test_unusable_values_fail_loudly(string $key, mixed $value): void
    {
        config([$key => $value]);

        $this->expectException(InvalidConfiguration::class);

        consent()->version();
        consent()->categories();
    }
}
