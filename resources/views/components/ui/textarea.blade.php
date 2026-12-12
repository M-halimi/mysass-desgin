@props(['label' => null, 'hint' => null, 'error' => null, 'rows' => 4])

@php
    $fieldId = $attributes->get('id') ?? 'field-'.\Illuminate\Support\Str::uuid();
    $hintId = $fieldId.'-hint';
    $errorId = $fieldId.'-error';
@endphp

<div class="grid gap-2">
    @if ($label)
        <label class="ui-label" for="{{ $fieldId }}">{{ $label }}</label>
    @endif

    <textarea
        id="{{ $fieldId }}"
        rows="{{ $rows }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $errorId }}" @elseif ($hint) aria-describedby="{{ $hintId }}" @endif
        {{ $attributes->class(['ui-field', 'min-h-28', 'resize-y']) }}
    >{{ $slot }}</textarea>

    @if ($error)
        <p class="ui-help" id="{{ $errorId }}" role="alert">{{ $error }}</p>
    @elseif ($hint)
        <p class="ui-help" id="{{ $hintId }}">{{ $hint }}</p>
    @endif
</div>
