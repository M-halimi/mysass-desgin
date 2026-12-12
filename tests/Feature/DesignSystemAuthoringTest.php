<?php

use App\Actions\DesignSystems\CreateDesignSystem;
use App\Actions\DesignSystems\DuplicateDesignSystem;
use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Enums\WorkspaceRole;
use App\Livewire\DesignSystems\CreateForm;
use App\Livewire\DesignSystems\Editor as DesignSystemEditor;
use App\Models\DesignSystem;
use App\Models\User;
use App\Support\DesignSystems\DesignSystemPresentation;
use App\Support\DesignSystems\DesignSystemRecommendations;
use App\Support\DesignSystems\FontCatalog;
use App\Support\DesignSystems\TokenValueValidator;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function createPhaseSixSystem(User $user, string $name = 'Studio foundations'): DesignSystem
{
    $workspace = app(CreatePersonalWorkspace::class)->handle($user);

    return app(CreateDesignSystem::class)->handle(
        $user,
        $workspace,
        $name,
        'A saved workspace design foundation.',
        'saas-tech',
        ['brand_personality' => 'trustworthy'],
        'dual',
    );
}

test('users can create a preset system with the first-party component and token labs', function () {
    $owner = User::factory()->create();
    $workspace = app(CreatePersonalWorkspace::class)->handle($owner);

    $this->actingAs($owner)
        ->get(route('studio.create'))
        ->assertOk()
        ->assertSee('wire:model="presetKey"', false)
        ->assertSee('wire:model="themeMode"', false);

    Livewire::test(CreateForm::class)
        ->set('name', 'Northstar')
        ->set('description', 'A measured software system.')
        ->set('presetKey', 'saas-tech')
        ->set('brandPersonality', 'trustworthy')
        ->set('visualDirection', 'technical')
        ->set('colorScheme', 'cool')
        ->set('applicationType', 'web_application')
        ->set('themeMode', 'dual')
        ->call('create')
        ->assertRedirect();

    $system = DesignSystem::query()->where('workspace_id', $workspace->getKey())->firstOrFail();

    expect($system->themes)->toHaveCount(2)
        ->and($system->components)->toHaveCount(3)
        ->and($system->versions)->toHaveCount(1)
        ->and($system->versions->first()->status)->toBe('draft');

    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    expect($lightTheme->tokens()->where('token_key', 'type_body_size_mobile')->first())
        ->not->toBeNull()
        ->and($lightTheme->tokens()->where('token_key', 'type_heading_size_mobile')->first())
        ->not->toBeNull();

    $response = $this->get(route('studio.edit', $system))->assertOk();
    foreach (['Color tokens', 'Typography', 'Components', 'Shape and spacing', 'Shadow and gradient', 'Motion tokens', 'Contrast checks'] as $lab) {
        $response->assertSee($lab);
    }
    $response->assertSee('wire:submit="save"', false)
        ->assertSee('wire:model.live.debounce.600ms="componentValues.button.configuration.background_token"', false)
        ->assertSee('wire:model.live.debounce.600ms="componentValues.button.configuration.variant"', false)
        ->assertSee('data-i18n="buttonVariantDanger"', false)
        ->assertSee('wire:model.live.debounce.600ms="componentValues.button.mobile_configuration.background_token"', false)
        ->assertSee('wire:model.live.debounce.600ms="componentValues.button.motion_configuration.effect"', false)
        ->assertSee('wire:model.live.debounce.600ms="componentValues.button.motion_configuration.duration_token"', false)
        ->assertSee('ds-motion--', false)
        ->assertSee('componentMotionReducedHelp', false)
        ->assertSee('studioMobileComponentOverrides', false)
        ->assertSee('wire:model.live.debounce.600ms="mobileBreakpoint"', false)
        ->assertSee('id="studio-mobile-breakpoint"', false)
        ->assertSee(route('buttons.index'), false)
        ->assertSee('studioButtonLibraryDescription', false)
        ->assertSee('1231')
        ->assertDontSee('From Uiverse.io', false)
        ->assertSee('data-ds-contrast-card', false)
        ->assertSee('data-i18n-aria="studioPreviewComponent"', false)
        ->assertSee("selectStatePreviewComponent('button')", false)
        ->assertSee("selectStatePreviewComponent('input')", false)
        ->assertSee("selectStatePreviewComponent('card')", false)
        ->assertSee("previewStateFor('button')", false)
        ->assertSee("previewStateFor('input')", false)
        ->assertSee("previewStateFor('card')", false)
        ->assertSee('data-i18n="studioStatePreviewLocal"', false)
        ->assertSee('data-copy-target="studio-component-export-code"', false)
        ->assertSee('studioComponentExportTitle', false)
        ->assertSee('studioExportTailwind', false)
        ->assertSee('studioExportJson', false)
        ->assertSee('data-ds-color-opacity="color_primary"', false)
        ->assertSee('data-ds-type-scale-ratio', false)
        ->assertSee('data-ds-type-scale-step="-1"', false)
        ->assertSee('class="ds-studio-rail"', false)
        ->assertSee('href="#ds-colors-title"', false)
        ->assertSee('href="#ds-versions-title"', false)
        ->assertSee('data-studio-workbench', false)
        ->assertSee('data-studio-tools-toggle', false)
        ->assertSee('data-studio-inspector', false)
        ->assertSee('data-studio-inspector-toggle', false)
        ->assertSee('data-studio-inspector-close', false)
        ->assertSee('aria-haspopup="dialog"', false)
        ->assertSee('aria-pressed="true"', false);
});

test('registered component variants save into version snapshots and survive duplication', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->assertSet('componentValues.button.configuration.variant', 'primary')
        ->assertSet('componentValues.input.configuration.variant', 'text')
        ->assertSet('componentValues.card.configuration.variant', 'plain')
        ->set('componentValues.button.configuration.variant', 'danger')
        ->set('componentValues.input.configuration.variant', 'password')
        ->set('componentValues.card.configuration.variant', 'elevated');

    expect($system->components()->where('component_key', 'button')->firstOrFail()->fresh()->configuration['variant'])
        ->toBe('danger')
        ->and($system->components()->where('component_key', 'input')->firstOrFail()->fresh()->configuration['variant'])
        ->toBe('password')
        ->and($system->components()->where('component_key', 'card')->firstOrFail()->fresh()->configuration['variant'])
        ->toBe('elevated');

    $editor->call('save')->assertSet('saveStatus', 'studioSavedStatus');
    $snapshot = $system->refresh()->versions()->where('version', 2)->firstOrFail()->snapshot;
    expect(collect($snapshot['components'])->firstWhere('key', 'button')['configuration']['variant'])
        ->toBe('danger')
        ->and(collect($snapshot['components'])->firstWhere('key', 'input')['configuration']['variant'])
        ->toBe('password')
        ->and(collect($snapshot['components'])->firstWhere('key', 'card')['configuration']['variant'])
        ->toBe('elevated');

    $duplicate = app(DuplicateDesignSystem::class)->handle($owner, $system->refresh());
    expect($duplicate->components()->where('component_key', 'button')->firstOrFail()->configuration['variant'])
        ->toBe('danger')
        ->and($duplicate->components()->where('component_key', 'input')->firstOrFail()->configuration['variant'])
        ->toBe('password')
        ->and($duplicate->components()->where('component_key', 'card')->firstOrFail()->configuration['variant'])
        ->toBe('elevated');
});

test('component variants reject unknown values and legacy configuration receives registered defaults', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $button = $system->components()->where('component_key', 'button')->firstOrFail();
    $button->update(['configuration' => array_diff_key($button->configuration, ['variant' => true])]);
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->assertSet('componentValues.button.configuration.variant', 'primary')
        ->set('componentValues.button.configuration.variant', 'url(javascript:alert(1))')
        ->assertHasErrors('components.button');

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])->call('save')->assertSet('saveStatus', 'studioSavedStatus');

    expect($button->fresh()->configuration['variant'])->toBe('primary');
});

test('component accessibility information uses the configured button token pair', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $expectedContrast = app(DesignSystemPresentation::class)->contrastRatio(
        $theme->tokens()->where('token_key', 'color_foreground')->value('value'),
        $theme->tokens()->where('token_key', 'color_background')->value('value'),
    );
    $baseButtonContrast = app(DesignSystemPresentation::class)->contrastRatio(
        $theme->tokens()->where('token_key', 'color_on_primary')->value('value'),
        $theme->tokens()->where('token_key', 'color_primary')->value('value'),
    );
    expect($expectedContrast)->not->toBe($baseButtonContrast);
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('componentValues.button.configuration.background_token', 'color_background')
        ->set('componentValues.button.configuration.foreground_token', 'color_foreground')
        ->assertSet('componentValues.button.configuration.background_token', 'color_background')
        ->assertSet('componentValues.button.configuration.foreground_token', 'color_foreground')
        ->assertSee('data-ds-component-contrast="button"', false)
        ->assertSee(number_format($expectedContrast, 2).' : 1')
        ->assertSee('Pass - WCAG AA text')
        ->assertSee('studioComponentContrastScope', false);
});

test('component mobile token overrides save into snapshots and survive duplication', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('componentValues.button.mobile_configuration.background_token', 'color_secondary')
        ->assertSet('lockVersion', 2);

    $button = $system->components()->where('component_key', 'button')->firstOrFail()->fresh();
    expect($button->mobile_configuration)->toBe(['background_token' => 'color_secondary']);

    $editor->call('save')->assertSet('saveStatus', 'studioSavedStatus');
    $snapshot = $system->refresh()->versions()->where('version', 2)->firstOrFail()->snapshot;
    $buttonSnapshot = collect($snapshot['components'])->firstWhere('key', 'button');
    expect($buttonSnapshot['mobile_configuration'])->toBe(['background_token' => 'color_secondary']);

    $duplicate = app(DuplicateDesignSystem::class)->handle($owner, $system->refresh());
    $duplicateButton = $duplicate->components()->where('component_key', 'button')->firstOrFail();
    expect($duplicateButton->mobile_configuration)->toBe(['background_token' => 'color_secondary']);
});

test('component mobile mappings reject primitive and category-mismatched tokens', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);
    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ]);

    $editor->set('componentValues.button.mobile_configuration.background_token', 'primitive_color_secondary')
        ->assertHasErrors('components.button.mobile_configuration.background_token');
    $editor->set('componentValues.button.mobile_configuration.background_token', 'radius_card')
        ->assertHasErrors('components.button.mobile_configuration.background_token');

    expect($system->components()->where('component_key', 'button')->firstOrFail()->fresh()->mobile_configuration)
        ->toBe([]);
});

test('component motion presets validate save into snapshots and survive duplication', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('componentValues.button.motion_configuration.effect', 'press')
        ->set('componentValues.button.motion_configuration.duration_token', 'motion_standard');

    $button = $system->components()->where('component_key', 'button')->firstOrFail()->fresh();
    expect($button->motion_configuration)->toBe(['effect' => 'press', 'duration_token' => 'motion_standard']);

    $editor->call('save')->assertSet('saveStatus', 'studioSavedStatus');
    $snapshot = $system->refresh()->versions()->where('version', 2)->firstOrFail()->snapshot;
    expect(collect($snapshot['components'])->firstWhere('key', 'button')['motion_configuration'])
        ->toBe(['effect' => 'press', 'duration_token' => 'motion_standard']);

    $duplicate = app(DuplicateDesignSystem::class)->handle($owner, $system->refresh());
    expect($duplicate->components()->where('component_key', 'button')->firstOrFail()->motion_configuration)
        ->toBe(['effect' => 'press', 'duration_token' => 'motion_standard']);
});

test('component motion rejects unknown effects and extra configuration keys', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('componentValues.button.motion_configuration.effect', 'url(javascript:alert(1))')
        ->assertHasErrors('componentValues.button.motion_configuration.effect');

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('componentValues.button.motion_configuration', [
            'effect' => 'lift',
            'duration_token' => 'motion_fast',
            'css' => 'transform: scale(999);',
        ])
        ->assertHasErrors('components.button.motion_configuration');

    expect($system->components()->where('component_key', 'button')->firstOrFail()->fresh()->motion_configuration)
        ->toBe(['effect' => 'lift', 'duration_token' => 'motion_fast']);
});

test('saved mobile breakpoint is bounded, versioned, duplicated, and undoable', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->assertSet('mobileBreakpoint', 768)
        ->set('mobileBreakpoint', 640)
        ->assertSet('lockVersion', 2);

    expect($system->fresh()->settings['mobile_breakpoint_px'])->toBe(640);

    $editor->call('undo')->assertSet('mobileBreakpoint', 768);
    expect($system->fresh()->settings['mobile_breakpoint_px'])->toBe(768);

    $editor->call('redo')->assertSet('mobileBreakpoint', 640);
    $editor->call('save')->assertSet('saveStatus', 'studioSavedStatus');
    $snapshot = $system->refresh()->versions()->where('version', 2)->firstOrFail()->snapshot;
    expect($snapshot['settings']['mobile_breakpoint_px'])->toBe(640);

    $duplicate = app(DuplicateDesignSystem::class)->handle($owner, $system->refresh());
    expect($duplicate->settings['mobile_breakpoint_px'])->toBe(640);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])->set('mobileBreakpoint', 1025)->assertHasErrors('mobileBreakpoint');

    expect($system->fresh()->settings['mobile_breakpoint_px'])->toBe(640);
});

test('Livewire autosaves workspace data without creating a checkpoint and manual saves create immutable history', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);
    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('tokens.color_primary', '#123456')
        ->assertSet('lockVersion', 2)
        ->set('name', 'Northstar system')
        ->assertSet('lockVersion', 3);

    $this->assertDatabaseHas('design_system_tokens', [
        'theme_id' => $lightTheme->getKey(),
        'token_key' => 'color_primary',
        'value' => '#123456',
    ]);
    $this->assertDatabaseCount('design_system_versions', 1);

    $editor
        ->set('description', 'A named draft checkpoint.')
        ->set('tokens.color_primary', '#654321')
        ->set('versionName', 'Spring refresh')
        ->set('versionNotes', 'A named draft checkpoint.')
        ->call('save')
        ->assertSet('saveStatus', 'studioSavedStatus');

    $draft = $system->versions()->where('version', 2)->firstOrFail();
    expect($draft->snapshot['name'])->toBe('Northstar system')
        ->and($draft->snapshot['themes']['light']['tokens']['color_primary']['value'])->toBe('#654321');
    $this->assertDatabaseCount('design_system_versions', 2);

    $editor
        ->set('versionName', 'Approved foundation')
        ->set('versionNotes', 'Reviewed by the workspace owner.')
        ->call('publish')
        ->assertSet('saveStatus', 'studioPublishedStatus');

    $published = $system->versions()->where('version', 3)->firstOrFail();
    expect($published->status)->toBe('published')
        ->and($published->name)->toBe('Approved foundation')
        ->and($published->notes)->toBe('Reviewed by the workspace owner.');

    expect(fn () => $published->update(['name' => 'Changed']))
        ->toThrow(LogicException::class, 'Design system versions are immutable.');
});

test('Studio undo and redo restore saved metadata tokens and component values without creating versions', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $button = $system->components()->where('component_key', 'button')->firstOrFail();
    $initial = [
        'name' => $system->name,
        'description' => $system->description,
        'color' => $theme->tokens()->where('token_key', 'color_primary')->value('value'),
        'backgroundToken' => $button->configuration['background_token'],
    ];
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('tokens.color_primary', '#123456')
        ->set('componentValues.button.configuration.background_token', 'color_surface')
        ->set('name', 'Northstar system')
        ->set('description', 'A new description.');

    $this->assertDatabaseHas('design_system_tokens', [
        'theme_id' => $theme->getKey(),
        'token_key' => 'color_primary',
        'value' => '#123456',
    ]);

    foreach (range(1, 4) as $_) {
        $editor->call('undo');
    }

    $editor->assertSet('name', $initial['name'])
        ->assertSet('description', $initial['description'])
        ->assertSet('tokens.color_primary', $initial['color'])
        ->assertSet('componentValues.button.configuration.background_token', $initial['backgroundToken']);
    $this->assertDatabaseHas('design_system_tokens', [
        'theme_id' => $theme->getKey(),
        'token_key' => 'color_primary',
        'value' => $initial['color'],
    ]);
    expect($system->components()->where('component_key', 'button')->firstOrFail()->fresh()->configuration['background_token'])
        ->toBe($initial['backgroundToken']);

    foreach (range(1, 4) as $_) {
        $editor->call('redo');
    }

    $editor->assertSet('name', 'Northstar system')
        ->assertSet('description', 'A new description.')
        ->assertSet('tokens.color_primary', '#123456')
        ->assertSet('componentValues.button.configuration.background_token', 'color_surface')
        ->assertSet('lockVersion', 13)
        ->assertSet('saveStatus', 'studioSavedStatus');
    expect($system->components()->where('component_key', 'button')->firstOrFail()->fresh()->configuration['background_token'])
        ->toBe('color_surface');
    $this->assertDatabaseCount('design_system_versions', 1);
});

test('Studio undo history is limited to the latest 20 saved edits', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ]);

    foreach (range(1, 21) as $step) {
        $editor->set('tokens.color_primary', sprintf('#%06X', $step));
    }

    foreach (range(1, 20) as $_) {
        $editor->call('undo');
    }

    $editor->assertSet('tokens.color_primary', '#000001')
        ->assertSet('saveStatus', 'studioSavedStatus');
    $this->assertDatabaseHas('design_system_tokens', [
        'theme_id' => $theme->getKey(),
        'token_key' => 'color_primary',
        'value' => '#000001',
    ]);
});

test('Studio undo rejects a stale snapshot and preserves the concurrent database edit', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])->set('tokens.color_primary', '#123456');

    $theme->tokens()->where('token_key', 'color_primary')->update(['value' => '#AABBCC']);
    $freshSystem = $system->fresh();
    $freshSystem->update(['lock_version' => $freshSystem->lock_version + 1]);

    $editor->call('undo')
        ->assertHasErrors('conflict')
        ->assertSet('saveBlocked', true)
        ->assertSet('saveStatus', 'studioConflictStatus');

    $this->assertDatabaseHas('design_system_tokens', [
        'theme_id' => $theme->getKey(),
        'token_key' => 'color_primary',
        'value' => '#AABBCC',
    ]);
});

test('token input validation and optimistic lock conflicts preserve saved data', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $original = $lightTheme->tokens()->where('token_key', 'color_primary')->value('value');
    $this->actingAs($owner);
    Livewire::test(DesignSystemEditor::class, ['designSystemId' => $system->getKey(), 'themeKey' => 'light'])
        ->set('tokens.color_primary', 'url(javascript:alert(1))')
        ->assertHasErrors('tokens.color_primary');
    Livewire::test(DesignSystemEditor::class, ['designSystemId' => $system->getKey(), 'themeKey' => 'light'])
        ->set('lockVersion', 99)
        ->set('tokens.color_primary', '#112233')
        ->assertHasErrors('conflict');

    expect($lightTheme->tokens()->where('token_key', 'color_primary')->value('value'))->toBe($original);
    $this->assertDatabaseCount('design_system_versions', 1);
});

test('font catalog validates local and system stacks while preserving legacy values for CSS rendering', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $defaultFont = $system->themes()->where('theme_key', 'light')->firstOrFail()
        ->tokens()->where('token_key', 'type_font_family')->value('value');
    $validator = app(TokenValueValidator::class);
    $legacyStack = 'Noto Sans Arabic, sans-serif';
    $options = FontCatalog::options($legacyStack);

    expect($defaultFont)->toBe(FontCatalog::SANS_STACK)
        ->and($validator->accepts('font_family', FontCatalog::SANS_STACK))->toBeTrue()
        ->and($validator->accepts('font_family', FontCatalog::ARABIC_STACK))->toBeTrue()
        ->and($validator->accepts('font_family', 'system-ui, sans-serif'))->toBeTrue()
        ->and($validator->accepts('font_family', $legacyStack))->toBeTrue()
        ->and($validator->accepts('font_family', 'url(https://example.invalid/font)'))->toBeFalse()
        ->and($options[0]['value'])->toBe($legacyStack)
        ->and($options[0]['label_key'])->toBe('studioFontLegacyNotoArabic')
        ->and(app(DesignSystemPresentation::class)->cssVariables(['type_body_font_family' => $legacyStack]))
        ->toContain('--ds-type-body-font-family:'.FontCatalog::ARABIC_STACK);
});

test('alpha colors are validated, persisted, exported, and composited for contrast', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])->set('tokens.color_primary', '#12345680')->assertSet('saveStatus', 'studioSavedStatus');

    expect(app(TokenValueValidator::class)->accepts('color', '#12345680'))->toBeTrue()
        ->and(app(TokenValueValidator::class)->accepts('color', '#1234567'))->toBeFalse()
        ->and(app(DesignSystemPresentation::class)->cssVariables(['color_primary' => '#12345680']))->toContain('--ds-color-primary:#12345680')
        ->and(app(DesignSystemPresentation::class)->contrastRatio('#00000080', '#ffffff'))->toBe(4.0)
        ->and($lightTheme->tokens()->where('token_key', 'color_primary')->value('value'))->toBe('#12345680');
});

test('modular typography scale updates persist through the existing size tokens', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('tokens.type_heading_size', '25px')
        ->assertSet('saveStatus', 'studioSavedStatus')
        ->set('tokens.type_heading_size_mobile', '22px')
        ->assertSet('saveStatus', 'studioSavedStatus');

    expect($lightTheme->tokens()->where('token_key', 'type_heading_size')->value('value'))->toBe('25px')
        ->and($lightTheme->tokens()->where('token_key', 'type_heading_size_mobile')->value('value'))->toBe('22px');
});

test('mobile typography backfill is repeatable and retains existing edits on rollback', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $lightTheme->tokens()->where('token_key', 'type_body_size')->update(['value' => '18px']);
    $lightTheme->tokens()->where('token_key', 'type_heading_size')->update(['value' => '40px']);
    $lightTheme->tokens()->whereIn('token_key', ['type_body_size_mobile', 'type_heading_size_mobile'])->delete();

    $migration = require database_path('migrations/2026_12_08_000014_add_mobile_type_size_tokens.php');
    $migration->up();

    expect($lightTheme->tokens()->where('token_key', 'type_body_size_mobile')->value('value'))->toBe('16.88px')
        ->and($lightTheme->tokens()->where('token_key', 'type_heading_size_mobile')->value('value'))->toBe('35px');

    $lightTheme->tokens()->where('token_key', 'type_body_size_mobile')->update(['value' => '17px']);
    $migration->up();
    $migration->down();

    expect($lightTheme->tokens()->where('token_key', 'type_body_size_mobile')->value('value'))->toBe('17px')
        ->and($lightTheme->tokens()->where('token_key', 'type_heading_size_mobile')->value('value'))->toBe('35px');

    $lightTheme->tokens()->whereIn('token_key', ['type_body_weight', 'type_heading_weight', 'type_scale_mode'])->delete();
    $weightMigration = require database_path('migrations/2026_12_08_000015_add_type_weight_and_scale_mode_tokens.php');
    $weightMigration->up();

    expect($lightTheme->tokens()->where('token_key', 'type_body_weight')->value('value'))->toBe('400')
        ->and($lightTheme->tokens()->where('token_key', 'type_heading_weight')->value('value'))->toBe('700')
        ->and($lightTheme->tokens()->where('token_key', 'type_scale_mode')->value('value'))->toBe('stepped');

    $lightTheme->tokens()->where('token_key', 'type_body_weight')->update(['value' => '500']);
    $lightTheme->tokens()->where('token_key', 'type_scale_mode')->update(['value' => 'fluid']);
    $weightMigration->up();
    $weightMigration->down();

    expect($lightTheme->tokens()->where('token_key', 'type_body_weight')->value('value'))->toBe('500')
        ->and($lightTheme->tokens()->where('token_key', 'type_scale_mode')->value('value'))->toBe('fluid');
});

test('font weights and responsive scale mode save through validated theme tokens', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('tokens.type_body_weight', '500')
        ->assertSet('saveStatus', 'studioSavedStatus')
        ->set('tokens.type_heading_weight', '800')
        ->assertSet('saveStatus', 'studioSavedStatus')
        ->set('tokens.type_scale_mode', 'fluid')
        ->assertSet('saveStatus', 'studioSavedStatus');

    expect($lightTheme->tokens()->where('token_key', 'type_body_weight')->value('value'))->toBe('500')
        ->and($lightTheme->tokens()->where('token_key', 'type_heading_weight')->value('value'))->toBe('800')
        ->and($lightTheme->tokens()->where('token_key', 'type_scale_mode')->value('value'))->toBe('fluid')
        ->and(app(TokenValueValidator::class)->accepts('font_weight', '700'))->toBeTrue()
        ->and(app(TokenValueValidator::class)->accepts('font_weight', '550'))->toBeFalse()
        ->and(app(TokenValueValidator::class)->accepts('scale_mode', 'fluid'))->toBeTrue()
        ->and(app(TokenValueValidator::class)->accepts('scale_mode', 'url(unsafe)'))->toBeFalse()
        ->and(app(DesignSystemPresentation::class)->cssVariables(['type_heading_weight' => '800', 'type_scale_mode' => 'fluid']))
        ->toContain('--ds-type-heading-weight:800', '--ds-type-scale-mode:fluid');
});

test('the debounced editor autosaves updates without creating version history', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('tokens.color_primary', '#123456')
        ->assertSet('lockVersion', 2)
        ->assertSet('saveStatus', 'studioSavedStatus');

    expect($system->themes()->where('theme_key', 'light')->firstOrFail()->tokens()->where('token_key', 'color_primary')->value('value'))
        ->toBe('#123456');
    $this->assertDatabaseCount('design_system_versions', 1);
});

test('design systems stay workspace-scoped and client viewers cannot edit them', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $workspace = $system->workspace;
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $viewer = User::factory()->create();
    $workspace->memberships()->create([
        'user_id' => $viewer->getKey(),
        'role' => WorkspaceRole::ClientViewer,
        'joined_at' => now(),
    ]);
    $viewer->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

    $this->actingAs($viewer)
        ->get(route('studio.edit', $system))
        ->assertOk()
        ->assertSee('your workspace role cannot change it');

    $this->actingAs($viewer);
    Livewire::test(DesignSystemEditor::class, ['designSystemId' => $system->getKey(), 'themeKey' => 'light'])
        ->set('tokens.color_primary', '#112233')
        ->assertForbidden();
    Livewire::test(DesignSystemEditor::class, ['designSystemId' => $system->getKey(), 'themeKey' => 'light'])
        ->call('applyRecommendation', 'body-contrast')
        ->assertForbidden();

    $outsider = User::factory()->create();
    app(ResolveCurrentWorkspace::class)->handle($outsider);
    $this->actingAs($outsider)
        ->get(route('studio.edit', $system))
        ->assertNotFound();
});

test('owners can duplicate archive restore and delete a system while retaining version evidence', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);

    $this->actingAs($owner)
        ->post(route('studio.duplicate', $system))
        ->assertRedirect();

    $copy = DesignSystem::query()
        ->where('workspace_id', $system->workspace_id)
        ->where('id', '!=', $system->getKey())
        ->firstOrFail();
    expect($copy->themes)->toHaveCount(2)
        ->and($copy->components)->toHaveCount(3)
        ->and($copy->versions)->toHaveCount(1);

    $this->post(route('studio.archive', $copy))->assertRedirect();
    expect($copy->fresh()->archived_at)->not->toBeNull();

    $this->post(route('studio.restore', $copy))->assertRedirect();
    expect($copy->fresh()->archived_at)->toBeNull();

    $versionId = $copy->versions()->value('id');
    $this->delete(route('studio.destroy', $copy))->assertRedirect(route('studio.index'));

    expect($copy->fresh()->trashed())->toBeTrue();
    $this->assertDatabaseHas('design_system_versions', ['id' => $versionId]);
});

test('local design recommendations offer only concrete text contrast improvements', function () {
    $recommendations = app(DesignSystemRecommendations::class)->generate([
        'color_foreground' => '#777777',
        'color_background' => '#888888',
        'color_on_primary' => '#555555',
        'color_primary' => '#777777',
    ]);

    expect(array_column($recommendations, 'id'))->toBe(['body-contrast', 'button-contrast'])
        ->and(in_array($recommendations[0]['suggested_value'], ['#000000', '#FFFFFF'], true))->toBeTrue()
        ->and($recommendations[0]['after_ratio'])->toBeGreaterThanOrEqual(4.5)
        ->and($recommendations[0]['before_ratio'])->toBeLessThan(4.5);
});

test('recommendation preview stays temporary and applying a suggestion saves without creating a version', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $theme->tokens()->where('token_key', 'color_foreground')->update(['value' => '#777777']);
    $theme->tokens()->where('token_key', 'color_background')->update(['value' => '#888888']);
    $this->actingAs($owner);

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->call('previewRecommendation', 'body-contrast')
        ->assertDispatched('studio-recommendation-preview')
        ->assertSet('previewRecommendationId', 'body-contrast')
        ->assertSee('Preview only. Saved tokens stay unchanged.')
        ->call('applyRecommendation', 'body-contrast')
        ->assertSet('previewRecommendationId', null)
        ->assertSet('saveStatus', 'studioSavedStatus')
        ->assertSet('lockVersion', 2);

    $savedForeground = $theme->tokens()->where('token_key', 'color_foreground')->value('value');
    $ratio = app(DesignSystemPresentation::class)->contrastRatio(
        $savedForeground,
        $theme->tokens()->where('token_key', 'color_background')->value('value'),
    );

    expect(in_array($savedForeground, ['#000000', '#FFFFFF'], true))->toBeTrue()
        ->and($ratio)->toBeGreaterThanOrEqual(4.5)
        ->and($system->versions()->count())->toBe(1)
        ->and($editor->get('tokens.color_foreground'))->toBe($savedForeground);
});

test('dismissed recommendations stay hidden in the current user theme session', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $theme->tokens()->where('token_key', 'color_foreground')->update(['value' => '#777777']);
    $theme->tokens()->where('token_key', 'color_background')->update(['value' => '#888888']);
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->call('dismissRecommendation', 'body-contrast')
        ->assertSet('dismissedRecommendationIds', ['body-contrast'])
        ->assertDontSee('data-recommendation-id="body-contrast"', false);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->assertSet('dismissedRecommendationIds', ['body-contrast'])
        ->assertDontSee('data-recommendation-id="body-contrast"', false);
});

test('design systems seed editable primitives and resolve linked semantic tokens', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);

    expect($theme->tokens()->where('token_key', 'color_primary')->value('reference_token_key'))
        ->toBe('primitive_color_primary')
        ->and($theme->tokens()->where('token_key', 'primitive_color_primary')->value('layer'))
        ->toBe('primitive');

    $editor = Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->assertSet('tokenReferences.color_primary', 'primitive_color_primary')
        ->assertSee('Token layers')
        ->set('tokenReferences.color_primary', 'primitive_color_secondary')
        ->set('tokens.primitive_color_secondary', '#174A92')
        ->assertSet('tokens.color_primary', '#174A92')
        ->assertSet('tokenReferences.color_primary', 'primitive_color_secondary');

    expect($theme->tokens()->where('token_key', 'color_primary')->value('value'))
        ->toBe('#174A92')
        ->and($theme->tokens()->where('token_key', 'color_primary')->value('reference_token_key'))
        ->toBe('primitive_color_secondary')
        ->and($theme->tokens()->where('token_key', 'primitive_color_secondary')->value('value'))
        ->toBe('#174A92');

    $editor->set('tokenReferences.color_primary', '')
        ->set('tokens.color_primary', '#123456');

    expect($theme->tokens()->where('token_key', 'color_primary')->value('value'))
        ->toBe('#123456')
        ->and($theme->tokens()->where('token_key', 'color_primary')->value('reference_token_key'))
        ->toBeNull();
});

test('design system token references reject incompatible primitives and component source tokens', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('tokenReferences.color_primary', 'primitive_type_body_size')
        ->assertHasErrors('tokenReferences.color_primary');

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->set('componentValues.button.configuration.background_token', 'primitive_color_primary')
        ->assertHasErrors('components.button.configuration.background_token');
});

test('version restore accepts legacy snapshots that predate primitive tokens', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $version = $system->versions()->where('version', 1)->firstOrFail();
    $snapshot = $version->snapshot;
    $historicalColor = $theme->tokens()->where('token_key', 'color_primary')->value('value');

    foreach ($snapshot['themes'] as &$themeData) {
        $themeData['tokens'] = array_filter(
            $themeData['tokens'],
            static fn (string $key): bool => ! str_starts_with($key, 'primitive_'),
            ARRAY_FILTER_USE_KEY,
        );
        foreach ($themeData['tokens'] as &$tokenSnapshot) {
            unset($tokenSnapshot['layer'], $tokenSnapshot['reference_token_key']);
        }
        unset($tokenSnapshot);
    }
    unset($themeData);

    foreach ($snapshot['components'] as &$componentSnapshot) {
        unset($componentSnapshot['configuration']['variant']);
        unset($componentSnapshot['mobile_configuration']);
        unset($componentSnapshot['motion_configuration']);
    }
    unset($componentSnapshot);

    DB::table('design_system_versions')
        ->where('id', $version->getKey())
        ->update(['snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
    $theme->tokens()->where('token_key', 'primitive_color_primary')->update(['value' => '#123456']);
    $this->actingAs($owner);

    Livewire::test(DesignSystemEditor::class, [
        'designSystemId' => $system->getKey(),
        'themeKey' => 'light',
    ])
        ->call('restoreVersion', $version->getKey())
        ->assertSet('saveStatus', 'studioRestoredStatus');

    expect($theme->tokens()->where('token_key', 'color_primary')->value('value'))
        ->toBe($historicalColor)
        ->and($theme->tokens()->where('token_key', 'color_primary')->value('reference_token_key'))
        ->toBeNull()
        ->and($theme->tokens()->where('token_key', 'primitive_color_primary')->value('value'))
        ->toBe('#123456')
        ->and($system->components()->where('component_key', 'button')->firstOrFail()->fresh()->mobile_configuration)
        ->toBe([])
        ->and($system->components()->where('component_key', 'button')->firstOrFail()->fresh()->motion_configuration)
        ->toBe(['effect' => 'lift', 'duration_token' => 'motion_fast']);
});

test('primitive token backfill preserves existing values and can be safely rerun', function () {
    $owner = User::factory()->create();
    $system = createPhaseSixSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $semanticCount = $theme->tokens()->where('layer', 'semantic')->count();
    $theme->tokens()->where('layer', 'semantic')->update(['reference_token_key' => null]);
    $theme->tokens()->where('layer', 'primitive')->delete();
    $theme->tokens()->where('token_key', 'color_primary')->update(['value' => '#123456']);

    $backfill = require base_path('database/migrations/2026_12_09_000026_backfill_design_system_primitive_tokens.php');
    $backfill->up();

    expect($theme->tokens()->where('layer', 'primitive')->count())
        ->toBe($semanticCount)
        ->and($theme->tokens()->where('token_key', 'color_primary')->value('value'))
        ->toBe('#123456')
        ->and($theme->tokens()->where('token_key', 'color_primary')->value('reference_token_key'))
        ->toBe('primitive_color_primary')
        ->and($theme->tokens()->where('token_key', 'primitive_color_primary')->value('value'))
        ->toBe('#123456');

    $backfill->up();
    expect($theme->tokens()->where('layer', 'primitive')->count())->toBe($semanticCount);
});
