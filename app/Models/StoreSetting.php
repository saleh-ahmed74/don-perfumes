<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'public'];

    protected function casts(): array
    {
        return ['public' => 'boolean'];
    }
}
