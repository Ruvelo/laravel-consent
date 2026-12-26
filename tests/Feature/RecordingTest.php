<?php

declare(strict_types=1);

namespace Ruvelo\Consent\Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Ruvelo\Consent\Events\ConsentGiven;
use Ruvelo\Consent\Models\ConsentRecord;
use Ruvelo\Consent\Tests\TestCase;

class RecordingTest extends TestCase
{
    // Fresh tables per test: whether the log table exists depends on
    // each test's config, also on MySQL and PostgreSQL.
    use DatabaseMigrations;

    private const ID = '3f2a9c1e-7b4d-4e8a-9c2f-1a2b3c4d5e6f';

    protected function record($app): void
    {
        $app['config']->set('consent.record', true);
    }

    protected function log($app): void
    {
        $app['config']->set('consent.log.enabled', true);
    }

    protected function logWithIp($app): void
    {
        $app['config']->set('consent.log.enabled', true);
        $app['config']->set('consent.log.ip_address', true);
    }

    public function test_nothing_is_sent_to_the_server_by_default(): void
    {
        $this->assertFalse(Route::has('consent.store'));
        $this->assertFalse(Schema::hasTable('consent_records'));
        $this->assertStringNotContainsString('"record"', Blade::render('<x-consent::head />'));
        $this->post('/consent', [])->assertNotFound();
    }

    #[DefineEnvironment('record')]
    public function test_with_recording_on_each_choice_fires_an_event(): void
    {
        Event::fake([ConsentGiven::class]);

        $this->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => ['preferences', 'analytics']])
            ->assertNoContent();

        Event::assertDispatched(ConsentGiven::class, function (ConsentGiven $event): bool {
            return $event->consentId === self::ID
                && $event->version === '1'
                && $event->allowed === ['necessary', 'analytics', 'preferences']
                && $event->denied === ['marketing']
                && $event->allows('analytics')
                && $event->user === null;
        });

        $this->assertFalse(Schema::hasTable('consent_records'), 'The log is a separate switch.');
    }

    #[DefineEnvironment('record')]
    public function test_reject_all_is_recorded_too(): void
    {
        Event::fake([ConsentGiven::class]);

        $this->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => []])->assertNoContent();

        Event::assertDispatched(ConsentGiven::class, fn (ConsentGiven $event): bool => $event->allowed === ['necessary'] && $event->denied === ['analytics', 'marketing', 'preferences']);
    }

    #[DefineEnvironment('record')]
    public function test_the_banner_is_told_where_to_post(): void
    {
        $html = Blade::render('<x-consent::head />');

        $this->assertStringContainsString('"record":{"url":"http://localhost/consent"}', $html);
        $this->assertStringNotContainsString('"token"', $html, 'The page stays the same for every visitor.');
    }

    #[DefineEnvironment('record')]
    public function test_bad_choices_are_refused(): void
    {
        Event::fake([ConsentGiven::class]);

        $this->postJson('/consent', ['id' => self::ID, 'version' => '0', 'categories' => []])->assertJsonValidationErrors('version');
        $this->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => ['necessary']])->assertJsonValidationErrors('categories.0');
        $this->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => ['tracking']])->assertJsonValidationErrors('categories.0');
        $this->postJson('/consent', ['id' => '<x>', 'version' => '1', 'categories' => []])->assertJsonValidationErrors('id');
        $this->postJson('/consent', ['id' => self::ID, 'version' => '1'])->assertJsonValidationErrors('categories');

        Event::assertNotDispatched(ConsentGiven::class);
    }

    #[DefineEnvironment('record')]
    public function test_global_privacy_control_wins_on_the_server_too(): void
    {
        config(['consent.gpc.enabled' => true]);
        Event::fake([ConsentGiven::class]);

        $this->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => ['analytics', 'marketing']], ['Sec-GPC' => '1'])->assertNoContent();

        Event::assertDispatched(ConsentGiven::class, fn (ConsentGiven $event): bool => $event->allowed === ['necessary', 'analytics'] && $event->denied === ['marketing', 'preferences']);
    }

    #[DefineEnvironment('log')]
    public function test_the_log_stores_proof_of_consent(): void
    {
        $this->travelTo('2026-12-04 10:30:00');

        $this->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => ['analytics']])->assertNoContent();

        $record = ConsentRecord::query()->sole();

        $this->assertSame(self::ID, $record->consent_id);
        $this->assertSame('1', $record->version);
        $this->assertSame(['necessary', 'analytics'], $record->allowed);
        $this->assertSame(['marketing', 'preferences'], $record->denied);
        $this->assertNull($record->user_id);
        $this->assertNull($record->ip_address);
        $this->assertSame('2026-12-04 10:30:00', $record->created_at->toDateTimeString());
    }

    #[DefineEnvironment('log')]
    public function test_the_log_links_signed_in_people(): void
    {
        $this->actingAs(new GenericUser(['id' => 42]));

        $this->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => []])->assertNoContent();

        $this->assertSame('42', ConsentRecord::query()->sole()->user_id);
    }

    #[DefineEnvironment('logWithIp')]
    public function test_the_ip_address_is_opt_in(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->postJson('/consent', ['id' => self::ID, 'version' => '1', 'categories' => []])
            ->assertNoContent();

        $this->assertSame('203.0.113.9', ConsentRecord::query()->sole()->ip_address);
    }

    #[DefineEnvironment('log')]
    public function test_the_table_name_is_configurable(): void
    {
        config(['consent.log.table' => 'privacy_consents']);

        $this->assertSame('privacy_consents', (new ConsentRecord)->getTable());
    }

    #[DefineEnvironment('log')]
    public function test_old_records_are_pruned_only_when_configured(): void
    {
        ConsentRecord::query()->create(['consent_id' => 'old', 'version' => '1', 'allowed' => [], 'denied' => [], 'created_at' => now()->subDays(400)]);
        ConsentRecord::query()->create(['consent_id' => 'new', 'version' => '1', 'allowed' => [], 'denied' => [], 'created_at' => now()->subDays(10)]);

        $this->artisan('model:prune', ['--model' => [ConsentRecord::class]])->assertSuccessful();
        $this->assertSame(2, ConsentRecord::query()->count());

        config(['consent.log.prune_after_days' => 365]);
        $this->artisan('model:prune', ['--model' => [ConsentRecord::class]])->assertSuccessful();
        $this->assertSame(['new'], ConsentRecord::query()->pluck('consent_id')->all());
    }
}
