<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $workspace_id
 * @property int|null $billing_plan_id
 * @property int|null $created_by_user_id
 * @property array<string, mixed> $plan_snapshot
 * @property string $status
 * @property \DateTimeInterface|null $starts_at
 * @property \DateTimeInterface|null $current_period_start
 * @property \DateTimeInterface|null $current_period_end
 * @property \DateTimeInterface|null $cancelled_at
 */
class WorkspaceSubscription extends Model
{
    protected $fillable = [
        'workspace_id', 'billing_plan_id', 'created_by_user_id', 'plan_snapshot', 'status',
        'starts_at', 'current_period_start', 'current_period_end', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'workspace_id' => 'integer',
            'billing_plan_id' => 'integer',
            'created_by_user_id' => 'integer',
            'plan_snapshot' => 'array',
            'starts_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<BillingPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(BillingPlan::class, 'billing_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return HasMany<BillingOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(BillingOrder::class, 'workspace_subscription_id');
    }
}
