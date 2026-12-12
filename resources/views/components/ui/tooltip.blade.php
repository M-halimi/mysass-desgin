@props(['text'])

@php($tooltipId = 'tooltip-'.\Illuminate\Support\Str::uuid())

<span class="ui-tooltip-wrap">
    <button type="button" class="ui-button ui-button--secondary ui-button--md" aria-describedby="{{ $tooltipId }}">
        {{ $slot }}
    </button>
    <span class="ui-tooltip" role="tooltip" id="{{ $tooltipId }}">{{ $text }}</span>
</span>
