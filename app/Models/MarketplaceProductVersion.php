<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property array<string, mixed> $snapshot
 * @property array<string, mixed> $documentation
 */
class MarketplaceProductVersion extends Model
{
    protected $fillable = [
        'product_id', 'created_by_user_id', 'version', 'notes', 'snapshot', 'documentation', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'snapshot' => 'array',
            'documentation' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MarketplaceProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

    /** @return HasMany<BillingOrder, $this> */
    public function billingOrders(): HasMany
    {
        return $this->hasMany(BillingOrder::class, 'marketplace_product_version_id');
    }

    /** @return HasOne<MarketplaceProductLicense, $this> */
    public function license(): HasOne
    {
        return $this->hasOne(MarketplaceProductLicense::class, 'product_version_id');
    }

    /** @return HasOne<MarketplaceProductPackage, $this> */
    public function package(): HasOne
    {
        return $this->hasOne(MarketplaceProductPackage::class, 'product_version_id');
    }

    /** @return HasMany<MarketplaceDownload, $this> */
    public function downloads(): HasMany
    {
        return $this->hasMany(MarketplaceDownload::class, 'product_version_id');
    }
}
