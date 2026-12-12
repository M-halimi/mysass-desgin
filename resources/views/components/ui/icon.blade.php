@props(['name' => 'circle-help', 'size' => 18, 'label' => null])

@php
    $icons = [
        'layout-dashboard', 'folder-kanban', 'scan-eye', 'fingerprint', 'shield-check', 'monitor-check',
        'layers-2', 'component', 'layers', 'store', 'wrench', 'download', 'file-text', 'users', 'credit-card',
        'settings-2', 'search', 'command', 'sun', 'moon', 'bell', 'chevron-down', 'chevron-right', 'chevron-left',
        'menu', 'x', 'log-out', 'circle-help', 'check', 'circle-check', 'circle-alert', 'info', 'arrow-up-right',
        'arrow-down', 'copy', 'palette', 'type', 'panel-left', 'grip', 'plus', 'filter', 'ellipsis', 'loader-circle',
        'book-open-text', 'square-terminal', 'languages', 'sidebar-close', 'columns-3', 'align-left', 'align-right',
        'external-link', 'clock-3', 'corner-down-left', 'check-check', 'network', 'database', 'lock-keyhole', 'eye',
        'eye-off', 'mail', 'shield', 'user-round', 'circle-minus', 'minus', 'circle-plus', 'sparkles', 'arrow-left',
        'contrast', 'text-cursor-input', 'mouse-pointer-click', 'undo-2', 'redo-2',
    ];
    $iconView = in_array($name, $icons, true) ? $name : 'circle-help';
@endphp

<svg
    xmlns="http://www.w3.org/2000/svg"
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    focusable="false"
    @if ($label)
        role="img"
        aria-label="{{ $label }}"
    @else
        aria-hidden="true"
    @endif
    {{ $attributes->class(['ui-icon']) }}
>
    @if ($label)
        <title>{{ $label }}</title>
    @endif
    @include('components.ui.icons.'.$iconView)
</svg>
