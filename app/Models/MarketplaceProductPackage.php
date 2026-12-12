<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceProductPackage extends Model
{
    protected $fillable = [
        'product_id', 'product_version_id', 'disk', 'path', 'size_bytes', 'sha256', 'uploaded_by_user_id',
    ];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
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

    /** @return HasMany<MarketplaceDownload, $this> */
    public function downloads(): HasMany
    {
        return $this->hasMany(MarketplaceDownload::class, 'package_id');
    }
}
