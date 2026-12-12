<x-layouts::app.sidebar :title="__('admin.failed_jobs')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.platform') }}</p><h1 class="app-page-title mt-2">{{ __('admin.failed_jobs') }}</h1><p class="app-page-intro">{{ __('admin.failed_jobs_intro') }}</p></div><a class="ui-button ui-button--secondary ui-button--md" href="{{ route('admin.platform') }}">{{ __('admin.platform') }}</a></header>
        <x-ui.alert tone="info">{{ __('admin.failed_jobs_privacy_note') }}</x-ui.alert>
        <form class="market-filters" method="GET" action="{{ route('admin.failed-jobs.index') }}">
            <label class="market-search"><span class="sr-only">{{ __('admin.search') }}</span><x-ui.icon name="search" size="17" /><input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('admin.failed_job_search_placeholder') }}"></label>
            <label><span class="sr-only">{{ __('admin.queue') }}</span><input name="queue" value="{{ $filters['queue'] ?? '' }}" maxlength="100" placeholder="{{ __('admin.queue') }}"></label>
            <button class="ui-button ui-button--secondary ui-button--md" type="submit">{{ __('admin.filter') }}</button>
        </form>
        <section class="market-section"><div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('admin.failed_job_uuid') }}</th><th>{{ __('admin.connection') }}</th><th>{{ __('admin.queue') }}</th><th>{{ __('admin.failed_at') }}</th></tr></thead><tbody>
            @forelse ($failedJobs as $job)
                <tr><td><code>{{ $job->uuid }}</code></td><td>{{ $job->connection }}</td><td>{{ $job->queue }}</td><td>{{ \Illuminate\Support\Carbon::parse($job->failed_at)->format('M j, Y H:i') }}</td></tr>
            @empty
                <tr><td colspan="4">{{ __('admin.failed_jobs_empty') }}</td></tr>
            @endforelse
        </tbody></table></div>{{ $failedJobs->links() }}</section>
    </div>
</x-layouts::app.sidebar>
