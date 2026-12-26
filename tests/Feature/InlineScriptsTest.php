<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Process;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Ruvelo\Consent\Consent;
use Ruvelo\Consent\Tests\TestCase;

/**
 * The scripts are inlined with comments and indentation stripped; make sure
 * what reaches the page is still valid JavaScript.
 */
class InlineScriptsTest extends TestCase
{
    public function test_the_inlined_scripts_are_compact(): void
    {
        foreach (['consent', 'banner'] as $name) {
            $script = Consent::script($name);

            $this->assertStringStartsWith('(function (', $script);
            $this->assertStringEndsWith('})', $script);
            $this->assertStringNotContainsString('/*', $script);
            $this->assertStringNotContainsString('</', $script, 'It would close the <script> element.');
        }
    }

    public function test_each_script_is_read_once_per_process(): void
    {
        $first = Consent::script('banner');
        $cache = (new \ReflectionProperty(Consent::class, 'scripts'))->getValue();

        $this->assertIsArray($cache);
        $this->assertSame($first, $cache['banner']);
        $this->assertSame($first, Consent::script('../js/banner'));
    }

    protected function record($app): void
    {
        $app['config']->set('consent.record', true);
    }

    #[DefineEnvironment('record')]
    public function test_the_rendered_scripts_parse(): void
    {
        if (! Process::run('node --version')->successful()) {
            $this->markTestSkipped('Node is not installed.');
        }

        $html = Blade::render('<x-consent::head /><x-consent::banner />');

        preg_match_all('~<script[^>]*>(.*?)</script>~s', $html, $scripts);
        $this->assertCount(3, $scripts[1]);

        foreach ($scripts[1] as $i => $script) {
            $file = tempnam(sys_get_temp_dir(), 'consent').'.js';
            file_put_contents($file, $script);

            $result = Process::run(['node', '--check', $file]);
            unlink($file);

            $this->assertTrue($result->successful(), "Script {$i} doesn't parse: ".$result->errorOutput());
        }
    }
}
