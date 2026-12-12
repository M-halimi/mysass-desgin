<?php

namespace App\Actions\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteUserAccount
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $memberships = $user->memberships()->with('workspace')->lockForUpdate()->get();

            foreach ($memberships as $membership) {
                if ($membership->role === WorkspaceRole::Owner
                    && $membership->workspace->memberships()->count() > 1) {
                    throw ValidationException::withMessages([
                        'account' => 'Transfer ownership of each shared workspace before deleting your account.',
                    ]);
                }
            }

            foreach ($memberships as $membership) {
                if ($membership->role === WorkspaceRole::Owner) {
                    $membership->workspace->delete();

                    continue;
                }

                $membership->workspace->activities()->create([
                    'actor_user_id' => $user->getKey(),
                    'event' => 'workspace.member_account_removed',
                    'subject_type' => User::class,
                    'subject_id' => $user->getKey(),
                    'created_at' => now(),
                ]);
            }

            $user->delete();
        });
    }
}
