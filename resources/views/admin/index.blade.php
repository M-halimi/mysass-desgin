<x-layouts::app.sidebar :title="__('admin.overview')">
    <div class="platform-admin market-page">
        <header class="market-header">
            <div>
                <p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p>
                <h1 class="app-page-title mt-2">{{ __('admin.overview') }}</h1>
                <p class="app-page-intro">{{ __('admin.overview_intro') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('admin.activity') }}"><x-ui.icon name="clock-3" size="16" /> {{ __('admin.view_activity') }}</a>
                <a class="ui-button ui-button--secondary ui-button--md" href="{{ route('admin.security-events.index') }}"><x-ui.icon name="shield-alert" size="16" /> {{ __('admin_security.nav') }}</a>
            </div>
        </header>

        <section class="platform-admin-stats" aria-label="{{ __('admin.platform_metrics') }}">
            @foreach ([
                ['users', 'users', 'admin.metrics.users'],
                ['verified_users', 'shield-check', 'admin.metrics.verified_users'],
                ['workspaces', 'layers', 'admin.metrics.workspaces'],
                ['projects', 'folder-kanban', 'admin.metrics.projects'],
                ['design_systems', 'layers-2', 'admin.metrics.design_systems'],
                ['marketplace_products', 'store', 'admin.metrics.products'],
                ['published_products', 'check-check', 'admin.metrics.published_products'],
                ['workspace_events', 'clock-3', 'admin.metrics.workspace_events'],
                ['marketplace_events', 'database', 'admin.metrics.marketplace_events'],
                ['platform_events', 'settings-2', 'admin.metrics.platform_events'],
                ['security_events', 'shield-alert', 'admin_security.metric'],
            ] as [$key, $icon, $label])
                <article class="platform-admin-stat">
                    <span class="platform-admin-stat-icon"><x-ui.icon :name="$icon" size="18" /></span>
                    <p>{{ __($label) }}</p>
                    <strong data-stat="{{ $key }}">{{ number_format($stats[$key]) }}</strong>
                </article>
            @endforeach
        </section>

        <section class="market-section" aria-labelledby="platform-admin-recent">
            <div class="market-section-heading">
                <div><p class="app-section-label">{{ __('admin.activity') }}</p><h2 id="platform-admin-recent">{{ __('admin.recent_activity') }}</h2></div>
                <a class="ui-button ui-button--quiet ui-button--sm" href="{{ route('admin.activity') }}">{{ __('admin.view_all_activity') }}</a>
            </div>
            <ol class="market-admin-activity-list">
                @forelse ($recentActivity as $event)
                    <li>
                        <span class="market-version-dot" aria-hidden="true"></span>
                        <div><strong>{{ str($event->event)->replace('.', ' ')->headline() }}</strong><p>{{ $event->actor_name ?: __('admin.system_actor') }} · {{ $event->context_name ?: __('admin.deleted_context') }} · {{ __('admin.sources.'.$event->source) }}</p></div>
                        <time datetime="{{ \Illuminate\Support\Carbon::parse($event->created_at)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('M j, Y H:i') }}</time>
                    </li>
                @empty
                    <li>{{ __('admin.no_activity') }}</li>
                @endforelse
            </ol>
        </section>
    </div>
</x-layouts::app.sidebar>
