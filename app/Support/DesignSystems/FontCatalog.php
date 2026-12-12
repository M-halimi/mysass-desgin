<?php

namespace App\Support\DesignSystems;

final class FontCatalog
{
    public const SANS_STACK = '"Noto Sans Variable", "Noto Sans Arabic Variable", sans-serif';

    public const ARABIC_STACK = '"Noto Sans Arabic Variable", "Noto Sans Variable", sans-serif';

    /** @var list<array{value: string, label_key: string}> */
    private const OPTIONS = [
        ['value' => self::SANS_STACK, 'label_key' => 'studioFontNotoSans'],
        ['value' => self::ARABIC_STACK, 'label_key' => 'studioFontNotoArabic'],
        ['value' => 'system-ui, sans-serif', 'label_key' => 'studioFontSystemUi'],
        ['value' => 'serif', 'label_key' => 'studioFontSerif'],
        ['value' => 'monospace', 'label_key' => 'studioFontMonospace'],
    ];

    /** @var array<string, array{value: string, label_key: string}> */
    private const LEGACY_OPTIONS = [
        'Noto Sans, sans-serif' => ['value' => 'Noto Sans, sans-serif', 'label_key' => 'studioFontLegacyNotoSans'],
        'Noto Sans Arabic, sans-serif' => ['value' => 'Noto Sans Arabic, sans-serif', 'label_key' => 'studioFontLegacyNotoArabic'],
    ];

    /** @return list<array{value: string, label_key: string}> */
    public static function options(string $currentValue): array
    {
        return isset(self::LEGACY_OPTIONS[$currentValue])
            ? [self::LEGACY_OPTIONS[$currentValue], ...self::OPTIONS]
            : self::OPTIONS;
    }

    public static function accepts(string $value): bool
    {
        return in_array($value, self::values(), true);
    }

    public static function forCss(string $value): string
    {
        return match ($value) {
            'Noto Sans, sans-serif' => self::SANS_STACK,
            'Noto Sans Arabic, sans-serif' => self::ARABIC_STACK,
            default => $value,
        };
    }

    /** @return list<string> */
    private static function values(): array
    {
        return [
            ...array_column(self::OPTIONS, 'value'),
            ...array_keys(self::LEGACY_OPTIONS),
        ];
    }
}
