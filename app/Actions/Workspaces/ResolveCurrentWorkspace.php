<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;

class ResolveCurrentWorkspace
{
    public function handle(User $user): Workspace
    {
        $membership = $user->memberships()
            ->with('workspace')
            ->where('workspace_id', $user->current_workspace_id)
            ->first();

        if ($membership) {
            return $membership->workspace;
        }

        return app(CreatePersonalWorkspace::class)->handle($user);
    }
}
