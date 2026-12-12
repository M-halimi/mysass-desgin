<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateWorkspaceInvitation
{
    /**
     * @return array{invitation: WorkspaceInvitation, token: string}
     */
    public function handle(User $actor, Workspace $workspace, string $email, WorkspaceRole $role): array
    {
        Gate::authorize('manageMembers', $workspace);
        Gate::authorize('changeMemberRole', [$workspace, $role]);

        $email = Str::lower(trim($email));

        if ($workspace->members()
            ->whereRaw('LOWER(users.email) = ?', [$email])
            ->exists()) {
            throw ValidationException::withMessages([
                'email' => 'This person is already a member of the workspace.',
            ]);
        }

        if ($workspace->invitations()
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An invitation is already pending for this email address.',
            ]);
        }

        $token = Str::random(64);

        $invitation = DB::transaction(function () use ($actor, $workspace, $email, $role, $token): WorkspaceInvitation {
            $invitation = $workspace->invitations()->create([
                'invited_by_user_id' => $actor->getKey(),
                'email' => $email,
                'role' => $role,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(7),
            ]);

            $workspace->activities()->create([
                'actor_user_id' => $actor->getKey(),
                'event' => 'workspace.invitation.created',
                'subject_type' => WorkspaceInvitation::class,
                'subject_id' => $invitation->getKey(),
                'created_at' => now(),
            ]);

            return $invitation;
        });

        return ['invitation' => $invitation, 'token' => $token];
    }
}
