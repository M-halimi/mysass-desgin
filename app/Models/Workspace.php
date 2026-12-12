<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'created_by_user_id',
    ];

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_memberships')
            ->withPivot(['id', 'role', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<WorkspaceMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(WorkspaceMembership::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<WorkspaceInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(WorkspaceInvitation::class);
    }

    /**
     * @return HasMany<WorkspaceActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(WorkspaceActivity::class);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<DesignSystem, $this>
     */
    public function designSystems(): HasMany
    {
        return $this->hasMany(DesignSystem::class);
    }

    /**
     * @return HasMany<DesignSystemReport, $this>
     */
    public function designSystemReports(): HasMany
    {
        return $this->hasMany(DesignSystemReport::class);
    }

    /** @return HasMany<ComplianceRuleSet, $this> */
    public function complianceRuleSets(): HasMany
    {
        return $this->hasMany(ComplianceRuleSet::class);
    }

    /** @return HasMany<ComplianceComparison, $this> */
    public function complianceComparisons(): HasMany
    {
        return $this->hasMany(ComplianceComparison::class);
    }

    /** @return HasMany<BillingOrder, $this> */
    public function billingOrders(): HasMany
    {
        return $this->hasMany(BillingOrder::class);
    }

    /** @return HasMany<WorkspaceSubscription, $this> */
    public function billingSubscriptions(): HasMany
    {
        return $this->hasMany(WorkspaceSubscription::class);
    }

    /** @return HasMany<WorkspaceEntitlement, $this> */
    public function billingEntitlements(): HasMany
    {
        return $this->hasMany(WorkspaceEntitlement::class);
    }

    /** @return HasOne<WorkspaceCreditAccount, $this> */
    public function creditAccount(): HasOne
    {
        return $this->hasOne(WorkspaceCreditAccount::class);
    }

    /** @return HasMany<WorkspaceCreditTransaction, $this> */
    public function creditTransactions(): HasMany
    {
        return $this->hasMany(WorkspaceCreditTransaction::class);
    }

    public function roleFor(User $user): ?WorkspaceRole
    {
        $role = $this->memberships()
            ->where('user_id', $user->getKey())
            ->value('role');

        if ($role instanceof WorkspaceRole) {
            return $role;
        }

        return $role ? WorkspaceRole::from($role) : null;
    }
}
