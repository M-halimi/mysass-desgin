<x-layouts::app.sidebar :title="__('My Design Systems')">
    <div class="ds-page">
        <header class="app-page-header ds-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ $workspace->name }}</p>
                <h1 class="app-page-title mt-2" data-i18n="myDesignSystems">My Design Systems</h1>
                <p class="app-page-intro" data-i18n="designSystemsIntro">Create and manage workspace design foundations, component rules, and saved versions.</p>
            </div>
            @can('create', [App\Models\DesignSystem::class, $workspace])
                <a class="ui-button ui-button--primary ui-button--md" href="{{ route('studio.create') }}"><x-ui.icon name="plus" size="16" /><span data-i18n="createDesignSystem">Create design system</span></a>
            @endcan
        </header>

        <section class="ds-library-controls" aria-label="Design system search and filters">
            <form class="ds-search-form" action="{{ route('studio.index') }}" method="get">
                <x-ui.icon name="search" size="16" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search design systems" aria-label="Search design systems" data-i18n="studioSearchSystems" data-i18n-aria="studioSearchSystems">
                @if (request('status') === 'archived')<input type="hidden" name="status" value="archived">@endif
                <button class="ui-button ui-button--secondary ui-button--sm" type="submit" data-i18n="search">Search</button>
            </form>
            <nav class="ds-filter-tabs" aria-label="Design system status">
                <a href="{{ route('studio.index') }}" @class(['is-current' => request('status') !== 'archived']) data-i18n="studioActiveSystems">Active systems</a>
                <a href="{{ route('studio.index', ['status' => 'archived']) }}" @class(['is-current' => request('status') === 'archived']) data-i18n="studioArchivedSystems">Archived</a>
            </nav>
        </section>

        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif

        @forelse ($designSystems as $designSystem)
            <article class="ds-system-card">
                @php($preset = config('studio-presets.presets.'.$designSystem->preset_key))
                @if (! $designSystem->archived_at)
                    <a class="ds-system-card-main" href="{{ route('studio.edit', $designSystem) }}">
                        <span class="ds-system-mark" aria-hidden="true"><x-ui.icon name="layers" size="20" /></span>
                        <span class="ds-system-copy"><strong>{{ $designSystem->name }}</strong><span>{{ $designSystem->description ?: ($preset['description'] ?? __('A workspace design system')) }}</span><small>{{ $designSystem->themes_count }} <span data-i18n="themesCount">themes</span> · {{ $designSystem->components_count }} <span data-i18n="componentsCount">components</span> · v{{ $designSystem->revision }}</small></span>
                        <x-ui.icon name="arrow-up-right" size="16" class="is-directional" />
                    </a>
                @else
                    <div class="ds-system-card-main ds-system-card-main--archived">
                        <span class="ds-system-mark" aria-hidden="true"><x-ui.icon name="archive" size="20" /></span>
                        <span class="ds-system-copy"><strong>{{ $designSystem->name }}</strong><span>{{ $designSystem->description ?: ($preset['description'] ?? __('A workspace design system')) }}</span><small data-i18n="studioArchivedSystems">Archived</small></span>
                    </div>
                @endif
                <div class="ds-system-card-actions">
                    @if ($designSystem->archived_at)
                        @can('update', $designSystem)
                            <form method="POST" action="{{ route('studio.restore', $designSystem) }}">@csrf<button class="ui-button ui-button--secondary ui-button--sm" type="submit" data-i18n="restore">Restore</button></form>
                        @endcan
                    @else
                        <form method="POST" action="{{ route('reports.design-systems.store', $designSystem) }}">
                            @csrf
                            <button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('reports.generate') }}</button>
                        </form>
                        @can('create', [App\Models\DesignSystem::class, $workspace])
                        <form method="POST" action="{{ route('studio.duplicate', $designSystem) }}">
                            @csrf
                            <button class="ui-button ui-button--secondary ui-button--sm" type="submit" data-i18n="duplicate">Duplicate</button>
                        </form>
                        @endcan
                        @can('update', $designSystem)
                        <form method="POST" action="{{ route('studio.archive', $designSystem) }}">@csrf<button class="ui-button ui-button--quiet ui-button--sm" type="submit" data-i18n="archive">Archive</button></form>
                        @endcan
                    @endif
                    @can('delete', $designSystem)
                        <form method="POST" action="{{ route('studio.destroy', $designSystem) }}" data-confirm-submit>
                            @csrf
                            @method('DELETE')
                            <button class="ui-button ui-button--quiet ui-button--sm" type="submit" data-i18n="delete">Delete</button>
                        </form>
                    @endcan
                </div>
            </article>
        @empty
            <x-ui.empty-state title="No design systems yet" title-key="emptyDesignSystems" description="Create a system to start shaping tokens, components, and light or dark themes in this workspace." description-key="emptyDesignSystemsHelp" icon="layers">
                @can('create', [App\Models\DesignSystem::class, $workspace])
                    <a class="ui-button ui-button--primary ui-button--sm" href="{{ route('studio.create') }}"><span data-i18n="createFirstDesignSystem">Create your first design system</span></a>
                @endcan
            </x-ui.empty-state>
        @endforelse

        {{ $designSystems->links() }}
    </div>
</x-layouts::app.sidebar>
