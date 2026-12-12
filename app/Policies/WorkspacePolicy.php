<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $workspace->memberships()->where('user_id', $user->getKey())->exists();
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $workspace->roleFor($user)?->canManageMembers() ?? false;
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return $workspace->roleFor($user) === WorkspaceRole::Owner;
    }

    public function manageMembers(User $user, Workspace $workspace): bool
    {
        return $workspace->roleFor($user)?->canManageMembers() ?? false;
    }

    public function transferOwnership(User $user, Workspace $workspace): bool
    {
        return $workspace->roleFor($user) === WorkspaceRole::Owner;
    }

    public function changeMemberRole(User $user, Workspace $workspace, WorkspaceRole $targetRole): bool
    {
        $actorRole = $workspace->roleFor($user);

        return $actorRole !== null
            && in_array($targetRole, WorkspaceRole::assignableBy($actorRole), true);
    }

    public function removeMember(User $user, Workspace $workspace, WorkspaceRole $targetRole): bool
    {
        $actorRole = $workspace->roleFor($user);

        return $actorRole !== null
            && $targetRole !== WorkspaceRole::Owner
            && in_array($targetRole, WorkspaceRole::assignableBy($actorRole), true);
    }
}
