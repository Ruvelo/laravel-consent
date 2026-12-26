<?php

declare(strict_types=1);

namespace Ruvelo\Consent;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ConsentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/consent.php', 'consent');

        $this->app->singleton(Consent::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'consent');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'consent');
        Blade::componentNamespace('Ruvelo\\Consent\\View\\Components', 'consent');

        // @consent('analytics') … @elseconsent … @endconsent
        Blade::if('consent', fn (string $category): bool => app(Consent::class)->allows($category));

        View::composer('consent::partials.core', function ($view): void {
            $consent = $this->app->make(Consent::class);
            $config = $consent->clientConfig();

            // The route is registered at boot, so a switch flipped later has
            // none. No CSRF token here: the output must be the same for every
            // visitor, so the script sends the XSRF-TOKEN cookie instead.
            if ($consent->records() && Route::has('consent.store')) {
                $config['record'] = [
                    'url' => route('consent.store'),
                ];
            }

            $view->with('consentScript', Consent::script('consent'));
            $view->with('consentConfig', Consent::json($config));
        });

        // The cookie is written in the browser, so Laravel must not try to
        // decrypt it.
        EncryptCookies::except($this->app->make(Consent::class)->cookieName());

        if ($this->app->make(Consent::class)->records()) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if ($this->app->make(Consent::class)->logs()) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/consent.php' => config_path('consent.php'),
            ], 'consent-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/consent'),
            ], 'consent-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/consent'),
            ], 'consent-translations');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'consent-migrations');
        }
    }
}
