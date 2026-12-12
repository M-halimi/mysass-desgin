<?php

use App\Support\Compliance\ComplianceComparisonEngine;

it('compares saved token values and component configurations using versioned tolerances', function () {
    $expectedTheme = ['tokens' => [
        'color_primary' => ['category' => 'color', 'type' => 'color', 'value' => '#000000'],
        'type_body_size' => ['category' => 'typography', 'type' => 'font_size', 'value' => '16px'],
        'type_line_height' => ['category' => 'typography', 'type' => 'line_height', 'value' => '1.5'],
        'space_medium' => ['category' => 'spacing', 'type' => 'length', 'value' => '16px'],
        'radius_control' => ['category' => 'radius', 'type' => 'length', 'value' => '8px'],
        'shadow_card' => ['category' => 'shadow', 'type' => 'shadow', 'value' => 'none'],
    ]];
    $actual = [
        'tokens' => [
            'color_primary' => '#080808',
            'type_body_size' => '16.5px',
            'type_line_height' => '1.55',
            'space_medium' => '0.875rem',
            'radius_control' => '9px',
        ],
        'components' => [['key' => 'button', 'configuration' => ['variant' => 'primary', 'height_px' => 44]]],
    ];

    $result = app(ComplianceComparisonEngine::class)->compare(
        $expectedTheme,
        [['key' => 'button', 'configuration' => ['variant' => 'primary', 'height_px' => 44]]],
        $actual,
        [
            'tolerances' => ['color_delta' => 5, 'typography_px' => 1, 'typography_ratio' => 0.05, 'spacing_px' => 2, 'radius_px' => 1],
            'severities' => [],
        ],
    );

    expect($result['summary'])->toBe([
        'checked' => 6,
        'passed' => 6,
        'issue_count' => 0,
        'compliance_percent' => 100.0,
    ])->and($result['findings'])->toBe([]);
});

it('reports missing invalid out-of-tolerance and unexpected token/component data', function () {
    $result = app(ComplianceComparisonEngine::class)->compare(
        ['tokens' => [
            'color_primary' => ['category' => 'color', 'type' => 'color', 'value' => '#000000'],
            'space_medium' => ['category' => 'spacing', 'type' => 'length', 'value' => '16px'],
            'type_heading_weight' => ['category' => 'typography', 'type' => 'font_weight', 'value' => '700'],
        ]],
        [['key' => 'button', 'configuration' => ['variant' => 'primary']]],
        [
            'tokens' => ['color_primary' => 'rgb(0 0 0)', 'space_medium' => '20px', 'unused' => 'value'],
            'components' => [['key' => 'badge', 'configuration' => ['tone' => 'info']]],
        ],
        [
            'tolerances' => ['color_delta' => 0, 'typography_px' => 0, 'typography_ratio' => 0, 'spacing_px' => 1, 'radius_px' => 0],
            'severities' => ['invalid_actual' => 'high', 'out_of_tolerance' => 'low', 'missing' => 'critical'],
        ],
    );
    $issues = array_column($result['findings'], 'issue');
    $byKey = collect($result['findings'])->keyBy('key');

    expect($result['summary']['checked'])->toBe(6)
        ->and($result['summary']['passed'])->toBe(0)
        ->and($result['summary']['issue_count'])->toBe(6)
        ->and($issues)->toContain('invalid_actual', 'out_of_tolerance', 'missing', 'component_missing', 'unexpected', 'component_unexpected')
        ->and($byKey['color_primary']['severity'])->toBe('high')
        ->and($byKey['space_medium']['severity'])->toBe('low');
});

it('returns a null score when no supported baseline checks exist', function () {
    $result = app(ComplianceComparisonEngine::class)->compare(
        ['tokens' => ['motion_fast' => ['category' => 'motion', 'type' => 'duration', 'value' => '120ms']]],
        [],
        ['tokens' => []],
        ['tolerances' => [], 'severities' => []],
    );

    expect($result['summary'])->toBe([
        'checked' => 0,
        'passed' => 0,
        'issue_count' => 0,
        'compliance_percent' => null,
    ]);
});

it('detects component configuration properties that violate the expected rule', function () {
    $result = app(ComplianceComparisonEngine::class)->compare(
        ['tokens' => []],
        [['key' => 'button', 'configuration' => ['variant' => 'primary']]],
        ['components' => [['key' => 'button', 'configuration' => ['variant' => 'primary', 'unsafe' => true]]]],
        ['tolerances' => [], 'severities' => ['component_mismatch' => 'high']],
    );

    expect($result['summary']['issue_count'])->toBe(1)
        ->and($result['findings'][0]['issue'])->toBe('component_mismatch')
        ->and($result['findings'][0]['expected']['unexpected_properties'])->toBe(['unsafe'])
        ->and($result['findings'][0]['severity'])->toBe('high');
});

it('uses the profile root font size when normalizing rem values', function () {
    $result = app(ComplianceComparisonEngine::class)->compare(
        ['tokens' => ['space_medium' => ['category' => 'spacing', 'type' => 'length', 'value' => '16px']]],
        [],
        ['measurements' => ['space_medium' => '1rem']],
        [
            'normalization' => ['root_font_size_px' => 12],
            'tolerances' => ['spacing_px' => 0],
            'severities' => [],
        ],
    );

    expect($result['summary']['issue_count'])->toBe(1)
        ->and($result['findings'][0]['distance'])->toEqual(4.0)
        ->and($result['findings'][0]['tolerance'])->toBe(0.0);
});
