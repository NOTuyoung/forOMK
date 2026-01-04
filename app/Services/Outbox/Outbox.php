<?php

namespace App\Services\Outbox;

use App\Models\OutboxEvent;
use Illuminate\Support\Str;

class Outbox
{
    public function add(string $eventType, string $routingKey, array $payload, array $meta = [], int $version = 1): OutboxEvent
    {
        return OutboxEvent::create([
            'event_id' => (string) Str::uuid(),
            'event_type' => $eventType,
            'routing_key' => $routingKey,
            'version' => $version,
            'payload' => $payload,
            'meta' => $meta ?: null,
            'occurred_at' => now(),
        ]);
    }
}
