<x-layouts::app.sidebar :title="__('admin.users')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p><h1 class="app-page-title mt-2">{{ __('admin.users') }}</h1><p class="app-page-intro">{{ __('admin.users_intro') }}</p></div></header>
        <form class="market-filters" method="GET" action="{{ route('admin.users.index') }}">
            <label class="market-search"><span class="sr-only">{{ __('admin.search') }}</span><x-ui.icon name="search" size="17" /><input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('admin.user_search_placeholder') }}"></label>
            <label><span class="sr-only">{{ __('admin.verification') }}</span><select name="verification"><option value="">{{ __('admin.all_users') }}</option>@foreach (['verified', 'unverified'] as $value)<option value="{{ $value }}" @selected(($filters['verification'] ?? '') === $value)>{{ __('admin.verification_states.'.$value) }}</option>@endforeach</select></label>
            <label><span class="sr-only">{{ __('admin.sort') }}</span><select name="sort">@foreach (['newest', 'name', 'workspaces'] as $value)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ __('admin.user_sorts.'.$value) }}</option>@endforeach</select></label>
            <button class="ui-button ui-button--secondary ui-button--md" type="submit">{{ __('admin.filter') }}</button>
        </form>
        <section class="market-section"><div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('admin.user') }}</th><th>{{ __('admin.verification') }}</th><th>{{ __('admin.current_workspace') }}</th><th>{{ __('admin.workspaces') }}</th><th>{{ __('admin.created') }}</th><th><span class="sr-only">{{ __('admin.details') }}</span></th></tr></thead><tbody>
            @forelse ($users as $user)
                <tr><td><a href="{{ route('admin.users.show', $user) }}"><strong>{{ $user->name }}</strong></a><small>{{ $user->email }}</small></td><td><span class="market-admin-status {{ $user->hasVerifiedEmail() ? 'market-admin-status--published' : 'market-admin-status--draft' }}">{{ $user->hasVerifiedEmail() ? __('admin.verification_states.verified') : __('admin.verification_states.unverified') }}</span></td><td>{{ $user->currentWorkspace?->name ?? '—' }}</td><td>{{ number_format($user->workspaces_count) }}</td><td>{{ $user->created_at?->format('M j, Y') }}</td><td><a class="ui-button ui-button--quiet ui-button--sm" href="{{ route('admin.users.show', $user) }}">{{ __('admin.view') }}</a></td></tr>
            @empty
                <tr><td colspan="6">{{ __('admin.no_users') }}</td></tr>
            @endforelse
        </tbody></table></div>{{ $users->links() }}</section>
    </div>
</x-layouts::app.sidebar>
