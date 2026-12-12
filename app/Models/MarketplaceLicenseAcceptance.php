<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceLicenseAcceptance extends Model
{
    protected $fillable = [
        'billing_order_id', 'workspace_id', 'user_id', 'product_id', 'product_version_id',
        'license_id', 'terms_sha256', 'accepted_at',
    ];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    /** @return BelongsTo<BillingOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(BillingOrder::class, 'billing_order_id');
    }

    /** @return BelongsTo<MarketplaceProductLicense, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProductLicense::class, 'license_id');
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
}
