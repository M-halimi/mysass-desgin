@php($snapshot = $report->snapshot)
@php($data = $snapshot['design_system'] ?? [])
@php($summary = $snapshot['summary'] ?? [])
@php($themes = $data['themes'] ?? [])
@php($components = $data['components'] ?? [])
@php($compliance = $snapshot['compliance'] ?? [])

<div class="grid min-w-0 gap-6">
    <section class="grid gap-4 rounded-card border border-line bg-surface p-5" aria-labelledby="report-summary-title">
        <h2 id="report-summary-title" class="m-0 text-heading font-semibold">{{ __('reports.summary') }}</h2>
        <dl class="report-summary grid grid-cols-2 gap-4 tablet:grid-cols-4">
            @foreach ([['label' => 'themes', 'value' => $summary['theme_count'] ?? 0], ['label' => 'tokens', 'value' => $summary['token_count'] ?? 0], ['label' => 'components', 'value' => $summary['component_count'] ?? 0], ['label' => 'published_versions', 'value' => $summary['published_version_count'] ?? 0]] as $item)
                <div class="grid content-start gap-1 rounded-control border border-line p-3">
                    <dt class="text-caption text-ink-muted">{{ __('reports.'.$item['label']) }}</dt>
                    <dd class="m-0 text-heading font-semibold tabular-nums">{{ $item['value'] }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="grid gap-1 text-small">
            <span class="font-semibold">{{ __('reports.source') }}</span>
            <span>{{ __('reports.source_name', ['name' => $snapshot['source']['name'] ?? '']) }}</span>
            <span>{{ __('reports.source_revision', ['revision' => $snapshot['source']['revision'] ?? '—']) }}</span>
        </div>
        <details class="min-w-0">
            <summary class="cursor-pointer text-small font-semibold">{{ __('reports.source_hash') }}</summary>
            <code class="mt-2 block break-all rounded-control bg-surface-muted p-3 text-caption">{{ $snapshot['source']['sha256'] ?? '' }}</code>
        </details>
    </section>

    @if (($compliance['total_count'] ?? 0) > 0)
        <section class="grid min-w-0 gap-4" aria-labelledby="report-compliance-title">
            <div class="grid gap-2">
                <h2 id="report-compliance-title" class="m-0 text-heading font-semibold">{{ __('reports.compliance_results') }}</h2>
                <p class="m-0 text-small text-ink-muted">{{ __('reports.compliance_results_notice') }}</p>
                <p class="m-0 text-small">{{ __('reports.compliance_result_counts', ['total' => $compliance['total_count'], 'included' => $compliance['included_count'], 'omitted' => $compliance['omitted_count']]) }}</p>
            </div>
            @foreach (($compliance['results'] ?? []) as $result)
                @php($resultSummary = $result['summary'] ?? [])
                <article class="grid min-w-0 gap-4 rounded-card border border-line bg-surface p-5">
                    <header class="grid gap-1">
                        <h3 class="m-0 break-words text-body font-semibold">{{ $result['rule_set']['name'] ?? __('reports.compliance_results') }}</h3>
                        <p class="m-0 text-caption text-ink-muted">{{ __('reports.compliance_profile_version', ['version' => $result['rule_set']['version'] ?? 1]) }} · {{ __('reports.compliance_theme') }} {{ $result['rule_set']['theme_key'] ?? '' }}</p>
                        <p class="m-0 text-caption text-ink-subtle">{{ __('reports.generated_at') }} {{ $result['generated_at'] ?? '' }} · {{ __('reports.compliance_source') }} {{ __('compliance.sources.'.($result['source_type'] ?? 'imported_tokens')) }}</p>
                    </header>
                    <dl class="grid grid-cols-2 gap-3 tablet:grid-cols-4">
                        <div class="grid gap-1 rounded-control border border-line p-3"><dt class="text-caption text-ink-muted">{{ __('compliance.checked') }}</dt><dd class="m-0 text-body font-semibold tabular-nums">{{ $resultSummary['checked'] ?? 0 }}</dd></div>
                        <div class="grid gap-1 rounded-control border border-line p-3"><dt class="text-caption text-ink-muted">{{ __('compliance.passed') }}</dt><dd class="m-0 text-body font-semibold tabular-nums">{{ $resultSummary['passed'] ?? 0 }}</dd></div>
                        <div class="grid gap-1 rounded-control border border-line p-3"><dt class="text-caption text-ink-muted">{{ __('compliance.issue_count') }}</dt><dd class="m-0 text-body font-semibold tabular-nums">{{ $resultSummary['issue_count'] ?? 0 }}</dd></div>
                        <div class="grid gap-1 rounded-control border border-line p-3"><dt class="text-caption text-ink-muted">{{ __('compliance.compliance_percent') }}</dt><dd class="m-0 text-body font-semibold tabular-nums">{{ is_numeric($resultSummary['compliance_percent'] ?? null) ? number_format((float) $resultSummary['compliance_percent'], 2).'%' : __('compliance.not_scored') }}</dd></div>
                    </dl>
                    <details class="min-w-0">
                        <summary class="cursor-pointer text-small font-semibold">{{ __('reports.compliance_hashes') }}</summary>
                        <dl class="mt-2 grid gap-2">
                            <div class="grid gap-1"><dt class="text-caption text-ink-muted">{{ __('reports.compliance_baseline_hash') }}</dt><dd class="m-0 break-all font-mono text-caption">{{ $result['baseline_hash'] ?? '' }}</dd></div>
                            <div class="grid gap-1"><dt class="text-caption text-ink-muted">{{ __('reports.compliance_actual_hash') }}</dt><dd class="m-0 break-all font-mono text-caption">{{ $result['actual_hash'] ?? '' }}</dd></div>
                        </dl>
                    </details>
                    @if (($resultSummary['issue_count'] ?? 0) === 0)
                        <p class="m-0 text-small">{{ __('reports.compliance_no_findings') }}</p>
                    @else
                        <div class="grid min-w-0 gap-2">
                            <h4 class="m-0 text-small font-semibold">{{ __('compliance.findings') }}</h4>
                            <div class="overflow-x-auto">
                                <table class="w-full border-collapse text-start text-small">
                                    <thead><tr class="border-b border-line text-ink-muted"><th class="p-2 font-semibold">{{ __('reports.compliance_finding_key') }}</th><th class="p-2 font-semibold">{{ __('reports.compliance_finding_issue') }}</th><th class="p-2 font-semibold">{{ __('reports.compliance_finding_severity') }}</th><th class="p-2 font-semibold">{{ __('compliance.distance') }}</th><th class="p-2 font-semibold">{{ __('compliance.tolerance') }}</th></tr></thead>
                                    <tbody>
                                        @foreach (($result['findings'] ?? []) as $finding)
                                            <tr class="border-b border-line last:border-0"><th scope="row" class="break-all p-2 text-start font-mono font-medium">{{ $finding['key'] ?? '' }}</th><td class="p-2">{{ __('compliance.issues.'.($finding['issue'] ?? 'mismatch')) }}</td><td class="p-2">{{ __('compliance.severities.'.($finding['severity'] ?? 'medium')) }}</td><td class="p-2 tabular-nums">{{ $finding['distance'] ?? '—' }}</td><td class="p-2 tabular-nums">{{ $finding['tolerance'] ?? '—' }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if (($result['omitted_findings_count'] ?? 0) > 0)
                                <p class="m-0 text-caption text-ink-muted">{{ __('reports.compliance_findings_omitted', ['count' => $result['omitted_findings_count']]) }}</p>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    <section class="grid min-w-0 gap-4" aria-labelledby="report-theme-details-title">
        <h2 id="report-theme-details-title" class="m-0 text-heading font-semibold">{{ __('reports.theme_details') }}</h2>
        @foreach ($themes as $themeKey => $theme)
            <article class="grid min-w-0 gap-4 rounded-card border border-line bg-surface p-5">
                <div>
                    <h3 class="m-0 break-words text-body font-semibold">{{ $theme['name'] ?? $themeKey }}</h3>
                    <p class="m-0 text-caption text-ink-muted" dir="auto">{{ $themeKey }} · {{ $theme['mode'] ?? '' }}</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-start text-small">
                        <thead><tr class="border-b border-line text-ink-muted"><th class="p-2 font-semibold">{{ __('reports.token_key') }}</th><th class="p-2 font-semibold">{{ __('reports.category') }}</th><th class="p-2 font-semibold">{{ __('reports.value') }}</th></tr></thead>
                        <tbody>
                            @foreach (($theme['tokens'] ?? []) as $tokenKey => $token)
                                <tr class="border-b border-line last:border-0"><th scope="row" class="break-all p-2 text-start font-medium">{{ $tokenKey }}</th><td class="p-2">{{ $token['category'] ?? '' }}</td><td class="max-w-72 break-all p-2 font-mono text-caption" dir="auto">{{ $token['value'] ?? '' }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @endforeach
    </section>

    <section class="grid min-w-0 gap-4" aria-labelledby="report-component-details-title">
        <h2 id="report-component-details-title" class="m-0 text-heading font-semibold">{{ __('reports.component_details') }}</h2>
        @foreach ($components as $component)
            <article class="grid min-w-0 gap-2 rounded-card border border-line bg-surface p-5">
                <h3 class="m-0 break-words text-body font-semibold">{{ $component['name'] ?? $component['key'] ?? __('reports.component') }}</h3>
                @if (! empty($component['description']))<p class="m-0 break-words text-small text-ink-muted">{{ $component['description'] }}</p>@endif
                <dl class="grid gap-2 tablet:grid-cols-2">
                    @foreach (($component['configuration'] ?? []) as $field => $tokenKey)
                        <div class="grid min-w-0 gap-1 rounded-control border border-line p-3"><dt class="text-caption text-ink-muted">{{ __('reports.configuration') }} · {{ str($field)->replace('_', ' ') }}</dt><dd class="m-0 break-all font-mono text-small" dir="auto">{{ $tokenKey }}</dd></div>
                    @endforeach
                </dl>
            </article>
        @endforeach
    </section>
</div>
