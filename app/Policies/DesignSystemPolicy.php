<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\DesignSystem;
use App\Models\User;
use App\Models\Workspace;

class DesignSystemPolicy
{
    public function viewAny(User $user, Workspace $workspace): bool
    {
        return $workspace->memberships()->where('user_id', $user->getKey())->exists();
    }

    public function view(User $user, DesignSystem $designSystem): bool
    {
        return $designSystem->workspace->memberships()->where('user_id', $user->getKey())->exists();
    }

    public function create(User $user, Workspace $workspace): bool
    {
        return $this->roleCanEdit($workspace->roleFor($user));
    }

    public function update(User $user, DesignSystem $designSystem): bool
    {
        return $this->roleCanEdit($designSystem->workspace->roleFor($user));
    }

    public function delete(User $user, DesignSystem $designSystem): bool
    {
        return in_array(
            $designSystem->workspace->roleFor($user),
            [WorkspaceRole::Owner, WorkspaceRole::Administrator],
            true,
        );
    }

    public function export(User $user, DesignSystem $designSystem): bool
    {
        return $this->roleCanEdit($designSystem->workspace->roleFor($user));
    }

    private function roleCanEdit(?WorkspaceRole $role): bool
    {
        return in_array(
            $role,
            [WorkspaceRole::Owner, WorkspaceRole::Administrator, WorkspaceRole::Designer, WorkspaceRole::Developer],
            true,
        );
    }
}
