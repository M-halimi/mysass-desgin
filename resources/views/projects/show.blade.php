<x-layouts::app :title="$project->name">
    <div class="grid gap-7">
        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">PROJECT / {{ $workspace->name }}</p>
                <h1 class="app-page-title mt-2">{{ $project->name }}</h1>
                <p class="app-page-intro">Registered URLs are stored for this workspace. No site has been visited or scanned.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.badge>{{ ucfirst($project->status->value) }}</x-ui.badge>
                @can('update', $project)
                    <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('projects.edit', $project) }}">Edit</a>
                @endcan
            </div>
        </header>

        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif

        <section class="grid gap-4" aria-labelledby="pages-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="app-section-label">PAGE URLS</p>
                    <h2 id="pages-title" class="m-0 text-heading font-semibold">Registered pages</h2>
                </div>
                <span class="text-small text-ink-muted">{{ $project->pages->count() }} {{ \Illuminate\Support\Str::plural('page', $project->pages->count()) }}</span>
            </div>

            @foreach ($project->pages as $page)
                <article class="grid gap-3 rounded-card border border-line bg-surface p-4 tablet:grid-cols-[1fr_auto] tablet:items-center">
                    <div class="min-w-0">
                        @if ($page->label)
                            <p class="m-0 text-small font-semibold">{{ $page->label }}</p>
                        @endif
                        <a class="block truncate text-small text-accent underline" href="{{ $page->url }}" target="_blank" rel="noopener noreferrer">{{ $page->url }}</a>
                    </div>
                    @can('update', $project)
                        <form method="POST" action="{{ route('projects.pages.destroy', [$project, $page]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="ui-button ui-button--quiet ui-button--sm" type="submit">Remove URL</button>
                        </form>
                    @endcan
                </article>
            @endforeach
        </section>

        @can('update', $project)
            <section class="grid gap-4 rounded-card border border-line bg-surface p-5 tablet:p-6" aria-labelledby="add-page-title">
                <div>
                    <p class="app-section-label">PROJECT URLS</p>
                    <h2 id="add-page-title" class="m-0 text-heading font-semibold">Add a page URL</h2>
                    <p class="mb-0 mt-1 text-small text-ink-muted">The URL is validated and stored only. No network request is made.</p>
                </div>
                <form method="POST" action="{{ route('projects.pages.store', $project) }}" class="grid gap-4 tablet:grid-cols-[1fr_1fr_auto] tablet:items-end">
                    @csrf
                    <x-ui.input name="url" type="url" label="Page URL" placeholder="https://example.com/about" required maxlength="2048" :error="$errors->first('url')" />
                    <x-ui.input name="label" label="Page label (optional)" maxlength="120" :error="$errors->first('label')" />
                    <button class="ui-button ui-button--primary ui-button--md" type="submit">Add URL</button>
                </form>
            </section>
        @endcan

        <section class="flex flex-wrap gap-3 border-t border-line pt-5">
            @can('update', $project)
                @if ($project->status->value === 'active')
                    <form method="POST" action="{{ route('projects.archive', $project) }}">
                        @csrf
                        <button class="ui-button ui-button--secondary ui-button--sm" type="submit">Archive project</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('projects.restore', $project) }}">
                        @csrf
                        <button class="ui-button ui-button--secondary ui-button--sm" type="submit">Restore project</button>
                    </form>
                @endif
            @endcan
            @can('delete', $project)
                <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Delete this project from the workspace?')">
                    @csrf
                    @method('DELETE')
                    <button class="ui-button ui-button--quiet ui-button--sm" type="submit">Delete project</button>
                </form>
            @endcan
            <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('projects.index') }}">All projects</a>
        </section>
    </div>
</x-layouts::app>
