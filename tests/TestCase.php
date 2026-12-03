<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\Consent\ConsentServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [ConsentServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('c', 32)));
        $app['config']->set('database.default', 'testing');
    }

    protected function defineRoutes($router): void
    {
        $router->middleware('web')->get('/page', fn () => Blade::render(<<<'BLADE'
            <!doctype html>
            <html>
            <head>
                <x-consent::head />
            </head>
            <body>
                <x-consent::banner />
                @consent('analytics')<p>analytics on</p>@else<p>analytics off</p>@endconsent
                @consent('marketing')<p>marketing on</p>@endconsent
                <footer><x-consent::settings /></footer>
            </body>
            </html>
            BLADE));
    }

    /**
     * Make the current request one from a visitor with this cookie and headers.
     *
     * @param  array<string, string>  $server
     */
    protected function visitor(?string $cookie = null, array $server = []): void
    {
        $cookies = $cookie === null ? [] : ['cookie_consent' => $cookie];

        $this->app->instance('request', Request::create('/', 'GET', [], $cookies, [], $server));
    }

    protected function cookie(string $categories, string $version = '1'): string
    {
        return "{$version}|{$categories}|1764806400|3f2a9c1e-7b4d-4e8a-9c2f-1a2b3c4d5e6f";
    }
}
