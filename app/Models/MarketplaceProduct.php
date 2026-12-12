<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string, mixed> $snapshot
 * @property array<string, mixed> $documentation
 */
class MarketplaceProduct extends Model
{
    protected $fillable = [
        'category_id', 'created_by_user_id', 'slug', 'name', 'tagline', 'description',
        'access_level', 'price_cents', 'status', 'is_demo', 'is_featured', 'sort_order',
        'current_version', 'snapshot', 'documentation', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'is_demo' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'current_version' => 'integer',
            'snapshot' => 'array',
            'documentation' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<MarketplaceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MarketplaceCategory::class, 'category_id');
    }

    /** @return HasMany<MarketplaceProductVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(MarketplaceProductVersion::class, 'product_id')->orderByDesc('version');
    }

    /** @return BelongsToMany<User, $this> */
    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'marketplace_favorites', 'product_id', 'user_id')
            ->withTimestamps();
    }

    /** @return HasMany<BillingOrder, $this> */
    public function billingOrders(): HasMany
    {
        return $this->hasMany(BillingOrder::class, 'marketplace_product_id');
    }

    /** @return HasMany<MarketplaceProductLicense, $this> */
    public function licenses(): HasMany
    {
        return $this->hasMany(MarketplaceProductLicense::class, 'product_id');
    }

    /** @return HasMany<MarketplaceProductPackage, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(MarketplaceProductPackage::class, 'product_id');
    }

    /** @return HasMany<MarketplaceDownload, $this> */
    public function downloads(): HasMany
    {
        return $this->hasMany(MarketplaceDownload::class, 'product_id');
    }
}
