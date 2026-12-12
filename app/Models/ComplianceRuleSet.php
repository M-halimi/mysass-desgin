<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property array<string, mixed> $definition */
class ComplianceRuleSet extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workspace_id',
        'design_system_id',
        'created_by_user_id',
        'rule_key',
        'version',
        'name',
        'theme_key',
        'definition',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'definition' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Compliance rule-set versions are immutable.'));
        static::deleting(fn () => throw new \LogicException('Compliance rule-set versions are immutable.'));
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<DesignSystem, $this> */
    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return HasMany<ComplianceComparison, $this> */
    public function comparisons(): HasMany
    {
        return $this->hasMany(ComplianceComparison::class);
    }
}
