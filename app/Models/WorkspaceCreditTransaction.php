<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceCreditTransaction extends Model
{
    protected $fillable = [
        'workspace_credit_account_id', 'workspace_id', 'actor_user_id', 'amount_delta',
        'balance_after', 'reason', 'idempotency_key', 'reference_type', 'reference_id', 'metadata',
    ];

    protected function casts(): array
    {
        return ['amount_delta' => 'integer', 'balance_after' => 'integer', 'metadata' => 'array'];
    }

    /** @return BelongsTo<WorkspaceCreditAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(WorkspaceCreditAccount::class, 'workspace_credit_account_id');
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
