<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $source_type
 * @property string $baseline_hash
 * @property string $actual_hash
 * @property array<string, mixed> $snapshot
 * @property CarbonImmutable $generated_at
 */
class ComplianceComparison extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workspace_id',
        'design_system_id',
        'compliance_rule_set_id',
        'created_by_user_id',
        'source_type',
        'baseline_hash',
        'actual_hash',
        'snapshot',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'generated_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Compliance comparison results are immutable.'));
        static::deleting(fn () => throw new \LogicException('Compliance comparison results are immutable.'));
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

    /** @return BelongsTo<ComplianceRuleSet, $this> */
    public function ruleSet(): BelongsTo
    {
        return $this->belongsTo(ComplianceRuleSet::class, 'compliance_rule_set_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
