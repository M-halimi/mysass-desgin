<?php

namespace App\Actions\Compliance;

use App\Actions\DesignSystems\DesignSystemSnapshot;
use App\Models\ComplianceComparison;
use App\Models\ComplianceRuleSet;
use App\Models\DesignSystem;
use App\Models\User;
use App\Support\Compliance\ComplianceComparisonEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

class RunComplianceComparison
{
    public function __construct(
        private readonly DesignSystemSnapshot $snapshotter,
        private readonly ComplianceComparisonEngine $engine,
    ) {}

    /** @param array<string, mixed> $actual
     * @throws JsonException
     */
    public function handle(User $creator, ComplianceRuleSet $ruleSet, string $sourceType, array $actual): ComplianceComparison
    {
        return DB::transaction(function () use ($creator, $ruleSet, $sourceType, $actual): ComplianceComparison {
            $lockedRuleSet = ComplianceRuleSet::query()
                ->where('workspace_id', $ruleSet->workspace_id)
                ->whereKey($ruleSet->getKey())
                ->firstOrFail();
            $designSystem = DesignSystem::query()
                ->where('workspace_id', $lockedRuleSet->workspace_id)
                ->whereKey($lockedRuleSet->design_system_id)
                ->lockForUpdate()
                ->firstOrFail();
            $baseline = $this->snapshotter->capture($designSystem);
            $theme = $baseline['themes'][$lockedRuleSet->theme_key] ?? null;
            if (! is_array($theme)) {
                throw ValidationException::withMessages(['profile' => 'The selected theme is no longer present in the saved design system.']);
            }

            $components = is_array($baseline['components'] ?? null) ? $baseline['components'] : [];
            $comparison = $this->engine->compare($theme, $components, $actual, $lockedRuleSet->definition);
            $baselineData = [
                'design_system_id' => (int) $designSystem->getKey(),
                'name' => $designSystem->name,
                'revision' => (int) $designSystem->revision,
                'theme_key' => $lockedRuleSet->theme_key,
                'theme' => $theme,
                'components' => $components,
            ];
            $generatedAt = now();
            $baselineJson = $this->canonicalJson($baselineData);
            $actualJson = $this->canonicalJson($actual);
            $snapshot = [
                'schema_version' => 1,
                'report_type' => 'local_compliance_comparison',
                'engine_version' => 1,
                'generated_at' => $generatedAt->toIso8601String(),
                'rule_set' => [
                    'key' => $lockedRuleSet->rule_key,
                    'name' => $lockedRuleSet->name,
                    'version' => $lockedRuleSet->version,
                    'definition' => $lockedRuleSet->definition,
                ],
                'baseline' => [
                    ...$baselineData,
                    'sha256' => hash('sha256', $baselineJson),
                ],
                'actual' => [
                    'source_type' => $sourceType,
                    'sha256' => hash('sha256', $actualJson),
                    'data' => $actual,
                ],
                'summary' => $comparison['summary'],
                'findings' => $comparison['findings'],
                'scope' => [
                    'analysis_type' => 'deterministic_token_and_component_comparison',
                    'actual_source' => $sourceType === 'local_fixture' ? 'user_supplied_local_measurement_fixture' : 'user_imported_token_data',
                    'website_scan' => 'not_performed',
                    'browser_capture' => 'not_performed',
                    'accessibility_certification' => 'not_provided',
                ],
            ];

            return ComplianceComparison::query()->create([
                'workspace_id' => $lockedRuleSet->workspace_id,
                'design_system_id' => $designSystem->getKey(),
                'compliance_rule_set_id' => $lockedRuleSet->getKey(),
                'created_by_user_id' => $creator->getKey(),
                'source_type' => $sourceType,
                'baseline_hash' => hash('sha256', $baselineJson),
                'actual_hash' => hash('sha256', $actualJson),
                'snapshot' => $snapshot,
                'generated_at' => $generatedAt,
            ]);
        });
    }

    /** @param array<string, mixed> $value
     * @throws JsonException
     */
    private function canonicalJson(array $value): string
    {
        return json_encode(
            $value,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
        );
    }
}
