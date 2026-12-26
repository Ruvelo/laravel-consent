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
        $app['config']->set('database.connections.testing', self::database());
    }

    /**
     * SQLite in memory, or the MySQL, MariaDB or PostgreSQL that
     * DB_CONNECTION names (CI runs the suite on each).
     *
     * @return array<string, mixed>
     */
    private static function database(): array
    {
        $driver = getenv('DB_CONNECTION') ?: 'sqlite';
        $driver = $driver === 'testing' ? 'sqlite' : $driver;

        if ($driver === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => getenv('DB_DATABASE') ?: ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        return [
            'driver' => $driver,
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: ($driver === 'pgsql' ? '5432' : '3306'),
            'database' => getenv('DB_DATABASE') ?: 'consent_test',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset' => $driver === 'pgsql' ? 'utf8' : 'utf8mb4',
            'collation' => $driver === 'pgsql' ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ];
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
