@props(['commands' => []])

<dialog class="ui-dialog" id="formiq-command-palette" aria-labelledby="command-palette-title" data-backdrop-close>
    <div class="ui-dialog-panel">
        <h2 id="command-palette-title" class="sr-only" data-i18n="commandPalette">Command palette</h2>
        <div class="flex items-center gap-3 border-b border-line px-4">
            <x-ui.icon name="search" size="18" class="shrink-0 text-ink-subtle" />
            <input class="min-h-14 min-w-0 flex-1 border-0 bg-transparent text-body outline-none placeholder:text-ink-subtle focus:ring-0" type="search" placeholder="Search or jump to…" data-i18n="search" data-command-search data-i18n-aria="search" aria-label="Search or jump to…">
            <kbd class="hidden rounded-control border border-line px-1.5 py-1 text-caption text-ink-subtle sm:inline">Esc</kbd>
        </div>
        <div class="max-h-96 overflow-y-auto p-2" role="listbox" aria-label="Commands" data-i18n-aria="commandsLabel">
            @foreach ($commands as $command)
                @if (! empty($command['available']))
                    <a class="ui-menu-item" role="option" href="{{ $command['href'] }}" data-command-item>
                        <x-ui.icon :name="$command['icon'] ?? 'arrow-up-right'" size="17" />
                        <span class="grid flex-1 gap-0.5">
                            <span @if (! empty($command['key'])) data-i18n="{{ $command['key'] }}" @endif>{{ $command['label'] }}</span>
                            @if (! empty($command['description']))
                                <span class="text-caption text-ink-subtle">{{ $command['description'] }}</span>
                            @endif
                        </span>
                        <x-ui.icon name="corner-down-left" size="15" class="text-ink-subtle" />
                    </a>
                @else
                    <button class="ui-menu-item" type="button" role="option" disabled data-command-item>
                        <x-ui.icon :name="$command['icon'] ?? 'circle-help'" size="17" />
                        <span class="flex-1 text-start">{{ $command['label'] }}</span>
                        <x-ui.badge><span data-i18n="unavailable">{{ __('Unavailable') }}</span></x-ui.badge>
                    </button>
                @endif
            @endforeach
            <p class="m-0 px-3 py-5 text-center text-small text-ink-muted" data-command-empty data-i18n="noCommandMatch" hidden>No matching commands.</p>
        </div>
        <footer class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line px-4 py-3 text-caption text-ink-subtle">
            <span><kbd class="rounded-sm border border-line px-1">↑</kbd> <kbd class="rounded-sm border border-line px-1">↓</kbd> <span data-i18n="commandNavigation">Navigate</span></span>
            <span><kbd class="rounded-sm border border-line px-1">Enter</kbd> <span data-i18n="commandOpen">Open</span></span>
            <span><kbd class="rounded-sm border border-line px-1">Esc</kbd> <span data-i18n="commandClose">Close</span></span>
        </footer>
    </div>
</dialog>
