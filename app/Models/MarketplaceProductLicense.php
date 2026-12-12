<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceProductLicense extends Model
{
    protected $fillable = [
        'product_id', 'product_version_id', 'identifier', 'name', 'version_label',
        'terms', 'terms_sha256', 'created_by_user_id',
    ];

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

    /** @return HasMany<MarketplaceLicenseAcceptance, $this> */
    public function acceptances(): HasMany
    {
        return $this->hasMany(MarketplaceLicenseAcceptance::class, 'license_id');
    }

    /** @return HasMany<MarketplaceDownload, $this> */
    public function downloads(): HasMany
    {
        return $this->hasMany(MarketplaceDownload::class, 'license_id');
    }
}
