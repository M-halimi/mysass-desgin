<x-layouts::app.sidebar :title="__('admin.permissions')">
    <div class="platform-admin market-page">
        <header class="market-header"><div><p class="app-section-label">FORMIQ / {{ __('admin.navigation') }}</p><h1 class="app-page-title mt-2">{{ __('admin.permissions') }}</h1><p class="app-page-intro">{{ __('admin.permissions_intro') }}</p></div></header>
        @if (session('status'))<x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>@endif
        @if ($errors->any())<x-ui.alert tone="danger" title="{{ __('admin.review_errors') }}"><ul class="mb-0 ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-ui.alert>@endif
        <form class="market-filters" method="GET" action="{{ route('admin.permissions.index') }}">
            <label class="market-search"><span class="sr-only">{{ __('admin.search') }}</span><x-ui.icon name="search" size="17" /><input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="{{ __('admin.permission_search_placeholder') }}"></label>
            <label><span class="sr-only">{{ __('admin.role') }}</span><select name="role"><option value="">{{ __('admin.all_roles') }}</option>@foreach (\App\Enums\WorkspaceRole::cases() as $role)<option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>@endforeach</select></label>
            <button class="ui-button ui-button--secondary ui-button--md" type="submit">{{ __('admin.filter') }}</button>
        </form>
        <form class="platform-admin-bulk" id="admin-permission-bulk-form" method="POST" action="{{ route('admin.permissions.members.bulk') }}">
            @csrf
            <label><span>{{ __('admin.bulk_role') }}</span><select name="role"><option value="">{{ __('admin.choose_role') }}</option>@foreach ($editableRoles as $role)<option value="{{ $role->value }}">{{ $role->label() }}</option>@endforeach</select></label>
            <button class="ui-button ui-button--secondary ui-button--sm" type="submit" name="action" value="change_role" onclick="return confirm('{{ __('admin.confirm_bulk_action') }}')">{{ __('admin.change_selected_roles') }}</button>
            <button class="ui-button ui-button--quiet ui-button--sm" type="submit" name="action" value="remove" onclick="return confirm('{{ __('admin.confirm_bulk_remove') }}')">{{ __('admin.remove_selected_memberships') }}</button>
            <span class="market-admin-help">{{ __('admin.bulk_limit') }}</span>
        </form>
        <section class="market-section"><div class="platform-admin-table-wrap"><table class="platform-admin-table"><thead><tr><th>{{ __('admin.select') }}</th><th>{{ __('admin.user') }}</th><th>{{ __('admin.workspace') }}</th><th>{{ __('admin.role') }}</th><th>{{ __('admin.joined') }}</th><th>{{ __('admin.actions') }}</th></tr></thead><tbody>
            @forelse ($memberships as $membership)
                <tr>
                    <td><input type="checkbox" name="membership_ids[]" value="{{ $membership->getKey() }}" form="admin-permission-bulk-form" aria-label="{{ __('admin.select_membership', ['name' => $membership->user->name, 'workspace' => $membership->workspace->name]) }}"></td>
                    <td><a href="{{ route('admin.users.show', $membership->user) }}">{{ $membership->user->name }}</a><small>{{ $membership->user->email }}</small></td>
                    <td><a href="{{ route('admin.workspaces.show', $membership->workspace) }}">{{ $membership->workspace->name }}</a><small>{{ $membership->workspace->slug }}</small></td>
                    <td>
                        @if ($membership->role === \App\Enums\WorkspaceRole::Owner)
                            <span class="market-admin-status market-admin-status--published">{{ $membership->role->label() }}</span>
                        @else
                            <form class="platform-admin-role-form" method="POST" action="{{ route('admin.permissions.members.update', $membership) }}">@csrf @method('PATCH')<label><span class="sr-only">{{ __('admin.role_for', ['name' => $membership->user->name]) }}</span><select name="role">@foreach ($editableRoles as $role)<option value="{{ $role->value }}" @selected($membership->role === $role)>{{ $role->label() }}</option>@endforeach</select></label><button class="ui-button ui-button--secondary ui-button--sm" type="submit">{{ __('admin.save_role') }}</button></form>
                        @endif
                    </td>
                    <td>{{ $membership->joined_at?->format('M j, Y') }}</td>
                    <td>@if ($membership->role !== \App\Enums\WorkspaceRole::Owner)<form method="POST" action="{{ route('admin.permissions.members.destroy', $membership) }}" onsubmit="return confirm('{{ __('admin.confirm_remove_membership') }}')">@csrf @method('DELETE')<button class="ui-button ui-button--quiet ui-button--sm" type="submit">{{ __('admin.remove_membership') }}</button></form>@else<span class="text-caption text-ink-subtle">{{ __('admin.owner_protected') }}</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ __('admin.no_memberships') }}</td></tr>
            @endforelse
        </tbody></table></div>{{ $memberships->links() }}</section>
        <p class="market-admin-help">{{ __('admin.owner_transfer_notice') }}</p>
    </div>
</x-layouts::app.sidebar>
