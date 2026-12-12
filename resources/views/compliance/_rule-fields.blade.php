@php
    $toleranceFields = [
        'color_delta' => ['label' => __('compliance.tolerances.color_delta'), 'step' => '0.1', 'max' => '100'],
        'typography_px' => ['label' => __('compliance.tolerances.typography_px'), 'step' => '0.1', 'max' => '32'],
        'typography_ratio' => ['label' => __('compliance.tolerances.typography_ratio'), 'step' => '0.01', 'max' => '1'],
        'spacing_px' => ['label' => __('compliance.tolerances.spacing_px'), 'step' => '0.1', 'max' => '64'],
        'radius_px' => ['label' => __('compliance.tolerances.radius_px'), 'step' => '0.1', 'max' => '64'],
    ];
    $severityFields = [
        'missing' => 'compliance.issues.missing',
        'invalid_actual' => 'compliance.issues.invalid_actual',
        'invalid_baseline' => 'compliance.issues.invalid_baseline',
        'out_of_tolerance' => 'compliance.issues.out_of_tolerance',
        'mismatch' => 'compliance.issues.mismatch',
        'component_missing' => 'compliance.issues.component_missing',
        'component_mismatch' => 'compliance.issues.component_mismatch',
        'component_unexpected' => 'compliance.issues.component_unexpected',
        'unexpected' => 'compliance.issues.unexpected',
    ];
    $severityOptions = ['critical', 'high', 'medium', 'low', 'info'];
    $normalization = $normalization ?? ['root_font_size_px' => 16];
    $definition = $definition ?? [
        'tolerances' => ['color_delta' => 0, 'typography_px' => 0, 'typography_ratio' => 0, 'spacing_px' => 0, 'radius_px' => 0],
        'severities' => ['missing' => 'high', 'invalid_actual' => 'high', 'invalid_baseline' => 'critical', 'out_of_tolerance' => 'medium', 'mismatch' => 'medium', 'component_missing' => 'high', 'component_mismatch' => 'medium', 'component_unexpected' => 'low', 'unexpected' => 'low'],
    ];
@endphp

<div class="grid gap-4">
    <label class="ui-field max-w-xs" for="{{ $fieldPrefix }}-root-font-size">
        <span>{{ __('compliance.normalization.root_font_size_px') }}</span>
        <input class="ui-input" id="{{ $fieldPrefix }}-root-font-size" type="number" name="normalization[root_font_size_px]" min="8" max="24" step="0.5" value="{{ old('normalization.root_font_size_px', $normalization['root_font_size_px'] ?? 16) }}" required>
        @error('normalization.root_font_size_px')<small class="ui-field-error">{{ $message }}</small>@enderror
    </label>
    <fieldset class="grid gap-3">
        <legend class="text-small font-semibold">{{ __('compliance.tolerances_title') }}</legend>
        <div class="grid gap-3 tablet:grid-cols-2 desktop:grid-cols-3">
            @foreach ($toleranceFields as $key => $field)
                <label class="ui-field" for="{{ $fieldPrefix }}-tolerance-{{ $key }}">
                    <span>{{ $field['label'] }}</span>
                    <input class="ui-input" id="{{ $fieldPrefix }}-tolerance-{{ $key }}" type="number" name="tolerances[{{ $key }}]" min="0" max="{{ $field['max'] }}" step="{{ $field['step'] }}" value="{{ old('tolerances.'.$key, $definition['tolerances'][$key] ?? 0) }}" required>
                    @error('tolerances.'.$key)<small class="ui-field-error">{{ $message }}</small>@enderror
                </label>
            @endforeach
        </div>
    </fieldset>

    <details>
        <summary class="cursor-pointer text-small font-semibold">{{ __('compliance.severity_settings') }}</summary>
        <div class="mt-3 grid gap-3 tablet:grid-cols-2 desktop:grid-cols-3">
            @foreach ($severityFields as $key => $label)
                <label class="ui-field" for="{{ $fieldPrefix }}-severity-{{ $key }}">
                    <span>{{ __($label) }}</span>
                    <select class="ui-input" id="{{ $fieldPrefix }}-severity-{{ $key }}" name="severities[{{ $key }}]" required>
                        @foreach ($severityOptions as $severity)
                            <option value="{{ $severity }}" @selected(old('severities.'.$key, $definition['severities'][$key] ?? 'medium') === $severity)>{{ __('compliance.severities.'.$severity) }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </div>
    </details>
</div>
