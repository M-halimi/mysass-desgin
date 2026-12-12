@props(['id', 'title', 'titleKey' => null, 'description' => null])

<div {{ $attributes }}>
    <span class="contents" data-dialog-open="{{ $id }}">
        {{ $trigger ?? 'Open drawer' }}
    </span>

    <dialog class="ui-dialog ui-dialog--drawer" id="{{ $id }}" data-backdrop-close aria-labelledby="{{ $id }}-title">
        <div class="ui-dialog-panel">
            <header class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <div class="grid gap-1">
                    <h2 class="m-0 text-lead font-semibold" id="{{ $id }}-title" @if ($titleKey) data-i18n="{{ $titleKey }}" @endif>{{ $title }}</h2>
                    @if ($description)
                        <p class="m-0 text-small text-ink-muted">{{ $description }}</p>
                    @endif
                </div>
                <form method="dialog">
                    <button type="submit" class="ui-icon-button" aria-label="Close panel" data-i18n-aria="closePanel">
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
