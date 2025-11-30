<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Hold;
use App\Models\Order;

class Product extends Model
{
    protected $fillable = [
        'name', 'stock', 'sold', 'sale_starts_at', 'sale_ends_at',
    ];

    protected $casts = [
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
    ];

    public function holds()
    {
        return $this->hasMany(Hold::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
