<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['user_id', 'number', 'idempotency_key', 'public_token_hash', 'customer_name', 'phone', 'area', 'delivery_area_id', 'delivery_area_name', 'address', 'customer_note', 'payment_method', 'payment_destination', 'payment_status', 'status', 'subtotal', 'discount', 'delivery_fee', 'total', 'consent_version', 'consented_at'];

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'total' => 'decimal:2', 'consented_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function paymentHistory(): HasMany
    {
        return $this->hasMany(OrderPaymentHistory::class)->latest();
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class)->latest();
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest();
    }
}
