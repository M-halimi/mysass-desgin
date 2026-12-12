<x-layouts::app.sidebar :title="$report->title">
    <div class="grid gap-6">
        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ __('reports.title') }}</p>
                <h1 class="app-page-title mt-2 break-words">{{ $report->title }}</h1>
                <p class="app-page-intro">{{ __('reports.generated_at') }} {{ $report->generated_at->format('Y-m-d H:i T') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('reports.download', [$report, 'json']) }}">{{ __('reports.download_json') }}</a>
                <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('reports.download', [$report, 'html']) }}">{{ __('reports.download_html') }}</a>
                <a class="ui-button ui-button--quiet ui-button--sm" href="{{ route('reports.index') }}">{{ __('reports.back_to_reports') }}</a>
            </div>
        </header>

        <x-ui.alert tone="info" role="note">@include('reports._scope_notice', ['report' => $report])</x-ui.alert>
        @include('reports._content', ['report' => $report])
    </div>
</x-layouts::app.sidebar>
