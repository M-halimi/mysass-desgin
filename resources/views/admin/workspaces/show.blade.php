<x-layouts::app.sidebar :title="__('admin.workspace_details')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.workspaces') }}</p><h1 class="app-page-title mt-2">{{ $workspace->name }}</h1><p class="app-page-intro">{{ $workspace->slug }} · {{ $workspace->creator?->name ?? __('admin.deleted_context') }}</p></div><a class="ui-button ui-button--secondary ui-button--md" href="{{ route('admin.workspaces.index') }}">{{ __('admin.back_to_workspaces') }}</a></header>
        <section class="platform-admin-stats platform-admin-stats--compact">
            <article class="platform-admin-stat"><p>{{ __('admin.members') }}</p><strong>{{ number_format($workspace->memberships_count) }}</strong></article>
            <article class="platform-admin-stat"><p>{{ __('admin.projects') }}</p><strong>{{ number_format($workspace->projects_count) }}</strong></article>
            <article class="platform-admin-stat"><p>{{ __('admin.design_systems') }}</p><strong>{{ number_format($workspace->design_systems_count) }}</strong></article>
        </section>
        <section class="market-section"><div class="market-section-heading"><div><p class="app-section-label">{{ __('admin.members') }}</p><h2>{{ __('admin.workspace_members') }}</h2></div></div><div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('admin.user') }}</th><th>{{ __('admin.role') }}</th><th>{{ __('admin.joined') }}</th></tr></thead><tbody>
            @forelse ($workspace->memberships as $membership)
                <tr><td><a href="{{ route('admin.users.show', $membership->user) }}">{{ $membership->user->name }}</a><small>{{ $membership->user->email }}</small></td><td>{{ $membership->role->label() }}</td><td>{{ $membership->joined_at?->format('M j, Y') }}</td></tr>
            @empty
                <tr><td colspan="3">{{ __('admin.no_memberships') }}</td></tr>
            @endforelse
        </tbody></table></div></section>
        <section class="market-section"><div class="market-section-heading"><div><p class="app-section-label">{{ __('admin.projects') }}</p><h2>{{ __('admin.recent_projects') }}</h2></div></div><ul class="market-admin-activity-list">
            @forelse ($projects as $project)<li><span class="market-version-dot" aria-hidden="true"></span><div><strong>{{ $project->name }}</strong><p>{{ $project->creator?->name ?? __('admin.system_actor') }} · {{ __('admin.status') }}: {{ $project->status->value }}</p></div><time>{{ $project->created_at?->format('M j, Y') }}</time></li>@empty<li>{{ __('admin.no_projects') }}</li>@endforelse
        </ul></section>
        <section class="market-section"><div class="market-section-heading"><div><p class="app-section-label">{{ __('admin.design_systems') }}</p><h2>{{ __('admin.recent_design_systems') }}</h2></div></div><ul class="market-admin-activity-list">
            @forelse ($designSystems as $system)<li><span class="market-version-dot" aria-hidden="true"></span><div><strong>{{ $system->name }}</strong><p>{{ $system->creator?->name ?? __('admin.system_actor') }} · {{ __('admin.status') }}: {{ $system->status }}</p></div><time>{{ $system->created_at?->format('M j, Y') }}</time></li>@empty<li>{{ __('admin.no_design_systems') }}</li>@endforelse
        </ul></section>
    </div>
</x-layouts::app.sidebar>
