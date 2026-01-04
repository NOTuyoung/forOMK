<?php

namespace App\Console\Commands;

use App\Models\OutboxEvent;
use App\Services\Rabbit\RabbitPublisher;
use Illuminate\Console\Command;

class OutboxPublishCommand extends Command
{
    protected $signature = 'outbox:publish {--limit=100}';
    protected $description = 'Publish not published outbox events to RabbitMQ';

    public function handle(RabbitPublisher $publisher): int
    {
        $limit = (int) $this->option('limit');

        $events = OutboxEvent::query()
            ->whereNull('published_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $ok = 0; $fail = 0;

        foreach ($events as $e) {
            try {
                $publisher->publish($e->routing_key, [
                    'event_id' => $e->event_id,
                    'event_type' => $e->event_type,
                    'occurred_at' => optional($e->occurred_at)->toISOString(),
                    'producer' => 'catalog-service',
                    'version' => $e->version,
                    'payload' => $e->payload,
                    'meta' => $e->meta ?? [],
                ]);

                $e->published_at = now();
                $e->attempts = (int)$e->attempts + 1;
                $e->last_error = null;
                $e->save();

                $ok++;
            } catch (\Throwable $ex) {
                $e->attempts = (int)$e->attempts + 1;
                $e->last_error = mb_substr($ex->getMessage(), 0, 5000);
                $e->save();

                $fail++;
            }
        }

        $this->info("Published: {$ok}, failed: {$fail}");
        return self::SUCCESS;
    }
}
