<?php

namespace App\Actions\DesignSystems;

use App\Support\DesignSystems\ComponentRegistry;
use App\Support\DesignSystems\FontCatalog;

class DesignSystemDefaults
{
    public function __construct(private readonly ComponentRegistry $components) {}

    /** @return array<string, array{name: string, mode: string, tokens: array<string, array{label: string, category: string, input_type: string, value: string, layer: string, reference_token_key: string|null}>}> */
    public function themes(string $presetKey = 'saas-tech', string $themeMode = 'dual'): array
    {
        $preset = config('studio-presets.presets.'.$presetKey, config('studio-presets.presets.saas-tech'));
        $preset = is_array($preset) ? $preset : [];
        $typography = is_array($preset['typography'] ?? null) ? $preset['typography'] : [];
        $spacing = is_array($preset['spacing'] ?? null) ? $preset['spacing'] : [];
        $radius = is_array($preset['radius'] ?? null) ? $preset['radius'] : [];
        $colors = is_array($preset['colors'] ?? null) ? $preset['colors'] : [];
        $baseSize = is_int($typography['base_size_px'] ?? null) ? $typography['base_size_px'] : 16;
        $scaleRatioValue = $typography['scale_ratio'] ?? null;
        $scaleRatio = is_float($scaleRatioValue) || is_int($scaleRatioValue) ? $scaleRatioValue : 1.25;
        $shared = [
            'type_font_family' => ['Font family', 'typography', 'font_family', FontCatalog::SANS_STACK],
            'type_heading_font_family' => ['Heading font', 'typography', 'font_family', FontCatalog::SANS_STACK],
            'type_body_font_family' => ['Body font', 'typography', 'font_family', FontCatalog::SANS_STACK],
            'type_body_size' => ['Body size', 'typography', 'font_size', '16px'],
            'type_heading_size' => ['Heading size', 'typography', 'font_size', '32px'],
            'type_body_size_mobile' => ['Mobile body size', 'typography', 'font_size', '15px'],
            'type_heading_size_mobile' => ['Mobile heading size', 'typography', 'font_size', '28px'],
            'type_body_weight' => ['Body weight', 'typography', 'font_weight', '400'],
            'type_heading_weight' => ['Heading weight', 'typography', 'font_weight', '700'],
            'type_scale_mode' => ['Responsive scale mode', 'typography', 'scale_mode', 'stepped'],
            'type_line_height' => ['Line height', 'typography', 'line_height', '1.5'],
            'shadow_card' => ['Card shadow', 'shadow', 'shadow', '0 8px 24px rgba(25, 36, 30, 0.12)'],
            'radius_control' => ['Control radius', 'radius', 'length', '8px'],
            'radius_card' => ['Card radius', 'radius', 'length', '16px'],
            'radius_pill' => ['Pill radius', 'radius', 'length', '9999px'],
            'space_small' => ['Small spacing', 'spacing', 'length', '8px'],
            'space_medium' => ['Medium spacing', 'spacing', 'length', '16px'],
            'space_large' => ['Large spacing', 'spacing', 'length', '32px'],
            'gradient_angle' => ['Gradient angle', 'gradient', 'angle', '135deg'],
            'motion_fast' => ['Fast motion', 'motion', 'duration', '120ms'],
            'motion_standard' => ['Standard motion', 'motion', 'duration', '220ms'],
            'motion_easing' => ['Motion easing', 'motion', 'easing', 'cubic-bezier(0.2, 0.8, 0.2, 1)'],
        ];
        $shared['type_heading_font_family'][3] = $this->stringValue($typography, 'heading_font', FontCatalog::SANS_STACK);
        $shared['type_body_font_family'][3] = $this->stringValue($typography, 'body_font', FontCatalog::SANS_STACK);
        $shared['type_body_size'][3] = $baseSize.'px';
        $headingSize = (int) min(128, max(8, round($baseSize * ($scaleRatio ** 2))));
        $shared['type_heading_size'][3] = $headingSize.'px';
        $shared['type_body_size_mobile'][3] = (int) min(128, max(8, round($baseSize * 0.9375))).'px';
        $shared['type_heading_size_mobile'][3] = (int) min(128, max(8, round($headingSize * 0.875))).'px';
        $shared['space_small'][3] = $this->scaleValue($spacing, 2, 8).'px';
        $shared['space_medium'][3] = $this->scaleValue($spacing, 4, 16).'px';
        $shared['space_large'][3] = $this->scaleValue($spacing, 6, 32).'px';
        $shared['radius_control'][3] = $this->integerValue($radius, 'md', 12).'px';
        $shared['radius_card'][3] = $this->integerValue($radius, 'lg', 20).'px';

        $themes = [
            'light' => [
                'name' => 'Light',
                'mode' => 'light',
                'tokens' => $this->tokens([
                    'color_primary' => ['Primary', 'color', 'color', '#2F574B'],
                    'color_secondary' => ['Secondary', 'color', 'color', '#243B32'],
                    'color_on_primary' => ['On primary', 'color', 'color', '#FFFFFF'],
                    'color_accent' => ['Accent', 'color', 'color', '#D9FC79'],
                    'color_background' => ['Background', 'color', 'color', '#F7F8F5'],
                    'color_foreground' => ['Foreground', 'color', 'color', '#1A211D'],
                    'color_surface' => ['Surface', 'color', 'color', '#FFFFFF'],
                    'color_muted' => ['Muted text', 'color', 'color', '#59645E'],
                    'color_border' => ['Border', 'color', 'color', '#DDE3DC'],
                    'gradient_from' => ['Gradient start', 'gradient', 'color', '#2F574B'],
                    'gradient_to' => ['Gradient end', 'gradient', 'color', '#A8CDBB'],
                ] + $shared),
            ],
            'dark' => [
                'name' => 'Dark',
                'mode' => 'dark',
                'tokens' => $this->tokens([
                    'color_primary' => ['Primary', 'color', 'color', '#A8CDBB'],
                    'color_secondary' => ['Secondary', 'color', 'color', '#83A996'],
                    'color_on_primary' => ['On primary', 'color', 'color', '#142119'],
                    'color_accent' => ['Accent', 'color', 'color', '#D9FC79'],
                    'color_background' => ['Background', 'color', 'color', '#121512'],
                    'color_foreground' => ['Foreground', 'color', 'color', '#F0F4EF'],
                    'color_surface' => ['Surface', 'color', 'color', '#1B211C'],
                    'color_muted' => ['Muted text', 'color', 'color', '#B0B9B2'],
                    'color_border' => ['Border', 'color', 'color', '#354038'],
                    'gradient_from' => ['Gradient start', 'gradient', 'color', '#A8CDBB'],
                    'gradient_to' => ['Gradient end', 'gradient', 'color', '#2F574B'],
                ] + $shared),
            ],
        ];

        $primary = $this->stringValue($colors, 'primary', '#2F574B');
        $secondary = $this->stringValue($colors, 'secondary', '#243B32');
        $accent = $this->stringValue($colors, 'accent', '#D9FC79');
        $darkPrimary = $this->stringValue($colors, 'dark_primary', $primary);
        $darkSecondary = $this->stringValue($colors, 'dark_secondary', $darkPrimary);
        $overrides = [
            'light' => [
                'color_primary' => $primary,
                'color_secondary' => $secondary,
                'color_on_primary' => $this->stringValue($colors, 'on_primary', '#FFFFFF'),
                'color_accent' => $accent,
                'gradient_from' => $primary,
                'gradient_to' => $accent,
            ],
            'dark' => [
                'color_primary' => $darkPrimary,
                'color_secondary' => $darkSecondary,
                'color_on_primary' => $this->stringValue($colors, 'dark_on_primary', '#111714'),
                'color_accent' => $accent,
                'gradient_from' => $darkPrimary,
                'gradient_to' => $accent,
            ],
        ];

        foreach ($overrides as $themeKey => $tokens) {
            foreach ($tokens as $tokenKey => $value) {
                if (! isset($themes[$themeKey]['tokens'][$tokenKey])) {
                    continue;
                }

                $token = $themes[$themeKey]['tokens'][$tokenKey];
                $token['value'] = $value;
                $themes[$themeKey]['tokens'][$tokenKey] = $token;

                $primitiveKey = 'primitive_'.$tokenKey;
                if (isset($themes[$themeKey]['tokens'][$primitiveKey])) {
                    $primitive = $themes[$themeKey]['tokens'][$primitiveKey];
                    $primitive['value'] = $value;
                    $themes[$themeKey]['tokens'][$primitiveKey] = $primitive;
                }
            }
        }

        if ($themeMode === 'light') {
            unset($themes['dark']);
        } elseif ($themeMode === 'dark') {
            unset($themes['light']);
        }

        return $themes;
    }

    /** @param array<string, mixed> $values */
    private function stringValue(array $values, string $key, string $fallback): string
    {
        $value = $values[$key] ?? null;

        return is_string($value) ? $value : $fallback;
    }

    /** @param array<string, mixed> $values */
    private function integerValue(array $values, string $key, int $fallback): int
    {
        $value = $values[$key] ?? null;

        return is_int($value) && $value >= 0 ? $value : $fallback;
    }

    /** @param array<string, mixed> $values */
    private function scaleValue(array $values, int $index, int $fallback): int
    {
        $scale = $values['scale'] ?? null;
        if (! is_array($scale)) {
            return $fallback;
        }

        $value = $scale[$index] ?? null;

        return is_int($value) && $value >= 0 ? $value : $fallback;
    }

    /** @return list<array{key: string, name: string, description: string, configuration: array<string, string>, mobile_configuration: array<string, string>, motion_configuration: array{effect: string, duration_token: string}}> */
    public function components(): array
    {
        return $this->components->defaults();
    }

    /** @param array<string, array{0: string, 1: string, 2: string, 3: string}> $tokens
     * @return array<string, array{label: string, category: string, input_type: string, value: string, layer: string, reference_token_key: string|null}>
     */
    private function tokens(array $tokens): array
    {
        $normalized = [];

        foreach ($tokens as $key => [$label, $category, $inputType, $value]) {
            $primitiveKey = 'primitive_'.$key;
            $normalized[$key] = [
                'label' => $label,
                'category' => $category,
                'input_type' => $inputType,
                'value' => $value,
                'layer' => 'semantic',
                'reference_token_key' => $primitiveKey,
            ];
            $normalized[$primitiveKey] = [
                'label' => 'Primitive '.$label,
                'category' => $category,
                'input_type' => $inputType,
                'value' => $value,
                'layer' => 'primitive',
                'reference_token_key' => null,
            ];
        }

        return $normalized;
    }
}
