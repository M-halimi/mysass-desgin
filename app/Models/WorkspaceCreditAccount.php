<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceCreditAccount extends Model
{
    protected $fillable = ['workspace_id', 'balance'];

    protected function casts(): array
    {
        return ['balance' => 'integer'];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return HasMany<WorkspaceCreditTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(WorkspaceCreditTransaction::class);
    }
}
