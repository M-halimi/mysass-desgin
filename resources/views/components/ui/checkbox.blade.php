@props(['label', 'description' => null, 'checked' => false, 'disabled' => false])

<label class="flex items-start gap-3 text-small">
    <input
        type="checkbox"
        @checked($checked)
        @disabled($disabled)
        {{ $attributes->class(['ui-choice-control', 'mt-1 size-4']) }}
    >
    <span class="grid gap-1">
        <span class="font-medium text-ink">{{ $label }}</span>
        @if ($description)
            <span class="text-ink-muted">{{ $description }}</span>
        @endif
    </span>
</label>
