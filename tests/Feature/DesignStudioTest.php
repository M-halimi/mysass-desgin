<?php

use App\Models\DesignSystem;
use App\Models\User;

function designStudioPayload(string $name = 'Northstar system', string $preset = 'saas-tech', string $themeMode = 'dual'): array
{
    return [
        'name' => $name,
        'description' => 'A saved workspace foundation.',
        'preset_key' => $preset,
        'brand_personality' => 'trustworthy',
        'visual_direction' => 'geometric',
        'color_scheme' => 'neutral',
        'application_type' => 'web_application',
        'theme_mode' => $themeMode,
    ];
}

test('the native Design Studio entry requires a verified user and opens the design system library', function () {
    $this->get(route('studio.index'))
        ->assertRedirect(route('login'));

    $unverified = User::factory()->unverified()->create();
    $this->actingAs($unverified)->get(route('studio.index'))
        ->assertRedirect(route('verification.notice'));

    $verified = User::factory()->create();
    $this->actingAs($verified)->get(route('studio.index'))
        ->assertOk()
        ->assertSee('Design Studio')
        ->assertSee(route('studio.create'), false);
});

test('the guided onboarding creates workspace-owned preset tokens, components, and an immutable first draft', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('studio.create'))
        ->assertOk()
        ->assertSee('Beauty')
        ->assertSee('Restaurant')
        ->assertSee('Healthcare')
        ->assertSee('studio-brand-personality', false)
        ->assertSee('studio-theme-mode', false);

    $this->post(route('studio.store'), designStudioPayload('Morrow', 'beauty'))
        ->assertRedirect();

    $system = DesignSystem::query()->where('name', 'Morrow')->firstOrFail();
    expect($system->preset_key)->toBe('beauty')
        ->and($system->settings['brand_personality'])->toBe('trustworthy')
        ->and($system->sections)->toContain('hero')
        ->and($system->themes()->count())->toBe(2)
        ->and($system->components()->count())->toBe(3)
        ->and($system->versions()->count())->toBe(1)
        ->and($system->versions()->first()->name)->toBe('Initial draft')
        ->and($system->versions()->first()->snapshot['preset_key'])->toBe('beauty');

    $primary = $system->themes()->where('theme_key', 'light')->firstOrFail()->tokens()->where('token_key', 'color_primary')->value('value');
    expect($primary)->toBe('#A75669');
});

test('single-theme onboarding stores only the requested theme', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('studio.store'), designStudioPayload('Night portfolio', 'portfolio', 'dark'))
        ->assertRedirect();

    $system = DesignSystem::query()->where('name', 'Night portfolio')->firstOrFail();
    expect($system->themes()->pluck('theme_key')->all())->toBe(['dark'])
        ->and($system->settings['theme_mode'])->toBe('dark');
});

test('autosave persists validated token changes without creating versions and manual save creates a named snapshot', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('studio.store'), designStudioPayload())
        ->assertRedirect();
    $system = DesignSystem::query()->where('name', 'Northstar system')->firstOrFail();
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();

    $this->actingAs($user)->putJson(route('studio.update', [$system, $theme]), [
        'name' => 'Northstar system',
        'description' => 'Autosaved description.',
        'tokens' => ['color_primary' => '#112233'],
        'lock_version' => 1,
        'autosave' => true,
    ])->assertOk()->assertJsonPath('lock_version', 2)->assertJsonPath('revision', 1);

    expect($system->refresh()->versions()->count())->toBe(1)
        ->and($theme->tokens()->where('token_key', 'color_primary')->value('value'))->toBe('#112233')
        ->and($system->lock_version)->toBe(2);

    $this->put(route('studio.update', [$system, $theme]), [
        'name' => 'Northstar system',
        'description' => 'Autosaved description.',
        'tokens' => ['color_primary' => '#223344'],
        'lock_version' => 2,
        'version_name' => 'Spring refresh',
        'version_notes' => 'Updated the primary color.',
    ])->assertRedirect();

    $version = $system->refresh()->versions()->firstOrFail();
    expect($version->name)->toBe('Spring refresh')
        ->and($version->notes)->toBe('Updated the primary color.')
        ->and($version->snapshot['themes']['light']['tokens']['color_primary']['value'])->toBe('#223344')
        ->and($system->versions()->count())->toBe(2);
});

test('publishing creates a new immutable snapshot and stale edits are rejected', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('studio.store'), designStudioPayload())
        ->assertRedirect();
    $system = DesignSystem::query()->where('name', 'Northstar system')->firstOrFail();

    $this->actingAs($user)->post(route('studio.publish', $system), [
        'lock_version' => $system->lock_version,
        'version_name' => 'First release',
        'version_notes' => 'Ready for implementation.',
    ])->assertRedirect();

    $published = $system->refresh()->versions()->firstOrFail();
    expect($published->status)->toBe('published')
        ->and($published->name)->toBe('First release')
        ->and($system->status)->toBe('published');

    expect(fn () => $published->update(['name' => 'Changed snapshot']))->toThrow(LogicException::class);

    $theme = $system->themes()->firstOrFail();
    $this->actingAs($user)->putJson(route('studio.update', [$system, $theme]), [
        'name' => 'Northstar system',
        'description' => 'Concurrent stale request.',
        'tokens' => [],
        'lock_version' => 1,
        'autosave' => true,
    ])->assertStatus(409);
});

test('design systems can be duplicated and archived while remaining scoped to their workspace', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('studio.store'), designStudioPayload('Studio system'))
        ->assertRedirect();
    $system = DesignSystem::query()->where('name', 'Studio system')->firstOrFail();

    $this->post(route('studio.duplicate', $system))->assertRedirect();
    $copy = DesignSystem::query()->where('name', 'Copy of Studio system')->firstOrFail();
    expect($copy->workspace_id)->toBe($system->workspace_id)
        ->and($copy->versions()->first()->snapshot['preset_key'])->toBe($system->preset_key);

    $this->post(route('studio.archive', $system))->assertRedirect();
    expect($system->refresh()->archived_at)->not->toBeNull();
    $this->get(route('studio.index', ['status' => 'archived']))
        ->assertOk()
        ->assertSee('Studio system');
    $this->post(route('studio.restore', $system))->assertRedirect();
    expect($system->refresh()->archived_at)->toBeNull();

    $other = User::factory()->create();
    $this->actingAs($other)->get(route('studio.edit', $system))->assertNotFound();
});
