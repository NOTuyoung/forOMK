<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Laravel\Sail\Console\PublishCommand;
use App\Jobs\PublishOutboxJob;


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::job(new PublishOutboxJob(200))
    ->everyMinute()
    ->withoutOverlapping();
