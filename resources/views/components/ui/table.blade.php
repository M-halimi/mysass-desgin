@props(['caption' => null, 'label' => null])

<div class="ui-table-wrap" role="region" aria-label="{{ $label ?? $caption ?? 'Data table' }}" tabindex="0">
    <table class="ui-table">
        @if ($caption)
            <caption>{{ $caption }}</caption>
        @endif
        {{ $slot }}
    </table>
</div>
