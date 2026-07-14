<?php

use App\Jobs\TestJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

//Artisan::command('inspire', function () {
//    $this->comment(Inspiring::quote());
//})->purpose('Display an inspiring quote');
//
//Artisan::command('jobs:test {message?}', function (?string $message = null) {
//    $payload = $message ?: 'CLI test job @ '.now()->toDateTimeString();
//
//    TestJob::dispatch($payload, 'artisan');
//
//    $this->info("Queued TestJob: {$payload}");
//})->purpose('Dispatch a simple TestJob to the queue');
//
//Schedule::job(new TestJob('Scheduled test job', 'scheduler'))
//    ->hourly()
//    ->name('test-job-every-minute')
//    ->withoutOverlapping();
