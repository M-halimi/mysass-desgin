<?php

namespace App\Support\Compliance;

use JsonException;

class ComplianceComparisonEngine
{
    private const TOKEN_CATEGORIES = ['color', 'typography', 'spacing', 'radius'];

    /**
     * @param  array<string, mixed>  $expectedTheme
     * @param  array<mixed>  $expectedComponents
     * @param  array<string, mixed>  $actual
     * @param  array<string, mixed>  $definition
     * @return array{summary: array{checked: int, passed: int, issue_count: int, compliance_percent: float|null}, findings: list<array<string, mixed>>}
     *
     * @throws JsonException
     */
    public function compare(array $expectedTheme, array $expectedComponents, array $actual, array $definition): array
    {
        $tolerances = is_array($definition['tolerances'] ?? null) ? $definition['tolerances'] : [];
        $normalization = is_array($definition['normalization'] ?? null) ? $definition['normalization'] : [];
        $rootFontSizePx = (float) ($normalization['root_font_size_px'] ?? 16);
        $severities = is_array($definition['severities'] ?? null) ? $definition['severities'] : [];
        $actualTokens = $this->actualTokens($actual);
        $actualComponents = $this->actualComponents($actual);
        $findings = [];
        $checked = 0;
        $passed = 0;
        $baselineKeys = [];

        foreach (($expectedTheme['tokens'] ?? []) as $key => $token) {
            if (! is_string($key)) {
                continue;
            }
            $baselineKeys[$key] = true;
            if (! is_array($token)) {
                continue;
            }

            $category = $this->categoryFor($token);
            if (! in_array($category, self::TOKEN_CATEGORIES, true)) {
                continue;
            }

            $checked++;
            $expectedValue = $token['value'] ?? null;
            if (! is_string($expectedValue)) {
                $findings[] = $this->finding($key, $category, 'invalid_baseline', $severities, $expectedValue, null);

                continue;
            }

            if (! array_key_exists($key, $actualTokens)) {
                $findings[] = $this->finding($key, $category, 'missing', $severities, $expectedValue, null);

                continue;
            }

            $actualValue = $actualTokens[$key];
            $comparison = $this->compareValue($category, (string) ($token['type'] ?? ''), $expectedValue, $actualValue, $tolerances, $rootFontSizePx);
            if ($comparison['issue'] !== null) {
                $findings[] = $this->finding(
                    $key,
                    $category,
                    $comparison['issue'],
                    $severities,
                    $expectedValue,
                    $actualValue,
                    $comparison['distance'],
                    $comparison['tolerance'],
                );

                continue;
            }

            $passed++;
        }

        foreach ($actualTokens as $key => $value) {
            if (! isset($baselineKeys[$key])) {
                $checked++;
                $findings[] = $this->finding($key, 'token', 'unexpected', $severities, null, $value);
            }
        }

        $expectedComponentKeys = [];
        foreach ($expectedComponents as $component) {
            if (! is_array($component)) {
                continue;
            }
            $key = $component['key'] ?? null;
            if (! is_string($key) || $key === '') {
                continue;
            }

            $expectedComponentKeys[$key] = true;
            $checked++;
            if (! array_key_exists($key, $actualComponents)) {
                $findings[] = $this->finding($key, 'component', 'component_missing', $severities, $component['configuration'] ?? [], null);

                continue;
            }

            $expectedConfiguration = is_array($component['configuration'] ?? null) ? $component['configuration'] : [];
            $actualConfiguration = $actualComponents[$key];
            $missingProperties = array_diff(array_keys($expectedConfiguration), array_keys($actualConfiguration));
            $unexpectedProperties = array_diff(array_keys($actualConfiguration), array_keys($expectedConfiguration));
            $mismatchedProperties = [];
            foreach (array_intersect(array_keys($expectedConfiguration), array_keys($actualConfiguration)) as $property) {
                if ($this->canonicalJson($expectedConfiguration[$property]) !== $this->canonicalJson($actualConfiguration[$property])) {
                    $mismatchedProperties[] = $property;
                }
            }

            if ($missingProperties !== [] || $unexpectedProperties !== [] || $mismatchedProperties !== []) {
                $findings[] = $this->finding($key, 'component', 'component_mismatch', $severities, [
                    'expected' => $expectedConfiguration,
                    'missing_properties' => array_values($missingProperties),
                    'unexpected_properties' => array_values($unexpectedProperties),
                    'mismatched_properties' => $mismatchedProperties,
                ], $actualConfiguration);

                continue;
            }

            $passed++;
        }

        foreach ($actualComponents as $key => $configuration) {
            if (! isset($expectedComponentKeys[$key])) {
                $checked++;
                $findings[] = $this->finding($key, 'component', 'component_unexpected', $severities, null, $configuration);
            }
        }

        $issueCount = count($findings);

        return [
            'summary' => [
                'checked' => $checked,
                'passed' => $passed,
                'issue_count' => $issueCount,
                'compliance_percent' => $checked === 0 ? null : round(($passed / $checked) * 100, 2),
            ],
            'findings' => $findings,
        ];
    }

    /** @param array<string, mixed> $actual
     * @return array<string, mixed>
     */
    private function actualTokens(array $actual): array
    {
        $tokens = is_array($actual['tokens'] ?? null) ? $actual['tokens'] : [];
        $measurements = is_array($actual['measurements'] ?? null) ? $actual['measurements'] : [];

        return $tokens + $measurements;
    }

    /** @param array<string, mixed> $actual
     * @return array<string, array<string, mixed>>
     */
    private function actualComponents(array $actual): array
    {
        $components = [];
        foreach (($actual['components'] ?? []) as $component) {
            if (! is_array($component) || ! is_string($component['key'] ?? null)) {
                continue;
            }

            $configuration = $component['configuration'] ?? [];
            $components[$component['key']] = is_array($configuration) ? $configuration : [];
        }

        return $components;
    }

    /** @param array<string, mixed> $token */
    private function categoryFor(array $token): string
    {
        if (($token['type'] ?? null) === 'color') {
            return 'color';
        }

        return is_string($token['category'] ?? null) ? $token['category'] : '';
    }

    /** @param array<string, mixed> $tolerances
     * @return array{issue: string|null, distance: float|null, tolerance: float|null}
     */
    private function compareValue(string $category, string $type, string $expected, mixed $actual, array $tolerances, float $rootFontSizePx): array
    {
        if (! is_string($actual) && ! is_int($actual) && ! is_float($actual)) {
            return ['issue' => 'invalid_actual', 'distance' => null, 'tolerance' => null];
        }

        $actualString = (string) $actual;
        if ($category === 'color') {
            $expectedColor = $this->colorChannels($expected);
            $actualColor = $this->colorChannels($actualString);
            if ($expectedColor === null) {
                return ['issue' => 'invalid_baseline', 'distance' => null, 'tolerance' => null];
            }
            if ($actualColor === null) {
                return ['issue' => 'invalid_actual', 'distance' => null, 'tolerance' => null];
            }

            $squaredDistance = 0;
            foreach ($expectedColor as $index => $channel) {
                $squaredDistance += ($channel - $actualColor[$index]) ** 2;
            }
            $distance = round(sqrt($squaredDistance) / sqrt(count($expectedColor) * (255 ** 2)) * 100, 4);
            $tolerance = (float) ($tolerances['color_delta'] ?? 0);

            return ['issue' => $distance <= $tolerance ? null : 'out_of_tolerance', 'distance' => $distance, 'tolerance' => $tolerance];
        }

        $numericToleranceKey = match (true) {
            $category === 'typography' && $type === 'font_size' => 'typography_px',
            $category === 'typography' && $type === 'line_height' => 'typography_ratio',
            $category === 'spacing' => 'spacing_px',
            $category === 'radius' => 'radius_px',
            default => null,
        };

        if ($numericToleranceKey !== null) {
            $expectedNumber = $this->numericToken($expected, $type, $rootFontSizePx);
            $actualNumber = $this->numericToken($actualString, $type, $rootFontSizePx);
            if ($expectedNumber === null) {
                return ['issue' => 'invalid_baseline', 'distance' => null, 'tolerance' => null];
            }
            if ($actualNumber === null) {
                return ['issue' => 'invalid_actual', 'distance' => null, 'tolerance' => null];
            }

            $distance = round(abs($expectedNumber - $actualNumber), 4);
            $tolerance = (float) ($tolerances[$numericToleranceKey] ?? 0);

            return ['issue' => $distance <= $tolerance ? null : 'out_of_tolerance', 'distance' => $distance, 'tolerance' => $tolerance];
        }

        return [
            'issue' => hash_equals($expected, $actualString) ? null : 'mismatch',
            'distance' => null,
            'tolerance' => null,
        ];
    }

    /** @return list<int>|null */
    private function colorChannels(string $value): ?array
    {
        if (preg_match('/\A#([0-9a-fA-F]{6})([0-9a-fA-F]{2})?\z/', $value, $matches) !== 1) {
            return null;
        }

        $hex = $matches[1].($matches[2] ?? 'FF');

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
            (int) hexdec(substr($hex, 6, 2)),
        ];
    }

    private function numericToken(string $value, string $type, float $rootFontSizePx): ?float
    {
        if ($type === 'font_size' || $type === 'length') {
            if (preg_match('/\A(\d+(?:\.\d+)?)(px|rem)\z/', $value, $matches) !== 1) {
                return null;
            }

            $number = (float) $matches[1];

            return $matches[2] === 'rem' ? $number * $rootFontSizePx : $number;
        }

        if (preg_match('/\A\d+(?:\.\d+)?\z/', $value) !== 1) {
            return null;
        }

        return (float) $value;
    }

    /** @param array<string, mixed> $severities
     * @return array<string, mixed>
     */
    private function finding(
        string $key,
        string $category,
        string $issue,
        array $severities,
        mixed $expected,
        mixed $actual,
        ?float $distance = null,
        ?float $tolerance = null,
    ): array {
        return [
            'key' => $key,
            'category' => $category,
            'issue' => $issue,
            'severity' => $severities[$issue] ?? 'medium',
            'expected' => $expected,
            'actual' => $actual,
            'distance' => $distance,
            'tolerance' => $tolerance,
        ];
    }

    /** @throws JsonException */
    private function canonicalJson(mixed $value): string
    {
        if (is_array($value) && ! array_is_list($value)) {
            ksort($value);
            foreach ($value as $key => $child) {
                $value[$key] = json_decode($this->canonicalJson($child), true, 64, JSON_THROW_ON_ERROR);
            }
        }

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }
}
