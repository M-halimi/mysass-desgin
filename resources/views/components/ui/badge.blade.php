@props(['tone' => 'neutral', 'dot' => false])

@php
    $tones = ['neutral', 'accent', 'success', 'warning', 'danger', 'info'];
    $tone = in_array($tone, $tones, true) ? $tone : 'neutral';
@endphp

<span {{ $attributes->class(['ui-badge', 'ui-badge--'.$tone]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
