<x-layouts::app.sidebar :title="__('admin.user_details')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.users') }}</p><h1 class="app-page-title mt-2">{{ $user->name }}</h1><p class="app-page-intro">{{ $user->email }}</p></div><a class="ui-button ui-button--secondary ui-button--md" href="{{ route('admin.users.index') }}">{{ __('admin.back_to_users') }}</a></header>
        <section class="platform-admin-stats platform-admin-stats--compact">
            <article class="platform-admin-stat"><p>{{ __('admin.verification') }}</p><strong class="platform-admin-text-stat">{{ $user->hasVerifiedEmail() ? __('admin.verification_states.verified') : __('admin.verification_states.unverified') }}</strong></article>
            <article class="platform-admin-stat"><p>{{ __('admin.current_workspace') }}</p><strong class="platform-admin-text-stat">{{ $user->currentWorkspace?->name ?? '—' }}</strong></article>
            <article class="platform-admin-stat"><p>{{ __('admin.created_projects') }}</p><strong>{{ number_format($createdProjects) }}</strong></article>
            <article class="platform-admin-stat"><p>{{ __('admin.created_design_systems') }}</p><strong>{{ number_format($createdDesignSystems) }}</strong></article>
        </section>
        <section class="market-section"><div class="market-section-heading"><div><p class="app-section-label">{{ __('admin.workspaces') }}</p><h2>{{ __('admin.memberships') }}</h2></div></div>
            <div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('admin.workspace') }}</th><th>{{ __('admin.slug') }}</th><th>{{ __('admin.role') }}</th><th>{{ __('admin.joined') }}</th></tr></thead><tbody>
                @forelse ($user->memberships as $membership)
                    <tr><td><a href="{{ route('admin.workspaces.show', $membership->workspace) }}">{{ $membership->workspace->name }}</a></td><td>{{ $membership->workspace->slug }}</td><td>{{ $membership->role->label() }}</td><td>{{ $membership->joined_at?->format('M j, Y') }}</td></tr>
                @empty
                    <tr><td colspan="4">{{ __('admin.no_memberships') }}</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
    </div>
</x-layouts::app.sidebar>
