<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\BillingManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateWorkspace
{
    public function handle(User $user, string $name): Workspace
    {
        return DB::transaction(function () use ($user, $name): Workspace {
            $workspace = Workspace::create([
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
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
