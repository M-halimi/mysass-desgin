<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;

class ProjectPolicy
{
    public function viewAny(User $user, Workspace $workspace): bool
    {
        return $workspace->memberships()->where('user_id', $user->getKey())->exists();
    }

    public function view(User $user, Project $project): bool
    {
        return $project->workspace->memberships()->where('user_id', $user->getKey())->exists();
    }

    public function create(User $user, Workspace $workspace): bool
    {
        return $this->roleCanEdit($workspace->roleFor($user));
    }

    public function update(User $user, Project $project): bool
    {
        return $this->roleCanEdit($project->workspace->roleFor($user));
    }

    public function delete(User $user, Project $project): bool
    {
        return in_array(
            $project->workspace->roleFor($user),
            [WorkspaceRole::Owner, WorkspaceRole::Administrator],
            true,
        );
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
