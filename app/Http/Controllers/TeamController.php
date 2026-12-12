<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\CreateWorkspaceInvitation;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('view', $workspace);

        return view('workspaces.team', [
            'workspace' => $workspace,
            'memberships' => $workspace->memberships()->with('user')->orderBy('created_at')->get(),
            'invitations' => $workspace->invitations()
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->latest()
                ->get(),
            'roles' => WorkspaceRole::assignableBy($workspace->roleFor($request->user()) ?? WorkspaceRole::ClientViewer),
            'actorRole' => $workspace->roleFor($request->user()),
        ]);
    }

    public function invite(
        Request $request,
        ResolveCurrentWorkspace $currentWorkspace,
        CreateWorkspaceInvitation $createInvitation,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('manageMembers', $workspace);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'role' => ['required', 'string', Rule::in(array_map(
                fn (WorkspaceRole $role): string => $role->value,
                WorkspaceRole::assignableBy($workspace->roleFor($request->user()) ?? WorkspaceRole::ClientViewer),
            ))],
        ]);

        $created = $createInvitation->handle(
            $request->user(),
            $workspace,
            $validated['email'],
            WorkspaceRole::from($validated['role']),
        );

        $request->session()->flash(
            'invitation_url',
            route('invitations.show', ['token' => $created['token']]),
        );

        return redirect()->route('team.index')->with('status', 'Invitation created. Copy the link now; it is shown only once.');
    }

    public function updateRole(
        Request $request,
        int $membership,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $membership = $workspace->memberships()->findOrFail($membership);
        $actorRole = $workspace->roleFor($request->user()) ?? WorkspaceRole::ClientViewer;

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(array_map(
                fn (WorkspaceRole $role): string => $role->value,
                WorkspaceRole::assignableBy($actorRole),
            ))],
        ]);
        $role = WorkspaceRole::from($validated['role']);

        Gate::authorize('changeMemberRole', [$workspace, $role]);
        abort_unless($membership->role !== WorkspaceRole::Owner, 403);

        $membership->forceFill(['role' => $role])->save();
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'workspace.membership.role_changed',
            'subject_type' => WorkspaceMembership::class,
            'subject_id' => $membership->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('team.index')->with('status', 'Member role updated.');
    }

    public function removeMember(
        Request $request,
        int $membership,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $membership = $workspace->memberships()->with('user')->findOrFail($membership);

        Gate::authorize('removeMember', [$workspace, $membership->role]);

        $memberUser = $membership->user;
        $membership->delete();

        if ((int) $memberUser->current_workspace_id === (int) $workspace->getKey()) {
            $memberUser->forceFill(['current_workspace_id' => null])->save();
        }

        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'workspace.membership.removed',
            'subject_type' => WorkspaceMembership::class,
            'subject_id' => $membership->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('team.index')->with('status', 'Member removed.');
    }

    public function transferOwnership(
        Request $request,
        int $membership,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('transferOwnership', $workspace);

        DB::transaction(function () use ($request, $workspace, $membership): void {
            $lockedWorkspace = Workspace::query()
                ->whereKey($workspace->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $currentOwner = $lockedWorkspace->memberships()
                ->where('user_id', $request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $newOwner = $lockedWorkspace->memberships()
                ->lockForUpdate()
                ->findOrFail($membership);

            abort_unless($currentOwner->role === WorkspaceRole::Owner, 403);
            abort_if($newOwner->role === WorkspaceRole::Owner, 422);

            $newOwner->forceFill(['role' => WorkspaceRole::Owner])->save();
            $currentOwner->forceFill(['role' => WorkspaceRole::Administrator])->save();

            $lockedWorkspace->activities()->create([
                'actor_user_id' => $request->user()->getKey(),
                'event' => 'workspace.ownership.transferred',
                'subject_type' => WorkspaceMembership::class,
                'subject_id' => $newOwner->getKey(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('team.index')->with('status', 'Workspace ownership transferred.');
    }

    public function revokeInvitation(
        Request $request,
        int $invitation,
        ResolveCurrentWorkspace $currentWorkspace,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('manageMembers', $workspace);

        $invitation = $workspace->invitations()
            ->whereNull('accepted_at')
            ->findOrFail($invitation);

        $invitation->delete();
        $workspace->activities()->create([
            'actor_user_id' => $request->user()->getKey(),
            'event' => 'workspace.invitation.revoked',
            'subject_type' => WorkspaceInvitation::class,
            'subject_id' => $invitation->getKey(),
            'created_at' => now(),
        ]);

        return redirect()->route('team.index')->with('status', 'Invitation revoked.');
    }
}
