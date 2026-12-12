<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceDownload extends Model
{
    protected $fillable = [
        'billing_order_id', 'workspace_id', 'user_id', 'product_id', 'product_version_id',
        'license_id', 'package_id', 'package_sha256', 'requested_at',
    ];

    protected function casts(): array
    {
        return ['requested_at' => 'datetime'];
    }

    /** @return BelongsTo<BillingOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(BillingOrder::class, 'billing_order_id');
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<MarketplaceProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

    /** @return BelongsTo<MarketplaceProductVersion, $this> */
    public function productVersion(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProductVersion::class, 'product_version_id');
    }

    /** @return BelongsTo<MarketplaceProductLicense, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProductLicense::class, 'license_id');
    }

    /** @return BelongsTo<MarketplaceProductPackage, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProductPackage::class, 'package_id');
    }
}
