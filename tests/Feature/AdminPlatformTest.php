<?php

use App\Models\PlatformAdminActivity;
use App\Models\PlatformFeatureFlag;
use App\Models\PlatformSecurityEvent;
use App\Models\User;
use App\Support\FeatureFlags\FeatureFlagManager;
use Illuminate\Support\Facades\DB;

function configurePlatformSettingsAdmin(User $user): void
{
    config(['admin.platform_emails' => [strtolower($user->email)]]);
}

test('feature suites use an isolated in-memory SQLite database', function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite')
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:');
});

test('platform settings show runtime configuration without exposing configured secrets', function () {
    $administrator = User::factory()->create();
    configurePlatformSettingsAdmin($administrator);
    config([
        'services.postmark.key' => 'postmark-super-secret',
        'services.resend.key' => 'resend-super-secret',
        'services.ses.key' => 'ses-super-secret',
        'services.ses.secret' => 'ses-secret-super-secret',
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.platform'))
        ->assertOk()
        ->assertSee('Runtime configuration')
        ->assertSee('Marketplace catalog')
        ->assertSee('Credentials present')
        ->assertDontSee('postmark-super-secret')
        ->assertDontSee('resend-super-secret')
        ->assertDontSee('ses-secret-super-secret');
});

test('mutable local features can be switched and the update is recorded', function () {
    $administrator = User::factory()->create();
    configurePlatformSettingsAdmin($administrator);
    $flag = PlatformFeatureFlag::query()->where('key', 'marketplace_catalog')->firstOrFail();
    expect($flag->enabled)->toBeTrue();

    $this->actingAs($administrator)
        ->put(route('admin.platform.features.update', 'marketplace_catalog'), ['enabled' => '0'])
        ->assertRedirect();

    expect($flag->refresh()->enabled)->toBeFalse()
        ->and(app(FeatureFlagManager::class)->enabled('marketplace_catalog'))->toBeFalse()
        ->and(PlatformAdminActivity::query()->where('event', 'feature_flag.updated')->count())->toBe(1)
        ->and(PlatformAdminActivity::query()->firstOrFail()->metadata)->toMatchArray([
            'key' => 'marketplace_catalog',
            'previous' => true,
            'enabled' => false,
        ])
        ->and(PlatformSecurityEvent::query()->where('event', 'admin.feature_flag.updated')->sole()->metadata)->toMatchArray([
            'key' => 'marketplace_catalog',
            'previous' => true,
            'enabled' => false,
        ]);

    $this->get(route('admin.security-events.index'))
        ->assertOk()
        ->assertSee('Administrative security events')
        ->assertSee('marketplace_catalog');

    $this->get(route('marketplace.index'))->assertNotFound();
});

test('locked integration flags cannot be enabled through admin or database overrides', function () {
    $administrator = User::factory()->create();
    configurePlatformSettingsAdmin($administrator);
    PlatformFeatureFlag::query()->where('key', 'live_payment_processing')->update(['enabled' => true]);

    $featureFlags = app(FeatureFlagManager::class);
    expect($featureFlags->enabled('live_payment_processing'))->toBeFalse()
        ->and($featureFlags->enabled('live_scanning'))->toBeFalse()
        ->and($featureFlags->enabled('ai_provider_calls'))->toBeFalse()
        ->and($featureFlags->enabled('live_visual_monitoring'))->toBeFalse();

    $this->actingAs($administrator)
        ->put(route('admin.platform.features.update', 'live_payment_processing'), ['enabled' => '1'])
        ->assertNotFound();
});

test('platform feature controls are localized in French and Arabic', function () {
    $frenchAdministrator = User::factory()->create(['locale' => 'fr']);
    configurePlatformSettingsAdmin($frenchAdministrator);
    $this->actingAs($frenchAdministrator)
        ->get(route('admin.platform'))
        ->assertOk()
        ->assertSee('Catalogue marketplace')
        ->assertSee('Configuration d’exécution');

    $arabicAdministrator = User::factory()->create(['locale' => 'ar']);
    configurePlatformSettingsAdmin($arabicAdministrator);
    $this->actingAs($arabicAdministrator)
        ->get(route('admin.platform'))
        ->assertOk()
        ->assertSee('كتالوج المتجر')
        ->assertSee('إعدادات التشغيل')
        ->assertSee('dir="rtl"', false);
});

test('local compliance routes are unavailable when their mutable feature is disabled', function () {
    $administrator = User::factory()->create();
    configurePlatformSettingsAdmin($administrator);
    PlatformFeatureFlag::query()->where('key', 'local_compliance')->update(['enabled' => false]);
    app(FeatureFlagManager::class)->forget('local_compliance');

    $this->actingAs($administrator)->get(route('compliance.index'))->assertNotFound();
});

test('failed jobs page filters safe metadata and never renders payload or exception content', function () {
    $administrator = User::factory()->create();
    configurePlatformSettingsAdmin($administrator);
    DB::table('failed_jobs')->insert([
        'uuid' => 'failed-job-privacy-test',
        'connection' => 'database',
        'queue' => 'emails',
        'payload' => 'private-payload-marker',
        'exception' => 'private-exception-marker',
        'failed_at' => now(),
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.failed-jobs.index', ['q' => 'failed-job-privacy-test', 'queue' => 'emails']))
        ->assertOk()
        ->assertSee('failed-job-privacy-test')
        ->assertSee('database')
        ->assertSee('emails')
        ->assertDontSee('private-payload-marker')
        ->assertDontSee('private-exception-marker');
});
