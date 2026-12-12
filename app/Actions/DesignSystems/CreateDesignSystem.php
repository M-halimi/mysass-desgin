<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateDesignSystem
{
    public function __construct(
        private readonly DesignSystemDefaults $defaults,
        private readonly DesignSystemSnapshot $snapshot,
    ) {}

    /** @param array<string, mixed> $settings */
    public function handle(
        User $user,
        Workspace $workspace,
        string $name,
        ?string $description = null,
        string $presetKey = 'saas-tech',
        array $settings = [],
        string $themeMode = 'dual',
    ): DesignSystem {
        return DB::transaction(function () use ($user, $workspace, $name, $description, $presetKey, $settings, $themeMode): DesignSystem {
            $designSystem = $workspace->designSystems()->create([
                'created_by_user_id' => $user->getKey(),
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
                'description' => $description,
                'preset_key' => $presetKey,
                'status' => 'draft',
                'revision' => 1,
                'lock_version' => 1,
                'settings' => $settings,
                'sections' => config('studio-presets.sections.'.$presetKey, config('studio-presets.sections.saas-tech')),
            ]);

            foreach ($this->defaults->themes($presetKey, $themeMode) as $themeKey => $themeDefaults) {
                $theme = $designSystem->themes()->create([
                    'workspace_id' => $workspace->getKey(),
                    'theme_key' => $themeKey,
                    'name' => $themeDefaults['name'],
                    'mode' => $themeDefaults['mode'],
                    'sort_order' => $themeKey === 'light' ? 0 : 1,
                ]);

                $tokenDefinitions = $themeDefaults['tokens'];
                $primitiveTokens = array_filter($tokenDefinitions, static fn (array $token): bool => $token['layer'] === 'primitive');
                $semanticTokens = array_filter($tokenDefinitions, static fn (array $token): bool => $token['layer'] === 'semantic');

                foreach ($primitiveTokens + $semanticTokens as $tokenKey => $token) {
                    $referenceTokenKey = $token['reference_token_key'];
                    $theme->tokens()->create([
                        'design_system_id' => $designSystem->getKey(),
                        'workspace_id' => $workspace->getKey(),
                        'token_key' => $tokenKey,
                        ...[...$token, 'reference_token_key' => null],
                    ]);

                    if ($referenceTokenKey !== null) {
                        $theme->tokens()->where('token_key', $tokenKey)->update(['reference_token_key' => $referenceTokenKey]);
                    }
                }
            }

            foreach ($this->defaults->components() as $sortOrder => $component) {
                $designSystem->components()->create([
                    'workspace_id' => $workspace->getKey(),
                    'component_key' => $component['key'],
                    'name' => $component['name'],
                    'description' => $component['description'],
                    'configuration' => $component['configuration'],
                    'mobile_configuration' => $component['mobile_configuration'],
                    'motion_configuration' => $component['motion_configuration'],
                    'sort_order' => $sortOrder,
                ]);
            }

            $designSystem->versions()->create([
                'workspace_id' => $workspace->getKey(),
                'created_by_user_id' => $user->getKey(),
                'version' => 1,
                'name' => 'Initial draft',
                'status' => 'draft',
                'snapshot' => $this->snapshot->capture($designSystem),
                'created_at' => now(),
            ]);

            $workspace->activities()->create([
                'actor_user_id' => $user->getKey(),
                'event' => 'design_system.created',
                'subject_type' => DesignSystem::class,
                'subject_id' => $designSystem->getKey(),
                'created_at' => now(),
            ]);

            return $designSystem;
        });
    }
}
