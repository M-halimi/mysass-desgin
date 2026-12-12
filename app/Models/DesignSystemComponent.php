<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<string, string> $configuration
 * @property array<string, string>|null $mobile_configuration
 * @property array{effect: string, duration_token: string}|null $motion_configuration
 */
class DesignSystemComponent extends Model
{
    protected $fillable = [
        'design_system_id',
        'workspace_id',
        'component_key',
        'name',
        'description',
        'configuration',
        'mobile_configuration',
        'motion_configuration',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'configuration' => 'array',
            'mobile_configuration' => 'array',
            'motion_configuration' => 'array',
        ];
    }

    /** @return BelongsTo<DesignSystem, $this> */
    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
    }
}
