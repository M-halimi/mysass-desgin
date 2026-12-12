<?php

namespace App\Actions\Reports;

use App\Actions\DesignSystems\DesignSystemSnapshot;
use App\Models\ComplianceComparison;
use App\Models\DesignSystem;
use App\Models\DesignSystemReport;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use JsonException;

class GenerateDesignSystemReport
{
    private const MAX_COMPLIANCE_RESULTS = 10;

    private const MAX_FINDINGS_PER_RESULT = 50;

    public function __construct(private readonly DesignSystemSnapshot $snapshotter) {}

    /**
     * @throws JsonException
     */
    public function handle(User $creator, DesignSystem $designSystem): DesignSystemReport
    {
        return DB::transaction(function () use ($creator, $designSystem): DesignSystemReport {
            $lockedSystem = DesignSystem::query()
                ->where('workspace_id', $designSystem->workspace_id)
                ->whereKey($designSystem->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedSystem->load(['workspace', 'themes.tokens', 'components']);

            $data = $this->snapshotter->capture($lockedSystem);
            $generatedAt = Date::now();
            $canonicalSource = json_encode(
                $data,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
            );
            $sourceHash = hash('sha256', $canonicalSource);
            $themeCount = count($data['themes']);
            $tokenCount = array_sum(array_map(
                static fn (array $theme): int => count($theme['tokens']),
                $data['themes'],
            ));
            $publishedVersionCount = $lockedSystem->versions()->where('status', 'published')->count();
            $complianceComparisonCount = $lockedSystem->complianceComparisons()
                ->where('workspace_id', $lockedSystem->workspace_id)
                ->count();
            $complianceComparisons = $lockedSystem->complianceComparisons()
                ->where('workspace_id', $lockedSystem->workspace_id)
                ->orderByDesc('generated_at')
                ->orderByDesc('id')
                ->limit(self::MAX_COMPLIANCE_RESULTS)
                ->get();
            $complianceResults = $complianceComparisons->map(function (ComplianceComparison $comparison): array {
                $saved = $comparison->snapshot;
                $ruleSet = is_array($saved['rule_set'] ?? null) ? $saved['rule_set'] : [];
                $baseline = is_array($saved['baseline'] ?? null) ? $saved['baseline'] : [];
                $summary = is_array($saved['summary'] ?? null) ? $saved['summary'] : [];
                $rawFindings = is_array($saved['findings'] ?? null) ? $saved['findings'] : [];
                $rawFindings = array_values(array_filter($rawFindings, static fn (mixed $finding): bool => is_array($finding)));
                $findings = array_slice($rawFindings, 0, self::MAX_FINDINGS_PER_RESULT);
                $findingSummaries = array_map(static function (array $finding): array {
                    $issueTypes = [
                        'missing', 'invalid_actual', 'invalid_baseline', 'out_of_tolerance', 'mismatch',
                        'component_missing', 'component_mismatch', 'component_unexpected', 'unexpected',
                    ];
                    $severities = ['critical', 'high', 'medium', 'low', 'info'];

                    return [
                        'key' => is_string($finding['key'] ?? null) ? mb_substr($finding['key'], 0, 64) : 'unknown',
                        'category' => in_array($finding['category'] ?? null, ['color', 'typography', 'spacing', 'radius', 'token', 'component'], true)
                            ? $finding['category']
                            : 'token',
                        'issue' => in_array($finding['issue'] ?? null, $issueTypes, true) ? $finding['issue'] : 'mismatch',
                        'severity' => in_array($finding['severity'] ?? null, $severities, true) ? $finding['severity'] : 'medium',
                        'distance' => is_numeric($finding['distance'] ?? null) ? (float) $finding['distance'] : null,
                        'tolerance' => is_numeric($finding['tolerance'] ?? null) ? (float) $finding['tolerance'] : null,
                    ];
                }, $findings);

                return [
                    'id' => (int) $comparison->getKey(),
                    'generated_at' => $comparison->generated_at->toIso8601String(),
                    'source_type' => in_array($comparison->source_type, ['imported_tokens', 'local_fixture'], true)
                        ? $comparison->source_type
                        : 'imported_tokens',
                    'rule_set' => [
                        'name' => is_string($ruleSet['name'] ?? null) ? mb_substr($ruleSet['name'], 0, 100) : '',
                        'version' => max(1, (int) ($ruleSet['version'] ?? 1)),
                        'theme_key' => is_string($baseline['theme_key'] ?? null) ? mb_substr($baseline['theme_key'], 0, 32) : '',
                    ],
                    'baseline_hash' => $comparison->baseline_hash,
                    'actual_hash' => $comparison->actual_hash,
                    'summary' => [
                        'checked' => max(0, (int) ($summary['checked'] ?? 0)),
                        'passed' => max(0, (int) ($summary['passed'] ?? 0)),
                        'issue_count' => max(0, (int) ($summary['issue_count'] ?? 0)),
                        'compliance_percent' => is_numeric($summary['compliance_percent'] ?? null)
                            ? (float) $summary['compliance_percent']
                            : null,
                    ],
                    'findings' => $findingSummaries,
                    'omitted_findings_count' => max(0, count($rawFindings) - count($findingSummaries)),
                    'scope' => [
                        'actual_source' => $comparison->source_type === 'local_fixture'
                            ? 'user_supplied_local_measurement_fixture'
                            : 'user_imported_token_data',
                        'website_scan' => 'not_performed',
                        'browser_capture' => 'not_performed',
                        'accessibility_certification' => 'not_provided',
                    ],
                ];
            })->all();

            $snapshot = [
                'schema_version' => 2,
                'report_type' => 'design_system_snapshot',
                'generated_at' => $generatedAt->toIso8601String(),
                'source' => [
                    'type' => 'saved_design_system',
                    'design_system_id' => (int) $lockedSystem->getKey(),
                    'name' => $lockedSystem->name,
                    'revision' => (int) $lockedSystem->revision,
                    'updated_at' => $lockedSystem->updated_at?->toIso8601String(),
                    'sha256' => $sourceHash,
                ],
                'summary' => [
                    'theme_count' => $themeCount,
                    'token_count' => $tokenCount,
                    'component_count' => count($data['components']),
                    'published_version_count' => $publishedVersionCount,
                    'compliance_comparison_count' => $complianceComparisonCount,
                ],
                'design_system' => $data,
                'compliance' => [
                    'total_count' => $complianceComparisonCount,
                    'included_count' => count($complianceResults),
                    'omitted_count' => max(0, $complianceComparisonCount - count($complianceResults)),
                    'results' => $complianceResults,
                ],
                'scope' => [
                    'source' => $complianceComparisonCount > 0
                        ? 'Saved FORMIQ design-system data and persisted local comparison summaries.'
                        : 'Saved FORMIQ design-system data only.',
                    'website_scan' => 'not_performed',
                    'compliance_assessment' => $complianceComparisonCount > 0
                        ? 'saved_local_comparison_results_included'
                        : 'not_performed',
                    'accessibility_certification' => 'not_provided',
                ],
            ];

            return DesignSystemReport::query()->create([
                'workspace_id' => $lockedSystem->workspace_id,
                'design_system_id' => $lockedSystem->getKey(),
                'created_by_user_id' => $creator->getKey(),
                'schema_version' => 2,
                'report_type' => 'design_system_snapshot',
                'title' => $lockedSystem->name.' report',
                'source_hash' => $sourceHash,
                'snapshot' => $snapshot,
                'generated_at' => $generatedAt,
            ]);
        });
    }
}
