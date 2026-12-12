<?php

namespace App\Actions\Compliance;

use App\Models\ComplianceRuleSet;
use App\Models\DesignSystem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateComplianceRuleSetVersion
{
    /** @param array<string, mixed> $definition */
    public function create(User $creator, DesignSystem $designSystem, string $name, string $themeKey, array $definition): ComplianceRuleSet
    {
        return DB::transaction(fn (): ComplianceRuleSet => ComplianceRuleSet::query()->create([
            'workspace_id' => $designSystem->workspace_id,
            'design_system_id' => $designSystem->getKey(),
            'created_by_user_id' => $creator->getKey(),
            'rule_key' => (string) Str::uuid(),
            'version' => 1,
            'name' => $name,
            'theme_key' => $themeKey,
            'definition' => $definition,
            'created_at' => now(),
        ]));
    }

    /** @param array<string, mixed> $definition */
    public function createNext(User $creator, ComplianceRuleSet $source, array $definition): ComplianceRuleSet
    {
        return DB::transaction(function () use ($creator, $source, $definition): ComplianceRuleSet {
            $latest = ComplianceRuleSet::query()
                ->where('workspace_id', $source->workspace_id)
                ->where('rule_key', $source->rule_key)
                ->lockForUpdate()
                ->orderByDesc('version')
                ->firstOrFail();

            return ComplianceRuleSet::query()->create([
                'workspace_id' => $latest->workspace_id,
                'design_system_id' => $latest->design_system_id,
                'created_by_user_id' => $creator->getKey(),
                'rule_key' => $latest->rule_key,
                'version' => $latest->version + 1,
                'name' => $latest->name,
                'theme_key' => $latest->theme_key,
                'definition' => $definition,
                'created_at' => now(),
            ]);
        });
    }
}
