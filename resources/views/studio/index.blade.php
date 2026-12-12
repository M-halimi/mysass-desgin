<x-layouts::app.sidebar :title="__('Design Studio')">
    <div class="studio-page">
        <header class="app-page-header studio-page-heading">
            <div>
                <p class="app-section-label">FORMIQ / <span data-i18n="designStudio">Design Studio</span></p>
                <h1 class="app-page-title" data-i18n="studioHeading">Design Studio</h1>
                <p class="app-page-intro" data-i18n="studioLibraryIntro">Create and manage workspace design systems.</p>
            </div>
            @if ($canCreate)
                <a class="ui-button ui-button--primary ui-button--md" href="{{ route('studio.create') }}">
                    <x-ui.icon name="plus" size="16" /><span data-i18n="studioCreateSystem">Create design system</span>
                </a>
            @endif
        </header>

        <nav class="studio-filter-tabs" aria-label="Design system status">
            <a href="{{ route('studio.index') }}" @class(['is-current' => request('status') !== 'archived']) aria-current="{{ request('status') !== 'archived' ? 'page' : 'false' }}" data-i18n="studioActiveSystems">Active systems</a>
            <a href="{{ route('studio.index', ['status' => 'archived']) }}" @class(['is-current' => request('status') === 'archived']) aria-current="{{ request('status') === 'archived' ? 'page' : 'false' }}" data-i18n="studioArchivedSystems">Archived</a>
        </nav>

        <form class="studio-search-form" action="{{ route('studio.index') }}" method="get">
            @if (request('status') === 'archived')<input type="hidden" name="status" value="archived">@endif
            <x-ui.icon name="search" size="16" />
            <label class="sr-only" for="studio-search" data-i18n="studioSearchLabel">Search design systems</label>
            <input id="studio-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search design systems" data-i18n="studioSearchLabel">
            <button class="ui-button ui-button--secondary ui-button--sm" type="submit" data-i18n="search">Search</button>
        </form>

        @if ($systems->isEmpty())
            <x-ui.empty-state
                icon="layers-2"
                :title="request('status') === 'archived' ? __('No archived systems') : __('Your design workspace is ready')"
                :description="request('status') === 'archived' ? __('Archived systems will appear here.') : __('Create a design system to start shaping its colors, typography, components, and themes.')">
                @if ($canCreate && request('status') !== 'archived')
                    <a class="ui-button ui-button--primary ui-button--md" href="{{ route('studio.create') }}" data-i18n="studioCreateSystem">Create design system</a>
                @endif
            </x-ui.empty-state>
        @else
            <div class="studio-system-grid">
                @foreach ($systems as $system)
                    <article class="studio-system-card">
                        <a class="studio-system-card-main" href="{{ route('studio.edit', $system) }}">
                            <span class="studio-system-palette" aria-hidden="true">
                                @foreach (['primary', 'secondary', 'accent'] as $color)
                                    <i style="--swatch: {{ $system->tokens['colors'][$color] ?? '#CBD5E1' }}"></i>
                                @endforeach
                            </span>
                            <span class="studio-system-copy">
                                <strong>{{ $system->name }}</strong>
                                <small><span data-i18n="studioPreset">Preset</span>: {{ $presets[$system->preset_key]['name'] ?? $system->preset_key }}</small>
                                <small><span data-i18n="studioVersionCount">Saved versions</span>: {{ $system->versions_count }}</small>
                            </span>
                        </a>
                        <div class="studio-system-actions">
                            <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('studio.edit', $system) }}" data-i18n="studioOpenSystem">Open system</a>
                            @can('create', [\App\Models\DesignSystem::class, $workspace])
                                <form action="{{ route('studio.duplicate', $system) }}" method="post">@csrf<button class="ui-button ui-button--quiet ui-button--sm" type="submit" data-i18n="duplicate">Duplicate</button></form>
                            @endcan
                            @can('update', $system)
                                <form action="{{ request('status') === 'archived' ? route('studio.restore', $system) : route('studio.archive', $system) }}" method="post">@csrf<button class="ui-button ui-button--quiet ui-button--sm" type="submit" data-i18n="{{ request('status') === 'archived' ? 'restore' : 'archive' }}">{{ request('status') === 'archived' ? __('Restore') : __('Archive') }}</button></form>
                            @endcan
                            @can('delete', $system)
                                <form action="{{ route('studio.destroy', $system) }}" method="post" data-confirm-submit>@csrf @method('delete')<button class="ui-button ui-button--quiet ui-button--sm text-danger" type="submit" data-i18n="delete">Delete</button></form>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $systems->links() }}
        @endif
    </div>
</x-layouts::app.sidebar>
