<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DesignSystem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'created_by_user_id',
        'name',
        'slug',
        'description',
        'preset_key',
        'status',
        'revision',
        'lock_version',
        'settings',
        'sections',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'lock_version' => 'integer',
            'settings' => 'array',
            'sections' => 'array',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<DesignSystemVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(DesignSystemVersion::class)->orderByDesc('version');
    }

    /** @return HasMany<DesignSystemTheme, $this> */
    public function themes(): HasMany
    {
        return $this->hasMany(DesignSystemTheme::class)->orderBy('sort_order');
    }

    /** @return HasMany<DesignSystemComponent, $this> */
    public function components(): HasMany
    {
        return $this->hasMany(DesignSystemComponent::class)->orderBy('sort_order');
    }

    /** @return HasMany<ComplianceRuleSet, $this> */
    public function complianceRuleSets(): HasMany
    {
        return $this->hasMany(ComplianceRuleSet::class);
    }

    /** @return HasMany<ComplianceComparison, $this> */
    public function complianceComparisons(): HasMany
    {
        return $this->hasMany(ComplianceComparison::class);
    }
}
