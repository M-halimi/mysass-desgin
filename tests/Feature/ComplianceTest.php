<?php

use App\Actions\DesignSystems\CreateDesignSystem;
use App\Actions\DesignSystems\DesignSystemSnapshot;
use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Enums\WorkspaceRole;
use App\Models\ComplianceComparison;
use App\Models\ComplianceRuleSet;
use App\Models\DesignSystem;
use App\Models\User;

function createComplianceFixture(User $user, string $name = 'Compliance fixture'): DesignSystem
{
    $workspace = app(CreatePersonalWorkspace::class)->handle($user);

    return app(CreateDesignSystem::class)->handle(
        $user,
        $workspace,
        $name,
        'A local comparison baseline.',
        'saas-tech',
        ['brand_personality' => 'trustworthy'],
        'dual',
    );
}

/** @return array<string, mixed> */
function complianceProfilePayload(DesignSystem $system, string $themeKey = 'light'): array
{
    return [
        'design_system_id' => $system->getKey(),
        'name' => 'Local review profile',
        'theme_key' => $themeKey,
        'normalization' => ['root_font_size_px' => 16],
        'tolerances' => ['color_delta' => 0, 'typography_px' => 0, 'typography_ratio' => 0, 'spacing_px' => 0, 'radius_px' => 0],
        'severities' => [
            'missing' => 'high',
            'invalid_actual' => 'high',
            'invalid_baseline' => 'critical',
            'out_of_tolerance' => 'medium',
            'mismatch' => 'medium',
            'component_missing' => 'high',
            'component_mismatch' => 'medium',
            'component_unexpected' => 'low',
            'unexpected' => 'low',
        ],
    ];
}

/** @return array<string, mixed> */
function complianceActualFromSystem(DesignSystem $system, string $themeKey = 'light'): array
{
    $snapshot = app(DesignSystemSnapshot::class)->capture($system);
    $theme = $snapshot['themes'][$themeKey];
    $tokens = [];
    foreach ($theme['tokens'] as $key => $token) {
        $tokens[$key] = $token['value'];
    }

    return [
        'schema_version' => 1,
        'theme_key' => $themeKey,
        'tokens' => $tokens,
        'measurements' => [],
        'components' => array_map(static fn (array $component): array => [
            'key' => $component['key'],
            'configuration' => $component['configuration'] ?? [],
        ], $snapshot['components']),
    ];
}

test('a workspace editor can version rules, compare a local fixture, and download the immutable result', function () {
    $owner = User::factory()->create();
    $system = createComplianceFixture($owner);

    $this->actingAs($owner)
        ->get(route('compliance.index'))
        ->assertOk()
        ->assertSee('No website was scanned')
        ->assertSee('Create a rule profile');

    $this->post(route('compliance.profiles.store'), complianceProfilePayload($system))
        ->assertRedirect()
        ->assertSessionHas('status');
    $firstProfile = ComplianceRuleSet::query()->firstOrFail();
    expect($firstProfile->version)->toBe(1)
        ->and($firstProfile->definition['tolerances']['spacing_px'])->toBe(0);

    $nextDefinition = complianceProfilePayload($system);
    $nextDefinition['tolerances']['spacing_px'] = 2;
    unset($nextDefinition['design_system_id'], $nextDefinition['name'], $nextDefinition['theme_key']);
    $this->post(route('compliance.profiles.versions.store', $firstProfile), $nextDefinition)
        ->assertRedirect();
    $secondProfile = ComplianceRuleSet::query()->where('rule_key', $firstProfile->rule_key)->where('version', 2)->firstOrFail();
    expect($firstProfile->fresh()->version)->toBe(1)
        ->and($firstProfile->fresh()->definition['tolerances']['spacing_px'])->toBe(0)
        ->and($secondProfile->definition['tolerances']['spacing_px'])->toEqual(2.0);

    $actual = complianceActualFromSystem($system);
    $actual['tokens']['color_primary'] = '#000000';
    $this->post(route('compliance.comparisons.store', $secondProfile), [
        'source_type' => 'local_fixture',
        'actual_json' => json_encode($actual, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
    ])->assertRedirect();

    $comparison = ComplianceComparison::query()->firstOrFail();
    expect($comparison->source_type)->toBe('local_fixture')
        ->and($comparison->snapshot['scope']['website_scan'])->toBe('not_performed')
        ->and($comparison->snapshot['scope']['actual_source'])->toBe('user_supplied_local_measurement_fixture')
        ->and($comparison->snapshot['summary']['issue_count'])->toBeGreaterThan(0)
        ->and($comparison->baseline_hash)->toMatch('/^[a-f0-9]{64}$/')
        ->and($comparison->actual_hash)->toMatch('/^[a-f0-9]{64}$/');

    $this->get(route('compliance.comparisons.show', $comparison))
        ->assertOk()
        ->assertSee('No website was scanned')
        ->assertSee('color_primary');
    $download = $this->get(route('compliance.comparisons.download', $comparison))
        ->assertOk()
        ->assertStreamed()
        ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect(json_decode($download->streamedContent(), true, 64, JSON_THROW_ON_ERROR)['report_type'])
        ->toBe('local_compliance_comparison');

    expect(fn () => $comparison->update(['source_type' => 'imported_tokens']))
        ->toThrow(LogicException::class, 'Compliance comparison results are immutable.');
    expect(fn () => $secondProfile->update(['name' => 'Changed']))
        ->toThrow(LogicException::class, 'Compliance rule-set versions are immutable.');
});

test('imported token data compares exactly and invalid or mismatched input is rejected', function () {
    $owner = User::factory()->create();
    $system = createComplianceFixture($owner);
    $this->actingAs($owner)->post(route('compliance.profiles.store'), complianceProfilePayload($system))->assertRedirect();
    $profile = ComplianceRuleSet::query()->firstOrFail();
    $actual = complianceActualFromSystem($system);

    $this->post(route('compliance.comparisons.store', $profile), [
        'source_type' => 'imported_tokens',
        'actual_json' => json_encode($actual, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
    ])->assertRedirect();
    $comparison = ComplianceComparison::query()->firstOrFail();
    expect($comparison->snapshot['findings'])->toBe([])
        ->and($comparison->snapshot['summary']['compliance_percent'])->toEqual(100.0)
        ->and($comparison->snapshot['scope']['actual_source'])->toBe('user_imported_token_data');

    $wrongTheme = $actual;
    $wrongTheme['theme_key'] = 'dark';
    $this->post(route('compliance.comparisons.store', $profile), [
        'source_type' => 'imported_tokens',
        'actual_json' => json_encode($wrongTheme, JSON_THROW_ON_ERROR),
    ])->assertSessionHasErrors('actual_json');
    $this->post(route('compliance.comparisons.store', $profile), [
        'source_type' => 'imported_tokens',
        'actual_json' => '{invalid',
    ])->assertSessionHasErrors('actual_json');
    $this->post(route('compliance.comparisons.store', $profile), [
        'source_type' => 'website_scan',
        'actual_json' => json_encode($actual, JSON_THROW_ON_ERROR),
    ])->assertSessionHasErrors('source_type');
    expect(ComplianceComparison::query()->count())->toBe(1);
});

test('compliance profile and result queries remain isolated to the current workspace', function () {
    $owner = User::factory()->create();
    $system = createComplianceFixture($owner, 'Private compliance baseline');
    $this->actingAs($owner)->post(route('compliance.profiles.store'), complianceProfilePayload($system))->assertRedirect();
    $profile = ComplianceRuleSet::query()->firstOrFail();
    $this->post(route('compliance.comparisons.store', $profile), [
        'source_type' => 'local_fixture',
        'actual_json' => json_encode(complianceActualFromSystem($system), JSON_THROW_ON_ERROR),
    ])->assertRedirect();
    $comparison = ComplianceComparison::query()->firstOrFail();

    $outsider = User::factory()->create();
    app(CreatePersonalWorkspace::class)->handle($outsider);
    $this->actingAs($outsider)
        ->get(route('compliance.comparisons.show', $comparison))
        ->assertNotFound();
    $this->get(route('compliance.comparisons.download', $comparison))->assertNotFound();
    $this->post(route('compliance.comparisons.store', $profile), [
        'source_type' => 'local_fixture',
        'actual_json' => json_encode(complianceActualFromSystem($system), JSON_THROW_ON_ERROR),
    ])->assertNotFound();
    expect($owner->currentWorkspace->complianceComparisons()->count())->toBe(1)
        ->and($outsider->currentWorkspace->complianceComparisons()->count())->toBe(0);
});

test('a read-only workspace viewer cannot create compliance profiles or comparisons', function () {
    $owner = User::factory()->create();
    $system = createComplianceFixture($owner);
    $viewer = User::factory()->create();
    $system->workspace->memberships()->create([
        'user_id' => $viewer->getKey(),
        'role' => WorkspaceRole::ClientViewer,
        'joined_at' => now(),
    ]);
    $viewer->forceFill(['current_workspace_id' => $system->workspace_id])->save();

    $this->actingAs($viewer)
        ->get(route('compliance.index'))
        ->assertOk();
    $this->post(route('compliance.profiles.store'), complianceProfilePayload($system))
        ->assertForbidden();
    expect(ComplianceRuleSet::query()->count())->toBe(0);
});

test('the compliance workspace keeps localized RTL and dark-theme document settings', function () {
    $arabic = User::factory()->create(['locale' => 'ar', 'theme' => 'dark']);
    createComplianceFixture($arabic);

    $this->actingAs($arabic)
        ->get(route('compliance.index'))
        ->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('data-preferred-theme="dark"', false)
        ->assertSee('فحص المطابقة المحلي');

    $french = User::factory()->create(['locale' => 'fr']);
    createComplianceFixture($french);
    $this->actingAs($french)
        ->get(route('compliance.index'))
        ->assertOk()
        ->assertSee('lang="fr"', false)
        ->assertSee('dir="ltr"', false)
        ->assertSee('Conformité locale');
});
