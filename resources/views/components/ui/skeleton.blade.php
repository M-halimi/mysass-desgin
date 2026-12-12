@props(['shape' => 'line', 'width' => null, 'height' => null])

@php
    $shapes = ['line' => 'h-3 rounded-control', 'block' => 'h-20 rounded-card', 'circle' => 'size-10 rounded-full'];
    $shapeClass = $shapes[$shape] ?? $shapes['line'];
@endphp

<span
    aria-hidden="true"
    @if ($width) style="width: {{ $width }}" @endif
    @if ($height) style="height: {{ $height }}" @endif
    {{ $attributes->class(['ui-skeleton', $shapeClass]) }}
></span>
