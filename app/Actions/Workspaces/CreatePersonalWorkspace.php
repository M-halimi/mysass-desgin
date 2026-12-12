<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\BillingManager;
use Illuminate\Support\Facades\DB;

class CreatePersonalWorkspace
{
    public function handle(User $user): Workspace
    {
        return DB::transaction(function () use ($user): Workspace {
            $membership = $user->memberships()->with('workspace')->oldest('id')->first();

            if ($membership) {
                if ((int) $user->current_workspace_id !== (int) $membership->workspace_id) {
                    $user->forceFill(['current_workspace_id' => $membership->workspace_id])->save();
                }

                return $membership->workspace;
            }

            $workspace = Workspace::create([
                'name' => str($user->name)->limit(110)->append("'s workspace")->toString(),
                'slug' => 'personal-'.$user->getKey(),
                'created_by_user_id' => $user->getKey(),
            ]);

            $workspace->memberships()->create([
                'user_id' => $user->getKey(),
                'role' => WorkspaceRole::Owner,
                'joined_at' => now(),
            ]);

            $user->forceFill(['current_workspace_id' => $workspace->getKey()])->save();

            $workspace->activities()->create([
                'actor_user_id' => $user->getKey(),
                'event' => 'workspace.created',
                'subject_type' => Workspace::class,
                'subject_id' => $workspace->getKey(),
                'created_at' => now(),
            ]);

            app(BillingManager::class)->assignDefaultFreePlan($workspace, $user);

            return $workspace;
        });
    }
}
