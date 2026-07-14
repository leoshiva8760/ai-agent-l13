<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class TestJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public string $message = 'Hello from TestJob',
        public string $source = 'manual',
    ) {}

    public function handle(): void
    {
        Log::info('TestJob processed', [
            'message' => $this->message,
            'source' => $this->source,
            'at' => now()->toIso8601String(),
        ]);
    }
}
