<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $design_system_id
 * @property int $workspace_id
 * @property int $theme_id
 * @property string $token_key
 * @property string $label
 * @property string $category
 * @property string $input_type
 * @property string $value
 * @property string $layer
 * @property string|null $reference_token_key
 * @property int $sort_order
 */
class DesignSystemToken extends Model
{
    protected $fillable = [
        'design_system_id',
        'workspace_id',
        'theme_id',
        'token_key',
        'label',
        'category',
        'input_type',
        'value',
        'layer',
        'reference_token_key',
        'sort_order',
    ];

    /** @return BelongsTo<DesignSystemTheme, $this> */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(DesignSystemTheme::class, 'theme_id');
    }
}
