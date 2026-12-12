<?php

namespace App\Support\DesignSystems;

class TokenValueValidator
{
    private const SHADOWS = [
        'none',
        '0 1px 2px rgba(0, 0, 0, 0.08)',
        '0 8px 24px rgba(25, 36, 30, 0.12)',
        '0 16px 40px rgba(0, 0, 0, 0.24)',
    ];

    public function accepts(string $type, string $value): bool
    {
        return match ($type) {
            'color' => preg_match('/\A#[0-9a-fA-F]{6}(?:[0-9a-fA-F]{2})?\z/', $value) === 1,
            'font_family' => FontCatalog::accepts($value),
            'font_size' => $this->boundedLength($value, 8, 128),
            'font_weight' => in_array($value, ['300', '400', '500', '600', '700', '800', '900'], true),
            'scale_mode' => in_array($value, ['stepped', 'fluid'], true),
            'length' => $this->boundedLength($value, 0, 9999),
            'line_height' => preg_match('/\A\d{1,2}(?:\.\d{1,2})?\z/', $value) === 1 && (float) $value >= 1 && (float) $value <= 2.4,
            'shadow' => in_array($value, self::SHADOWS, true),
            'angle' => preg_match('/\A(?:0|45|90|135|180|225|270|315)deg\z/', $value) === 1,
            'duration' => preg_match('/\A(?:0|[1-9][0-9]{0,3})ms\z/', $value) === 1 && (int) $value <= 1000,
            'easing' => preg_match('/\Acubic-bezier\((?:0|1|0?\.[0-9]{1,3}), (?:0|1|0?\.[0-9]{1,3}), (?:0|1|0?\.[0-9]{1,3}), (?:0|1|0?\.[0-9]{1,3})\)\z/', $value) === 1,
            default => false,
        };
    }

    private function boundedLength(string $value, float $minimum, float $maximum): bool
    {
        if (preg_match('/\A(\d{1,4}(?:\.\d{1,2})?)(px|rem)\z/', $value, $matches) !== 1) {
            return false;
        }

        $number = (float) $matches[1];
        $pixels = $matches[2] === 'rem' ? $number * 16 : $number;

        return $pixels >= $minimum && $pixels <= $maximum;
    }
}
