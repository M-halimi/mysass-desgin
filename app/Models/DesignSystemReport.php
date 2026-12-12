<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<string, mixed> $snapshot */
class DesignSystemReport extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workspace_id',
        'design_system_id',
        'created_by_user_id',
        'schema_version',
        'report_type',
        'title',
        'source_hash',
        'snapshot',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'schema_version' => 'integer',
            'snapshot' => 'array',
            'generated_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Design system reports are immutable.'));
        static::deleting(fn () => throw new \LogicException('Design system reports are immutable.'));
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<DesignSystem, $this>
     */
    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
