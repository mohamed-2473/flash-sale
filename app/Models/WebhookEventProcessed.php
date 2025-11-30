<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEventProcessed extends Model
{
    protected $table = 'webhook_events_processed';

    protected $fillable = [
        'provider_event_id', 'payload_json', 'processed_at',
    ];

    protected $casts = [
        'payload_json' => 'array',
        'processed_at' => 'datetime',
    ];
}
