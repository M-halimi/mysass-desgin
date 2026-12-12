@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
    'icon' => null,
    'iconPosition' => 'start',
])

@php
    $variants = ['primary', 'secondary', 'quiet', 'danger'];
    $sizes = ['sm', 'md', 'lg'];
    $variant = in_array($variant, $variants, true) ? $variant : 'primary';
    $size = in_array($size, $sizes, true) ? $size : 'md';
@endphp

<button
    type="{{ $type }}"
    @disabled($disabled || $loading)
    @if ($loading) aria-busy="true" @endif
    {{ $attributes->class(['ui-button', 'ui-button--'.$variant, 'ui-button--'.$size]) }}
>
    @if ($loading)
        <span class="ui-spinner" aria-hidden="true"></span>
    @elseif ($icon && $iconPosition === 'start')
        <x-ui.icon :name="$icon" size="16" />
    @endif

    {{ $slot }}

    @if ($icon && $iconPosition === 'end' && ! $loading)
        <x-ui.icon :name="$icon" size="16" />
    @endif
</button>
