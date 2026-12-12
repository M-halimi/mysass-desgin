<?php

namespace App\Policies;

use App\Models\DesignSystemReport;
use App\Models\User;
use App\Models\Workspace;

class DesignSystemReportPolicy
{
    public function viewAny(User $user, Workspace $workspace): bool
    {
        return $workspace->memberships()->where('user_id', $user->getKey())->exists();
    }

    public function view(User $user, DesignSystemReport $report): bool
    {
        return $report->workspace->memberships()->where('user_id', $user->getKey())->exists();
    }
}
