<x-layouts::app title="Projects">
    <div class="grid gap-6">
        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">WORKSPACE / PROJECTS</p>
                <h1 class="app-page-title mt-2">Projects</h1>
                <p class="app-page-intro">Store project details and page URLs in {{ $workspace->name }}.</p>
            </div>
            <a class="ui-button ui-button--primary ui-button--md" href="{{ route('projects.create') }}"><x-ui.icon name="plus" size="16" /> Add project</a>
        </header>

        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif

        <nav class="flex flex-wrap gap-2" aria-label="Project status">
            <a class="ui-button ui-button--{{ request('status') === 'archived' ? 'secondary' : 'primary' }} ui-button--sm" href="{{ route('projects.index') }}">Active</a>
            <a class="ui-button ui-button--{{ request('status') === 'archived' ? 'primary' : 'secondary' }} ui-button--sm" href="{{ route('projects.index', ['status' => 'archived']) }}">Archived</a>
        </nav>

        @forelse ($projects as $project)
            <article class="grid gap-4 rounded-card border border-line bg-surface p-5 tablet:grid-cols-[1fr_auto] tablet:items-center">
                <a class="grid gap-1 text-inherit no-underline" href="{{ route('projects.show', $project) }}">
                    <h2 class="m-0 text-heading font-semibold">{{ $project->name }}</h2>
                    <span class="text-small text-ink-muted">{{ $project->pages_count }} registered {{ \Illuminate\Support\Str::plural('page URL', $project->pages_count) }}</span>
                </a>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge>{{ ucfirst($project->status->value) }}</x-ui.badge>
                    <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('projects.show', $project) }}">Open</a>
                </div>
            </article>
        @empty
            <x-ui.empty-state
                title="{{ request('status') === 'archived' ? 'No archived projects' : 'No projects yet' }}"
                description="{{ request('status') === 'archived' ? 'Archived projects will appear here.' : 'Add a project and its page URLs. This will not trigger a scan.' }}"
                icon="folder-kanban"
            >
                @if (request('status') !== 'archived')
                    <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('projects.create') }}">Create a project</a>
                @endif
            </x-ui.empty-state>
        @endforelse

        {{ $projects->links() }}
    </div>
</x-layouts::app>
