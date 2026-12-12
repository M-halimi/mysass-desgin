<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteDesignSystem
{
    public function handle(User $user, DesignSystem $designSystem): void
    {
        DB::transaction(function () use ($user, $designSystem): void {
            $system = DesignSystem::query()
                ->where('workspace_id', $designSystem->workspace_id)
                ->where('id', $designSystem->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $system->delete();
            $system->workspace->activities()->create([
                'actor_user_id' => $user->getKey(),
                'event' => 'design_system.deleted',
                'subject_type' => DesignSystem::class,
                'subject_id' => $system->getKey(),
                'created_at' => now(),
            ]);
        });
    }
}
