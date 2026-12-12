<?php

use App\Actions\DesignSystems\CreateDesignSystem;
use App\Actions\DesignSystems\GenerateDesignSystemPackage;
use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Enums\WorkspaceRole;
use App\Models\DesignSystem;
use App\Models\DesignSystemTheme;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function createPackageTestSystem(User $user): DesignSystem
{
    $workspace = app(CreatePersonalWorkspace::class)->handle($user);

    return app(CreateDesignSystem::class)->handle(
        $user,
        $workspace,
        'Northstar system',
        'A deterministic export fixture.',
        'saas-tech',
        ['brand_personality' => 'trustworthy'],
        'dual',
    );
}

function tokenUpload(string $contents): UploadedFile
{
    $file = UploadedFile::fake()->create('tokens.json', 1, 'application/json');
    file_put_contents($file->getPathname(), $contents);

    return $file;
}

function setPackageTestToken(DesignSystemTheme $theme, string $key, string $value): void
{
    $theme->tokens()->whereIn('token_key', [$key, 'primitive_'.$key])->update(['value' => $value]);
}

test('workspace editors can import validated tokens and download a deterministic package of saved data', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $system->forceFill([
        'settings' => array_merge($system->settings ?? [], ['mobile_breakpoint_px' => 640]),
    ])->save();
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $system->components()->where('component_key', 'button')->update([
        'mobile_configuration' => ['background_token' => 'color_secondary'],
        'motion_configuration' => ['effect' => 'press', 'duration_token' => 'motion_standard'],
    ]);
    $system->components()->where('component_key', 'input')->update([
        'motion_configuration' => ['effect' => 'lift', 'duration_token' => 'motion_fast'],
    ]);
    $system->components()->where('component_key', 'card')->update([
        'motion_configuration' => ['effect' => 'none', 'duration_token' => 'motion_standard'],
    ]);
    $button = $system->components()->where('component_key', 'button')->firstOrFail();
    $button->update(['configuration' => [...$button->configuration, 'variant' => 'secondary']]);
    $input = $system->components()->where('component_key', 'input')->firstOrFail();
    $input->update(['configuration' => [...$input->configuration, 'variant' => 'password']]);
    $card = $system->components()->where('component_key', 'card')->firstOrFail();
    $card->update(['configuration' => [...$card->configuration, 'variant' => 'elevated']]);
    setPackageTestToken($lightTheme, 'type_body_size_mobile', '14px');
    setPackageTestToken($lightTheme, 'type_heading_size_mobile', '24px');
    $payload = json_encode([
        'schema_version' => 1,
        'theme_key' => 'light',
        'tokens' => ['color_primary' => '#123456'],
    ], JSON_THROW_ON_ERROR);

    $this->actingAs($owner)->post(route('studio.import', [$system, $lightTheme]), [
        'import_file' => tokenUpload($payload),
        'lock_version' => $system->lock_version,
    ])->assertRedirect(route('studio.edit', ['designSystem' => $system, 'theme' => $lightTheme]));

    expect($lightTheme->tokens()->where('token_key', 'color_primary')->value('value'))->toBe('#123456')
        ->and($system->refresh()->versions()->count())->toBe(2)
        ->and($system->versions()->orderByDesc('version')->first()->name)->toBe('Imported token values');

    $download = $this->actingAs($owner)
        ->get(route('studio.export', $system))
        ->assertOk()
        ->assertStreamed()
        ->assertDownload('northstar-system-design-system.zip');
    $archiveBytes = $download->streamedContent();
    $archivePath = tempnam(sys_get_temp_dir(), 'formiq-package-test-');
    expect($archivePath)->toBeString();
    file_put_contents($archivePath, $archiveBytes);

    $archive = new ZipArchive;
    expect($archive->open($archivePath))->toBeTrue();
    $members = [];
    for ($index = 0; $index < $archive->numFiles; $index++) {
        $members[] = $archive->getNameIndex($index);
    }
    $lightTokens = json_decode($archive->getFromName('tokens/light.json'), true, 16, JSON_THROW_ON_ERROR);
    $snapshot = json_decode($archive->getFromName('design-system.json'), true, 32, JSON_THROW_ON_ERROR);
    $manifest = json_decode($archive->getFromName('manifest.json'), true, 16, JSON_THROW_ON_ERROR);
    $designDocument = $archive->getFromName('DESIGN.md');
    $tailwindTheme = $archive->getFromName('tailwind-theme.css');
    $componentCss = $archive->getFromName('components.css');
    $buttonComponent = $archive->getFromName('resources/views/components/formiq/button.blade.php');
    $preview = $archive->getFromName('examples/index.html');
    $themeCss = $archive->getFromName('theme.css');
    $archive->close();
    unlink($archivePath);

    expect($members)->toContain(
        'README.md',
        'DESIGN.md',
        'DESIGN_SYSTEM.md',
        'AGENTS.md',
        'AI-INSTRUCTIONS.md',
        'LICENSE.md',
        'design-system.json',
        'sections.json',
        'tokens.json',
        'manifest.json',
        'theme.css',
        'tokens.css',
        'tailwind-theme.css',
        'components.css',
        'sections.css',
        'resources/views/components/formiq/button.blade.php',
        'resources/views/components/formiq/input.blade.php',
        'resources/views/components/formiq/card.blade.php',
        'examples/index.html',
        'examples/sections.html',
        'docs/usage.md',
        'tokens/light.json',
        'tokens/dark.json',
    )
        ->and($lightTokens['tokens']['color_primary'])->toBe('#123456')
        ->and($lightTokens['references']['color_surface'])->toBe('primitive_color_surface')
        ->and($snapshot['themes']['light']['tokens']['color_primary']['value'])->toBe('#123456')
        ->and($snapshot['settings']['mobile_breakpoint_px'])->toBe(640)
        ->and(collect($snapshot['components'])->firstWhere('key', 'button')['mobile_configuration'])
        ->toBe(['background_token' => 'color_secondary'])
        ->and(collect($snapshot['components'])->firstWhere('key', 'button')['motion_configuration'])
        ->toBe(['effect' => 'press', 'duration_token' => 'motion_standard'])
        ->and(collect($snapshot['components'])->firstWhere('key', 'button')['configuration']['variant'])
        ->toBe('secondary')
        ->and(collect($snapshot['components'])->firstWhere('key', 'input')['configuration']['variant'])
        ->toBe('password')
        ->and(collect($snapshot['components'])->firstWhere('key', 'card')['configuration']['variant'])
        ->toBe('elevated')
        ->and($designDocument)->toContain('color_primary', 'Northstar system', 'Mobile token mapping', 'color_secondary')
        ->and($designDocument)->toContain('Motion', 'motion_standard', 'secondary', 'password', 'elevated')
        ->and($tailwindTheme)->toContain('@theme', '--color-primary: var(--ds-color-primary);', '--spacing-small: var(--ds-space-small);')
        ->and($componentCss)->toContain('.formiq-button', 'var(--ds-radius-control)', 'prefers-reduced-motion', '@media (max-width: 640px)', 'background: var(--ds-color-secondary);', '.formiq-button[data-variant="secondary"]', '.formiq-card[data-variant="outlined"]', '.formiq-button:active:not(:disabled) { transform: scale(0.98); }', '.formiq-input:focus-visible { transform: translateY(-1px); }', 'var(--ds-motion-standard)')
        ->and($buttonComponent)->toContain('@props', '$attributes->except', '->merge', '$slot', "'variant' => 'secondary'", 'data-variant="{{ $variant }}"')
        ->and($preview)->toContain('data-theme="light"', 'Primary action', 'data-variant="secondary"', 'type="password"')
        ->and($themeCss)->toContain('@media (max-width: 640px)', '--ds-type-body-size: 14px;', '--ds-type-heading-size: 24px;')
        ->and($themeCss)->toContain('--ds-color-surface: var(--ds-primitive-color-surface);')
        ->and($manifest['sha256']['theme.css'])->toBe(hash('sha256', $themeCss));

    $secondDownload = $this->get(route('studio.export', $system))->assertOk()->assertStreamed();
    expect($secondDownload->streamedContent())->toBe($archiveBytes);
});

test('fluid typography and font-weight tokens generate bounded CSS expressions', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $values = [
        'type_body_size' => '16px',
        'type_body_size_mobile' => '14px',
        'type_heading_size' => '32px',
        'type_heading_size_mobile' => '24px',
        'type_body_weight' => '500',
        'type_heading_weight' => '800',
        'type_scale_mode' => 'fluid',
    ];
    foreach ($values as $key => $value) {
        setPackageTestToken($lightTheme, $key, $value);
    }

    $path = app(GenerateDesignSystemPackage::class)->handle($system->refresh());
    try {
        $archive = new ZipArchive;
        expect($archive->open($path))->toBeTrue();
        $themeCss = $archive->getFromName('theme.css');
        $componentCss = $archive->getFromName('components.css');
        $archive->close();

        expect($themeCss)->toContain(
            '--ds-type-body-size: clamp(14px, calc(12.571px + 0.446vw), 16px);',
            '--ds-type-heading-size: clamp(24px, calc(18.286px + 1.786vw), 32px);',
            '--ds-type-body-weight: var(--ds-primitive-type-body-weight);',
            '--ds-type-heading-weight: var(--ds-primitive-type-heading-weight);',
            '--ds-type-scale-mode: var(--ds-primitive-type-scale-mode);',
        )->and($componentCss)->toContain(
            'font-weight: var(--ds-type-body-weight, 600);',
            'font-weight: var(--ds-type-heading-weight, 700);',
        );
    } finally {
        if (is_file($path)) {
            unlink($path);
        }
    }
});

test('malformed saved breakpoints fall back before package CSS generation', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $system->forceFill([
        'settings' => array_merge($system->settings ?? [], [
            'mobile_breakpoint_px' => '640px); body { display: none; } /*',
        ]),
    ])->save();

    $path = app(GenerateDesignSystemPackage::class)->handle($system->fresh());
    $archive = new ZipArchive;
    expect($archive->open($path))->toBeTrue();
    $themeCss = $archive->getFromName('theme.css');
    $designDocument = $archive->getFromName('DESIGN.md');
    $archive->close();
    unlink($path);

    expect($themeCss)->toContain('@media (max-width: 768px)')
        ->and($themeCss)->not->toContain('640px); body')
        ->and($designDocument)->toContain('768px')
        ->and($designDocument)->not->toContain('640px); body');
});

test('legacy saved font stacks remain unchanged in data and normalize to the bundled font for CSS output', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $legacyStack = 'Noto Sans Arabic, sans-serif';
    setPackageTestToken($lightTheme, 'type_body_font_family', $legacyStack);

    $path = app(GenerateDesignSystemPackage::class)->handle($system->refresh());
    try {
        $archive = new ZipArchive;
        expect($archive->open($path))->toBeTrue();
        $themeCss = $archive->getFromName('theme.css');
        $tokensJson = json_decode($archive->getFromName('tokens.json'), true, 32, JSON_THROW_ON_ERROR);
        $archive->close();

        expect($themeCss)->toContain('--ds-primitive-type-body-font-family: "Noto Sans Arabic Variable", "Noto Sans Variable", sans-serif;')
            ->and($tokensJson['themes']['light']['tokens']['type_body_font_family']['value'])->toBe($legacyStack)
            ->and($lightTheme->tokens()->where('token_key', 'type_body_font_family')->value('value'))->toBe($legacyStack);
    } finally {
        if (is_file($path)) {
            unlink($path);
        }
    }
});

test('deterministic exports include the shared component registry and complete metadata-only Button Library', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $button = $system->components()->where('component_key', 'button')->firstOrFail();
    $button->update(['configuration' => [
        'background_token' => 'color_accent',
        'foreground_token' => 'color_on_primary',
        'radius_token' => 'radius_control',
    ]]);

    $path = app(GenerateDesignSystemPackage::class)->handle($system->refresh());
    try {
        $archive = new ZipArchive;
        expect($archive->open($path))->toBeTrue();
        $componentRegistry = json_decode($archive->getFromName('component-registry.json'), true, 32, JSON_THROW_ON_ERROR);
        $buttonLibraryBytes = $archive->getFromName('button-library.json');
        $buttonLibrary = json_decode($buttonLibraryBytes, true, 64, JSON_THROW_ON_ERROR);
        $manifest = json_decode($archive->getFromName('manifest.json'), true, 16, JSON_THROW_ON_ERROR);
        $license = $archive->getFromName('licenses/Uiverse-MIT.txt');
        $memberNames = [];
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $memberNames[] = $archive->getNameIndex($index);
        }
        $archive->close();

        $buttonDefinition = collect($componentRegistry['components'])->firstWhere('key', 'button');
        $firstCatalogItem = $buttonLibrary['items'][0];
        $snippetFiles = array_filter($memberNames, static fn (string $name): bool => str_starts_with($name, 'button-library/snippets/'));

        expect($memberNames)->toContain('component-registry.json', 'button-library.json', 'licenses/Uiverse-MIT.txt')
            ->and($componentRegistry['components'])->toHaveCount(3)
            ->and($buttonDefinition['configuration']['background_token'])->toBe('color_accent')
            ->and($buttonDefinition['definition']['variants'])->toBe(['primary', 'secondary', 'quiet', 'danger'])
            ->and($buttonDefinition['definition']['states'])->toContain('loading', 'disabled', 'focus')
            ->and($componentRegistry['button_library']['metadata_file'])->toBe('button-library.json')
            ->and($componentRegistry['button_library']['count'])->toBe(1231)
            ->and($buttonLibrary['count'])->toBe(1231)
            ->and($buttonLibrary['source_commit'])->toBe('adbd2adde0a299a3956ea288fb444ec01891ca41')
            ->and(array_keys($firstCatalogItem))->toBe(['id', 'title', 'author', 'tags', 'source_url', 'repository_url'])
            ->and($snippetFiles)->toBeEmpty()
            ->and($license)->toContain('Copyright (c) 2023 Uiverse.io', 'MIT License')
            ->and($manifest['sha256']['button-library.json'])->toBe(hash('sha256', $buttonLibraryBytes));
    } finally {
        if (is_file($path)) {
            unlink($path);
        }
    }
});

test('exported documentation and HTML escape owner-authored design system text', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $system->forceFill([
        'name' => '<script>alert("name")</script>',
        'description' => '<img src=x onerror=alert(1)>',
        'sections' => [[
            'id' => 'escape-section',
            'type' => 'hero',
            'title' => '<script>alert("section")</script>',
            'body' => '<img src=x onerror=alert(2)>',
            'variant' => 'plain',
            'visible' => true,
        ]],
    ])->save();

    $download = $this->actingAs($owner)
        ->get(route('studio.export', $system))
        ->assertOk()
        ->assertStreamed();
    $archivePath = tempnam(sys_get_temp_dir(), 'formiq-escape-test-');
    expect($archivePath)->toBeString();
    file_put_contents($archivePath, $download->streamedContent());

    $archive = new ZipArchive;
    expect($archive->open($archivePath))->toBeTrue();
    $preview = $archive->getFromName('examples/index.html');
    $sectionsPreview = $archive->getFromName('examples/sections.html');
    $sectionsJson = json_decode($archive->getFromName('sections.json'), true, 16, JSON_THROW_ON_ERROR);
    $designDocument = $archive->getFromName('DESIGN.md');
    $archive->close();
    unlink($archivePath);

    expect($preview)
        ->toContain('&lt;script&gt;alert(&quot;name&quot;)&lt;/script&gt;')
        ->not->toContain('<script>alert')
        ->and($preview)->toContain('&lt;img src=x onerror=alert(1)&gt;')
        ->not->toContain('<img src=x onerror=alert(1)>')
        ->and($designDocument)->toContain('&lt;script&gt;alert')
        ->and($sectionsPreview)->toContain('data-section-type="hero"')
        ->and($sectionsPreview)->toContain('&lt;script&gt;alert(&quot;section&quot;)&lt;/script&gt;')
        ->and($sectionsPreview)->not->toContain('<script>')
        ->and($sectionsPreview)->toContain('&lt;img src=x onerror=alert(2)&gt;')
        ->and($sectionsPreview)->not->toContain('<img src=x onerror=alert(2)>')
        ->and($sectionsJson['schema_version'])->toBe(1)
        ->and($sectionsJson['sections'])->not->toBeEmpty();
});

test('JSON token imports reject unsafe and unknown values without changing saved state', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $original = $lightTheme->tokens()->where('token_key', 'color_primary')->value('value');

    $this->actingAs($owner)->post(route('studio.import', [$system, $lightTheme]), [
        'import_file' => tokenUpload(json_encode([
            'schema_version' => 1,
            'theme_key' => 'light',
            'tokens' => ['color_primary' => 'url(javascript:alert(1))'],
        ], JSON_THROW_ON_ERROR)),
        'lock_version' => $system->lock_version,
    ])->assertSessionHasErrors('import_file');

    $this->post(route('studio.import', [$system, $lightTheme]), [
        'import_file' => tokenUpload(json_encode([
            'schema_version' => 1,
            'theme_key' => 'light',
            'tokens' => ['unknown_token' => '#123456'],
        ], JSON_THROW_ON_ERROR)),
        'lock_version' => $system->lock_version,
    ])->assertSessionHasErrors('import_file');

    $this->post(route('studio.import', [$system, $lightTheme]), [
        'import_file' => tokenUpload(json_encode([
            'schema_version' => 1,
            'theme_key' => 'light',
            'tokens' => ['color_primary' => '#12345680'],
        ], JSON_THROW_ON_ERROR)),
        'lock_version' => $system->refresh()->lock_version,
    ])->assertRedirect();

    expect($lightTheme->tokens()->where('token_key', 'color_primary')->value('value'))->toBe('#12345680')
        ->not->toBe($original)
        ->and($system->refresh()->versions()->count())->toBe(2);
});

test('JSON token imports preserve valid primitive references and reject incompatible mappings', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $theme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $this->actingAs($owner);

    $this->post(route('studio.import', [$system, $theme]), [
        'import_file' => tokenUpload(json_encode([
            'schema_version' => 1,
            'theme_key' => 'light',
            'tokens' => [
                'color_primary' => '#FFFFFF',
                'primitive_color_secondary' => '#123456',
            ],
            'references' => ['color_primary' => 'primitive_color_secondary'],
        ], JSON_THROW_ON_ERROR)),
        'lock_version' => $system->lock_version,
    ])->assertRedirect();

    expect($theme->tokens()->where('token_key', 'color_primary')->value('value'))
        ->toBe('#123456')
        ->and($theme->tokens()->where('token_key', 'color_primary')->value('reference_token_key'))
        ->toBe('primitive_color_secondary');

    $this->post(route('studio.import', [$system, $theme]), [
        'import_file' => tokenUpload(json_encode([
            'schema_version' => 1,
            'theme_key' => 'light',
            'tokens' => [
                'color_primary' => '#FFFFFF',
                'primitive_type_body_size' => '18px',
            ],
            'references' => ['color_primary' => 'primitive_type_body_size'],
        ], JSON_THROW_ON_ERROR)),
        'lock_version' => $system->refresh()->lock_version,
    ])->assertSessionHasErrors('import_file');

    expect($theme->tokens()->where('token_key', 'color_primary')->value('reference_token_key'))
        ->toBe('primitive_color_secondary');
});

test('client viewers cannot import tokens or download workspace packages', function () {
    $owner = User::factory()->create();
    $system = createPackageTestSystem($owner);
    $workspace = $system->workspace;
    $lightTheme = $system->themes()->where('theme_key', 'light')->firstOrFail();
    $viewer = User::factory()->create();
    $workspace->memberships()->create([
        'user_id' => $viewer->getKey(),
        'role' => WorkspaceRole::ClientViewer,
        'joined_at' => now(),
    ]);
    $viewer->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

    $this->actingAs($viewer)->get(route('studio.export', $system))->assertForbidden();
    $this->post(route('studio.import', [$system, $lightTheme]), [
        'import_file' => tokenUpload('{"schema_version":1,"theme_key":"light","tokens":{"color_primary":"#123456"}}'),
        'lock_version' => $system->lock_version,
    ])->assertForbidden();
});
