<?php

use App\Actions\Compliance\CreateComplianceRuleSetVersion;
use App\Actions\Compliance\RunComplianceComparison;
use App\Actions\DesignSystems\CreateDesignSystem;
use App\Actions\DesignSystems\DesignSystemSnapshot;
use App\Actions\Workspaces\CreatePersonalWorkspace;
use App\Enums\WorkspaceRole;
use App\Models\ComplianceComparison;
use App\Models\DesignSystem;
use App\Models\DesignSystemReport;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

function createReportFixture(User $user, string $name = 'Northstar'): DesignSystem
{
    $workspace = app(CreatePersonalWorkspace::class)->handle($user);

    return app(CreateDesignSystem::class)->handle(
        $user,
        $workspace,
        $name,
        'A saved report fixture.',
        'saas-tech',
        ['brand_personality' => 'trustworthy'],
        'dual',
    );
}

function createReportComplianceResult(User $user, DesignSystem $system, int $extraFindingCount = 0): ComplianceComparison
{
    $data = app(DesignSystemSnapshot::class)->capture($system);
    $theme = $data['themes']['light'];
    $tokens = [];
    foreach ($theme['tokens'] as $key => $token) {
        $tokens[$key] = $token['value'];
    }
    $tokens['color_primary'] = '#000000';
    for ($index = 1; $index <= $extraFindingCount; $index++) {
        $tokens['report_extra_'.$index] = '#010203';
    }

    $definition = [
        'schema_version' => 1,
        'categories' => ['color', 'typography', 'spacing', 'radius', 'component'],
        'normalization' => ['root_font_size_px' => 16],
        'tolerances' => ['color_delta' => 0, 'typography_px' => 0, 'typography_ratio' => 0, 'spacing_px' => 0, 'radius_px' => 0],
        'severities' => array_fill_keys([
            'missing', 'invalid_actual', 'invalid_baseline', 'out_of_tolerance', 'mismatch',
            'component_missing', 'component_mismatch', 'component_unexpected', 'unexpected',
        ], 'medium'),
    ];
    $ruleSet = app(CreateComplianceRuleSetVersion::class)->create(
        $user,
        $system,
        'Saved local profile',
        'light',
        $definition,
    );

    return app(RunComplianceComparison::class)->handle($user, $ruleSet, 'local_fixture', [
        'schema_version' => 1,
        'theme_key' => 'light',
        'tokens' => $tokens,
        'measurements' => [],
        'components' => $data['components'],
    ]);
}

test('workspace members can generate and view a report built from saved design-system data', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner);

    $response = $this->actingAs($owner)
        ->post(route('reports.design-systems.store', $system))
        ->assertRedirect();

    $report = DesignSystemReport::query()->firstOrFail();
    $data = $report->snapshot['design_system'];
    $expectedTokenCount = array_sum(array_map(
        static fn (array $theme): int => count($theme['tokens']),
        $data['themes'],
    ));

    expect($report->workspace_id)->toBe($system->workspace_id)
        ->and($report->design_system_id)->toBe($system->getKey())
        ->and($report->schema_version)->toBe(2)
        ->and($report->source_hash)->toMatch('/^[a-f0-9]{64}$/')
        ->and($report->snapshot['source']['revision'])->toBe($system->revision)
        ->and($report->snapshot['summary']['theme_count'])->toBe(count($data['themes']))
        ->and($report->snapshot['summary']['token_count'])->toBe($expectedTokenCount)
        ->and($report->snapshot['summary']['component_count'])->toBe(count($data['components']))
        ->and($report->snapshot['summary']['compliance_comparison_count'])->toBe(0)
        ->and($report->snapshot['compliance']['total_count'])->toBe(0)
        ->and($report->snapshot['scope']['website_scan'])->toBe('not_performed')
        ->and($report->snapshot['scope']['compliance_assessment'])->toBe('not_performed');

    $response->assertRedirect(route('reports.show', $report));
    $this->get(route('reports.show', $report))
        ->assertOk()
        ->assertSee('Northstar report')
        ->assertSee('This report reflects saved FORMIQ design-system data only')
        ->assertSee('No website was scanned')
        ->assertSee('color_primary');
    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee('Report history')
        ->assertSee('Northstar report')
        ->assertSee(route('reports.show', $report), false);
});

test('reports include bounded immutable local comparison summaries without raw imported values', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner);
    $comparison = createReportComplianceResult($owner, $system);

    $this->actingAs($owner)
        ->post(route('reports.design-systems.store', $system))
        ->assertRedirect();

    $report = DesignSystemReport::query()->firstOrFail();
    $result = $report->snapshot['compliance']['results'][0];

    expect($report->snapshot['scope']['compliance_assessment'])->toBe('saved_local_comparison_results_included')
        ->and($report->snapshot['compliance']['total_count'])->toBe(1)
        ->and($report->snapshot['compliance']['included_count'])->toBe(1)
        ->and($result['id'])->toBe($comparison->getKey())
        ->and($result['baseline_hash'])->toBe($comparison->baseline_hash)
        ->and($result['actual_hash'])->toBe($comparison->actual_hash)
        ->and($result['summary']['issue_count'])->toBeGreaterThan(0)
        ->and($result['findings'][0]['key'])->toBe('color_primary')
        ->and($result['findings'][0]['issue'])->toBe('out_of_tolerance')
        ->and(array_key_exists('expected', $result['findings'][0]))->toBeFalse()
        ->and(array_key_exists('actual', $result['findings'][0]))->toBeFalse();

    $this->get(route('reports.show', $report))
        ->assertOk()
        ->assertSee('Saved local compliance comparisons')
        ->assertSee('No website was scanned')
        ->assertSee('color_primary')
        ->assertSee('This report reflects saved FORMIQ design-system data');

    $download = $this->get(route('reports.download', [$report, 'json']))
        ->assertOk()
        ->assertStreamed();
    $json = $download->streamedContent();

    expect($json)
        ->toContain('saved_local_comparison_results_included')
        ->toContain($comparison->actual_hash)
        ->not->toContain('#000000');

    $htmlDownload = $this->get(route('reports.download', [$report, 'html']))
        ->assertOk()
        ->assertStreamed();
    expect($htmlDownload->streamedContent())->not->toContain('#000000');
});

test('report snapshots cap included comparisons and findings and retain omitted counts', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner);
    for ($index = 0; $index < 10; $index++) {
        createReportComplianceResult($owner, $system);
    }
    createReportComplianceResult($owner, $system, 60);

    $this->actingAs($owner)
        ->post(route('reports.design-systems.store', $system))
        ->assertRedirect();

    $compliance = DesignSystemReport::query()->firstOrFail()->snapshot['compliance'];
    $latest = $compliance['results'][0];

    expect($compliance['total_count'])->toBe(11)
        ->and($compliance['included_count'])->toBe(10)
        ->and($compliance['omitted_count'])->toBe(1)
        ->and(count($latest['findings']))->toBe(50)
        ->and($latest['omitted_findings_count'])->toBeGreaterThan(0);
});

test('new generations preserve report history and existing snapshots cannot be changed', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner);

    $this->actingAs($owner)->post(route('reports.design-systems.store', $system))->assertRedirect();
    $first = DesignSystemReport::query()->firstOrFail();

    $this->post(route('reports.design-systems.store', $system))->assertRedirect();
    $repeat = DesignSystemReport::query()->where('id', '!=', $first->getKey())->firstOrFail();

    expect($repeat->source_hash)->toBe($first->source_hash)
        ->and($repeat->snapshot['design_system'])->toBe($first->snapshot['design_system']);

    $system->forceFill(['description' => 'A later saved description.'])->save();
    $this->post(route('reports.design-systems.store', $system))->assertRedirect();
    $second = DesignSystemReport::query()->where('source_hash', '!=', $first->source_hash)->firstOrFail();

    expect($second->source_hash)->not->toBe($first->source_hash)
        ->and($first->snapshot['design_system']['description'])->toBe('A saved report fixture.')
        ->and($second->snapshot['design_system']['description'])->toBe('A later saved description.')
        ->and(DesignSystemReport::query()->count())->toBe(3);

    expect(fn () => $first->forceFill(['title' => 'Changed'])->save())
        ->toThrow(LogicException::class, 'Design system reports are immutable.');
    expect(fn () => $first->delete())
        ->toThrow(LogicException::class, 'Design system reports are immutable.');
});

test('standalone HTML reports follow the signed-in English, French, and Arabic direction', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner);
    createReportComplianceResult($owner, $system);
    $this->actingAs($owner)->post(route('reports.design-systems.store', $system))->assertRedirect();
    $report = DesignSystemReport::query()->firstOrFail();

    foreach ([['en', 'ltr', 'Reports'], ['fr', 'ltr', 'Rapports'], ['ar', 'rtl', 'التقارير']] as [$locale, $direction, $title]) {
        $owner->forceFill(['locale' => $locale])->save();
        $download = $this->get(route('reports.download', [$report, 'html']))
            ->assertOk()
            ->assertStreamed();

        expect($download->streamedContent())
            ->toContain('lang="'.$locale.'"')
            ->toContain('dir="'.$direction.'"')
            ->toContain($title)
            ->toContain(__('reports.compliance_results', [], $locale));
    }
});

test('legacy schema version one reports remain readable after compliance reporting is added', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner);
    $this->actingAs($owner)->post(route('reports.design-systems.store', $system))->assertRedirect();
    $report = DesignSystemReport::query()->firstOrFail();
    $legacySnapshot = $report->snapshot;
    $legacySnapshot['schema_version'] = 1;
    unset($legacySnapshot['compliance']);
    $legacySnapshot['summary'] = array_diff_key($legacySnapshot['summary'], ['compliance_comparison_count' => true]);
    $legacySnapshot['scope']['source'] = 'Saved FORMIQ design-system data only.';

    DB::table('design_system_reports')->where('id', $report->getKey())->update([
        'schema_version' => 1,
        'snapshot' => json_encode($legacySnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
    ]);

    $this->get(route('reports.show', $report))
        ->assertOk()
        ->assertSee('This report reflects saved FORMIQ design-system data only')
        ->assertDontSee('Saved local compliance comparisons');
    $this->get(route('reports.download', [$report, 'html']))
        ->assertOk()
        ->assertStreamed()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
});

test('a report only includes comparisons belonging to its own design system and workspace', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner, 'Scoped report system');
    $otherOwner = User::factory()->create();
    $otherSystem = createReportFixture($otherOwner, 'Private comparison system');
    createReportComplianceResult($otherOwner, $otherSystem);

    $this->actingAs($owner)
        ->post(route('reports.design-systems.store', $system))
        ->assertRedirect();

    $report = DesignSystemReport::query()->firstOrFail();
    expect($report->snapshot['compliance']['total_count'])->toBe(0)
        ->and($report->snapshot['compliance']['results'])->toBe([]);
});

test('report downloads are private and escape owner-authored content', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner, '<img src=x onerror=alert(1)>');
    $this->actingAs($owner)->post(route('reports.design-systems.store', $system))->assertRedirect();
    $report = DesignSystemReport::query()->firstOrFail();

    $jsonDownload = $this->get(route('reports.download', [$report, 'json']))
        ->assertOk()
        ->assertStreamed()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    $json = json_decode($jsonDownload->streamedContent(), true, 64, JSON_THROW_ON_ERROR);

    expect($json['source']['name'])->toBe('<img src=x onerror=alert(1)>')
        ->and($json['scope']['website_scan'])->toBe('not_performed');

    $htmlDownload = $this->get(route('reports.download', [$report, 'html']))
        ->assertOk()
        ->assertStreamed()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; img-src 'none'; script-src 'none'; form-action 'none'; frame-ancestors 'none'; base-uri 'none'");
    $html = $htmlDownload->streamedContent();

    expect($html)
        ->toContain('&lt;img src=x onerror=alert(1)&gt;')
        ->not->toContain('<img src=x onerror=alert(1)>')
        ->not->toContain('<script');
});

test('client viewers may read workspace reports but outsiders cannot view or export them', function () {
    $owner = User::factory()->create();
    $system = createReportFixture($owner);
    $this->actingAs($owner)->post(route('reports.design-systems.store', $system))->assertRedirect();
    $report = DesignSystemReport::query()->firstOrFail();

    $viewer = User::factory()->create();
    $system->workspace->memberships()->create([
        'user_id' => $viewer->getKey(),
        'role' => WorkspaceRole::ClientViewer,
        'joined_at' => now(),
    ]);
    $viewer->forceFill(['current_workspace_id' => $system->workspace_id])->save();

    $this->actingAs($viewer)
        ->get(route('reports.show', $report))
        ->assertOk();
    $this->get(route('reports.download', [$report, 'json']))->assertOk();

    $outsider = User::factory()->create();
    app(CreatePersonalWorkspace::class)->handle($outsider);
    $this->actingAs($outsider)
        ->get(route('reports.show', $report))
        ->assertNotFound();
    $this->get(route('reports.download', [$report, 'json']))->assertNotFound();
    $this->post(route('reports.design-systems.store', $system))->assertNotFound();
});

test('reports index only contains the active workspace history and requires verified authentication', function () {
    $owner = User::factory()->create();
    $firstSystem = createReportFixture($owner, 'First workspace system');
    $this->actingAs($owner)->post(route('reports.design-systems.store', $firstSystem))->assertRedirect();

    $secondWorkspace = Workspace::factory()->create([
        'name' => 'Second report workspace',
        'slug' => 'second-report-workspace-'.$owner->getKey(),
        'created_by_user_id' => $owner->getKey(),
    ]);
    $secondWorkspace->memberships()->create([
        'user_id' => $owner->getKey(),
        'role' => WorkspaceRole::Owner,
        'joined_at' => now(),
    ]);
    $owner->forceFill(['current_workspace_id' => $secondWorkspace->getKey()])->save();

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertDontSee('First workspace system report');
});
