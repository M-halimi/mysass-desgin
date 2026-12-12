<x-layouts::app.sidebar :title="__('admin.workspaces')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p><h1 class="app-page-title mt-2">{{ __('admin.workspaces') }}</h1><p class="app-page-intro">{{ __('admin.workspaces_intro') }}</p></div></header>
        <form class="market-filters" method="GET" action="{{ route('admin.workspaces.index') }}">
            <label class="market-search"><span class="sr-only">{{ __('admin.search') }}</span><x-ui.icon name="search" size="17" /><input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('admin.workspace_search_placeholder') }}"></label>
            <label><span class="sr-only">{{ __('admin.sort') }}</span><select name="sort">@foreach (['newest', 'name', 'members', 'projects'] as $value)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ __('admin.workspace_sorts.'.$value) }}</option>@endforeach</select></label>
            <button class="ui-button ui-button--secondary ui-button--md" type="submit">{{ __('admin.filter') }}</button>
        </form>
        <section class="market-section"><div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('admin.workspace') }}</th><th>{{ __('admin.creator') }}</th><th>{{ __('admin.members') }}</th><th>{{ __('admin.projects') }}</th><th>{{ __('admin.design_systems') }}</th><th>{{ __('admin.created') }}</th></tr></thead><tbody>
            @forelse ($workspaces as $workspace)
                <tr><td><a href="{{ route('admin.workspaces.show', $workspace) }}"><strong>{{ $workspace->name }}</strong></a><small>{{ $workspace->slug }}</small></td><td>{{ $workspace->creator?->name ?? '—' }}</td><td>{{ number_format($workspace->memberships_count) }}</td><td>{{ number_format($workspace->projects_count) }}</td><td>{{ number_format($workspace->design_systems_count) }}</td><td>{{ $workspace->created_at?->format('M j, Y') }}</td></tr>
            @empty
                <tr><td colspan="6">{{ __('admin.no_workspaces') }}</td></tr>
            @endforelse
        </tbody></table></div>{{ $workspaces->links() }}</section>
    </div>
</x-layouts::app.sidebar>
