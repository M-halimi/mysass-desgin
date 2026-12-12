<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Models\DesignSystemVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PublishDesignSystem
{
    public function __construct(private readonly DesignSystemSnapshot $snapshot) {}

    public function handle(
        User $user,
        DesignSystem $designSystem,
        int $expectedLockVersion,
        ?string $name = null,
        ?string $notes = null,
    ): DesignSystemVersion {
        return DB::transaction(function () use ($user, $designSystem, $expectedLockVersion, $name, $notes): DesignSystemVersion {
            $system = DesignSystem::query()
                ->where('workspace_id', $designSystem->workspace_id)
                ->where('id', $designSystem->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($system->lock_version === $expectedLockVersion, 409, 'Save your latest changes before publishing a snapshot.');

            $system->load(['themes.tokens', 'components']);
            $versionNumber = ((int) $system->versions()->max('version')) + 1;
            $version = $system->versions()->create([
                'workspace_id' => $system->workspace_id,
                'created_by_user_id' => $user->getKey(),
                'version' => $versionNumber,
                'name' => $name ?: 'Published version '.$versionNumber,
                'notes' => $notes,
                'status' => 'published',
                'published_at' => now(),
                'snapshot' => $this->snapshot->capture($system),
                'created_at' => now(),
            ]);
            $system->forceFill([
                'revision' => $versionNumber,
                'lock_version' => $system->lock_version + 1,
                'status' => 'published',
            ])->save();
            $system->workspace->activities()->create([
                'actor_user_id' => $user->getKey(),
                'event' => 'design_system.published',
                'subject_type' => DesignSystem::class,
                'subject_id' => $system->getKey(),
                'created_at' => now(),
            ]);

            return $version;
        });
    }
}
