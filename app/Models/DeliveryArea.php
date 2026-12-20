<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryArea extends Model
{
    protected $fillable = ['name_ar', 'name_en', 'fee', 'free_delivery_threshold', 'is_active', 'is_default', 'sort_order'];

    protected function casts(): array
    {
        return ['fee' => 'decimal:2', 'free_delivery_threshold' => 'decimal:2', 'is_active' => 'boolean', 'is_default' => 'boolean'];
    }
}
