<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRequest extends Model
{
    protected $fillable = ['order_id', 'user_id', 'reason', 'status', 'decision_reason', 'refund_amount', 'refund_reference', 'decided_by', 'received_by', 'refunded_by', 'decided_at', 'received_at', 'refunded_at'];

    protected function casts(): array
    {
        return ['refund_amount' => 'decimal:2', 'decided_at' => 'datetime', 'received_at' => 'datetime', 'refunded_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
