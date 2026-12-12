<?php

namespace App\Support\DesignSystems;

use App\Models\DesignSystemTheme;

class DesignSystemPresentation
{
    public function __construct(private readonly TokenValueValidator $validator) {}

    /** @return array<string, string> */
    public function values(DesignSystemTheme $theme): array
    {
        return $theme->tokens
            ->filter(fn ($token): bool => $this->validator->accepts($token->input_type, $token->value))
            ->pluck('value', 'token_key')
            ->all();
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<string, string>  $references
     */
    public function cssVariables(array $values, array $references = []): string
    {
        $variables = [];

        foreach ($values as $key => $value) {
            if (preg_match('/\A[a-z][a-z0-9_]{1,63}\z/', $key) !== 1) {
                continue;
            }

            $safeValue = false;
            foreach (['color', 'font_family', 'font_size', 'font_weight', 'scale_mode', 'length', 'line_height', 'shadow', 'angle', 'duration', 'easing'] as $type) {
                if ($this->validator->accepts($type, $value)) {
                    $safeValue = true;
                    break;
                }
            }
            if (! $safeValue) {
                continue;
            }

            if ($this->validator->accepts('font_family', $value)) {
                $value = FontCatalog::forCss($value);
            }

            $reference = $references[$key] ?? null;
            if (is_string($reference) && preg_match('/\A[a-z][a-z0-9_]{1,63}\z/', $reference) === 1 && array_key_exists($reference, $values)) {
                $value = 'var(--ds-'.str_replace('_', '-', $reference).')';
            }

            $variables[] = '--ds-'.str_replace('_', '-', $key).':'.$value;
        }

        return implode(';', $variables);
    }

    public function contrastRatio(string $first, string $second): ?float
    {
        $foreground = $this->colorChannels($first);
        $background = $this->colorChannels($second);
        if ($foreground === null || $background === null) {
            return null;
        }

        $resolvedBackground = $this->composite($background, [255, 255, 255]);
        $resolvedForeground = $this->composite($foreground, $resolvedBackground);
        $luminances = [
            $this->relativeLuminance($resolvedForeground),
            $this->relativeLuminance($resolvedBackground),
        ];
        sort($luminances);

        return round(($luminances[1] + 0.05) / ($luminances[0] + 0.05), 2);
    }

    /** @return array{0: int, 1: int, 2: int, 3: float}|null */
    private function colorChannels(string $hex): ?array
    {
        if (preg_match('/\A#([0-9a-fA-F]{6})([0-9a-fA-F]{2})?\z/', $hex, $matches) !== 1) {
            return null;
        }

        $channels = str_split($matches[1], 2);
        $alpha = isset($matches[2]) ? (float) hexdec($matches[2]) / 255 : 1.0;

        return [(int) hexdec($channels[0]), (int) hexdec($channels[1]), (int) hexdec($channels[2]), $alpha];
    }

    /** @param array{0: int, 1: int, 2: int, 3: float} $foreground
     * @param  array{0: int, 1: int, 2: int}  $background
     * @return array{0: int, 1: int, 2: int}
     */
    private function composite(array $foreground, array $background): array
    {
        return [
            (int) round(($foreground[0] * $foreground[3]) + ($background[0] * (1 - $foreground[3]))),
            (int) round(($foreground[1] * $foreground[3]) + ($background[1] * (1 - $foreground[3]))),
            (int) round(($foreground[2] * $foreground[3]) + ($background[2] * (1 - $foreground[3]))),
        ];
    }

    /** @param array{0: int, 1: int, 2: int} $channels */
    private function relativeLuminance(array $channels): float
    {
        $rgb = array_map(static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return (0.2126 * $rgb[0]) + (0.7152 * $rgb[1]) + (0.0722 * $rgb[2]);
    }
}
