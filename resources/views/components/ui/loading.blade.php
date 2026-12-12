@props(['label' => 'Loading', 'size' => 'md'])

<span {{ $attributes->class(['inline-flex items-center gap-2 text-small text-ink-muted']) }} role="status" aria-live="polite">
    <span class="ui-spinner {{ $size === 'sm' ? 'size-3' : '' }}" aria-hidden="true"></span>
    <span>{{ $label }}</span>
</span>
