@props(['label', 'description' => null, 'checked' => false, 'name' => null, 'disabled' => false])

<div class="flex items-center justify-between gap-4">
    <div class="grid gap-1">
        <span class="ui-label">{{ $label }}</span>
        @if ($description)
            <span class="ui-help">{{ $description }}</span>
        @endif
    </div>

    <div x-data="{ enabled: @js((bool) $checked) }" class="shrink-0">
        <button
            type="button"
            role="switch"
            :aria-checked="enabled.toString()"
            @click="enabled = ! enabled"
            @disabled($disabled)
            class="ui-switch"
            :class="enabled ? 'is-on' : ''"
            aria-label="{{ $label }}"
        >
            <span class="ui-switch-thumb" aria-hidden="true"></span>
        </button>
        @if ($name)
            <input type="hidden" name="{{ $name }}" :value="enabled ? '1' : '0'">
        @endif
    </div>
</div>
