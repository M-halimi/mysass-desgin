<?php

namespace App\Support\DesignSystems;

final class ResponsiveConfiguration
{
    public const DEFAULT_MOBILE_BREAKPOINT_PX = 768;

    public const MIN_MOBILE_BREAKPOINT_PX = 480;

    public const MAX_MOBILE_BREAKPOINT_PX = 1024;

    public static function mobileBreakpoint(mixed $settings): int
    {
        $breakpoint = is_array($settings) ? ($settings['mobile_breakpoint_px'] ?? null) : null;

        return self::acceptsMobileBreakpoint($breakpoint)
            ? $breakpoint
            : self::DEFAULT_MOBILE_BREAKPOINT_PX;
    }

    public static function acceptsMobileBreakpoint(mixed $breakpoint): bool
    {
        return is_int($breakpoint)
            && $breakpoint >= self::MIN_MOBILE_BREAKPOINT_PX
            && $breakpoint <= self::MAX_MOBILE_BREAKPOINT_PX;
    }

    /** @return array<string, mixed> */
    public static function normalizeSettings(mixed $settings): array
    {
        $normalized = is_array($settings) ? $settings : [];
        $normalized['mobile_breakpoint_px'] = self::mobileBreakpoint($normalized);

        return $normalized;
    }
}
