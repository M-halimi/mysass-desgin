<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingPlan extends Model
{
    protected $fillable = [
        'key', 'name', 'description', 'billing_interval', 'price_minor', 'currency', 'credits', 'is_active', 'is_default', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'credits' => 'integer',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<BillingPlanEntitlement, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(BillingPlanEntitlement::class);
    }

    /** @return HasMany<BillingOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(BillingOrder::class);
    }

    /** @return HasMany<WorkspaceSubscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(WorkspaceSubscription::class);
    }
}
