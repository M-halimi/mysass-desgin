<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualPaymentRecord extends Model
{
    protected $fillable = [
        'billing_order_id', 'submitted_by_user_id', 'reviewed_by_user_id', 'amount_minor', 'currency',
        'method', 'reference', 'status', 'reviewed_at', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'billing_order_id' => 'integer',
            'submitted_by_user_id' => 'integer',
            'reviewed_by_user_id' => 'integer',
            'amount_minor' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BillingOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(BillingOrder::class, 'billing_order_id');
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
