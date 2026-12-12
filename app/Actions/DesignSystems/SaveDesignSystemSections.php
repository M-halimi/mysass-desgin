<?php

namespace App\Actions\DesignSystems;

use App\Models\DesignSystem;
use App\Support\DesignSystems\SectionRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveDesignSystemSections
{
    public function __construct(private readonly SectionRegistry $sections) {}

    /**
     * @param  array<mixed>  $sections
     */
    public function handle(DesignSystem $designSystem, array $sections, int $lockVersion): ?DesignSystem
    {
        Gate::authorize('update', $designSystem);
        $validatedSections = $this->sections->validate($sections);

        return DB::transaction(function () use ($designSystem, $validatedSections, $lockVersion): ?DesignSystem {
            $system = DesignSystem::query()
                ->where('workspace_id', $designSystem->workspace_id)
                ->whereKey($designSystem->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($system->lock_version !== $lockVersion) {
                return null;
            }

            $system->update([
                'sections' => $validatedSections,
                'lock_version' => $system->lock_version + 1,
                'status' => 'draft',
            ]);

            return $system->refresh();
        });
    }
}
