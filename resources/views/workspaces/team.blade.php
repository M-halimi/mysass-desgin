<x-layouts::app title="Workspace members">
    <div class="grid gap-7">
        <header class="app-page-header workspace-page-header">
            <div>
                <p class="app-section-label">WORKSPACE / ACCESS</p>
                <h1 class="app-page-title mt-2">Members</h1>
                <p class="app-page-intro">Manage membership and roles for {{ $workspace->name }}.</p>
            </div>
            <a class="ui-button ui-button--secondary ui-button--sm" href="{{ route('dashboard') }}">Back to workspace</a>
        </header>

        @if (session('status'))
            <x-ui.alert tone="success" role="status">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('invitation_url'))
            <section class="grid gap-2 rounded-card border border-accent/40 bg-surface p-5" aria-labelledby="invite-link-title">
                <h2 id="invite-link-title" class="m-0 text-heading font-semibold">Copy this invitation link now</h2>
                <p class="m-0 text-small text-ink-muted">It expires in seven days and is shown only once. Share it only with the invited email address.</p>
                <input class="ui-field" type="text" readonly value="{{ session('invitation_url') }}" aria-label="One-time invitation link">
            </section>
        @endif

        @can('manageMembers', $workspace)
            <section class="grid gap-4 rounded-card border border-line bg-surface p-5 tablet:p-6" aria-labelledby="invite-member-title">
                <div>
                    <p class="app-section-label">INVITATIONS</p>
                    <h2 id="invite-member-title" class="m-0 text-heading font-semibold">Invite a member</h2>
                    <p class="mb-0 mt-1 text-small text-ink-muted">The invite link is a bearer credential. Share it with the invited person only.</p>
                </div>
                <form method="POST" action="{{ route('team.invitations.store') }}" class="grid gap-4 tablet:grid-cols-[1fr_12rem_auto] tablet:items-end">
                    @csrf
                    <x-ui.input name="email" type="email" label="Email address" value="{{ old('email') }}" required maxlength="254" autocomplete="email" :error="$errors->first('email')" />
                    <div class="grid gap-2">
                        <label class="ui-label" for="invite-role">Role</label>
                        <select class="ui-field" name="role" id="invite-role" required>
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        @error('role') <p class="ui-help" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button class="ui-button ui-button--primary ui-button--md" type="submit">Create invite</button>
                </form>
            </section>
        @endcan

        <section class="grid gap-3" aria-labelledby="members-list-title">
            <div>
                <p class="app-section-label">CURRENT ACCESS</p>
                <h2 id="members-list-title" class="m-0 text-heading font-semibold">Workspace members</h2>
            </div>
            <div class="overflow-x-auto rounded-card border border-line bg-surface">
                <table class="w-full min-w-[38rem] border-collapse text-start">
                    <thead class="border-b border-line bg-surface-muted text-small text-ink-muted">
                        <tr><th class="p-3 font-medium">Member</th><th class="p-3 font-medium">Role</th><th class="p-3 font-medium">Joined</th><th class="p-3 text-end font-medium">Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($memberships as $membership)
                            <tr class="border-b border-line last:border-0">
                                <td class="p-3">
                                    <p class="m-0 text-small font-medium">{{ $membership->user->name }}</p>
                                    <p class="m-0 mt-0.5 text-caption text-ink-muted">{{ $membership->user->email }}</p>
                                </td>
                                <td class="p-3 text-small">{{ $membership->role->label() }}</td>
                                <td class="p-3 text-small text-ink-muted">{{ $membership->joined_at->toDateString() }}</td>
                                <td class="p-3">
                                    <div class="flex justify-end gap-2">
                                        @if ($membership->role !== \App\Enums\WorkspaceRole::Owner && $roles)
                                            @can('changeMemberRole', [$workspace, $roles[0]])
                                                <form method="POST" action="{{ route('team.members.update', $membership) }}" class="flex items-center gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select class="ui-field min-w-36" name="role" aria-label="Role for {{ $membership->user->name }}">
                                                        @foreach ($roles as $role)
                                                            <option value="{{ $role->value }}" @selected($membership->role === $role)>{{ $role->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button class="ui-button ui-button--secondary ui-button--sm" type="submit">Save</button>
                                                </form>
                                            @endcan
                                        @endif
                                        @if ($membership->role !== \App\Enums\WorkspaceRole::Owner)
                                            @can('removeMember', [$workspace, $membership->role])
                                                <form method="POST" action="{{ route('team.members.destroy', $membership) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="ui-button ui-button--quiet ui-button--sm" type="submit">Remove</button>
                                                </form>
                                            @endcan
                                            @can('transferOwnership', $workspace)
                                                <form method="POST" action="{{ route('team.members.transfer-ownership', $membership) }}">
                                                    @csrf
                                                    <button class="ui-button ui-button--quiet ui-button--sm" type="submit">Transfer ownership</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if ($invitations->isNotEmpty())
            <section class="grid gap-3" aria-labelledby="pending-invites-title">
                <div>
                    <p class="app-section-label">PENDING</p>
                    <h2 id="pending-invites-title" class="m-0 text-heading font-semibold">Open invitations</h2>
                </div>
                @foreach ($invitations as $invitation)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-surface p-4">
                        <div><p class="m-0 text-small font-medium">{{ $invitation->email }}</p><p class="m-0 mt-1 text-caption text-ink-muted">{{ $invitation->role->label() }} · expires {{ $invitation->expires_at->toDateString() }}</p></div>
                        @can('manageMembers', $workspace)
                            <form method="POST" action="{{ route('team.invitations.destroy', $invitation) }}">
                                @csrf
                                @method('DELETE')
                                <button class="ui-button ui-button--quiet ui-button--sm" type="submit">Revoke</button>
                            </form>
                        @endcan
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</x-layouts::app>
