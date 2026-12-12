@props(['tone' => 'info', 'title' => null, 'titleKey' => null, 'contentKey' => null, 'icon' => null, 'live' => false])

@php
    $tones = ['info', 'success', 'warning', 'danger'];
    $tone = in_array($tone, $tones, true) ? $tone : 'info';
    $icons = ['info' => 'info', 'success' => 'circle-check', 'warning' => 'circle-alert', 'danger' => 'circle-alert'];
    $toneClasses = ['info' => 'text-info', 'success' => 'text-success', 'warning' => 'text-warning', 'danger' => 'text-danger'];
@endphp

<div {{ $attributes->class(['ui-alert', 'ui-alert--'.$tone]) }} role="{{ $tone === 'danger' ? 'alert' : 'status' }}" @if ($live) aria-live="polite" @endif>
    <x-ui.icon :name="$icon ?? $icons[$tone]" size="18" class="mt-0.5 shrink-0 {{ $toneClasses[$tone] }}" />
    <div class="grid gap-1">
        @if ($title)
            <p class="m-0 font-semibold" @if ($titleKey) data-i18n="{{ $titleKey }}" @endif>{{ $title }}</p>
        @endif
        <div class="text-small text-ink-muted"><span @if ($contentKey) data-i18n="{{ $contentKey }}" @endif>{{ $slot }}</span></div>
    </div>
</div>
