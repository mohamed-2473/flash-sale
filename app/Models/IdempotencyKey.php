<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'key', 'scope', 'response_json',
    ];

    protected $casts = [
        'response_json' => 'array',
    ];
}
