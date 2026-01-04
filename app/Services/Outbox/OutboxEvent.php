<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutboxEvent extends Model
{
    protected $fillable = [
        'event_id','event_type','routing_key','version',
        'payload','meta','occurred_at','published_at','attempts','last_error',
    ];

    protected $casts = [
        'payload' => 'array',
        'meta' => 'array',
        'occurred_at' => 'datetime',
        'published_at' => 'datetime',
    ];
}
