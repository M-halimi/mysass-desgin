@props(['id', 'title', 'description' => null, 'size' => 'md'])

@php($dialogClass = $size === 'sm' ? 'max-w-md' : ($size === 'lg' ? 'max-w-3xl' : 'max-w-xl'))

<div {{ $attributes }}>
    <span class="contents" data-dialog-open="{{ $id }}">
        {{ $trigger ?? 'Open dialog' }}
    </span>

    <dialog class="ui-dialog" id="{{ $id }}" data-backdrop-close aria-labelledby="{{ $id }}-title" @if ($description) aria-describedby="{{ $id }}-description" @endif>
        <div class="ui-dialog-panel {{ $dialogClass }}">
            <header class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <div class="grid gap-1">
                    <h2 class="m-0 text-lead font-semibold" id="{{ $id }}-title">{{ $title }}</h2>
                    @if ($description)
                        <p class="m-0 text-small text-ink-muted" id="{{ $id }}-description">{{ $description }}</p>
                    @endif
                </div>
                <form method="dialog">
                    <button type="submit" class="ui-icon-button" aria-label="Close dialog">
                        <x-ui.icon name="x" size="18" />
                    </button>
                </form>
            </header>
            <div class="p-5">{{ $slot }}</div>
            @if (isset($footer))
                <footer class="flex flex-wrap justify-end gap-2 border-t border-line px-5 py-4">{{ $footer }}</footer>
            @endif
        </div>
    </dialog>
</div>
