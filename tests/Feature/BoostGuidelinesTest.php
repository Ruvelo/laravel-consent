<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\Consent\Tests\TestCase;

/**
 * Laravel Boost picks up third-party guidelines from
 * resources/boost/guidelines/core.blade.php and renders them with Blade.
 */
class BoostGuidelinesTest extends TestCase
{
    private const PATH = __DIR__.'/../../resources/boost/guidelines/core.blade.php';

    public function test_the_guidelines_are_where_boost_looks(): void
    {
        $this->assertFileExists(self::PATH);
        $this->assertStringStartsWith('@verbatim', $this->source());
        $this->assertStringEndsWith('@endverbatim', trim($this->source()));
    }

    public function test_the_guidelines_are_static_blade(): void
    {
        // Everything is inside @verbatim, so the examples' @consent and <x-…>
        // reach the agent as written instead of being executed.
        $this->assertStringNotContainsString('<?php', Blade::compileString($this->source()));

        $rendered = Blade::render($this->source());

        $this->assertStringStartsWith('## Laravel Consent (ruvelo/laravel-consent)', trim($rendered));
        $this->assertStringContainsString('<x-consent::banner />', $rendered);
        $this->assertStringContainsString("@consent('analytics')", $rendered);
        $this->assertSame(substr_count($rendered, '<code-snippet '), substr_count($rendered, '</code-snippet>'));
        $this->assertLessThan(1200, str_word_count($rendered), 'Guidelines are loaded up front: keep them short.');
    }

    public function test_the_classes_it_names_exist(): void
    {
        preg_match_all('/Ruvelo\\\\Consent\\\\[A-Za-z\\\\]+/', $this->source(), $matches);

        $this->assertNotEmpty($matches[0]);

        foreach (array_unique($matches[0]) as $class) {
            $this->assertTrue(class_exists($class), "{$class} doesn't exist.");
        }
    }

    public function test_the_config_keys_it_names_exist(): void
    {
        preg_match_all('/`(consent\.[a-z_.]+)`/', $this->source(), $matches);

        $this->assertNotEmpty($matches[1]);

        foreach (array_unique($matches[1]) as $key) {
            $this->assertTrue(config()->has($key), "config('{$key}') doesn't exist.");
        }
    }

    private function source(): string
    {
        return (string) file_get_contents(self::PATH);
    }
}
