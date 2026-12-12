@props(['padding' => 'md'])

@php
    $paddingClass = match ($padding) {
        'sm' => 'p-3',
        'lg' => 'p-6',
        'none' => '',
        default => 'p-4',
    };
@endphp

<section {{ $attributes->class(['ui-card', $paddingClass]) }}>
    {{ $slot }}
</section>
