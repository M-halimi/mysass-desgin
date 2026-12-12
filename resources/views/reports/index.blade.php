<x-layouts::app.sidebar :title="__('reports.title')">
    <div class="grid gap-6">
        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ $workspace->name }}</p>
                <h1 class="app-page-title mt-2">{{ __('reports.title') }}</h1>
                <p class="app-page-intro">{{ __('reports.description') }}</p>
            </div>
        </header>

        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif

        <section aria-labelledby="report-history-title" class="grid gap-4">
            <h2 id="report-history-title" class="m-0 text-heading font-semibold">{{ __('reports.history') }}</h2>

            @forelse ($reports as $report)
                <article class="grid min-w-0 gap-4 rounded-card border border-line bg-surface p-5 tablet:grid-cols-[minmax(0,1fr)_auto] tablet:items-center">
                    <div class="grid min-w-0 gap-1">
                        <h3 class="m-0 break-words text-body font-semibold">{{ $report->title }}</h3>
                        <p class="m-0 text-small text-ink-muted">{{ __('reports.source_name', ['name' => $report->snapshot['source']['name'] ?? '']) }}</p>
                        <p class="m-0 text-caption text-ink-subtle">{{ __('reports.generated_at') }} {{ $report->generated_at->format('Y-m-d H:i T') }} · {{ $report->snapshot['summary']['token_count'] ?? 0 }} {{ __('reports.tokens') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('reports.show', $report) }}">{{ __('reports.open') }}</a>
                        <a class="ui-button ui-button--quiet ui-button--sm" href="{{ route('reports.download', [$report, 'json']) }}">{{ __('reports.download_json') }}</a>
                    </div>
                </article>
            @empty
                <x-ui.empty-state :title="__('reports.empty_title')" :description="__('reports.empty_description')" icon="file-text" />
            @endforelse

            {{ $reports->links() }}
        </section>
    </div>
</x-layouts::app.sidebar>
