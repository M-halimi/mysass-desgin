<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Models\User;
use App\Support\DesignSystems\ComponentMotionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DuplicateDesignSystem
{
    public function __construct(private readonly DesignSystemSnapshot $snapshot) {}

    public function handle(User $user, DesignSystem $source): DesignSystem
    {
        return DB::transaction(function () use ($user, $source): DesignSystem {
            $original = DesignSystem::query()
                ->where('workspace_id', $source->workspace_id)
                ->where('id', $source->getKey())
                ->with(['themes.tokens', 'components'])
                ->firstOrFail();
            $workspace = $original->workspace;
            $name = 'Copy of '.Str::limit($original->name, 111, '');

            $copy = $workspace->designSystems()->create([
                'created_by_user_id' => $user->getKey(),
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
                'description' => $original->description,
                'preset_key' => $original->preset_key,
                'status' => 'draft',
                'revision' => 1,
                'lock_version' => 1,
                'settings' => $original->settings,
                'sections' => $original->sections,
            ]);

            foreach ($original->themes as $sourceTheme) {
                $theme = $copy->themes()->create([
                    'workspace_id' => $workspace->getKey(),
                    'theme_key' => $sourceTheme->theme_key,
                    'name' => $sourceTheme->name,
                    'mode' => $sourceTheme->mode,
                    'sort_order' => $sourceTheme->sort_order,
                ]);

                foreach ($sourceTheme->tokens as $sourceToken) {
                    $theme->tokens()->create([
                        'design_system_id' => $copy->getKey(),
                        'workspace_id' => $workspace->getKey(),
                        'token_key' => $sourceToken->token_key,
                        'label' => $sourceToken->label,
                        'category' => $sourceToken->category,
                        'input_type' => $sourceToken->input_type,
                        'value' => $sourceToken->value,
                        'layer' => $sourceToken->layer ?? 'semantic',
                        'reference_token_key' => null,
                        'sort_order' => $sourceToken->sort_order,
                    ]);
                }

                foreach ($sourceTheme->tokens as $sourceToken) {
                    if (is_string($sourceToken->reference_token_key)) {
                        $theme->tokens()
                            ->where('token_key', $sourceToken->token_key)
                            ->update(['reference_token_key' => $sourceToken->reference_token_key]);
                    }
                }
            }

            foreach ($original->components as $sourceComponent) {
                $copy->components()->create([
                    'workspace_id' => $workspace->getKey(),
                    'component_key' => $sourceComponent->component_key,
                    'name' => $sourceComponent->name,
                    'description' => $sourceComponent->description,
                    'configuration' => $sourceComponent->configuration,
                    'mobile_configuration' => $sourceComponent->mobile_configuration ?? [],
                    'motion_configuration' => $sourceComponent->motion_configuration
                        ?? ComponentMotionCatalog::defaults($sourceComponent->component_key),
                    'sort_order' => $sourceComponent->sort_order,
                ]);
            }

            $copy->versions()->create([
                'workspace_id' => $workspace->getKey(),
                'created_by_user_id' => $user->getKey(),
                'version' => 1,
                'name' => 'Duplicated draft',
                'status' => 'draft',
                'snapshot' => $this->snapshot->capture($copy),
                'created_at' => now(),
            ]);
            $workspace->activities()->create([
                'actor_user_id' => $user->getKey(),
                'event' => 'design_system.duplicated',
                'subject_type' => DesignSystem::class,
                'subject_id' => $copy->getKey(),
                'created_at' => now(),
            ]);

            return $copy;
        });
    }
}
