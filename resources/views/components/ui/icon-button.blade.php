@props(['label', 'type' => 'button', 'variant' => 'quiet', 'disabled' => false])

<button
    type="{{ $type }}"
    aria-label="{{ $label }}"
    title="{{ $label }}"
    @disabled($disabled)
    {{ $attributes->class(['ui-icon-button', 'ui-button--'.$variant]) }}
>
    {{ $slot }}
</button>
