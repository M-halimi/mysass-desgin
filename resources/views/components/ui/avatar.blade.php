@props(['initials' => 'F', 'name' => 'User', 'src' => null, 'size' => 'md'])

@php($sizeClass = $size === 'sm' ? 'size-8 text-caption' : ($size === 'lg' ? 'size-12 text-body' : 'size-10 text-small'))

<span {{ $attributes->class(['inline-grid shrink-0 place-items-center overflow-hidden rounded-full border border-line bg-surface-muted font-semibold text-ink', $sizeClass]) }} role="img" aria-label="{{ $name }}">
    @if ($src)
        <img class="size-full object-cover" src="{{ $src }}" alt="">
    @else
        <span aria-hidden="true">{{ $initials }}</span>
    @endif
</span>
