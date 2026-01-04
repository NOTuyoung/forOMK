<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class PublishOutboxJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $limit;

    public function __construct(int $limit = 200)
    {
        $this->limit = $limit;
        $this->onQueue('outbox');
    }

    public function handle(): void
    {
        // Внутри job вызываем твою artisan-команду
        Artisan::call('outbox:publish', [
            '--limit' => $this->limit,
        ]);
    }
}
