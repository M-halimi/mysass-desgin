@props(['align' => 'end', 'label' => null])

<div x-data="{ open: false }" @keydown.escape.window="open = false; $refs.trigger?.focus()" {{ $attributes->class(['relative inline-flex', $align === 'start' ? 'text-start' : 'text-end']) }}>
    <button x-ref="trigger" type="button" class="ui-button ui-button--secondary ui-button--md" @click="open = ! open; if (open) $nextTick(() => $refs.menu.querySelector('[role=menuitem]:not(:disabled)')?.focus())" :aria-expanded="open.toString()" aria-haspopup="menu" @if ($label) aria-label="{{ $label }}" @endif>
        {{ $trigger ?? 'Menu' }}
    </button>

    <div x-ref="menu" x-cloak x-show="open" x-transition.origin.top @click.outside="open = false" @keydown.escape.stop="open = false; $refs.trigger.focus()" class="ui-menu" role="menu">
        {{ $slot }}
    </div>
</div>
