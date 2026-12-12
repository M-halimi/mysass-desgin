<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int|null $workspace_id
 * @property int|null $created_by_user_id
 * @property int|null $billing_plan_id
 * @property int|null $workspace_subscription_id
 * @property int|null $marketplace_product_id
 * @property int|null $marketplace_product_version_id
 * @property array<string, mixed> $snapshot
 */
class BillingOrder extends Model
{
    protected $fillable = [
        'workspace_id', 'created_by_user_id', 'billing_plan_id', 'workspace_subscription_id',
        'marketplace_product_id', 'marketplace_product_version_id', 'kind', 'status',
        'amount_minor', 'currency', 'snapshot', 'idempotency_key', 'placed_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'workspace_id' => 'integer',
            'created_by_user_id' => 'integer',
            'billing_plan_id' => 'integer',
            'workspace_subscription_id' => 'integer',
            'marketplace_product_id' => 'integer',
            'marketplace_product_version_id' => 'integer',
            'amount_minor' => 'integer',
            'snapshot' => 'array',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return BelongsTo<BillingPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(BillingPlan::class, 'billing_plan_id');
    }

    /** @return BelongsTo<WorkspaceSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(WorkspaceSubscription::class, 'workspace_subscription_id');
    }

    /** @return BelongsTo<MarketplaceProduct, $this> */
    public function marketplaceProduct(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProduct::class, 'marketplace_product_id');
    }

    /** @return BelongsTo<MarketplaceProductVersion, $this> */
    public function marketplaceProductVersion(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProductVersion::class, 'marketplace_product_version_id');
    }

    /** @return HasMany<ManualPaymentRecord, $this> */
    public function manualPayments(): HasMany
    {
        return $this->hasMany(ManualPaymentRecord::class);
    }

    /** @return HasOne<MarketplaceLicenseAcceptance, $this> */
    public function marketplaceLicenseAcceptance(): HasOne
    {
        return $this->hasOne(MarketplaceLicenseAcceptance::class, 'billing_order_id');
    }

    /** @return HasMany<MarketplaceDownload, $this> */
    public function marketplaceDownloads(): HasMany
    {
        return $this->hasMany(MarketplaceDownload::class, 'billing_order_id');
    }
}
