<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $design_system_id
 * @property int $workspace_id
 * @property string $theme_key
 * @property string $name
 * @property string $mode
 * @property int $sort_order
 */
class DesignSystemTheme extends Model
{
    protected $fillable = ['design_system_id', 'workspace_id', 'theme_key', 'name', 'mode', 'sort_order'];

    /** @return BelongsTo<DesignSystem, $this> */
    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
    }

    /** @return HasMany<DesignSystemToken, $this> */
    public function tokens(): HasMany
    {
        return $this->hasMany(DesignSystemToken::class, 'theme_id')->orderBy('sort_order');
    }
}
