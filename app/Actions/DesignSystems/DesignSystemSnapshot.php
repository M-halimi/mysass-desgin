<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Models\DesignSystemComponent;
use App\Models\DesignSystemTheme;
use App\Models\DesignSystemToken;
use App\Support\DesignSystems\ComponentMotionCatalog;
use App\Support\DesignSystems\ResponsiveConfiguration;

class DesignSystemSnapshot
{
    /** @return array<string, mixed> */
    public function capture(DesignSystem $designSystem): array
    {
        $designSystem->loadMissing(['themes.tokens', 'components']);

        return [
            'schema_version' => 1,
            'name' => $designSystem->name,
            'description' => $designSystem->description,
            'preset_key' => $designSystem->preset_key,
            'settings' => ResponsiveConfiguration::normalizeSettings($designSystem->settings),
            'sections' => $designSystem->sections ?? [],
            'themes' => $designSystem->themes
                ->sortBy('sort_order')
                ->mapWithKeys(fn (DesignSystemTheme $theme): array => [$theme->theme_key => [
                    'name' => $theme->name,
                    'mode' => $theme->mode,
                    'tokens' => $theme->tokens
                        ->sortBy('sort_order')
                        ->mapWithKeys(fn (DesignSystemToken $token): array => [$token->token_key => [
                            'category' => $token->category,
                            'type' => $token->input_type,
                            'value' => $token->value,
                            'layer' => $token->layer ?? 'semantic',
                            'reference_token_key' => $token->reference_token_key,
                        ]])
                        ->all(),
                ]])
                ->all(),
            'components' => $designSystem->components
                ->sortBy('sort_order')
                ->map(fn (DesignSystemComponent $component): array => [
                    'key' => $component->component_key,
                    'name' => $component->name,
                    'description' => $component->description,
                    'configuration' => $component->configuration,
                    'mobile_configuration' => $component->mobile_configuration ?? [],
                    'motion_configuration' => $component->motion_configuration
                        ?? ComponentMotionCatalog::defaults($component->component_key),
                ])
                ->values()
                ->all(),
        ];
    }
}
