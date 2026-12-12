<?php

namespace App\Policies;

use App\Models\ComplianceComparison;
use App\Models\ComplianceRuleSet;
use App\Models\User;
use App\Models\Workspace;

class CompliancePolicy
{
    public function viewAny(User $user, Workspace $workspace): bool
    {
        return $workspace->memberships()->where('user_id', $user->getKey())->exists();
    }

    public function view(User $user, ComplianceComparison|ComplianceRuleSet $record): bool
    {
        return $record->workspace()->whereHas('memberships', fn ($query) => $query->where('user_id', $user->getKey()))->exists();
    }
}
