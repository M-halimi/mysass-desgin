<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array<string, mixed> $snapshot */
class DesignSystemVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workspace_id',
        'design_system_id',
        'created_by_user_id',
        'version',
        'name',
        'notes',
        'snapshot',
        'status',
        'published_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'snapshot' => 'array',
            'published_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Design system versions are immutable.'));
        static::deleting(fn () => throw new \LogicException('Design system versions are immutable.'));
    }

    /**
     * @return BelongsTo<DesignSystem, $this>
     */
    public function designSystem(): BelongsTo
    {
        return $this->belongsTo(DesignSystem::class);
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
}
