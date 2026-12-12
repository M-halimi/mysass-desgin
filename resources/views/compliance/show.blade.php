<x-layouts::app.sidebar :title="__('compliance.result_title')">
    @php
        $snapshot = $comparison->snapshot;
        $summary = $snapshot['summary'] ?? [];
    @endphp
    <div class="grid gap-6">
        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ __('compliance.title') }}</p>
                <h1 class="app-page-title mt-2">{{ $comparison->designSystem?->name }} · {{ $snapshot['rule_set']['name'] ?? '' }} v{{ $snapshot['rule_set']['version'] ?? '' }}</h1>
                <p class="app-page-intro">{{ __('compliance.generated_at') }} {{ $comparison->generated_at->format('Y-m-d H:i T') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('compliance.comparisons.download', $comparison) }}">{{ __('compliance.download_json') }}</a>
                <a class="ui-button ui-button--quiet ui-button--sm" href="{{ route('compliance.index') }}">{{ __('compliance.back') }}</a>
            </div>
        </header>

        <x-ui.alert tone="info" role="note">{{ __('compliance.scope_notice') }}</x-ui.alert>

        <section class="grid gap-3 rounded-card border border-line bg-surface p-5" aria-labelledby="compliance-summary-title">
            <h2 id="compliance-summary-title" class="m-0 text-heading font-semibold">{{ __('compliance.summary') }}</h2>
            <div class="grid gap-3 tablet:grid-cols-2 desktop:grid-cols-4">
                <div><p class="m-0 text-caption text-ink-muted">{{ __('compliance.checked') }}</p><p class="mt-1 text-heading font-semibold">{{ $summary['checked'] ?? 0 }}</p></div>
                <div><p class="m-0 text-caption text-ink-muted">{{ __('compliance.passed') }}</p><p class="mt-1 text-heading font-semibold">{{ $summary['passed'] ?? 0 }}</p></div>
                <div><p class="m-0 text-caption text-ink-muted">{{ __('compliance.issue_count') }}</p><p class="mt-1 text-heading font-semibold">{{ $summary['issue_count'] ?? 0 }}</p></div>
                <div><p class="m-0 text-caption text-ink-muted">{{ __('compliance.compliance_percent') }}</p><p class="mt-1 text-heading font-semibold">{{ ($summary['compliance_percent'] ?? null) === null ? __('compliance.not_scored') : $summary['compliance_percent'].'%' }}</p></div>
            </div>
            <p class="m-0 break-words text-caption text-ink-subtle">{{ __('compliance.hashes') }} · {{ $comparison->baseline_hash }} · {{ $comparison->actual_hash }}</p>
        </section>

        <section class="grid gap-4" aria-labelledby="compliance-findings-title">
            <h2 id="compliance-findings-title" class="m-0 text-heading font-semibold">{{ __('compliance.findings') }}</h2>
            @forelse (($snapshot['findings'] ?? []) as $finding)
                <article class="grid gap-2 rounded-card border border-line bg-surface p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="m-0 break-all text-body font-semibold">{{ $finding['key'] ?? '' }}</h3>
                        <span class="rounded-full border border-line px-3 py-1 text-caption">{{ __('compliance.severities.'.($finding['severity'] ?? 'medium')) }}</span>
                    </div>
                    <p class="m-0 text-small text-ink-muted">{{ __('compliance.categories.'.($finding['category'] ?? 'token')) }} · {{ __('compliance.issues.'.($finding['issue'] ?? 'mismatch')) }}</p>
                    <dl class="grid gap-2 text-caption tablet:grid-cols-2">
                        <div><dt class="font-semibold">{{ __('compliance.expected') }}</dt><dd class="m-0 break-words font-mono">{{ is_array($finding['expected'] ?? null) ? json_encode($finding['expected'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ($finding['expected'] ?? '—') }}</dd></div>
                        <div><dt class="font-semibold">{{ __('compliance.actual') }}</dt><dd class="m-0 break-words font-mono">{{ is_array($finding['actual'] ?? null) ? json_encode($finding['actual'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ($finding['actual'] ?? '—') }}</dd></div>
                    </dl>
                    @if (isset($finding['distance'], $finding['tolerance']))
                        <p class="m-0 text-caption text-ink-subtle">{{ __('compliance.distance') }}: {{ $finding['distance'] }} / {{ __('compliance.tolerance') }}: {{ $finding['tolerance'] }}</p>
                    @endif
                </article>
            @empty
                <x-ui.empty-state :title="__('compliance.no_issues_title')" :description="__('compliance.no_issues_description')" icon="circle-check" />
            @endforelse
        </section>
    </div>
</x-layouts::app.sidebar>
