<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $workspace_id
 * @property string $key
 * @property array<string, mixed> $value
 * @property string $source_type
 * @property int|null $source_id
 * @property \DateTimeInterface|null $expires_at
 */
class WorkspaceEntitlement extends Model
{
    protected $fillable = [
        'workspace_id', 'key', 'value', 'source_type', 'source_id', 'granted_by_user_id',
        'idempotency_key', 'starts_at', 'expires_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_user_id');
    }
}
