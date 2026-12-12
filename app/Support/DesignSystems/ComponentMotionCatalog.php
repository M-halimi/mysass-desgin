<?php

namespace App\Support\DesignSystems;

final class ComponentMotionCatalog
{
    /** @return array<string, string> */
    public static function effects(): array
    {
        return [
            'none' => 'componentMotionNone',
            'lift' => 'componentMotionLift',
            'press' => 'componentMotionPress',
        ];
    }

    /** @return array{effect: string, duration_token: string} */
    public static function defaults(string $componentKey): array
    {
        return [
            'effect' => in_array($componentKey, ['button', 'card'], true) ? 'lift' : 'none',
            'duration_token' => $componentKey === 'card' ? 'motion_standard' : 'motion_fast',
        ];
    }

    /** @param array<mixed> $configuration
     * @return array{effect: string, duration_token: string}|null
     */
    public static function normalize(array $configuration, string $componentKey): ?array
    {
        if (! in_array($componentKey, ['button', 'input', 'card'], true)
            || array_diff(array_keys($configuration), ['effect', 'duration_token']) !== []
            || array_diff(['effect', 'duration_token'], array_keys($configuration)) !== []) {
            return null;
        }

        $effect = $configuration['effect'] ?? null;
        $durationToken = $configuration['duration_token'] ?? null;

        if (! is_string($effect) || ! array_key_exists($effect, self::effects())
            || ! is_string($durationToken) || ! in_array($durationToken, ['motion_fast', 'motion_standard'], true)) {
            return null;
        }

        return ['effect' => $effect, 'duration_token' => $durationToken];
    }
}
