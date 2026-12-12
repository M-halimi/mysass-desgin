<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceActivity;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcceptWorkspaceInvitation
{
    public function handle(User $user, string $token): Workspace
    {
        return DB::transaction(function () use ($user, $token): Workspace {
            $invitation = WorkspaceInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($invitation->accepted_at || $invitation->expires_at->isPast(), 410);
            abort_unless(hash_equals(Str::lower($invitation->email), Str::lower($user->email)), 403);

            $membership = WorkspaceMembership::query()->firstOrCreate(
                [
                    'workspace_id' => $invitation->workspace_id,
                    'user_id' => $user->getKey(),
                ],
                [
                    'role' => $invitation->role,
                    'joined_at' => now(),
                ],
            );

            $invitation->forceFill(['accepted_at' => now()])->save();
            $user->forceFill(['current_workspace_id' => $invitation->workspace_id])->save();

            WorkspaceActivity::create([
                'workspace_id' => $invitation->workspace_id,
                'actor_user_id' => $user->getKey(),
                'event' => 'workspace.invitation.accepted',
                'subject_type' => WorkspaceMembership::class,
                'subject_id' => $membership->getKey(),
                'created_at' => now(),
            ]);

            return $invitation->workspace;
        });
    }
}
