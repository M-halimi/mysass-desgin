@if (($report->snapshot['scope']['compliance_assessment'] ?? 'not_performed') === 'saved_local_comparison_results_included')
    {{ __('reports.scope_notice_with_compliance', ['count' => $report->snapshot['compliance']['total_count'] ?? 0]) }}
@else
    {{ __('reports.scope_notice') }}
@endif
